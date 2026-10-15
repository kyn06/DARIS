<?php

namespace Tests\Feature;

use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Regression: the respondent case page's forms (and the counter-statement autosave) posted to the
 * GET-only /respondent/case route ("The POST method is not supported for route respondent/case").
 * They now post to the named respondent action route. Forms are submitted through the action the
 * page actually renders.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=RespondentCaseActionTest
 */
class RespondentCaseActionTest extends TestCase
{
    use DatabaseTransactions;

    private User $respondent;
    private User $outsider;
    private int $caseId;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        $account = fn (string $key) => User::findOrFail(DB::table('accounts')->insertGetId([
            'first_name' => 'Resp', 'last_name' => ucfirst($key), 'address' => 'Test', 'role' => 'student', 'status' => 'active',
            'email' => 'rca-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Male', 'phone_number' => '09170000000', 'birthday' => '2004-01-01',
        ]));
        $this->respondent = $account('linked');
        $this->outsider = $account('outsider');
        $this->caseId = DB::table('complaints')->insertGetId(['case_number' => 'RCA-' . random_int(10000, 99999), 'complaint_title' => 'Respondent action test',
            'complainant_name' => 'Carla Complainant', 'complainant_type' => 'Student', 'case_classification' => 'Minor Offense',
            'incident_datetime' => now()->subDays(5), 'incident_location' => 'Library', 'complaint_details' => 'Test', 'status' => 'Under Investigation',
            'submitted_at' => now()->subDays(5), 'respondent_released_at' => now()->subDay()]);
        DB::table('complaint_respondents')->insert(['complaint_id' => $this->caseId, 'full_name' => 'Resp Linked', 'respondent_type' => 'Student',
            'account_id' => $this->respondent->account_id, 'released_at' => now()->subDay(),
            'invitation_email' => $this->respondent->email, 'invitation_verified_at' => now()->subDay()]);
    }

    /** Opens the case page and returns the action URL its counter-statement form posts to. */
    private function formAction(): string
    {
        $html = $this->actingAs($this->respondent)->get(route('student.involved_case_show') . '?id=' . $this->caseId)->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<form[^>]*id="counterStatementForm"[^>]*action="([^"]+)"/', $html, $match), 'Counter-statement form is shown.');
        preg_match_all('/<form[^>]*method="POST"[^>]*action="([^"]+)"/i', $html, $all);
        foreach ($all[1] as $action) {
            $this->assertStringNotContainsString('/respondent/case?', html_entity_decode($action), 'No form posts to the GET-only route.');
        }

        return html_entity_decode($match[1]);
    }

    private function statement(): object
    {
        return DB::table('counter_statements')->where('complaint_id', $this->caseId)->where('respondent_account_id', $this->respondent->account_id)->first();
    }

    public function test_counter_statement_draft_autosave_and_submit_work_through_the_rendered_form(): void
    {
        $action = $this->formAction();
        $this->assertSame(route('student.involved_case_action') . '?id=' . $this->caseId, $action);
        $token = \App\Helpers\Security::csrfToken();

        // Autosave (AJAX, posts to form.action).
        $this->post($action, ['csrf_token' => $token, 'case_action' => 'autosave_counter_statement', 'statement_content' => 'Autosaved text.',
            'draft_version' => (int) ($this->statement()->draft_version ?? 0)], ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->assertOk()->assertJson(['success' => true]);
        $this->assertSame('Autosaved text.', $this->statement()->content);

        // Save Draft.
        $this->post($action, ['csrf_token' => $token, 'case_action' => 'save_draft', 'statement_content' => 'My draft.'])
            ->assertRedirect(route('student.involved_case_show') . '?id=' . $this->caseId);
        $this->assertSame(['Draft', 'My draft.'], [$this->statement()->status, $this->statement()->content]);
        $this->assertSame('Draft counter-statement saved.', session('counter_info'));

        // Submit: statement submitted, case status unchanged.
        $this->post($action, ['csrf_token' => $token, 'case_action' => 'submit_counter_statement', 'statement_content' => 'My final statement.'])
            ->assertRedirect(route('student.involved_case_show') . '?id=' . $this->caseId);
        $this->assertSame(['Submitted', 'My final statement.'], [$this->statement()->status, $this->statement()->content], json_encode(session('counter_errors')));
        $this->assertSame('Under Investigation', CaseRecord::findCase($this->caseId)['status']);
        $this->get(route('student.involved_case_show') . '?id=' . $this->caseId)->assertOk();
    }

    public function test_access_rules_are_unchanged(): void
    {
        $this->formAction();
        $token = \App\Helpers\Security::csrfToken();
        // Another respondent cannot post to this case; the GET-only route still rejects POST.
        $this->actingAs($this->outsider)->post(route('student.involved_case_action') . '?id=' . $this->caseId,
            ['csrf_token' => $token, 'case_action' => 'save_draft', 'statement_content' => 'Intruder.'])->assertForbidden();
        $this->assertNotSame('Intruder.', $this->statement()->content);
        $this->actingAs($this->respondent)->post(route('respondent.case_show') . '?id=' . $this->caseId, [])->assertStatus(405);

        // A closed case is read-only.
        DB::table('complaints')->where('complaint_id', $this->caseId)->update(['status' => 'Resolved']);
        $this->actingAs($this->respondent)->post(route('student.involved_case_action') . '?id=' . $this->caseId,
            ['csrf_token' => $token, 'case_action' => 'save_draft', 'statement_content' => 'Late.']);
        $this->assertContains('This case is closed. Counter-statements can no longer be edited.', (array) session('counter_errors'));
    }
}
