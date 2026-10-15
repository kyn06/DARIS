<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Each reformation participant has an independent status (reformation_participants.status), shown the same way
 * everywhere: Pending (assigned, no session) -> Ongoing (their own first session) -> Completed (a Completed session).
 * Starting the case reformation never changes anyone's status; a Completed participant gets no new sessions
 * (unless their final report was returned for revision).
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=ReformationParticipantStatusTest
 */
class ReformationParticipantStatusTest extends TestCase
{
    use DatabaseTransactions;

    private array $a = [];
    private int $caseId;
    private array $p = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        URL::forceRootUrl('http://localhost');
        foreach (['head' => 'head-of-sdru', 'reformer' => 'reformation-coordinator', 'student' => 'student', 'respondent_a' => 'student', 'respondent_b' => 'student'] as $key => $role) {
            $this->a[$key] = User::findOrFail(DB::table('accounts')->insertGetId([
                'first_name' => 'Rps', 'last_name' => ucfirst(str_replace('_', '', $key)), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'rps-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000', 'birthday' => '2004-01-01',
            ]));
        }
        // Assigned and For Reformation; the coordinator starts it in each test.
        $this->caseId = DB::table('complaints')->insertGetId(['case_number' => 'RPS-' . random_int(10000, 99999), 'complaint_title' => 'Participant status test',
            'submitted_by_account_id' => $this->a['student']->account_id, 'complainant_name' => 'Kassandra Fernandez', 'complainant_type' => 'Student',
            'case_classification' => 'Minor Offense', 'incident_datetime' => now()->subDays(9), 'incident_location' => 'Library', 'complaint_details' => 'Test',
            'status' => 'For Reformation', 'outcome' => 'Sanction with reformation', 'submitted_at' => now()->subDays(9), 'reformation_decision' => 'required',
            'assigned_reformation_coordinator_account_id' => $this->a['reformer']->account_id, 'reformation_referred_at' => now()->subDays(3),
            'respondent_released_at' => now()->subDays(5), 'respondent_released_by_account_id' => $this->a['head']->account_id]);
        $people = ['kassandra' => ['complainant', null, 'student', 'Kassandra Fernandez'], 'alexa' => ['respondent', 'Alexa Gabriel', 'respondent_a', 'Alexa Gabriel'],
            'kwin' => ['respondent', 'Kwin', 'respondent_b', 'Kwin']];
        foreach ($people as $key => [$role, $respondentName, $accountKey, $name]) {
            $respondentId = $respondentName ? DB::table('complaint_respondents')->insertGetId(['complaint_id' => $this->caseId, 'full_name' => $respondentName,
                'respondent_type' => 'Student', 'account_id' => $this->a[$accountKey]->account_id, 'released_at' => now()->subDays(5),
                'invitation_email' => $this->a[$accountKey]->email, 'invitation_verified_at' => now()->subDays(5)]) : null;
            $this->p[$key] = (int) DB::table('reformation_participants')->insertGetId(['complaint_id' => $this->caseId, 'participant_role' => $role, 'respondent_id' => $respondentId,
                'account_id' => $this->a[$accountKey]->account_id, 'full_name' => $name, 'status' => 'Assigned',
                'assigned_by_account_id' => $this->a['head']->account_id, 'assigned_at' => now()->subDays(3)]);
        }
    }

    private function act(array $post)
    {
        return $this->actingAs($this->a['reformer'])->post(route('cases.show') . '?id=' . $this->caseId, $post);
    }

    private function start(): void
    {
        $this->act(['case_action' => 'reformation_start']);
        $this->assertSame('Reformation in Progress', DB::table('complaints')->where('complaint_id', $this->caseId)->value('status'), json_encode(session('case_errors')));
    }

    private function recordSession(string $who, string $progress = 'Ongoing')
    {
        return $this->act(['case_action' => 'reformation_activity', 'participant_id' => $this->p[$who], 'activity_name' => 'Counseling Session',
            'progress_date' => date('Y-m-d'), 'attendance' => 'Attended', 'progress_status' => $progress, 'remarks' => ucfirst($who) . ' ' . $progress . ' session.']);
    }

    /** Stored statuses keyed kassandra / alexa / kwin. */
    private function statuses(): array
    {
        $byId = DB::table('reformation_participants')->where('complaint_id', $this->caseId)->pluck('status', 'participant_id')->all();

        return array_map(fn ($id) => $byId[$id], $this->p);
    }

    private function page(): string
    {
        return $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->getContent();
    }

    /** The Final Report & Forward block of one participant. */
    private function forwardBlock(string $html, string $who): string
    {
        $start = strpos($html, 'data-participant-forward="' . $this->p[$who] . '"');
        $this->assertNotFalse($start, 'Final Report & Forward lists ' . $who);
        $end = strpos($html, 'data-participant-forward=', $start + 10);

        return substr($html, $start, ($end ?: $start + 3000) - $start);
    }

    /** The Add Reformation Session option of one participant. */
    private function sessionOption(string $html, string $who): string
    {
        $this->assertSame(1, preg_match('/<option value="' . $this->p[$who] . '"[^>]*>[^<]*<\/option>/', $html, $match), 'Add Session lists ' . $who);

        return $match[0];
    }

    public function test_assigned_participants_are_pending_and_starting_the_case_changes_nobody(): void
    {
        $this->start();
        $this->assertSame(['kassandra' => 'Assigned', 'alexa' => 'Assigned', 'kwin' => 'Assigned'], $this->statuses(), 'Case start is not a participant start.');

        $html = $this->page();
        $block = $this->forwardBlock($html, 'kassandra');
        $this->assertStringContainsString('participant-status is-pending">Pending', $block);
        $this->assertStringContainsString('0 sessions', $block);
        $this->assertStringContainsString('Reformation has not started yet. Add the participant\'s first session to begin.', $block);
        $this->assertStringNotContainsString('Ongoing', $block);
        $this->assertMatchesRegularExpression('/value="participant_report_submit"\s+disabled/', $block, 'Forward to Head stays disabled while Pending.');
        $this->assertStringContainsString('Kassandra Fernandez (Complainant) — Pending</option>', $this->sessionOption($html, 'kassandra'));
    }

    public function test_first_session_makes_only_that_participant_ongoing(): void
    {
        $this->start();
        $this->recordSession('alexa');
        $this->assertSame(['kassandra' => 'Assigned', 'alexa' => 'In Progress', 'kwin' => 'Assigned'], $this->statuses(), json_encode(session('case_errors')));

        $html = $this->page();
        $this->assertStringContainsString('participant-status is-ongoing">Ongoing', $this->forwardBlock($html, 'alexa'));
        $this->assertStringContainsString('the participant completes their reformation (currently Ongoing)', $this->forwardBlock($html, 'alexa'));
        $this->assertStringContainsString('participant-status is-pending">Pending', $this->forwardBlock($html, 'kassandra'));
        $this->assertStringContainsString('— Ongoing</option>', $this->sessionOption($html, 'alexa'));
        $this->assertStringContainsString('— Pending</option>', $this->sessionOption($html, 'kwin'));
    }

    public function test_mixed_pending_ongoing_completed_and_completed_participants_get_no_new_session(): void
    {
        $this->start();
        $this->recordSession('alexa');
        $this->recordSession('kwin');
        $this->recordSession('kwin', 'Completed');
        $this->assertSame(['kassandra' => 'Assigned', 'alexa' => 'In Progress', 'kwin' => 'Completed'], $this->statuses(), 'Completing Kwin changes no one else.');

        $html = $this->page();
        // The same status in Final Report & Forward, Add Session, Report for and the PDF picker.
        $this->assertStringContainsString('participant-status is-completed">Completed', $this->forwardBlock($html, 'kwin'));
        $this->assertStringContainsString('participant-status is-ongoing">Ongoing', $this->forwardBlock($html, 'alexa'));
        $this->assertStringContainsString('participant-status is-pending">Pending', $this->forwardBlock($html, 'kassandra'));
        $kwinOption = $this->sessionOption($html, 'kwin');
        $this->assertStringContainsString(' disabled', $kwinOption, 'Completed participant is listed but unavailable.');
        $this->assertStringContainsString('Kwin (Respondent) — Completed (no new sessions)', $kwinOption);
        $this->assertStringNotContainsString(' disabled', $this->sessionOption($html, 'alexa'));
        $this->assertStringNotContainsString('In Progress', $kwinOption . $this->sessionOption($html, 'alexa'));
        $this->assertMatchesRegularExpression('/value="' . $this->p['kwin'] . '" required>\s*<span class="pdf-participant-name"><strong>Kwin<\/strong>.*?is-completed">Completed/s', $html);
        $this->assertMatchesRegularExpression('/name="participant" value="' . $this->p['alexa'] . '">\s*<span class="pdf-participant-name"><strong>Alexa Gabriel<\/strong>.*?is-ongoing">Ongoing/s', $html);
        $this->assertStringNotContainsString('All assigned participants have completed their reformation.', $html);

        // The backend refuses a new session for the Completed participant; nothing is recorded or changed.
        $before = DB::table('reformation_records')->where('complaint_id', $this->caseId)->count();
        $this->recordSession('kwin');
        $this->assertSame(['Kwin has already completed their reformation; a new session cannot be added.'], session('case_errors'));
        $this->assertSame($before, DB::table('reformation_records')->where('complaint_id', $this->caseId)->count());
        $this->assertSame('Completed', $this->statuses()['kwin']);
    }

    public function test_when_everyone_is_completed_add_session_is_disabled(): void
    {
        $this->start();
        foreach (['kassandra', 'alexa', 'kwin'] as $who) $this->recordSession($who, 'Completed');
        $this->assertSame(['kassandra' => 'Completed', 'alexa' => 'Completed', 'kwin' => 'Completed'], $this->statuses());

        $html = $this->page();
        $this->assertStringContainsString('All assigned participants have completed their reformation.', $html);
        $this->assertMatchesRegularExpression('/<select id="reformationParticipant" name="participant_id" required[^>]* disabled>/', $html);
        $this->assertMatchesRegularExpression('/value="reformation_activity"[^>]*disabled title="All assigned participants have completed their reformation\."/', $html);
    }

    public function test_a_returned_final_report_allows_sessions_again_for_that_participant_only(): void
    {
        $this->start();
        $this->recordSession('kwin', 'Completed');
        $this->recordSession('alexa', 'Completed');
        DB::table('case_approvals')->insert(['complaint_id' => $this->caseId, 'requested_by_account_id' => $this->a['reformer']->account_id,
            'action_type' => 'participant_report_submit', 'action_label' => 'Participant report', 'payload' => '{}', 'status' => 'Rejected',
            'reviewed_by_account_id' => $this->a['head']->account_id, 'review_remarks' => 'Add one more session.', 'reviewed_at' => now(), 'participant_id' => $this->p['kwin']]);

        $html = $this->page();
        $this->assertStringNotContainsString(' disabled', $this->sessionOption($html, 'kwin'), 'Returned for revision: sessions may continue.');
        $this->assertStringContainsString(' disabled', $this->sessionOption($html, 'alexa'));

        $this->recordSession('kwin');
        $this->assertSame('In Progress', $this->statuses()['kwin'], json_encode(session('case_errors')));
        $this->assertSame('Completed', $this->statuses()['alexa']);
    }

    public function test_the_participant_sees_their_own_status_label(): void
    {
        $this->start();
        $this->recordSession('alexa');
        $this->actingAs($this->a['respondent_a'])->get(route('student.involved_case_show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('Your Reformation')->assertSee('Ongoing')->assertDontSee('In Progress</div>', false);
    }

    public function test_an_older_participant_already_in_progress_without_sessions_still_works(): void
    {
        // Data saved before this change (case start marked everyone In Progress) keeps working and is shown as stored.
        $this->start();
        DB::table('reformation_participants')->where('participant_id', $this->p['kassandra'])->update(['status' => 'In Progress']);
        $html = $this->page();
        $this->assertStringContainsString('— Ongoing</option>', $this->sessionOption($html, 'kassandra'));
        $this->recordSession('kassandra', 'Completed');
        $this->assertSame('Completed', $this->statuses()['kassandra'], json_encode(session('case_errors')));
    }
}
