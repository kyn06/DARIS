<?php

namespace Tests\Feature;

use App\Helpers\Security;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * The Reformation module shows only the people assigned to reformation (reformation_participants), never
 * everyone on the case: Communication, the respondent chat choice, "Report for" and the Reformation PDF.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=ReformationParticipantDisplayTest
 */
class ReformationParticipantDisplayTest extends TestCase
{
    use DatabaseTransactions;

    private array $a = [];
    private int $caseId;
    private int $respondentA;
    private int $respondentB;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        URL::forceRootUrl('http://localhost');
        foreach (['head' => 'head-of-sdru', 'reformer' => 'reformation-coordinator', 'student' => 'student', 'respondent_a' => 'student', 'respondent_b' => 'student'] as $key => $role) {
            $this->a[$key] = User::findOrFail(DB::table('accounts')->insertGetId([
                'first_name' => 'Rpd', 'last_name' => ucfirst(str_replace('_', '', $key)), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'rpd-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000', 'birthday' => '2004-01-01',
            ]));
        }
        $this->caseId = DB::table('complaints')->insertGetId(['case_number' => 'RPD-' . random_int(10000, 99999), 'complaint_title' => 'Reformation display test',
            'submitted_by_account_id' => $this->a['student']->account_id, 'complainant_name' => 'Carla Complainant', 'complainant_type' => 'Student',
            'case_classification' => 'Minor Offense', 'incident_datetime' => now()->subDays(9), 'incident_location' => 'Library', 'complaint_details' => 'Test',
            'status' => 'Reformation in Progress', 'outcome' => 'Sanction with reformation', 'submitted_at' => now()->subDays(9), 'reformation_decision' => 'required',
            'assigned_reformation_coordinator_account_id' => $this->a['reformer']->account_id, 'reformation_referred_at' => now()->subDays(3), 'reformation_started_at' => now()->subDays(2),
            'respondent_released_at' => now()->subDays(5), 'respondent_released_by_account_id' => $this->a['head']->account_id]);
        $this->respondentA = DB::table('complaint_respondents')->insertGetId(['complaint_id' => $this->caseId, 'full_name' => 'Alexa Gabriel',
            'respondent_type' => 'Student', 'account_id' => $this->a['respondent_a']->account_id, 'released_at' => now()->subDays(5),
            'invitation_email' => $this->a['respondent_a']->email, 'invitation_verified_at' => now()->subDays(5)]);
        $this->respondentB = DB::table('complaint_respondents')->insertGetId(['complaint_id' => $this->caseId, 'full_name' => 'Kwin',
            'respondent_type' => 'Student', 'account_id' => $this->a['respondent_b']->account_id, 'released_at' => now()->subDays(5),
            'invitation_email' => $this->a['respondent_b']->email, 'invitation_verified_at' => now()->subDays(5)]);
    }

    /** Assigns reformation participants: 'complainant', 'a', 'b'. Returns participant ids keyed the same way. */
    private function assign(array $who): array
    {
        $ids = [];
        foreach ($who as $key) {
            $person = match ($key) {
                'complainant' => ['participant_role' => 'complainant', 'respondent_id' => null, 'account_id' => $this->a['student']->account_id, 'full_name' => 'Carla Complainant'],
                'a' => ['participant_role' => 'respondent', 'respondent_id' => $this->respondentA, 'account_id' => $this->a['respondent_a']->account_id, 'full_name' => 'Alexa Gabriel'],
                'b' => ['participant_role' => 'respondent', 'respondent_id' => $this->respondentB, 'account_id' => $this->a['respondent_b']->account_id, 'full_name' => 'Kwin'],
            };
            $ids[$key] = (int) DB::table('reformation_participants')->insertGetId($person + ['complaint_id' => $this->caseId, 'status' => 'In Progress',
                'assigned_by_account_id' => $this->a['head']->account_id, 'assigned_at' => now()->subDays(3)]);
        }

        return $ids;
    }

    /** One recorded session for a participant (the PDF button appears once a session or report exists). */
    private function recordSession(int $participantId): void
    {
        DB::table('reformation_records')->insert(['complaint_id' => $this->caseId, 'participant_id' => $participantId,
            'coordinator_account_id' => $this->a['reformer']->account_id, 'activity' => 'Counseling', 'progress_date' => now()->subDay(),
            'progress_status' => 'Ongoing', 'attendance' => 'Attended', 'remarks' => 'Session 1']);
    }

    private function page(): string
    {
        return $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->getContent();
    }

    /** The HTML from $marker up to $until (or a bounded length). */
    private function slice(string $html, string $marker, string $until): string
    {
        $start = strpos($html, $marker);
        if ($start === false) return '';
        $end = strpos($html, $until, $start + strlen($marker));

        return substr($html, $start, ($end === false ? 4000 : $end - $start));
    }

    private function communication(string $html): string
    {
        return $this->slice($html, 'aria-label="Case communication actions"', 'reformation-action-group');
    }

    private function reportFor(string $html): string
    {
        return $this->slice($html, 'id="reformationReportModalOverlay"', 'Report Title');
    }

    private function pdfModal(string $html): string
    {
        return $this->slice($html, 'id="reformationPdfModalOverlay"', 'id="reformationReportModalOverlay"');
    }

    private function chatLink(string $key): string
    {
        return 'conversation_id=' . (int) $this->a[$key]->account_id;
    }

    private function pdf(string $participant)
    {
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId);

        return $this->actingAs($this->a['reformer'])->get(route('cases.reformation_pdf') . '?id=' . $this->caseId . '&participant=' . $participant . '&csrf_token=' . Security::csrfToken());
    }

    public function test_a_complainant_only(): void
    {
        $ids = $this->assign(['complainant']);
        $this->recordSession($ids['complainant']);
        $html = $this->page();

        $chat = $this->communication($html);
        $this->assertStringContainsString('Chat with Complainant', $chat);
        $this->assertStringNotContainsString('Chat with Respondent', $chat);
        $this->assertStringNotContainsString('id="respondentChatModalOverlay"', $html);

        $report = $this->reportFor($html);
        $this->assertStringContainsString('Carla Complainant', $report);
        $this->assertStringNotContainsString('Alexa Gabriel', $report);
        $this->assertStringNotContainsString('Kwin', $report);
        $this->assertMatchesRegularExpression('/value="' . $ids['complainant'] . '" required checked/', $report, 'The only participant is preselected.');

        // One participant: no picker; the PDF opens that participant's record only.
        $this->assertStringNotContainsString('All Participants', $this->pdfModal($html));
        $this->assertStringContainsString('participant=' . $ids['complainant'] . '&amp;csrf_token=', $html);
        $this->pdf((string) $ids['complainant'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_b_one_respondent_only(): void
    {
        $ids = $this->assign(['a']);
        $this->recordSession($ids['a']);
        $html = $this->page();

        $chat = $this->communication($html);
        $this->assertStringNotContainsString('Chat with Complainant', $chat);
        $this->assertStringContainsString('Chat with Respondent', $chat);
        $this->assertStringContainsString($this->chatLink('respondent_a'), $chat, 'One respondent: direct chat.');
        $this->assertStringNotContainsString($this->chatLink('respondent_b'), $chat);
        $this->assertStringNotContainsString('id="respondentChatModalOverlay"', $html);

        $report = $this->reportFor($html);
        $this->assertStringContainsString('Alexa Gabriel', $report);
        $this->assertStringNotContainsString('Carla Complainant', $report);
        $this->assertStringNotContainsString('Kwin', $report);

        $this->assertStringNotContainsString('All Participants', $this->pdfModal($html));
        $this->assertStringContainsString('participant=' . $ids['a'] . '&amp;csrf_token=', $html);
    }

    public function test_c_two_respondents_only(): void
    {
        $ids = $this->assign(['a', 'b']);
        $html = $this->page();

        $chat = $this->communication($html);
        $this->assertStringNotContainsString('Chat with Complainant', $chat);
        $this->assertStringContainsString('id="openRespondentChatModal"', $chat, 'Two respondents: choose first.');
        $this->assertStringNotContainsString('conversation_id=', $chat, 'No respondent is chosen automatically.');
        $modal = $this->slice($html, 'id="respondentChatModalOverlay"', 'id="reformationReportModalOverlay"');
        $this->assertStringContainsString('Select Respondent', $modal);
        $this->assertStringContainsString('Alexa Gabriel', $modal);
        $this->assertStringContainsString('Kwin', $modal);
        $this->assertStringContainsString($this->chatLink('respondent_a'), $modal);
        $this->assertStringContainsString($this->chatLink('respondent_b'), $modal);
        $this->assertStringNotContainsString('Carla Complainant', $modal);

        $report = $this->reportFor($html);
        $this->assertStringContainsString('Alexa Gabriel', $report);
        $this->assertStringContainsString('Kwin', $report);
        $this->assertStringNotContainsString('Carla Complainant', $report);

        $pdf = $this->pdfModal($html);
        $this->assertStringContainsString('All Participants', $pdf);
        $this->assertStringContainsString('value="' . $ids['a'] . '"', $pdf);
        $this->assertStringContainsString('value="' . $ids['b'] . '"', $pdf);
        $this->assertStringNotContainsString('Carla Complainant', $pdf);
        $this->pdf('all')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->pdf((string) $ids['b'])->assertOk();
    }

    public function test_d_complainant_and_one_respondent(): void
    {
        $ids = $this->assign(['complainant', 'a']);
        $html = $this->page();

        $chat = $this->communication($html);
        $this->assertStringContainsString('Chat with Complainant', $chat);
        $this->assertStringContainsString($this->chatLink('respondent_a'), $chat);
        $this->assertStringNotContainsString($this->chatLink('respondent_b'), $chat);
        $this->assertStringNotContainsString('id="respondentChatModalOverlay"', $html);

        $report = $this->reportFor($html);
        $this->assertStringContainsString('Carla Complainant', $report);
        $this->assertStringContainsString('Alexa Gabriel', $report);
        $this->assertStringNotContainsString('Kwin', $report);

        $pdf = $this->pdfModal($html);
        $this->assertStringContainsString('All Participants', $pdf);
        $this->assertStringContainsString('Carla Complainant', $pdf);
        $this->assertStringContainsString('Alexa Gabriel', $pdf);
        $this->assertStringNotContainsString('Kwin', $pdf);
    }

    public function test_e_complainant_and_multiple_respondents(): void
    {
        $ids = $this->assign(['complainant', 'a', 'b']);
        $html = $this->page();

        $chat = $this->communication($html);
        $this->assertStringContainsString('Chat with Complainant', $chat);
        $this->assertStringContainsString('id="openRespondentChatModal"', $chat);
        $modal = $this->slice($html, 'id="respondentChatModalOverlay"', 'id="reformationReportModalOverlay"');
        $this->assertStringContainsString('Alexa Gabriel', $modal);
        $this->assertStringContainsString('Kwin', $modal);

        $report = $this->reportFor($html);
        foreach (['Carla Complainant', 'Alexa Gabriel', 'Kwin'] as $name) $this->assertStringContainsString($name, $report);
        $pdf = $this->pdfModal($html);
        foreach (['All Participants', 'Carla Complainant', 'Alexa Gabriel', 'Kwin'] as $name) $this->assertStringContainsString($name, $pdf);
    }

    public function test_participants_card_is_hidden_only_where_the_reformation_panel_lists_them(): void
    {
        $this->assign(['complainant', 'a']);

        // Coordinator, active reformation: the right panel lists the participants, so the main-area card is not repeated.
        $html = $this->page();
        $this->assertStringNotContainsString('id="reformation-participants"', $html);
        $this->assertStringContainsString('Final Report &amp; Forward', $html);
        $this->assertStringContainsString('Reformation Overview', $html);

        // The Head's panel has no participant list, so the card stays for them.
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('id="reformation-participants"', false)->assertSee('Alexa Gabriel');

        // After completion the coordinator's panel no longer lists them either: the card is shown again.
        DB::table('complaints')->where('complaint_id', $this->caseId)->update(['status' => 'Reformation Completed', 'reformation_completed_at' => now()]);
        $this->assertStringContainsString('id="reformation-participants"', $this->page());
    }

    public function test_pdf_refuses_people_not_assigned_to_reformation(): void
    {
        $ids = $this->assign(['a', 'b']);
        $this->pdf('999999')->assertNotFound();
    }

    public function test_report_upload_requires_an_assigned_participant(): void
    {
        $ids = $this->assign(['a', 'b']);
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId);
        $this->actingAs($this->a['reformer'])->post(route('cases.show') . '?id=' . $this->caseId, ['csrf_token' => Security::csrfToken(),
            'case_action' => 'reformation_report_upload', 'report_title' => 'Final report']);
        $this->assertSame(['Please select which participant this reformation report belongs to.'], session('case_errors'));
        $this->assertSame(0, DB::table('reformation_reports')->where('complaint_id', $this->caseId)->count());
    }
}
