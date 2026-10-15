<?php

namespace Tests\Feature;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Models\CaseRecord;
use App\Models\CounterStatement;
use App\Models\SubmissionVersion;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

/**
 * Official SDRU remarks and read-only submission versions
 * (V1, V2, ...) with comparison and evidence preservation.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=SubmissionHistoryTest
 */
class SubmissionHistoryTest extends TestCase
{
    use DatabaseTransactions;
    use EvidenceFixtures;

    private array $accounts = [];
    private int $lastEvidenceId = 0;
    private const OFFICIAL = 'OFFICIAL: please add the exact time and attach a clearer photo.';
    private const INTERNAL = 'INTERNAL: respondent is a relative of a staff member; handle carefully.';

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        $this->lastEvidenceId = (int) DB::table('complaint_evidence')->max('evidence_id');
        $college = Colleges::all()[0];
        foreach (['head' => 'head-of-sdru', 'staff' => 'sdru-staff', 'coordinator' => 'coordinator', 'other_coordinator' => 'coordinator', 'student' => 'student', 'respondent' => 'student'] as $key => $role) {
            $this->accounts[$key] = User::findOrFail(DB::table('accounts')->insertGetId([
                'first_name' => 'History', 'last_name' => ucfirst(str_replace('_', '', $key)), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'sh-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000',
                'student_number' => $role === 'student' ? '26-' . random_int(10000, 99999) : null, 'birthday' => '2004-01-01',
                'college' => $role === 'student' ? $college : null, 'course' => $role === 'student' ? Courses::forCollege($college)[0] : null, 'section' => $role === 'student' ? '4-2' : null,
            ]));
        }
    }

    protected function tearDown(): void
    {
        if (getenv('DARIS_MYSQL_TESTS') && DB::connection()->getDriverName() === 'mysql') {
            foreach (DB::table('complaint_evidence')->where('evidence_id', '>', $this->lastEvidenceId)->pluck('file_path') as $path) {
                if ($path) FileUploadService::deleteStoredFile((string) $path);
            }
        }
        $this->removeFixtureFiles();
        parent::tearDown();
    }

    private function submitComplaint(): array
    {
        $this->actingAs($this->accounts['student'])->get(route('complaints.create'))->assertOk();
        $this->post(route('complaints.create'), [
            'submission_token' => session('complaint_submission_token'), 'complainant_type' => 'Student',
            'incident_datetime' => date('Y-m-d', strtotime('-1 day')) . 'T10:00', 'incident_location' => 'Library', 'complaint_details' => 'Original statement V1.',
            'respondent_identity' => ['n1' => 'known'], 'respondent_type' => ['n1' => 'Private Individual'], 'respondent_name' => ['n1' => 'Rita Respondent'],
            'witness_mode' => 'none', 'has_evidence' => 'yes', 'evidence' => [$this->fixtureUpload('png', 'first photo.png')],
        ])->assertRedirect();
        $this->assertStringContainsString('Case Number', (string) session('complaint_success'), json_encode(session('complaint_errors')));

        return (array) DB::table('complaints')->where('submitted_by_account_id', $this->accounts['student']->account_id)->orderByDesc('complaint_id')->first();
    }

    private function returnCase(int $complaintId, array $fields = ['complaint_details', 'evidence']): void
    {
        $this->actingAs($this->accounts['head'])->post(route('cases.show') . '?id=' . $complaintId, [
            'case_action' => 'return', 'remarks' => self::OFFICIAL, 'revision_fields' => $fields,
        ]);
        $this->assertSame('Returned for Revision', CaseRecord::findCase($complaintId)['status'], json_encode(session('case_errors')));
    }

    public function test_revision_uses_official_remarks_without_an_internal_note_field(): void
    {
        $case = $this->submitComplaint();
        $this->returnCase((int) $case['complaint_id']);

        $details = $this->actingAs($this->accounts['student'])->get(route('complaints.case_details') . '?id=' . $case['complaint_id'])->assertOk();
        $details->assertSee('SDRU Decision: Returned for Revision')->assertSee(self::OFFICIAL)->assertSee('What must be corrected before resubmission')
            ->assertSee('Complaint Description')->assertSee('Supporting Evidence')->assertSee('Revise Complaint')->assertDontSee('INTERNAL:');
        $this->get(route('complaints.revise') . '?id=' . $case['complaint_id'])->assertOk()->assertSee(self::OFFICIAL)->assertDontSee('INTERNAL:');
        $myCases = $this->getJson(route('complaints.my_cases') . '?ajax=1')->json('cases');
        $this->assertSame(self::OFFICIAL, collect($myCases)->firstWhere('id', (int) $case['complaint_id'])['sdru_remarks']);
        $notification = DB::table('notifications')->where('account_id', $this->accounts['student']->account_id)->orderByDesc('notification_id')->value('message');
        $this->assertStringContainsString(self::OFFICIAL, $notification);
        $this->assertStringNotContainsString('INTERNAL:', $notification);

        // No internal note field or historical note is shown on the case page.
        $this->actingAs($this->accounts['head'])->get(route('cases.show') . '?id=' . $case['complaint_id'])->assertOk()
            ->assertSee('Official remarks:')->assertSee(self::OFFICIAL)->assertDontSee('Internal SDRU note');
    }

    public function test_rejection_reason_is_official_and_historical_notes_are_not_exposed(): void
    {
        $case = $this->submitComplaint();
        $this->actingAs($this->accounts['head'])->post(route('cases.show') . '?id=' . $case['complaint_id'],
            ['case_action' => 'reject', 'remarks' => 'OFFICIAL: outside SDRU jurisdiction.']);
        $this->actingAs($this->accounts['student'])->get(route('complaints.case_details') . '?id=' . $case['complaint_id'])->assertOk()
            ->assertSee('SDRU Decision: Rejected')->assertSee('OFFICIAL: outside SDRU jurisdiction.')->assertSee('This complaint will not proceed')->assertDontSee('INTERNAL:');

        // A rejection recorded before official remarks existed keeps its notes internal.
        DB::table('case_history')->where('complaint_id', $case['complaint_id'])->where('new_status', 'Rejected')
            ->update(['remarks' => 'OLD INTERNAL deliberation', 'official_remarks' => null]);
        $this->get(route('complaints.case_details') . '?id=' . $case['complaint_id'])->assertOk()
            ->assertSee('No official remarks were recorded for this decision.')->assertDontSee('OLD INTERNAL deliberation');
    }

    public function test_resubmission_creates_versions_and_preserves_earlier_information_and_evidence(): void
    {
        $case = $this->submitComplaint();
        $complaintId = (int) $case['complaint_id'];
        $v1 = SubmissionVersion::forSubject(SubmissionVersion::COMPLAINT, $complaintId);
        $this->assertCount(1, $v1, 'Submitting records V1.');
        $file = CaseRecord::getEvidence($complaintId)[0];

        // A draft never creates a version.
        $this->postJson(route('complaints.draft'), ['draft_action' => 'save', 'version' => 0, 'submission_token' => session('complaint_submission_token') ?? 'x', 'payload' => json_encode(['complaint_details' => 'draft'])]);
        $this->assertSame(1, DB::table('submission_versions')->where('complaint_id', $complaintId)->count());

        $this->returnCase($complaintId);
        $this->actingAs($this->accounts['student'])->post(route('complaints.revise_submit') . '?id=' . $complaintId, [
            'revision_confirmation' => '1', 'complaint_details' => 'Revised statement V2 with the time 10:05.',
            'remove_evidence' => [$file['evidence_id']], 'evidence_links' => ['https://drive.google.com/file/d/clearer/view'],
        ])->assertRedirect();
        $this->assertEmpty(session('revision_errors'), json_encode(session('revision_errors')));

        $versions = SubmissionVersion::forSubject(SubmissionVersion::COMPLAINT, $complaintId);
        $this->assertSame([1, 2], array_map('intval', array_column($versions, 'version_no')));
        [$first, $second] = $versions;
        $this->assertSame('Original statement V1.', $first['snapshot']['fields']['complaint_details'], 'V1 is unchanged by the revision.');
        $this->assertArrayHasKey((string) $file['evidence_id'], $first['snapshot']['evidence']);
        $this->assertSame('Revised statement V2 with the time 10:05.', $second['snapshot']['fields']['complaint_details']);
        $this->assertSame([], $second['snapshot']['evidence']);
        $this->assertSame((int) $this->accounts['student']->account_id, (int) $second['submitted_by_account_id']);
        $this->assertSame(self::OFFICIAL, $second['revision_request']['official_remarks']);
        $this->assertSame((int) $this->accounts['head']->account_id, (int) $second['revision_request']['requested_by_account_id']);
        $this->assertSame(['complaint_details', 'evidence'], $second['revision_request']['fields']);
        $this->assertArrayNotHasKey('internal_notes', $second['revision_request']);

        // Evidence removed in V2 stays stored for V1 and is not listed as current evidence.
        $this->assertFileExists(FileUploadService::storagePath($file['file_path']));
        $this->assertSame([], CaseRecord::getEvidence($complaintId));

        $changes = SubmissionVersion::compare($first['snapshot'], $second['snapshot']);
        $summary = array_map(fn ($row) => $row['section'] . '|' . $row['change'], $changes);
        $this->assertContains('Details|changed', $summary);
        $this->assertContains('Evidence|removed', $summary);
        $this->assertContains('Evidence links|added', $summary);

        // Authorised SDRU personnel can view and compare; the removed file still opens for them only.
        $page = $this->actingAs($this->accounts['head'])->get(route('cases.versions') . "?id=$complaintId&type=complaint&subject=$complaintId&from=1&to=2")->assertOk();
        $page->assertSee('V1 compared with V2')->assertSee('Original statement V1.')->assertSee('Revised statement V2')->assertSee('first photo.png')
            ->assertSee(self::OFFICIAL)->assertDontSee('INTERNAL:');
        $this->get(route('cases.show') . '?id=' . $complaintId)->assertSee('View Previous Versions (2)');
        $this->get(route('complaints.attachment') . '?id=' . $file['evidence_id'] . '&mode=download')->assertOk();
        $this->actingAs($this->accounts['staff'])->get(route('cases.versions') . '?id=' . $complaintId)->assertOk();

        $this->actingAs($this->accounts['student'])->get(route('complaints.attachment') . '?id=' . $file['evidence_id'])->assertForbidden();
        $this->get(route('cases.versions') . '?id=' . $complaintId)->assertForbidden();
        $this->actingAs($this->accounts['other_coordinator'])->get(route('cases.versions') . '?id=' . $complaintId)->assertForbidden();
        DB::table('complaints')->where('complaint_id', $complaintId)->update(['assigned_coordinator_account_id' => $this->accounts['coordinator']->account_id]);
        $this->actingAs($this->accounts['coordinator'])->get(route('cases.versions') . '?id=' . $complaintId)->assertOk();
    }

    public function test_a_complaint_submitted_before_version_history_gets_a_baseline_before_it_changes(): void
    {
        $case = $this->submitComplaint();
        $complaintId = (int) $case['complaint_id'];
        DB::table('submission_versions')->where('complaint_id', $complaintId)->delete(); // as if submitted before this feature
        $this->returnCase($complaintId, ['complaint_details']);
        $this->actingAs($this->accounts['student'])->post(route('complaints.revise_submit') . '?id=' . $complaintId,
            ['revision_confirmation' => '1', 'complaint_details' => 'Changed after the feature.'])->assertRedirect();
        $versions = SubmissionVersion::forSubject(SubmissionVersion::COMPLAINT, $complaintId);
        $this->assertSame([1, 2], array_map('intval', array_column($versions, 'version_no')));
        $this->assertTrue((bool) $versions[0]['is_baseline']);
        $this->assertSame('Original statement V1.', $versions[0]['snapshot']['fields']['complaint_details']);
    }

    public function test_counter_statement_return_shows_official_reason_and_keeps_each_submitted_version(): void
    {
        $case = $this->submitComplaint();
        $complaintId = (int) $case['complaint_id'];
        $respondentId = (int) DB::table('complaint_respondents')->where('complaint_id', $complaintId)->value('respondent_id');
        DB::table('complaint_respondents')->where('respondent_id', $respondentId)->update(['account_id' => $this->accounts['respondent']->account_id,
            'released_at' => now(), 'invitation_email' => $this->accounts['respondent']->email, 'invitation_verified_at' => now()]);
        DB::table('complaints')->where('complaint_id', $complaintId)->update(['status' => 'Under Investigation', 'respondent_released_at' => now(), 'respondent_released_by_account_id' => $this->accounts['head']->account_id]);
        $statementId = DB::table('counter_statements')->insertGetId(['complaint_id' => $complaintId, 'respondent_id' => $respondentId,
            'respondent_account_id' => $this->accounts['respondent']->account_id, 'content' => 'Counter V1: I was not there.', 'status' => 'Draft']);
        $this->assertNotFalse(CounterStatement::submit($statementId, $this->accounts['respondent']->account_id));

        $show = route('cases.show') . '?id=' . $complaintId;
        $this->actingAs($this->accounts['head'])->post($show, ['case_action' => 'request_counter_revision', 'counter_statement_id' => $statementId]);
        $this->assertContains('Please give the respondent the official reason for returning the counter-statement and what to correct.', (array) session('case_errors'));
        $this->post($show, ['case_action' => 'request_counter_revision', 'counter_statement_id' => $statementId, 'official_remarks' => 'OFFICIAL: state where you were at 10:00.']);
        $this->assertSame('Draft', DB::table('counter_statements')->where('counter_statement_id', $statementId)->value('status'));
        $notification = DB::table('notifications')->where('account_id', $this->accounts['respondent']->account_id)->orderByDesc('notification_id')->value('message');
        $this->assertStringContainsString('OFFICIAL: state where you were at 10:00.', $notification);
        $this->assertStringNotContainsString('INTERNAL:', $notification);

        $respondentPage = $this->actingAs($this->accounts['respondent'])->get(route('student.involved_case_show') . '?id=' . $complaintId);
        $respondentPage->assertOk();
        $respondentPage->assertSee('SDRU Decision: Returned for Revision')->assertSee('OFFICIAL: state where you were at 10:00.')->assertDontSee('INTERNAL:');

        // The respondent edits the draft (overwriting the text) and resubmits: V1 is still intact.
        DB::table('counter_statements')->where('counter_statement_id', $statementId)->update(['content' => 'Counter V2: I was at the library until 9:30.']);
        CounterStatement::submit($statementId, $this->accounts['respondent']->account_id);
        $versions = SubmissionVersion::forSubject(SubmissionVersion::COUNTER_STATEMENT, $statementId);
        $this->assertSame(['Counter V1: I was not there.', 'Counter V2: I was at the library until 9:30.'], array_map(fn ($v) => $v['snapshot']['fields']['content'], $versions));
        $this->assertSame('OFFICIAL: state where you were at 10:00.', $versions[1]['revision_request']['official_remarks']);
        $this->actingAs($this->accounts['head'])->get(route('cases.versions') . "?id=$complaintId&type=counter_statement&subject=$statementId&from=1&to=2")->assertOk()
            ->assertSee('Counter-statement of Rita Respondent')->assertSee('Counter V1: I was not there.')->assertSee('Counter V2')->assertDontSee('INTERNAL:');
    }
}
