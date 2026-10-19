<?php

namespace Tests\Feature;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

/**
 * Reformation assignment: the Head chooses who needs reformation (None /
 * Complainant / Respondent(s) / Both) from the people on the case; the case
 * becomes For Reformation; only the assigned reformation coordinator starts it;
 * sessions and outcomes are per participant; only participants are notified
 * and each sees only their own reformation.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=ReformationAssignmentTest
 */
class ReformationAssignmentTest extends TestCase
{
    use DatabaseTransactions, EvidenceFixtures;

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
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        $college = Colleges::all()[0];
        foreach (['head' => 'head-of-sdru', 'staff' => 'sdru-staff', 'reformer' => 'reformation-coordinator', 'other_reformer' => 'reformation-coordinator',
                     'student' => 'student', 'respondent_a' => 'student', 'respondent_b' => 'student'] as $key => $role) {
            $this->a[$key] = User::findOrFail(DB::table('accounts')->insertGetId([
                'first_name' => 'Reform', 'last_name' => ucfirst(str_replace('_', '', $key)), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'ra-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000',
                'student_number' => $role === 'student' ? '26-' . random_int(10000, 99999) : null, 'birthday' => '2004-01-01',
                'college' => $role === 'student' ? $college : null, 'course' => $role === 'student' ? Courses::forCollege($college)[0] : null, 'section' => $role === 'student' ? '4-2' : null,
            ]));
        }
        $this->caseId = DB::table('complaints')->insertGetId(['case_number' => 'RA-' . random_int(10000, 99999), 'complaint_title' => 'Reformation test',
            'submitted_by_account_id' => $this->a['student']->account_id, 'complainant_name' => 'Carla Complainant', 'complainant_type' => 'Student',
            'case_classification' => 'Minor Offense', 'incident_datetime' => now()->subDays(9), 'incident_location' => 'Library', 'complaint_details' => 'Test',
            'status' => 'Resolved', 'outcome' => 'Sanction with reformation', 'submitted_at' => now()->subDays(9),
            'respondent_released_at' => now()->subDays(5), 'respondent_released_by_account_id' => $this->a['head']->account_id]);
        $this->respondentA = DB::table('complaint_respondents')->insertGetId(['complaint_id' => $this->caseId, 'full_name' => 'Rudy Respondent',
            'respondent_type' => 'Student', 'account_id' => $this->a['respondent_a']->account_id, 'released_at' => now()->subDays(5),
            'invitation_email' => $this->a['respondent_a']->email, 'invitation_verified_at' => now()->subDays(5)]);
        $this->respondentB = DB::table('complaint_respondents')->insertGetId(['complaint_id' => $this->caseId, 'full_name' => 'Bea Bystander',
            'respondent_type' => 'Student', 'account_id' => $this->a['respondent_b']->account_id, 'released_at' => now()->subDays(5),
            'invitation_email' => $this->a['respondent_b']->email, 'invitation_verified_at' => now()->subDays(5)]);
    }

    protected function tearDown(): void
    {
        // Report files uploaded by a test are removed from storage (rows roll back with the transaction).
        if (isset($this->caseId)) {
            foreach (DB::table('reformation_reports')->where('complaint_id', $this->caseId)->pluck('file_path') as $path) {
                \App\Services\FileUploadService::deleteStoredFile((string) $path);
            }
        }
        $this->removeFixtureFiles();
        parent::tearDown();
    }

    private function uploadReport(array $extra = [])
    {
        return $this->act($this->a['reformer'], ['case_action' => 'reformation_report_upload', 'report_title' => 'Final report',
            'reformation_report_file' => $this->fixtureUpload('pdf', 'final-report.pdf')] + $extra);
    }

    /** The reformation coordinator's action panel only (the page's #case-actions section). */
    private function actionPanel(string $html): string
    {
        $start = strpos($html, 'id="case-actions"');
        $this->assertNotFalse($start);

        return substr($html, $start, strpos($html, '</section>', $start) - $start);
    }

    private function act(User $user, array $post)
    {
        return $this->actingAs($user)->post(route('cases.show') . '?id=' . $this->caseId, $post);
    }

    private function assign(array $post)
    {
        return $this->act($this->a['head'], ['case_action' => 'assign_reformation', 'reformation_coordinator_account_id' => $this->a['reformer']->account_id, 'remarks' => 'Per resolution.'] + $post);
    }

    private function caseStatus(): string
    {
        return (string) CaseRecord::findCase($this->caseId)['status'];
    }

    private function notices(string $key): int
    {
        return DB::table('notifications')->where('account_id', $this->a[$key]->account_id)->where('type', 'reformation_participant_assigned')->count();
    }

    public function test_none_records_the_decision_and_the_case_can_be_archived(): void
    {
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('Who needs reformation, based on the approved resolution?')->assertSee('Rudy Respondent')->assertSee('Bea Bystander')->assertSee('Carla Complainant');
        $this->assign(['reformation_needed' => 'none', 'reformation_coordinator_account_id' => '']);
        $case = CaseRecord::findCase($this->caseId);
        $this->assertSame(['Resolved', 'none', null], [$case['status'], $case['reformation_decision'], $case['assigned_reformation_coordinator_account_id']]);
        $this->assertSame(0, DB::table('reformation_participants')->where('complaint_id', $this->caseId)->count());
        $this->assertDatabaseHas('case_history', ['complaint_id' => $this->caseId, 'action' => 'No Reformation Required']);
        $this->get(route('cases.show') . '?id=' . $this->caseId)->assertSee('no reformation is required');

        $this->act($this->a['head'], ['case_action' => 'archive', 'remarks' => 'No reformation required; closing.']);
        $this->assertSame('Archived', $this->caseStatus(), json_encode(session('case_errors')));
    }

    public function test_pending_case_level_approval_locks_coordinator_case_edits(): void
    {
        $this->assign([
            'reformation_needed' => 'respondent',
            'reformation_respondents' => [$this->respondentA],
        ]);
        DB::table('case_approvals')->insert([
            'complaint_id' => $this->caseId,
            'requested_by_account_id' => $this->a['head']->account_id,
            'action_type' => 'resolve',
            'action_label' => 'Resolve Case',
            'status' => 'Pending',
            'payload' => json_encode(['case_action' => 'resolve']),
        ]);

        $this->actingAs($this->a['reformer'])->get(route('cases.index'))->assertOk()
            ->assertSee('Pending Head Approval')->assertSee('Editing is temporarily disabled.');
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);

        $this->assertSame('For Reformation', $this->caseStatus());
        $this->assertContains('Pending Head Approval — editing is temporarily disabled.', (array) session('case_errors'));
    }

    public function test_reformation_workspace_can_be_embedded_without_exposing_it_to_other_roles(): void
    {
        $this->assign([
            'reformation_needed' => 'respondent',
            'reformation_respondents' => [$this->respondentA],
        ]);

        $caseRow = collect($this->actingAs($this->a['reformer'])->getJson(route('cases.index') . '?ajax=1')->assertOk()->json('cases'))
            ->firstWhere('complaint_id', $this->caseId);
        $this->assertTrue($caseRow['reformation_action_menu']);
        $this->assertStringContainsString('data-reformation-action-menu', $caseRow['actions_html']);
        $this->assertStringContainsString('data-case-action-source', $caseRow['actions_html']);
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId . '&embed_reformation=1')->assertOk()
            ->assertSee('reformation-workspace-embed', false)
            ->assertSee('Reformation Actions');
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $this->caseId . '&embed_reformation=1')->assertOk()
            ->assertDontSee('reformation-workspace-embed', false);

        $this->actingAs($this->a['reformer'])
            ->post(route('cases.show') . '?id=' . $this->caseId . '&embed_reformation=1', ['case_action' => 'reformation_start'])
            ->assertRedirect(route('cases.show') . '?id=' . $this->caseId . '&embed_reformation=1');
    }

    public function test_choice_is_validated_against_the_people_on_the_case(): void
    {
        $this->assign(['reformation_needed' => 'respondent']);
        $this->assertContains('Select at least one respondent who needs reformation.', (array) session('case_errors'));
        $otherCase = DB::table('complaint_respondents')->where('complaint_id', '<>', $this->caseId)->value('respondent_id');
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$otherCase]]);
        $this->assertContains('Select respondents who are identified on this case.', (array) session('case_errors'));
        $this->assign(['reformation_needed' => 'everyone']);
        $this->assertContains('Please choose who needs reformation.', (array) session('case_errors'));
        $this->act($this->a['staff'], ['case_action' => 'assign_reformation', 'reformation_needed' => 'both', 'reformation_respondents' => [$this->respondentA],
            'reformation_coordinator_account_id' => $this->a['reformer']->account_id]);
        $this->assertSame('Resolved', $this->caseStatus(), 'Only the SDRU head assigns reformation.');
        $this->assertSame(0, DB::table('reformation_participants')->where('complaint_id', $this->caseId)->count());
    }

    public function test_selected_respondent_only_becomes_for_reformation_and_only_the_coordinator_starts_it(): void
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA]]);
        $this->assertSame('For Reformation', $this->caseStatus(), json_encode(session('case_errors')));
        $this->assertNull(CaseRecord::findCase($this->caseId)['reformation_started_at'], 'Assignment does not start reformation.');
        $ajaxCases = $this->actingAs($this->a['reformer'])->getJson(route('cases.index') . '?ajax=1')->assertOk()->json();
        $caseRow = collect($ajaxCases['cases'])->firstWhere('complaint_id', $this->caseId);
        $this->assertSame([], array_column($caseRow['list_actions'], 'label'));
        $this->assertTrue($caseRow['reformation_action_menu']);
        $this->assertStringContainsString('data-reformation-action-menu', $caseRow['actions_html']);
        $assignedRow = collect($ajaxCases['assignedCases'])->firstWhere('complaint_id', $this->caseId);
        $this->assertSame([], array_column($assignedRow['list_actions'], 'label'));
        $this->assertTrue($assignedRow['reformation_action_menu']);
        $otherReformerCases = $this->actingAs($this->a['other_reformer'])->getJson(route('cases.index') . '?ajax=1')->assertOk()->json('cases');
        $otherReformerRow = collect($otherReformerCases)->firstWhere('complaint_id', $this->caseId);
        $this->assertSame([], $otherReformerRow['list_actions']);
        $this->assertFalse($otherReformerRow['reformation_action_menu']);
        $participants = DB::table('reformation_participants')->where('complaint_id', $this->caseId)->get();
        $this->assertCount(1, $participants, 'Not every respondent is assumed to need reformation.');
        $this->assertSame(['respondent', $this->respondentA, 'Rudy Respondent', (int) $this->a['head']->account_id, 'Assigned'],
            [$participants[0]->participant_role, (int) $participants[0]->respondent_id, $participants[0]->full_name, (int) $participants[0]->assigned_by_account_id, $participants[0]->status]);
        $this->assertNotNull($participants[0]->assigned_at);
        $this->assertSame([1, 0, 0], [$this->notices('respondent_a'), $this->notices('respondent_b'), $this->notices('student')], 'Only selected participants are notified.');

        // The Head and an unassigned reformation coordinator cannot start it.
        $this->act($this->a['head'], ['case_action' => 'reformation_start']);
        $this->assertSame('For Reformation', $this->caseStatus());
        $this->act($this->a['other_reformer'], ['case_action' => 'reformation_start']);
        $this->assertSame('For Reformation', $this->caseStatus());
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->assertSee('Start Reformation')->assertSee('Reformation Participants');
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $this->assertSame('Reformation in Progress', $this->caseStatus(), json_encode(session('case_errors')));
        $inProgressCases = $this->actingAs($this->a['reformer'])->getJson(route('cases.index') . '?ajax=1')->assertOk()->json('cases');
        $inProgressRow = collect($inProgressCases)->firstWhere('complaint_id', $this->caseId);
        // The workspace actions load into the menu; no separate link back to the same case page.
        $this->assertSame([], array_column($inProgressRow['list_actions'], 'label'));
        $this->assertTrue($inProgressRow['reformation_action_menu']);
        // Starting the case does not start anyone's own reformation: the participant stays Pending until their first session.
        $this->assertSame('Assigned', DB::table('reformation_participants')->where('complaint_id', $this->caseId)->value('status'));

        // Sessions are recorded per participant; Completed sets the participant's outcome.
        $session = ['case_action' => 'reformation_activity', 'activity_name' => 'Counseling Session', 'progress_date' => date('Y-m-d'), 'attendance' => 'Attended', 'progress_status' => 'Ongoing', 'remarks' => 'First session.'];
        $this->act($this->a['reformer'], $session);
        $this->assertContains('Please select the participant this session or activity is for.', (array) session('case_errors'));
        $participantId = (int) $participants[0]->participant_id;
        $this->act($this->a['reformer'], ['participant_id' => $participantId, 'next_session_date' => date('Y-m-d', strtotime('+7 days'))] + $session);
        $this->assertSame($participantId, (int) DB::table('reformation_records')->where('complaint_id', $this->caseId)->value('participant_id'));
        $this->act($this->a['reformer'], ['participant_id' => $participantId, 'progress_status' => 'Completed', 'remarks' => 'Completed all sessions.'] + $session);
        $done = DB::table('reformation_participants')->where('participant_id', $participantId)->first();
        $this->assertSame(['Completed', 'Completed all sessions.'], [$done->status, $done->outcome]);
    }

    public function test_both_lets_each_participant_see_only_their_own_reformation(): void
    {
        $this->assign(['reformation_needed' => 'both', 'reformation_respondents' => [$this->respondentA]]);
        $this->assertSame('For Reformation', $this->caseStatus());
        $roles = DB::table('reformation_participants')->where('complaint_id', $this->caseId)->orderBy('participant_role')->pluck('participant_role')->all();
        $this->assertSame(['complainant', 'respondent'], $roles);
        $this->assertSame([1, 1, 0], [$this->notices('student'), $this->notices('respondent_a'), $this->notices('respondent_b')]);

        $this->actingAs($this->a['student'])->get(route('complaints.case_details') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('Your Reformation')->assertDontSee('Rudy Respondent');
        $this->actingAs($this->a['respondent_a'])->get(route('student.involved_case_show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('Your Reformation')->assertDontSee('Carla Complainant (complainant)');
        $this->actingAs($this->a['respondent_b'])->get(route('student.involved_case_show') . '?id=' . $this->caseId)->assertOk()
            ->assertDontSee('Your Reformation');
    }

    public function test_single_participant_forwarding_awaits_head_approval_which_revalidates_and_completes_or_returns(): void
    {
        // One participant: the existing case-level forward and Head approval are unchanged.
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $respondent = (int) DB::table('reformation_participants')->where('complaint_id', $this->caseId)->value('participant_id');
        $session = ['case_action' => 'reformation_activity', 'activity_name' => 'Counseling Session', 'progress_date' => date('Y-m-d'), 'attendance' => 'Attended', 'remarks' => 'Session held.'];

        // The respondent attends but is still ongoing.
        $this->act($this->a['reformer'], ['participant_id' => $respondent, 'progress_status' => 'Ongoing', 'attendance' => 'Absent'] + $session);
        $this->assertSame('In Progress', DB::table('reformation_participants')->where('participant_id', $respondent)->value('status'));
        $this->assertSame('Absent', DB::table('reformation_records')->where('participant_id', $respondent)->value('attendance'));

        // Report on file, but the respondent is unfinished: Forward to Head is refused and nobody is auto-completed.
        DB::table('reformation_reports')->insert(['complaint_id' => $this->caseId, 'coordinator_account_id' => $this->a['reformer']->account_id, 'report_title' => 'Final report',
            'original_filename' => 'report.pdf', 'stored_filename' => 'report-test.pdf', 'file_path' => 'storage/evidence/report-test-missing.pdf', 'mime_type' => 'application/pdf', 'file_size' => 10]);
        $page = $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk();
        // Head Review lists each participant's status and names what is still pending; Forward is not shown
        // until every participant has completed their sessions.
        $page->assertSeeInOrder(['Respondent &ndash; Rudy Respondent', 'Ongoing', 'Final Reformation Report', 'Uploaded'], false)
            ->assertSee('Forward to Head opens once every requirement is met. Pending: Rudy Respondent (Respondent) has not completed reformation (currently Ongoing).')
            ->assertDontSee('value="reformation_closure"', false)
            ->assertDontSee('value="reformation_report_submit"', false);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_report_submit']);
        $this->assertStringContainsString('Not yet completed: Rudy Respondent (respondent, Ongoing)', implode(' ', (array) session('case_errors')));
        $this->assertSame(0, DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('action_type', 'reformation_report_submit')->count());
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $this->assertSame('In Progress', DB::table('reformation_participants')->where('participant_id', $respondent)->value('status'));
        // The Head cannot close it directly either.
        $this->act($this->a['head'], ['case_action' => 'reformation_closure']);
        $this->assertSame('Reformation in Progress', $this->caseStatus());

        // Respondent completes -> report forwarded -> Awaiting Reformation Approval.
        $this->act($this->a['reformer'], ['participant_id' => $respondent, 'progress_status' => 'Completed', 'remarks' => 'Completed community service.'] + $session);
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertDontSee('data-participants-pending', false)->assertSee('data-swal-confirm="Forward the Reformation Report to the SDRU Head?', false);
        $reportApproval = $this->forwardReport();
        // Once forwarded, the button is replaced by the awaiting state.
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('<i class="bi bi-hourglass-split" aria-hidden="true"></i> Awaiting Reformation Approval', false)->assertDontSee('value="reformation_report_submit"', false);
        $this->assertDatabaseHas('case_history', ['complaint_id' => $this->caseId, 'action' => 'Reformation Report Submitted',
            'previous_status' => 'Reformation in Progress', 'new_status' => CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL]);
        $this->assertGreaterThan(0, DB::table('notifications')->where('account_id', $this->a['head']->account_id)->where('type', 'case_action_approval_needed')->count());
        $this->actingAs($this->a['student'])->get(route('complaints.case_details') . '?id=' . $this->caseId)->assertOk()->assertSee(CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL);
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $this->caseId . '&approval_id=' . $reportApproval)->assertOk()
            ->assertSee('Approve Report')->assertSee('Return for Revision');
        // Locked while awaiting: no new sessions.
        $this->act($this->a['reformer'], ['participant_id' => $respondent, 'progress_status' => 'Ongoing'] + $session);
        $this->assertSame(2, DB::table('reformation_records')->where('participant_id', $respondent)->count());

        // The Head's approval revalidates: a participant unfinished again -> refused, request retired, case back in progress.
        DB::table('reformation_participants')->where('participant_id', $respondent)->update(['status' => 'In Progress']);
        $this->act($this->a['head'], ['case_action' => 'approval_decision', 'approval_id' => $reportApproval, 'approval_decision' => 'approve', 'review_remarks' => 'Approve.']);
        $this->assertSame('Reformation in Progress', $this->caseStatus(), 'A stale report review does not leave the case awaiting approval.');
        $this->assertSame('Superseded', DB::table('case_approvals')->where('approval_id', $reportApproval)->value('status'));
        $this->assertNull(CaseRecord::findCase($this->caseId)['reformation_completed_at']);
        DB::table('reformation_participants')->where('participant_id', $respondent)->update(['status' => 'Completed']);

        // Return for Revision: remarks required; the case stays active and can be forwarded again.
        $reportApproval = $this->forwardReport();
        $this->act($this->a['head'], ['case_action' => 'approval_decision', 'approval_id' => $reportApproval, 'approval_decision' => 'reject', 'review_remarks' => '']);
        $this->assertSame(CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL, $this->caseStatus());
        $this->act($this->a['head'], ['case_action' => 'approval_decision', 'approval_id' => $reportApproval, 'approval_decision' => 'reject', 'review_remarks' => 'Attach the attendance sheet.']);
        $this->assertSame('Reformation in Progress', $this->caseStatus(), json_encode(session('case_errors')));
        $this->assertSame('Rejected', DB::table('case_approvals')->where('approval_id', $reportApproval)->value('status'));
        $this->assertDatabaseHas('case_history', ['complaint_id' => $this->caseId, 'action' => 'Reformation Report Returned',
            'previous_status' => CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL, 'new_status' => 'Reformation in Progress']);
        $this->assertNotContains(CaseRecord::findCase($this->caseId)['case_number'], CaseRecord::autoArchiveCompletedReformations(now()->addDays(30)), 'No archive countdown before approval.');
        $this->assertSame('Reformation in Progress', $this->caseStatus());

        // Forwarded again -> Head approves -> Reformation Completed, with approver, date and history; no closure request.
        $reportApproval = $this->forwardReport();
        $this->act($this->a['head'], ['case_action' => 'approval_decision', 'approval_id' => $reportApproval, 'approval_decision' => 'approve', 'review_remarks' => 'Well documented.']);
        $this->assertSame('Reformation Completed', $this->caseStatus(), json_encode(session('case_errors')));
        $case = CaseRecord::findCase($this->caseId);
        $this->assertNotNull($case['reformation_completed_at']);
        $approval = DB::table('case_approvals')->where('approval_id', $reportApproval)->first();
        $this->assertSame(['Approved', (int) $this->a['head']->account_id], [$approval->status, (int) $approval->reviewed_by_account_id]);
        $this->assertNotNull($approval->reviewed_at);
        $completed = DB::table('case_history')->where('complaint_id', $this->caseId)->where('action', 'Reformation Completed')->first();
        $this->assertSame([CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL, (int) $this->a['head']->account_id], [$completed->previous_status, (int) $completed->created_by_account_id]);
        $this->assertStringContainsString('Well documented.', (string) $completed->remarks);
        $this->assertSame(1, DB::table('notifications')->where('account_id', $this->a['reformer']->account_id)->where('type', 'reformation_report_approved')->count());
        $this->assertSame(0, DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('action_type', 'reformation_closure')->count(), 'No separate closure request.');
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertDontSee('value="reformation_closure"', false)->assertDontSee('value="reformation_report_submit"', false);
        $this->assertSame(['Completed community service.'], DB::table('reformation_participants')->where('complaint_id', $this->caseId)->pluck('outcome')->all());
    }

    /** Forward one participant's final report; returns the new pending approval id. */
    private function forwardParticipant(int $participantId): int
    {
        $this->act($this->a['reformer'], ['case_action' => 'participant_report_submit', 'participant_id' => $participantId]);
        $approvalId = (int) DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('action_type', 'participant_report_submit')
            ->where('participant_id', $participantId)->where('status', 'Pending')->value('approval_id');
        $this->assertGreaterThan(0, $approvalId, json_encode(session('case_errors')));

        return $approvalId;
    }

    private function decide(int $approvalId, string $decision, string $remarks = ''): void
    {
        $this->act($this->a['head'], ['case_action' => 'approval_decision', 'approval_id' => $approvalId, 'approval_decision' => $decision, 'review_remarks' => $remarks]);
    }

    private function approvalStatus(int $approvalId): string
    {
        return (string) DB::table('case_approvals')->where('approval_id', $approvalId)->value('status');
    }

    public function test_each_participant_report_is_forwarded_and_approved_independently(): void
    {
        $this->assign(['reformation_needed' => 'both', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        [$complainant, $respondent] = DB::table('reformation_participants')->where('complaint_id', $this->caseId)->orderBy('participant_role')->pluck('participant_id')->map(fn ($id) => (int) $id)->all();
        $session = ['case_action' => 'reformation_activity', 'activity_name' => 'Counseling Session', 'progress_date' => date('Y-m-d'), 'attendance' => 'Attended'];
        $this->act($this->a['reformer'], ['participant_id' => $complainant, 'progress_status' => 'Completed', 'remarks' => 'Complainant private notes.'] + $session);
        $this->act($this->a['reformer'], ['participant_id' => $respondent, 'progress_status' => 'Ongoing', 'remarks' => 'Respondent private notes.'] + $session);
        $this->uploadReport(['participant_id' => $complainant]);

        // Separate Final Report & Forward per participant: the completed complainant is not blocked by the respondent.
        $html = $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->getContent();
        $this->assertStringContainsString('Final Report &amp; Forward', $html);
        $this->assertStringContainsString('data-swal-confirm="Forward the final report of Carla Complainant to the SDRU Head?', $html);
        // The unfinished respondent's block names what is pending and has no Forward button yet.
        $this->assertMatchesRegularExpression('/data-participant-forward="' . $respondent . '".*?Forward opens once: the participant completes their reformation \(currently Ongoing\); final report not uploaded\./s', $html);
        preg_match('/data-participant-forward="' . $respondent . '"(.*?)(data-participant-forward=|<\/section>)/s', $html, $respondentBlock);
        $this->assertStringNotContainsString('data-reformation-forward', $respondentBlock[1] ?? '');
        // The case-level forward is not used for two participants.
        $this->act($this->a['reformer'], ['case_action' => 'reformation_report_submit']);
        $this->assertStringContainsString('forwarded to the SDRU Head separately', implode(' ', (array) session('case_errors')));
        // The respondent cannot be forwarded yet.
        $this->act($this->a['reformer'], ['case_action' => 'participant_report_submit', 'participant_id' => $respondent]);
        $this->assertStringContainsString('must complete their reformation before their final report is forwarded', implode(' ', (array) session('case_errors')));

        // Forward the complainant: a participant-specific request; the case stays in progress; no duplicates.
        $complainantRequest = $this->forwardParticipant($complainant);
        $this->assertSame('Review Reformation Report: Carla Complainant (Complainant)', DB::table('case_approvals')->where('approval_id', $complainantRequest)->value('action_label'));
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $this->assertDatabaseHas('case_history', ['complaint_id' => $this->caseId, 'action' => 'Participant Reformation Report Forwarded']);
        $this->act($this->a['reformer'], ['case_action' => 'participant_report_submit', 'participant_id' => $complainant]);
        $this->assertSame(1, DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('participant_id', $complainant)->count(), 'No duplicate request.');
        // While awaiting review, the complainant's record is locked; the respondent continues.
        $this->act($this->a['reformer'], ['participant_id' => $complainant, 'progress_status' => 'Ongoing', 'remarks' => 'Late edit.'] + $session);
        $this->assertSame(1, DB::table('reformation_records')->where('participant_id', $complainant)->count());

        // The respondent finishes and is forwarded too: both requests are pending side by side.
        $this->act($this->a['reformer'], ['participant_id' => $respondent, 'progress_status' => 'Completed', 'remarks' => 'Respondent done.'] + $session);
        $this->uploadReport(['participant_id' => $respondent]);
        $respondentRequest = $this->forwardParticipant($respondent);

        // The Head's review shows only the selected participant's record.
        $headPage = $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $this->caseId . '&approval_id=' . $complainantRequest)->assertOk()->getContent();
        $this->assertSame('Pending', $this->approvalStatus($complainantRequest), 'Another participant\'s request does not supersede it.');
        // The review block runs from the participant-review container to the Approve / Return form.
        $this->assertSame(1, preg_match('/<div class="participant-review" data-participant-review="' . $complainant . '">(.*?)<form class="action-form approval-form"/s', $headPage, $review));
        $review = $review[1];
        foreach (['Carla Complainant', 'Complainant private notes.', 'Reform Reformer', 'Completed', 'final-report.pdf', 'mode=view', 'mode=download', 'participant=' . $complainant] as $expected) {
            $this->assertStringContainsString($expected, $review, $expected);
        }
        foreach (['Rudy Respondent', 'Respondent private notes.', 'Respondent done.'] as $private) {
            $this->assertStringNotContainsString($private, $review, $private);
        }
        $this->assertStringContainsString('Approve Report', $headPage);
        $this->assertStringContainsString('Return for Revision', $headPage);

        // Return the complainant's report: official remarks required; only that participant is returned.
        $this->decide($complainantRequest, 'reject', '');
        $this->assertSame('Pending', $this->approvalStatus($complainantRequest));
        $this->decide($complainantRequest, 'reject', 'Attach the signed attendance sheet.');
        $this->assertSame(['Rejected', 'Pending'], [$this->approvalStatus($complainantRequest), $this->approvalStatus($respondentRequest)]);
        $this->assertDatabaseHas('case_history', ['complaint_id' => $this->caseId, 'action' => 'Participant Reformation Report Returned']);

        // Approve the respondent: the case stays in progress (complainant returned); no archive countdown.
        $this->decide($respondentRequest, 'approve', 'Good.');
        $this->assertSame('Approved', $this->approvalStatus($respondentRequest), json_encode(session('case_errors')));
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $this->assertNull(CaseRecord::findCase($this->caseId)['reformation_completed_at']);
        $this->assertNotContains(CaseRecord::findCase($this->caseId)['case_number'], CaseRecord::autoArchiveCompletedReformations(now()->addDays(30)));
        $this->assertSame('Rejected', $this->approvalStatus($complainantRequest), 'Approving one participant does not touch the other.');
        // The approved respondent's record can no longer change.
        $this->act($this->a['reformer'], ['participant_id' => $respondent, 'progress_status' => 'Ongoing', 'remarks' => 'Reopen?'] + $session);
        $this->uploadReport(['participant_id' => $respondent]);
        $this->assertSame([2, 1], [DB::table('reformation_records')->where('participant_id', $respondent)->count(),
            DB::table('reformation_reports')->where('participant_id', $respondent)->count()]);

        // The coordinator revises only the complainant's report and forwards it again; earlier versions are kept.
        $coordinatorPage = $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->getContent();
        $this->assertStringContainsString('Returned for revision: Attach the signed attendance sheet.', $coordinatorPage);
        $this->assertStringContainsString('Forward Revised Report', $coordinatorPage);
        $this->uploadReport(['participant_id' => $complainant]);
        $this->assertSame(2, DB::table('reformation_reports')->where('participant_id', $complainant)->count());
        $revisedRequest = $this->forwardParticipant($complainant);
        $this->assertSame('Rejected', $this->approvalStatus($complainantRequest), 'Approval history is kept.');

        // The last participant approved: only now is the case Reformation Completed (archive countdown starts).
        $this->decide($revisedRequest, 'approve', 'Complete now.');
        $this->assertSame('Reformation Completed', $this->caseStatus(), json_encode(session('case_errors')));
        $this->assertNotNull(CaseRecord::findCase($this->caseId)['reformation_completed_at']);
        $this->assertSame(1, DB::table('case_history')->where('complaint_id', $this->caseId)->where('action', 'Reformation Completed')->count());
        $this->assertSame(2, DB::table('case_history')->where('complaint_id', $this->caseId)->where('action', 'Participant Reformation Report Approved')->count());
        $this->assertSame('Approved', $this->approvalStatus($respondentRequest));
        $this->assertTrue(DB::table('audit_logs')->where('action', 'Reformation Report Approved')->where('description', 'like', '%Carla Complainant%')->exists());
    }

    public function test_progress_is_saved_directly_and_only_the_forwarded_report_reaches_the_head(): void
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $participant = (int) DB::table('reformation_participants')->where('complaint_id', $this->caseId)->value('participant_id');
        $headNotices = fn (string $type) => DB::table('notifications')->where('account_id', $this->a['head']->account_id)->where('type', $type)->count();
        $approvals = fn () => DB::table('case_approvals')->where('complaint_id', $this->caseId)->count();

        // Sessions and the report upload are saved immediately: no approval request, no Head notification.
        $this->act($this->a['reformer'], ['case_action' => 'reformation_activity', 'participant_id' => $participant, 'activity_name' => 'Counseling Session',
            'progress_date' => date('Y-m-d'), 'attendance' => 'Attended', 'progress_status' => 'Ongoing', 'remarks' => 'First session.']);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_activity', 'participant_id' => $participant, 'activity_name' => 'Counseling Session',
            'progress_date' => date('Y-m-d'), 'attendance' => 'Attended', 'progress_status' => 'Completed', 'remarks' => 'All goals met.']);
        $this->assertSame(2, DB::table('reformation_records')->where('complaint_id', $this->caseId)->count(), json_encode(session('case_errors')));
        DB::table('reformation_reports')->insert(['complaint_id' => $this->caseId, 'coordinator_account_id' => $this->a['reformer']->account_id, 'report_title' => 'Final report',
            'original_filename' => 'report.pdf', 'stored_filename' => 'report-test.pdf', 'file_path' => 'storage/evidence/report-test-missing.pdf', 'mime_type' => 'application/pdf', 'file_size' => 10]);
        $this->assertSame([0, 0, 0], [$approvals(), $headNotices('reformation_progress_updated'), $headNotices('case_action_approval_needed')]);
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'Reformation Progress')->where('description', 'like', '%' . CaseRecord::findCase($this->caseId)['case_number'] . '%')->exists());

        // No separate closure/completion request, from either role.
        foreach (['reformer', 'head'] as $who) {
            foreach (['reformation_closure', 'reformation_completed'] as $closure) {
                $this->act($this->a[$who], ['case_action' => $closure, 'remarks' => 'Close.']);
                $this->assertSame('Reformation in Progress', $this->caseStatus(), $who . ' ' . $closure);
            }
        }
        $this->assertSame(0, $approvals());

        // Forward to Head: one review request and one Head notification; forwarding again does not duplicate it.
        $this->forwardReport();
        $this->act($this->a['reformer'], ['case_action' => 'reformation_report_submit']);
        $this->assertSame([1, 1], [$approvals(), $headNotices('case_action_approval_needed')]);
        $this->assertSame(CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL, $this->caseStatus());
    }

    public function test_reformation_pdf_omits_report_and_head_approval_sections(): void
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $participant = (int) DB::table('reformation_participants')->where('complaint_id', $this->caseId)->value('participant_id');
        $this->act($this->a['reformer'], ['case_action' => 'reformation_activity', 'participant_id' => $participant, 'activity_name' => 'Counseling Session',
            'progress_date' => date('Y-m-d'), 'attendance' => 'Attended', 'progress_status' => 'Completed', 'remarks' => 'All goals met.']);
        DB::table('reformation_reports')->insert(['complaint_id' => $this->caseId, 'coordinator_account_id' => $this->a['reformer']->account_id, 'report_title' => 'Final report',
            'original_filename' => 'uploaded-final-report.pdf', 'stored_filename' => 'report-test.pdf', 'file_path' => 'storage/evidence/report-test-missing.pdf', 'mime_type' => 'application/pdf', 'file_size' => 10]);
        $this->forwardReport();

        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk();
        $response = $this->get(route('cases.reformation_pdf') . '?id=' . $this->caseId . '&csrf_token=' . \App\Helpers\Security::csrfToken())->assertOk();
        $pdf = (string) $response->getContent();
        if ($dump = getenv('DARIS_PDF_DUMP')) file_put_contents($dump, $pdf);
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);
        $text = implode("\n", array_map(static fn ($s) => @gzuncompress($s) ?: $s, $streams[1]));

        $this->assertStringContainsString('3. Complete Session History', $text);
        $this->assertStringContainsString('4. Signatures & Verification', $text);
        foreach (['4. Reformation Report', '5. SDRU Head Verification', 'uploaded-final-report.pdf', 'No Reformation Report has been uploaded.',
                     'No SDRU Head review has been recorded.', 'Review Reformation Report', '6. Signatures'] as $removed) {
            $this->assertStringNotContainsString($removed, $text);
        }
        // Presentation only: the report and approval records are untouched.
        $this->assertSame(1, DB::table('reformation_reports')->where('complaint_id', $this->caseId)->count());
        $this->assertSame(1, DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('action_type', 'reformation_report_submit')->count());
    }

    /** Text of a generated PDF (FPDF compresses page streams). */
    private function pdfText(string $query, ?User $as = null): string
    {
        $this->actingAs($as ?? $this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId);
        $response = $this->get(route('cases.reformation_pdf') . '?id=' . $this->caseId . '&csrf_token=' . \App\Helpers\Security::csrfToken() . $query)->assertOk();
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', (string) $response->getContent(), $streams);
        if ($dir = getenv('DARIS_PDF_DUMP_DIR')) file_put_contents($dir . '/reformation' . preg_replace('/\W+/', '-', $query) . '.pdf', $response->getContent());

        // PDF strings escape parentheses and backslashes.
        return str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], implode("\n", array_map(static fn ($s) => @gzuncompress($s) ?: $s, $streams[1])));
    }

    public function test_pdf_can_be_limited_to_one_participant_and_labels_unfinished_records(): void
    {
        $this->assign(['reformation_needed' => 'both', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        [$complainant, $respondent] = DB::table('reformation_participants')->where('complaint_id', $this->caseId)->orderBy('participant_role')->pluck('participant_id')->all();
        $session = ['case_action' => 'reformation_activity', 'activity_name' => 'Counseling Session', 'progress_date' => date('Y-m-d'), 'attendance' => 'Attended'];
        $this->act($this->a['reformer'], ['participant_id' => $complainant, 'progress_status' => 'Completed', 'remarks' => 'Complainant goals met.'] + $session);
        $this->act($this->a['reformer'], ['participant_id' => $respondent, 'progress_status' => 'Ongoing', 'remarks' => 'Respondent still working.'] + $session);
        $this->act($this->a['reformer'], ['participant_id' => $respondent, 'progress_status' => 'Ongoing', 'attendance' => 'Absent', 'remarks' => 'Respondent missed this one.'] + $session);

        // The picker lists every participant with role and current status.
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('id="openReformationPdfModal"', false)->assertSee('1 of 2 Completed')
            ->assertSeeInOrder(['value="' . $complainant . '"', 'Carla Complainant', 'Complainant', 'is-completed">Completed'], false)
            ->assertSeeInOrder(['value="' . $respondent . '"', 'Rudy Respondent', 'Respondent', 'is-ongoing">Ongoing'], false);

        // One completed participant: only their sessions, with the outcome, not marked interim.
        $text = $this->pdfText('&participant=' . $complainant);
        $this->assertStringContainsString('PARTICIPANT RECORD: Carla Complainant (Complainant) - Status: Completed', $text);
        $this->assertStringContainsString('Sessions: 1   |   Attended: 1', $text);
        $this->assertStringContainsString('Complainant goals met.', $text);
        $this->assertStringNotContainsString('Respondent still working.', $text);
        $this->assertStringContainsString('Carla Complainant (Complainant)', $text);
        $this->assertStringContainsString('Status: Completed', $text);
        $this->assertStringContainsString('Outcome:', $text);
        $this->assertStringNotContainsString('INTERIM RECORD', $text);
        // Section 1 describes the selected person, not the case's respondents; their own status/dates, not the case's.
        $this->assertStringContainsString('1. Case & Participant Information', $text);
        $this->assertStringNotContainsString('1. Case Information', $text);
        $this->assertMatchesRegularExpression('/\(Reformation Participant\).*?\(Carla Complainant \(Complainant\)\).*?\(Reformation Status\).*?\(Completed\).*?\(Sessions Recorded\).*?\(1\).*?\(Completion Date\).*?\(' . date('M d, Y') . '\)/s', $text);
        foreach (['Respondent(s)', 'Rudy Respondent', 'Bea Bystander', 'Reformation in Progress', 'Respondent missed this one.'] as $absent) {
            $this->assertStringNotContainsString($absent, $text);
        }

        // One ongoing participant: downloadable, clearly not final.
        $text = $this->pdfText('&participant=' . $respondent);
        $this->assertStringContainsString('Respondent still working.', $text);
        $this->assertStringNotContainsString('Complainant goals met.', $text);
        $this->assertStringContainsString('Status: Ongoing', $text);
        $this->assertStringContainsString('INTERIM RECORD', $text);
        $this->assertStringContainsString('not a final record', $text);
        $this->assertStringContainsString('Respondent missed this one.', $text);
        $this->assertMatchesRegularExpression('/\(Reformation Participant\).*?\(Rudy Respondent \(Respondent\)\).*?\(Reformation Status\).*?\(Ongoing\).*?\(Sessions Recorded\).*?\(2\).*?\(Completion Date\).*?\(Not Completed\)/s', $text);
        $this->assertStringContainsString('Sessions: 2   |   Attended: 1   |   Absent: 1', $text);
        foreach (['Carla Complainant', 'Respondent(s)'] as $absent) {
            $this->assertStringNotContainsString($absent, $text);
        }

        // All participants: a separate section for each, in one document.
        $text = $this->pdfText('&participant=all');
        $this->assertStringContainsString('Carla Complainant (Complainant)', $text);
        $this->assertStringContainsString('Rudy Respondent (Respondent)', $text);
        // Case Information lists the assigned participants with their roles (one per line) instead of the respondents.
        $this->assertMatchesRegularExpression('/\(Reformation Participant\(s\)\).*?\(Carla Complainant \(Complainant\)\).*?\(Rudy Respondent \(Respondent\)\).*?\(Reformation Status\)/s', $text);
        $this->assertStringNotContainsString('Respondent(s)', $text);
        $this->assertStringNotContainsString('Bea Bystander', $text, 'A respondent not in reformation is not listed.');
        $history = substr($text, (int) strpos($text, '3. Complete Session History'));
        $this->assertTrue(strpos($history, 'Complainant goals met.') < strpos($history, 'Rudy Respondent (Respondent)'), 'Sessions are grouped by participant.');
        $this->assertStringContainsString('1 of 2 Completed', $text);
        $this->assertStringContainsString('INTERIM RECORD', $text);
        // The overall case table is kept for All Participants.
        $this->assertStringContainsString('1. Case Information', $text);
        $this->assertMatchesRegularExpression('/\(Reformation Participant\(s\)\).*?\(Carla Complainant \(Complainant\)\).*?\(Rudy Respondent \(Respondent\)\).*?\(Reformation Status\).*?\(Reformation in Progress\)/s', $text);
        $this->assertStringContainsString('Sessions: 1   |   Attended: 1   |   Absent: 0', $text);
        $this->assertStringContainsString('Sessions: 2   |   Attended: 1   |   Absent: 1', $text);

        // Authorization: a participant of another case, an invalid id, or another coordinator gets nothing.
        $otherParticipant = DB::table('reformation_participants')->where('complaint_id', '<>', $this->caseId)->value('participant_id')
            ?? DB::table('reformation_participants')->insertGetId(['complaint_id' => DB::table('complaints')->where('complaint_id', '<>', $this->caseId)->value('complaint_id'),
                'participant_role' => 'complainant', 'full_name' => 'Elsewhere Person', 'status' => 'Assigned', 'assigned_at' => now()]);
        foreach (['&participant=' . $otherParticipant, '&participant=abc', '&participant=' . $complainant . 'x'] as $query) {
            $this->actingAs($this->a['reformer'])->get(route('cases.reformation_pdf') . '?id=' . $this->caseId . '&csrf_token=' . \App\Helpers\Security::csrfToken() . $query)->assertNotFound();
        }
        $this->actingAs($this->a['other_reformer'])->get(route('cases.show') . '?id=' . $this->caseId);
        $this->get(route('cases.reformation_pdf') . '?id=' . $this->caseId . '&csrf_token=' . \App\Helpers\Security::csrfToken() . '&participant=' . $complainant)->assertForbidden();
    }

    public function test_two_participant_reports_belong_to_a_selected_participant(): void
    {
        $this->assign(['reformation_needed' => 'both', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        [$complainant, $respondent] = DB::table('reformation_participants')->where('complaint_id', $this->caseId)->orderBy('participant_role')->pluck('participant_id')->all();
        $this->act($this->a['reformer'], ['case_action' => 'reformation_activity', 'participant_id' => $respondent, 'activity_name' => 'Counseling Session',
            'progress_date' => date('Y-m-d'), 'attendance' => 'Attended', 'progress_status' => 'Ongoing', 'remarks' => 'First session.']);

        // The PDF picker sits outside the (hover-animated) panel; the upload modal requires a participant.
        $html = $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->getContent();
        $this->assertStringContainsString('id="openReformationPdfModal"', $this->actionPanel($html));
        $this->assertStringNotContainsString('id="reformationPdfModalOverlay"', $this->actionPanel($html));
        $this->assertStringContainsString('<div class="case-modal-overlay" id="reformationPdfModalOverlay">', $html);
        $this->assertMatchesRegularExpression('/name="participant_id" value="' . $complainant . '" required>\s*<span class="pdf-participant-name"><strong>Carla Complainant<\/strong><small>Complainant<\/small><\/span>\s*<span class="participant-status is-pending">Pending/s', $html);
        $this->assertMatchesRegularExpression('/name="participant_id" value="' . $respondent . '" required>.*?Rudy Respondent.*?Respondent.*?is-ongoing">Ongoing/s', $html);

        // Without a participant (or with one from another case) the upload is refused.
        $this->uploadReport();
        $this->assertContains('Please select which participant this reformation report belongs to.', (array) session('case_errors'));
        $elsewhere = DB::table('reformation_participants')->where('complaint_id', '<>', $this->caseId)->value('participant_id');
        if ($elsewhere) {
            $this->uploadReport(['participant_id' => $elsewhere]);
            $this->assertContains('Please select which participant this reformation report belongs to.', (array) session('case_errors'));
        }
        $this->assertSame(0, DB::table('reformation_reports')->where('complaint_id', $this->caseId)->count());

        // Uploaded for the complainant: stored with that participant, status unchanged, nothing forwarded.
        $this->uploadReport(['participant_id' => $complainant]);
        $this->assertSame([$complainant], DB::table('reformation_reports')->where('complaint_id', $this->caseId)->pluck('participant_id')->map(fn ($id) => (int) $id)->all(), json_encode(session('case_errors')));
        $this->assertSame(['Assigned', 'In Progress'], DB::table('reformation_participants')->where('complaint_id', $this->caseId)->orderBy('participant_role')->pluck('status')->all());
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $this->assertSame(0, DB::table('case_approvals')->where('complaint_id', $this->caseId)->count());

        // Reports are listed per participant.
        $panel = $this->actionPanel($this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->getContent());
        $this->assertMatchesRegularExpression('/Complainant – Carla Complainant.*?final-report\.pdf.*?Respondent – Rudy Respondent.*?No report uploaded yet\./s', $panel);

        // Forwarding still needs every participant Completed.
        $this->act($this->a['reformer'], ['case_action' => 'reformation_report_submit']);
        $this->assertSame('Reformation in Progress', $this->caseStatus());
    }

    public function test_single_participant_case_offers_only_that_participant_for_pdf_and_upload(): void
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $participant = (int) DB::table('reformation_participants')->where('complaint_id', $this->caseId)->value('participant_id');
        $this->act($this->a['reformer'], ['case_action' => 'reformation_activity', 'participant_id' => $participant, 'activity_name' => 'Counseling Session',
            'progress_date' => date('Y-m-d'), 'attendance' => 'Attended', 'progress_status' => 'Ongoing', 'remarks' => 'Single participant session.']);

        $html = $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->getContent();
        // No participant picker for the PDF: it opens directly, for the one assigned participant only.
        $this->assertStringNotContainsString('id="openReformationPdfModal"', $html);
        $this->assertMatchesRegularExpression('/<a class="btn reformation-quick-action reformation-quick-action-secondary" target="_blank" rel="noopener" href="[^"]*reformation_pdf[^"]*participant=' . $participant . '[^"]*"/', $html);
        // "Report for" lists only that participant, preselected.
        $this->assertStringContainsString('name="participant_id" value="' . $participant . '" required checked', $html);
        $this->assertStringNotContainsString('Carla Complainant</strong>', $html);

        $this->uploadReport(['participant_id' => $participant]);
        $this->assertSame([$participant], array_map('intval', DB::table('reformation_reports')->where('complaint_id', $this->caseId)->pluck('participant_id')->all()), json_encode(session('case_errors')));

        // The PDF holds only that participant's record.
        $text = $this->pdfText('&participant=' . $participant);
        $this->assertStringContainsString('Single participant session.', $text);
        $this->assertStringContainsString('PARTICIPANT RECORD', $text);
        $this->assertStringContainsString('Rudy Respondent', $text);
        $this->assertStringNotContainsString('Carla Complainant', $text);
    }

    /** Records sessions (the last one Completed when $complete) and uploads the participant's final report. */
    private function finishParticipant(int $participantId, bool $complete = true): void
    {
        $session = ['case_action' => 'reformation_activity', 'activity_name' => 'Counseling Session', 'progress_date' => date('Y-m-d'), 'attendance' => 'Attended'];
        $this->act($this->a['reformer'], ['participant_id' => $participantId, 'progress_status' => 'Ongoing', 'remarks' => 'Private notes ' . $participantId . '.'] + $session);
        if ($complete) {
            $this->act($this->a['reformer'], ['participant_id' => $participantId, 'progress_status' => 'Completed', 'remarks' => 'Private outcome ' . $participantId . '.'] + $session);
            $this->uploadReport(['participant_id' => $participantId]);
        }
    }

    /** The case status a respondent sees on their own case page and case list: [page, list, page HTML]. */
    private function respondentSees(string $key): array
    {
        $page = $this->actingAs($this->a[$key])->get(route('student.involved_case_show') . '?id=' . $this->caseId)->assertOk()->getContent();
        $list = $this->actingAs($this->a[$key])->get(route('student.involving_me'))->assertOk()->getContent();
        preg_match('/<div class="label">Case Status<\/div><div class="value">([^<]*)<\/div>/', $page, $onPage);
        $this->assertSame(1, preg_match('/' . preg_quote('class="case-link" href="' . route('student.involved_case_show') . '?id=' . $this->caseId . '">', '/') . '.*?<\/tr>/s', $list, $row));
        $this->assertSame(1, preg_match('/class="status-pill[^"]*">([^<]*)<\/span>/', $row[0], $inList));

        return [$onPage[1] ?? null, trim($inList[1]), $page];
    }

    public function test_two_respondents_are_approved_independently_and_the_case_completes_only_after_the_last(): void
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA, $this->respondentB]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        [$rudy, $bea] = DB::table('reformation_participants')->where('complaint_id', $this->caseId)->orderBy('respondent_id')->pluck('participant_id')->map(fn ($id) => (int) $id)->all();
        $this->finishParticipant($rudy);
        $this->finishParticipant($bea, false);

        // Rudy is forwarded on his own; Bea still being Ongoing does not block him.
        $html = $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->getContent();
        $this->assertStringContainsString('Final Report &amp; Forward', $html, 'Two respondents use per-participant forwarding.');
        $this->assertStringContainsString('data-swal-confirm="Forward the final report of Rudy Respondent to the SDRU Head?', $html);
        $rudyRequest = $this->forwardParticipant($rudy);
        $this->decide($rudyRequest, 'approve', 'Good.');
        $this->assertSame('Approved', $this->approvalStatus($rudyRequest), json_encode(session('case_errors')));

        // One approval does not complete the case: SDRU still sees Reformation in Progress, no archive countdown.
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $this->assertNull(CaseRecord::findCase($this->caseId)['reformation_completed_at']);
        $this->assertNotContains(CaseRecord::findCase($this->caseId)['case_number'], CaseRecord::autoArchiveCompletedReformations(now()->addDays(30)));
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->assertSee('Reformation in Progress');

        // Rudy sees his own reformation completed; Bea sees the case in progress, and nothing of Rudy's progress.
        [$rudyPage, $rudyList] = $this->respondentSees('respondent_a');
        $this->assertSame(['Reformation Completed', 'Reformation Completed'], [$rudyPage, $rudyList]);
        [$beaPage, $beaList, $beaHtml] = $this->respondentSees('respondent_b');
        $this->assertSame(['Reformation in Progress', 'Reformation in Progress'], [$beaPage, $beaList]);
        foreach (['Private notes ' . $rudy, 'Private outcome ' . $rudy, 'Good.'] as $private) {
            $this->assertStringNotContainsString($private, $beaHtml, $private);
        }
        $this->actingAs($this->a['respondent_a'])->get(route('dashboard'))->assertOk();

        // The last participant approved: only now is the case Reformation Completed and the 7-day archive countdown started.
        $this->finishParticipant($bea);
        $this->decide($this->forwardParticipant($bea), 'approve', 'Done.');
        $case = CaseRecord::findCase($this->caseId);
        $this->assertSame('Reformation Completed', $case['status'], json_encode(session('case_errors')));
        $this->assertNotNull($case['reformation_completed_at']);
        $completedAt = new \DateTimeImmutable($case['reformation_completed_at'], new \DateTimeZone('Asia/Manila'));
        $this->assertNotContains($case['case_number'], CaseRecord::autoArchiveCompletedReformations($completedAt->modify('+6 days')));
        $this->assertSame(['Reformation Completed', 'Reformation Completed'], array_slice($this->respondentSees('respondent_b'), 0, 2));
    }

    public function test_an_approved_complainant_sees_reformation_completed_while_the_respondent_continues(): void
    {
        $this->assign(['reformation_needed' => 'both', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        [$carla, $rudy] = DB::table('reformation_participants')->where('complaint_id', $this->caseId)->orderBy('participant_role')->pluck('participant_id')->map(fn ($id) => (int) $id)->all();
        $this->finishParticipant($carla);
        $this->finishParticipant($rudy, false);
        $this->decide($this->forwardParticipant($carla), 'approve', 'Well done.');
        $this->assertSame('Reformation in Progress', $this->caseStatus(), json_encode(session('case_errors')));

        // The complainant: case page, My Cases and dashboard show their own reformation as completed.
        $details = $this->actingAs($this->a['student'])->get(route('complaints.case_details') . '?id=' . $this->caseId)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<div class="label">Current Status<\/div><div class="value">Reformation Completed<\/div>/', $details);
        $this->assertStringNotContainsString('Private notes ' . $rudy, $details);
        $this->actingAs($this->a['student'])->get(route('complaints.my_cases'))->assertOk()->assertSee('Reformation Completed');
        $this->actingAs($this->a['student'])->get(route('dashboard'))->assertOk()->assertSee('Reformation Completed');

        // The respondent and SDRU still see the official status.
        $this->assertSame(['Reformation in Progress', 'Reformation in Progress'], array_slice($this->respondentSees('respondent_a'), 0, 2));
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->assertSee('Reformation in Progress');
    }

    public function test_a_participant_who_is_not_approved_never_sees_reformation_completed_early(): void
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA, $this->respondentB]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        [$rudy] = DB::table('reformation_participants')->where('complaint_id', $this->caseId)->orderBy('respondent_id')->pluck('participant_id')->map(fn ($id) => (int) $id)->all();
        // Completed and forwarded, but not yet approved: still the official status.
        $this->finishParticipant($rudy);
        $request = $this->forwardParticipant($rudy);
        $this->assertSame(['Reformation in Progress', 'Reformation in Progress'], array_slice($this->respondentSees('respondent_a'), 0, 2));
        // Returned for revision: still in progress.
        $this->decide($request, 'reject', 'Add the attendance sheet.');
        $this->assertSame(['Reformation in Progress', 'Reformation in Progress'], array_slice($this->respondentSees('respondent_a'), 0, 2));
    }

    /**
     * A case-level Reformation Report review that was pending before several-respondent reformations moved to
     * participant-specific forwarding: forwarded through the real (then valid) case-level action while one
     * respondent was recorded, then the second respondent's participant record (with $secondStatus) is added,
     * which is the state such a case is in today. Returns [approval id, second participant id].
     */
    private function legacyCaseLevelReview(string $secondStatus = 'Completed'): array
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $rudy = (int) DB::table('reformation_participants')->where('complaint_id', $this->caseId)->value('participant_id');
        $this->finishParticipant($rudy);
        $approvalId = $this->forwardReport();
        $bea = (int) DB::table('reformation_participants')->insertGetId(['complaint_id' => $this->caseId, 'participant_role' => 'respondent',
            'respondent_id' => $this->respondentB, 'account_id' => $this->a['respondent_b']->account_id, 'full_name' => 'Bea Bystander', 'status' => $secondStatus,
            'completed_at' => $secondStatus === 'Completed' ? now()->subDay() : null, 'outcome' => $secondStatus === 'Completed' ? 'Done.' : null,
            'assigned_by_account_id' => $this->a['head']->account_id, 'assigned_at' => now()->subDays(4)]);
        DB::table('reformation_records')->insert(['complaint_id' => $this->caseId, 'participant_id' => $bea, 'coordinator_account_id' => $this->a['reformer']->account_id,
            'activity' => 'Counseling Session', 'progress_date' => now()->subDays(2)->format('Y-m-d'), 'progress_status' => $secondStatus === 'Completed' ? 'Completed' : 'Ongoing',
            'attendance' => 'Attended', 'remarks' => 'Bea session.']);
        $this->assertTrue(\App\Models\ReformationParticipant::isMultiParticipant(\App\Models\ReformationParticipant::forCase($this->caseId)));

        return [$approvalId, $bea];
    }

    public function test_a_legacy_case_level_review_on_a_multi_participant_case_can_still_be_approved_with_its_history_intact(): void
    {
        [$approvalId] = $this->legacyCaseLevelReview();
        $before = (array) DB::table('case_approvals')->where('approval_id', $approvalId)->first();
        $historyBefore = DB::table('case_history')->where('complaint_id', $this->caseId)->orderBy('history_id')->get()->map(fn ($row) => (array) $row)->all();
        $auditBefore = DB::table('audit_logs')->count();

        // Opening the case or the Head's queue does not close the legacy request.
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()->assertSee('Approve');
        \App\Services\CaseApprovalWorkflow::reconcileHeadQueue();
        $this->assertSame('Pending', $this->approvalStatus($approvalId), 'The legacy request is not superseded.');

        $this->decide($approvalId, 'approve', 'Approved as forwarded.');
        $this->assertSame('Approved', $this->approvalStatus($approvalId), json_encode(session('case_errors')));
        $case = CaseRecord::findCase($this->caseId);
        $this->assertSame('Reformation Completed', $case['status'], 'Every participant was Completed, so the case completes.');
        $this->assertNotNull($case['reformation_completed_at']);

        // The original request, history and audit trail are kept; the decision is added to them.
        $after = (array) DB::table('case_approvals')->where('approval_id', $approvalId)->first();
        foreach (['complaint_id', 'requested_by_account_id', 'action_type', 'action_label', 'payload', 'created_at'] as $field) {
            $this->assertSame($before[$field], $after[$field], $field);
        }
        $this->assertSame([(int) $this->a['head']->account_id, 'Approved as forwarded.'], [(int) $after['reviewed_by_account_id'], $after['review_remarks']]);
        $historyAfter = DB::table('case_history')->where('complaint_id', $this->caseId)->orderBy('history_id')->get()->map(fn ($row) => (array) $row)->all();
        $this->assertSame($historyBefore, array_slice($historyAfter, 0, count($historyBefore)), 'Earlier history is unchanged.');
        $this->assertGreaterThan(count($historyBefore), count($historyAfter));
        $this->assertGreaterThan($auditBefore, DB::table('audit_logs')->count());
    }

    public function test_a_legacy_case_level_review_can_be_returned_and_is_then_reforwarded_per_participant(): void
    {
        [$approvalId] = $this->legacyCaseLevelReview();
        $this->decide($approvalId, 'reject', 'Please revise.');
        $this->assertSame('Rejected', $this->approvalStatus($approvalId), json_encode(session('case_errors')));
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $this->assertDatabaseHas('case_history', ['complaint_id' => $this->caseId, 'action' => 'Reformation Report Returned']);

        // From now on the case uses the participant-specific workflow only.
        $this->act($this->a['reformer'], ['case_action' => 'reformation_report_submit']);
        $this->assertStringContainsString('forwarded to the SDRU Head separately', implode(' ', (array) session('case_errors')));
        $this->assertSame(1, DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('action_type', 'reformation_report_submit')->count());
    }

    public function test_a_legacy_case_level_review_never_completes_the_case_while_a_participant_is_unfinished(): void
    {
        [$approvalId] = $this->legacyCaseLevelReview('In Progress');
        $this->decide($approvalId, 'approve', 'Approve?');
        $this->assertNotSame('Approved', $this->approvalStatus($approvalId));
        $case = CaseRecord::findCase($this->caseId);
        $this->assertNotSame('Reformation Completed', $case['status']);
        $this->assertNull($case['reformation_completed_at']);
        $this->assertNotContains($case['case_number'], CaseRecord::autoArchiveCompletedReformations(now()->addDays(30)));
    }

    public function test_a_new_multi_participant_case_cannot_create_a_case_level_review(): void
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA, $this->respondentB]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        foreach (DB::table('reformation_participants')->where('complaint_id', $this->caseId)->pluck('participant_id') as $participantId) {
            $this->finishParticipant((int) $participantId);
        }
        // Even with everyone Completed and a report on file, and with a forged "pending approval" field.
        $pending = DB::table('case_approvals')->where('status', 'Pending')->value('approval_id');
        $this->act($this->a['reformer'], ['case_action' => 'reformation_report_submit', 'approval_id' => $pending, 'pendingApproval' => $pending]);
        $this->assertStringContainsString('forwarded to the SDRU Head separately', implode(' ', (array) session('case_errors')));
        $this->assertSame(0, DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('action_type', 'reformation_report_submit')->count());
        $this->assertSame('Reformation in Progress', $this->caseStatus());
    }

    /** The coordinator forwards the report; returns the pending approval id and checks the case awaits approval. */
    private function forwardReport(): int
    {
        $this->act($this->a['reformer'], ['case_action' => 'reformation_report_submit']);
        $approvalId = (int) DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('action_type', 'reformation_report_submit')->where('status', 'Pending')->value('approval_id');
        $this->assertGreaterThan(0, $approvalId, json_encode(session('case_errors')));
        $this->assertSame(CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL, $this->caseStatus());
        return $approvalId;
    }

    public function test_completed_reformation_is_archived_seven_calendar_days_after_approval_once(): void
    {
        $this->assertSame('Asia/Manila', config('app.timezone'));
        $completedAt = '2026-09-20 15:00:00'; // Head approval, Manila time (in the past, so the later unarchive comes after it).
        DB::table('complaints')->where('complaint_id', $this->caseId)->update(['status' => 'Reformation Completed', 'reformation_completed_at' => $completedAt,
            'assigned_reformation_coordinator_account_id' => $this->a['reformer']->account_id, 'reformation_started_at' => '2026-09-10 09:00:00']);
        DB::table('reformation_reports')->insert(['complaint_id' => $this->caseId, 'coordinator_account_id' => $this->a['reformer']->account_id, 'report_title' => 'Final report',
            'original_filename' => 'report.pdf', 'stored_filename' => 'report-test.pdf', 'file_path' => 'storage/evidence/report-test-missing.pdf', 'mime_type' => 'application/pdf', 'file_size' => 10]);
        $number = (string) CaseRecord::findCase($this->caseId)['case_number'];
        $archive = fn (string $at, string $tz = 'Asia/Manila') => in_array($number, CaseRecord::autoArchiveCompletedReformations(new \DateTimeImmutable($at, new \DateTimeZone($tz))), true);

        $this->assertFalse($archive('2026-09-26 23:59:00'), 'Day 6 (Manila): not yet.');
        $this->assertFalse($archive('2026-09-26 15:59:00', 'UTC'), 'UTC 15:59 is 23:59 in Manila: still day 6.');
        $this->assertSame('Reformation Completed', $this->caseStatus());

        // A pending approval (or other open action) holds the case.
        $pending = DB::table('case_approvals')->insertGetId(['complaint_id' => $this->caseId, 'requested_by_account_id' => $this->a['reformer']->account_id,
            'action_type' => 'case_update', 'action_label' => 'Case Update', 'payload' => '{"case_action":"case_update"}', 'status' => 'Pending']);
        $this->assertFalse($archive('2026-09-27 00:00:00'));
        DB::table('case_approvals')->where('approval_id', $pending)->delete();

        $this->assertTrue($archive('2026-09-26 16:30:00', 'UTC'), 'UTC 16:30 is 00:30 on day 7 in Manila.');
        $this->assertSame('Archived', $this->caseStatus());
        $this->assertFalse($archive('2026-09-28 00:00:00'), 'Idempotent: archived once.');
        $history = DB::table('case_history')->where('complaint_id', $this->caseId)->where('new_status', 'Archived')->get();
        $this->assertCount(1, $history);
        $this->assertSame(['Archived Case', 'Reformation Completed', null], [$history[0]->action, $history[0]->previous_status, $history[0]->created_by_account_id]);
        $this->assertSame(1, DB::table('reformation_reports')->where('complaint_id', $this->caseId)->count(), 'Records are kept.');
        $this->assertSame(2, DB::table('complaint_respondents')->where('complaint_id', $this->caseId)->count());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'Case Archival')->where('user_role', 'System')->where('description', 'like', '%' . $number . '%')->exists());

        // Unarchived by the Head after completion: kept active, never re-archived automatically.
        $this->act($this->a['head'], ['case_action' => 'unarchive', 'remarks' => 'Keep open for follow-up.']);
        $this->assertSame('Reformation Completed', $this->caseStatus(), json_encode(session('case_errors')));
        $this->assertFalse($archive('2026-11-30 00:00:00'));
    }

    public function test_complainant_only_and_the_participants_panel_shows_individual_progress(): void
    {
        $this->assign(['reformation_needed' => 'complainant', 'reformation_respondents' => [$this->respondentA]]);
        $this->assertSame('For Reformation', $this->caseStatus());
        $this->assertSame(['complainant'], DB::table('reformation_participants')->where('complaint_id', $this->caseId)->pluck('participant_role')->all(), 'Respondents posted with "Complainant" are ignored.');
        $this->assertSame([1, 0, 0], [$this->notices('student'), $this->notices('respondent_a'), $this->notices('respondent_b')]);
        $this->actingAs($this->a['respondent_a'])->get(route('student.involved_case_show') . '?id=' . $this->caseId)->assertOk()->assertDontSee('Your Reformation');

        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $participant = (int) DB::table('reformation_participants')->where('complaint_id', $this->caseId)->value('participant_id');
        $this->act($this->a['reformer'], ['case_action' => 'reformation_activity', 'participant_id' => $participant, 'activity_name' => 'Guidance Session', 'progress_date' => date('Y-m-d'),
            'attendance' => 'Attended', 'progress_status' => 'Completed', 'remarks' => 'Reflection paper accepted.']);
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('Reformation Participants')->assertSee('Carla Complainant')->assertSee('Completed')->assertSee('Outcome: Reflection paper accepted.');
    }

    public function test_an_older_assignment_already_in_progress_can_still_be_started(): void
    {
        DB::table('complaints')->where('complaint_id', $this->caseId)->update(['status' => 'Reformation in Progress',
            'assigned_reformation_coordinator_account_id' => $this->a['reformer']->account_id, 'reformation_started_at' => null]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $this->assertSame('Reformation in Progress', $this->caseStatus());
        $this->assertNotNull(CaseRecord::findCase($this->caseId)['reformation_started_at'], json_encode(session('case_errors')));
    }

    public function test_a_completed_reformation_is_read_only_except_archive(): void
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $participant = (int) DB::table('reformation_participants')->where('complaint_id', $this->caseId)->value('participant_id');
        $this->act($this->a['reformer'], ['case_action' => 'reformation_activity', 'participant_id' => $participant, 'activity_name' => 'Guidance Session', 'progress_date' => date('Y-m-d'),
            'attendance' => 'Attended', 'progress_status' => 'Completed', 'remarks' => 'Done.']);
        // A request left open from before completion must not run afterwards.
        $openRequest = DB::table('case_approvals')->insertGetId(['complaint_id' => $this->caseId, 'requested_by_account_id' => $this->a['reformer']->account_id,
            'action_type' => 'reformation_activity', 'action_label' => 'Reformation Activity', 'status' => 'Pending',
            'payload' => json_encode(['case_action' => 'reformation_activity', 'participant_id' => $participant, 'activity_name' => 'Late', 'progress_date' => date('Y-m-d'),
                'attendance' => 'Attended', 'progress_status' => 'Ongoing', 'remarks' => 'Late.'])]);
        DB::table('complaints')->where('complaint_id', $this->caseId)->update(['status' => 'Reformation Completed', 'reformation_completed_at' => now()->subDay()->format('Y-m-d H:i:s')]);
        $counts = fn () => [DB::table('reformation_records')->where('complaint_id', $this->caseId)->count(), DB::table('reformation_reports')->where('complaint_id', $this->caseId)->count(),
            DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('status', 'Pending')->count(), DB::table('reformation_participants')->where('complaint_id', $this->caseId)->count()];
        $before = $counts();

        // UI: the Head and staff see only Archive; the coordinator sees no processing actions; records stay readable.
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('data-reformation-locked', false)->assertSee('value="archive"', false)->assertSee('Reformation Participants')
            ->assertDontSee('id="openAssignReformationModal"', false)->assertDontSee('id="openAssignModal"', false)->assertDontSee('value="reopen"', false)
            ->assertDontSee('id="openUpdateModal"', false)->assertDontSee('value="escalate"', false);
        $this->actingAs($this->a['staff'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('data-reformation-locked', false)->assertDontSee('value="classify"', false);
        $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk()
            ->assertSee('Reformation Completed')->assertSee('reformation_pdf')
            ->assertDontSee('id="openReformationActivityModal"', false)->assertDontSee('id="openReformationReportModal"', false)
            ->assertDontSee('value="reformation_start"', false)->assertDontSee('value="reformation_report_submit"', false)->assertDontSee('value="reformation_closure"', false);

        // Backend: every processing action is refused, whatever the UI shows.
        $refused = [
            ['head', ['case_action' => 'assign_reformation', 'reformation_needed' => 'both', 'reformation_respondents' => [$this->respondentA], 'reformation_coordinator_account_id' => $this->a['other_reformer']->account_id]],
            ['head', ['case_action' => 'assign', 'coordinator_account_id' => $this->a['other_reformer']->account_id]],
            ['head', ['case_action' => 'reopen', 'remarks' => 'Reopen.']],
            ['head', ['case_action' => 'case_update', 'update_type' => 'other', 'update_type_other' => 'Note', 'details' => 'More.']],
            ['staff', ['case_action' => 'classify', 'classification' => 'Hazing']],
            ['reformer', ['case_action' => 'reformation_start']],
            ['reformer', ['case_action' => 'reformation_activity', 'participant_id' => $participant, 'activity_name' => 'Extra', 'progress_date' => date('Y-m-d'), 'attendance' => 'Attended', 'progress_status' => 'Ongoing', 'remarks' => 'Extra.']],
            ['reformer', ['case_action' => 'reformation_report_upload', 'report_title' => 'Late report']],
            ['reformer', ['case_action' => 'reformation_report_submit']],
            ['reformer', ['case_action' => 'reformation_closure', 'remarks' => 'Close.']],
        ];
        foreach ($refused as [$who, $post]) {
            $this->act($this->a[$who], $post);
            $this->assertSame('Reformation Completed', $this->caseStatus(), $post['case_action']);
            $this->assertContains('This reformation is completed and the case is read-only. Only archiving is still available.', (array) session('case_errors'), $post['case_action']);
        }
        $this->assertSame((int) $this->a['reformer']->account_id, (int) CaseRecord::findCase($this->caseId)['assigned_reformation_coordinator_account_id']);
        $this->assertSame('Minor Offense', CaseRecord::findCase($this->caseId)['case_classification']);

        // The open request is retired, not executed.
        $this->act($this->a['head'], ['case_action' => 'approval_decision', 'approval_id' => $openRequest, 'approval_decision' => 'approve', 'review_remarks' => '']);
        $this->assertSame('Superseded', DB::table('case_approvals')->where('approval_id', $openRequest)->value('status'));
        $this->assertSame([$before[0], $before[1], 0, $before[3]], $counts(), 'No session, report or participant was added.');

        // Archive stays available for manual archiving before the automatic date.
        $this->act($this->a['head'], ['case_action' => 'archive', 'remarks' => 'Archiving early.']);
        $this->assertSame('Archived', $this->caseStatus(), json_encode(session('case_errors')));
    }

    public function test_a_completed_session_never_saves_a_next_session(): void
    {
        $this->assign(['reformation_needed' => 'respondent', 'reformation_respondents' => [$this->respondentA]]);
        $this->act($this->a['reformer'], ['case_action' => 'reformation_start']);
        $participant = (int) DB::table('reformation_participants')->where('complaint_id', $this->caseId)->value('participant_id');
        $page = $this->actingAs($this->a['reformer'])->get(route('cases.show') . '?id=' . $this->caseId)->assertOk();
        $page->assertSee('<div class="session-field" id="nextSessionFields" data-next-session-statuses="Pending,Ongoing" hidden>', false)
            ->assertSee('<input id="nextSessionDate" type="date" name="next_session_date" disabled>', false);

        $session = ['case_action' => 'reformation_activity', 'participant_id' => $participant, 'activity_name' => 'Counseling Session', 'progress_date' => date('Y-m-d'),
            'attendance' => 'Attended', 'next_session_date' => date('Y-m-d', strtotime('+7 days'))];
        $this->act($this->a['reformer'], ['progress_status' => 'Ongoing', 'remarks' => 'Continue next week.'] + $session);
        $this->act($this->a['reformer'], ['progress_status' => 'Completed', 'remarks' => 'All goals met.'] + $session);
        $saved = DB::table('reformation_records')->where('complaint_id', $this->caseId)->orderBy('reformation_record_id')->pluck('next_session_date', 'progress_status')->all();
        $this->assertSame(['Ongoing' => date('Y-m-d', strtotime('+7 days')), 'Completed' => null], $saved);
    }
}
