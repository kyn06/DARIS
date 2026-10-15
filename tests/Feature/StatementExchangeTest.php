<?php

namespace Tests\Feature;

use App\Helpers\Security;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

/**
 * Statement Exchange: Request Revision is offered only while a submitted counter-statement awaits the
 * coordinator's decision; every formal submission is kept as a read-only version (V1, V2, ...) with its
 * evidence, drafts never create versions; draft saving/auto-save cannot overwrite newer edits.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=StatementExchangeTest
 */
class StatementExchangeTest extends TestCase
{
    use DatabaseTransactions, EvidenceFixtures;

    private array $a = [];
    private int $caseId;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        foreach (['head' => 'head-of-sdru', 'coordinator' => 'coordinator', 'respondent' => 'student', 'staff' => 'sdru-staff'] as $key => $role) {
            $this->a[$key] = User::findOrFail(DB::table('accounts')->insertGetId([
                'first_name' => 'Sx', 'last_name' => ucfirst($key), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'sx-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Male', 'phone_number' => '09170000000', 'birthday' => '2004-01-01',
            ]));
        }
        $this->caseId = DB::table('complaints')->insertGetId(['case_number' => 'SX-' . random_int(10000, 99999), 'complaint_title' => 'Statement exchange test',
            'complainant_name' => 'Carla Complainant', 'complainant_type' => 'Student', 'case_classification' => 'Minor Offense',
            'incident_datetime' => now()->subDays(5), 'incident_location' => 'Library', 'complaint_details' => 'Test', 'status' => 'Under Investigation',
            'assigned_coordinator_account_id' => $this->a['coordinator']->account_id, 'submitted_at' => now()->subDays(5), 'respondent_released_at' => now()->subDay()]);
        DB::table('complaint_respondents')->insert(['complaint_id' => $this->caseId, 'full_name' => 'Sx Respondent', 'respondent_type' => 'Student',
            'account_id' => $this->a['respondent']->account_id, 'released_at' => now()->subDay(),
            'invitation_email' => $this->a['respondent']->email, 'invitation_verified_at' => now()->subDay()]);
    }

    protected function tearDown(): void
    {
        if (isset($this->caseId)) {
            foreach (DB::table('complaint_evidence')->where('complaint_id', $this->caseId)->pluck('file_path') as $path) {
                FileUploadService::deleteStoredFile((string) $path);
            }
        }
        $this->removeFixtureFiles();
        parent::tearDown();
    }

    // ---- helpers ------------------------------------------------------------------

    private function respondentPage()
    {
        return $this->actingAs($this->a['respondent'])->get(route('student.involved_case_show') . '?id=' . $this->caseId)->assertOk();
    }

    private function respond(array $post, array $headers = [])
    {
        return $this->actingAs($this->a['respondent'])->post(route('student.involved_case_action') . '?id=' . $this->caseId,
            $post + ['csrf_token' => Security::csrfToken()], $headers);
    }

    private function autosave(string $text, int $version)
    {
        return $this->respond(['case_action' => 'autosave_counter_statement', 'statement_content' => $text, 'draft_version' => $version],
            ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
    }

    private function staff(string $who, array $post)
    {
        return $this->actingAs($this->a[$who])->post(route('cases.show') . '?id=' . $this->caseId, $post);
    }

    private function statement(): object
    {
        return DB::table('counter_statements')->where('complaint_id', $this->caseId)->first();
    }

    private function versions(): array
    {
        return DB::table('submission_versions')->where('subject_type', 'counter_statement')->where('subject_id', $this->statement()->counter_statement_id)
            ->orderBy('version_no')->get()->map(fn ($row) => ['no' => (int) $row->version_no, 'snapshot' => json_decode($row->snapshot, true)])->all();
    }

    private function submitStatement(string $text): void
    {
        $this->respondentPage();
        $this->respond(['case_action' => 'submit_counter_statement', 'statement_content' => $text])
            ->assertRedirect(route('student.involved_case_show') . '?id=' . $this->caseId);
        $this->assertSame('Submitted', $this->statement()->status, json_encode(session('counter_errors')));
    }

    private function revisionForm(): string
    {
        return 'value="request_counter_revision"';
    }

    // ---- 1. Request Revision visibility --------------------------------------------

    public function test_request_revision_is_offered_only_while_awaiting_a_decision(): void
    {
        $this->submitStatement('First statement.');
        $this->actingAs($this->a['coordinator'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee($this->revisionForm(), false)->assertSee('name="official_remarks"', false)->assertSee('value="proceed_counter_statement"', false);

        // Continue Investigation: the revision form disappears, also after a refresh.
        $this->staff('coordinator', ['case_action' => 'proceed_counter_statement', 'counter_statement_id' => $this->statement()->counter_statement_id]);
        $this->assertSame('proceed_to_investigation', $this->statement()->coordinator_action, json_encode(session('case_errors')));
        foreach ([1, 2] as $visit) {
            $this->actingAs($this->a['coordinator'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
                ->assertDontSee($this->revisionForm(), false)->assertDontSee('name="official_remarks"', false)
                ->assertSee('Coordinator Decision')->assertDontSee('value="proceed_counter_statement"', false);
        }
        $history = DB::table('case_history')->where('complaint_id', $this->caseId)->where('action', 'Case Proceeded to Investigation')->count();
        $this->assertSame(1, $history);

        // Direct requests: no revision, no second decision, no duplicate history.
        foreach (['coordinator', 'head'] as $who) {
            $this->staff($who, ['case_action' => 'request_counter_revision', 'counter_statement_id' => $this->statement()->counter_statement_id, 'official_remarks' => 'Fix it.']);
            $this->assertContains('A decision was already recorded for this counter-statement, so it can no longer be returned for revision.', (array) session('case_errors'), $who);
        }
        $this->staff('coordinator', ['case_action' => 'proceed_counter_statement', 'counter_statement_id' => $this->statement()->counter_statement_id]);
        $this->staff('coordinator', ['case_action' => 'forward_counter_statement', 'counter_statement_id' => $this->statement()->counter_statement_id]);
        $statement = $this->statement();
        $this->assertSame(['Submitted', 'proceed_to_investigation', null], [$statement->status, $statement->coordinator_action, $statement->revision_requested_at]);
        $this->assertSame(1, DB::table('case_history')->where('complaint_id', $this->caseId)->where('action', 'Case Proceeded to Investigation')->count());
        $this->assertSame(0, DB::table('notifications')->where('account_id', $this->a['respondent']->account_id)->where('type', 'counter_revision_requested')->count());
    }

    public function test_forward_to_complainant_also_closes_request_revision(): void
    {
        $this->submitStatement('Statement to forward.');
        $this->staff('coordinator', ['case_action' => 'forward_counter_statement', 'counter_statement_id' => $this->statement()->counter_statement_id]);
        $this->assertSame('forwarded_to_complainant', $this->statement()->coordinator_action, json_encode(session('case_errors')));
        $this->actingAs($this->a['coordinator'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertDontSee($this->revisionForm(), false)->assertSee('The complainant has not yet responded');
        $this->staff('coordinator', ['case_action' => 'request_counter_revision', 'counter_statement_id' => $this->statement()->counter_statement_id, 'official_remarks' => 'Fix it.']);
        $this->assertSame('Submitted', $this->statement()->status);
        $this->assertSame(1, DB::table('case_history')->where('complaint_id', $this->caseId)->where('action', 'Counter-Statement Forwarded to Complainant')->count());
    }

    // ---- 2. Versions -------------------------------------------------------------------

    public function test_each_submission_is_a_version_with_its_evidence_and_drafts_never_are(): void
    {
        // V1 with evidence A.
        $this->respondentPage();
        $this->respond(['case_action' => 'upload_counter_evidence', 'counter_evidence' => [$this->fixtureUpload('pdf', 'original-proof.pdf')]]);
        $fileA = (int) DB::table('complaint_evidence')->where('complaint_id', $this->caseId)->value('evidence_id');
        $this->assertGreaterThan(0, $fileA, json_encode(session('counter_errors')));
        $this->submitStatement('Original statement.');
        $this->assertSame([1], array_column($this->versions(), 'no'));

        // Revision requested (awaiting decision); remarks kept.
        $this->staff('coordinator', ['case_action' => 'request_counter_revision', 'counter_statement_id' => $this->statement()->counter_statement_id, 'official_remarks' => 'Attach the correct proof.']);
        $this->assertSame(['Draft', 'Attach the correct proof.'], [$this->statement()->status, $this->statement()->revision_official_remarks], json_encode(session('case_errors')));

        // Draft edits (auto-save and Save Draft) never create a version.
        $this->respondentPage()->assertSee('Original statement.')->assertSee('Draft restored');
        $this->autosave('Revised draft 1.', (int) $this->statement()->draft_version)->assertOk()->assertJson(['success' => true]);
        $this->respond(['case_action' => 'save_draft', 'statement_content' => 'Revised draft 2.']);
        $this->assertSame([1], array_column($this->versions(), 'no'));

        // Evidence replaced: A is removed from the draft but kept for the history; B is added.
        $this->respond(['case_action' => 'remove_counter_evidence', 'evidence_id' => $fileA]);
        $this->assertNotNull(DB::table('complaint_evidence')->where('evidence_id', $fileA)->value('removed_at'), 'Previous version evidence is kept, marked removed.');
        $this->respond(['case_action' => 'upload_counter_evidence', 'counter_evidence' => [$this->fixtureUpload('pdf', 'corrected-proof.pdf')]]);
        $this->respondentPage()->assertDontSee('original-proof.pdf')->assertSee('corrected-proof.pdf');

        // V2 on resubmission; V1 unchanged.
        $this->submitStatement('Revised final statement.');
        [$v1, $v2] = $this->versions();
        $this->assertSame(['Original statement.', ['original-proof.pdf']], [$v1['snapshot']['fields']['content'], array_column($v1['snapshot']['evidence'], 'original_filename')]);
        $this->assertSame(['Revised final statement.', ['corrected-proof.pdf']], [$v2['snapshot']['fields']['content'], array_column($v2['snapshot']['evidence'], 'original_filename')]);
        $this->assertSame('Attach the correct proof.', json_decode((string) DB::table('submission_versions')->where('subject_type', 'counter_statement')
            ->where('version_no', 2)->where('subject_id', $this->statement()->counter_statement_id)->value('revision_request'), true)['official_remarks']);

        // Authorized SDRU users view and compare; the earlier evidence opens for them, not for the respondent.
        $subject = '&type=counter_statement&subject=' . $this->statement()->counter_statement_id;
        $this->actingAs($this->a['coordinator'])->get(route('cases.show') . '?id=' . $this->caseId)->assertSee('View Previous Versions (2)');
        $this->actingAs($this->a['coordinator'])->get(route('cases.versions') . '?id=' . $this->caseId . $subject . '&from=1&to=2')->assertOk()
            ->assertSee('Original statement.')->assertSee('Revised final statement.')->assertSee('original-proof.pdf')->assertSee('corrected-proof.pdf');
        $this->actingAs($this->a['head'])->get(route('cases.versions') . '?id=' . $this->caseId)->assertOk();
        $this->actingAs($this->a['coordinator'])->get(route('complaints.attachment') . '?id=' . $fileA . '&mode=download')->assertOk();
        $this->actingAs($this->a['respondent'])->get(route('complaints.attachment') . '?id=' . $fileA . '&mode=download')->assertForbidden();
        $this->actingAs($this->a['respondent'])->get(route('cases.versions') . '?id=' . $this->caseId)->assertForbidden();
    }

    // ---- 3. Draft saving -------------------------------------------------------------------

    public function test_draft_saving_rejects_stale_autosaves_and_stops_after_submission(): void
    {
        $this->respondentPage()->assertSee('Changes save automatically.');
        $start = (int) $this->statement()->draft_version;

        $this->autosave('Edit one.', $start)->assertOk()->assertJson(['success' => true, 'version' => $start + 1]);
        // A stale auto-save (older version) cannot overwrite the newer edit.
        $this->autosave('Stale text.', $start)->assertStatus(409)->assertJson(['success' => false, 'conflict' => true]);
        $this->assertSame('Edit one.', $this->statement()->content);

        // Save Draft also advances the version, so an auto-save queued before it is rejected.
        $this->respond(['case_action' => 'save_draft', 'statement_content' => 'Saved draft.']);
        $this->assertSame('Draft counter-statement saved.', session('counter_info'));
        $this->autosave('Queued before Save Draft.', $start + 1)->assertStatus(409);
        $this->assertSame('Saved draft.', $this->statement()->content);

        // The saved draft is restored on return.
        $this->respondentPage()->assertSee('Saved draft.')->assertSee('Draft restored');

        // After the final submission, a late auto-save changes nothing and creates no version.
        $this->submitStatement('Final text.');
        $this->autosave('Late autosave.', (int) $this->statement()->draft_version)->assertStatus(409);
        $this->assertSame(['Submitted', 'Final text.'], [$this->statement()->status, $this->statement()->content]);
        $this->assertSame([1], array_column($this->versions(), 'no'));
    }
}
