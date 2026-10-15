<?php

namespace Tests\Feature;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Intake and investigation start: a new complaint is stored as Submitted (the complainant sees
 * "Complaint Submitted", SDRU sees "Pending Verification"); the Head's verification (assigning a
 * discipline coordinator) makes it Verified; only the assigned coordinator's Start Investigation
 * makes it Under Investigation and unlocks Add Case Update / Forward. Also: the login page links
 * to the public Privacy Policy page.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=InvestigationWorkflowTest
 */
class InvestigationWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private array $a = [];
    private string $college;
    private string $course;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        $this->college = Colleges::all()[0];
        $this->course = Courses::forCollege($this->college)[0];
        foreach (['head' => 'head-of-sdru', 'staff' => 'sdru-staff', 'coordinator' => 'coordinator', 'other_coordinator' => 'coordinator',
                     'reformer' => 'reformation-coordinator', 'student' => 'student'] as $key => $role) {
            $this->a[$key] = User::findOrFail(DB::table('accounts')->insertGetId([
                'first_name' => 'Inv', 'last_name' => ucfirst(str_replace('_', '', $key)), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'iw-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000',
                'student_number' => $role === 'student' ? '26-' . random_int(10000, 99999) : null, 'birthday' => '2004-01-01',
                'college' => $role === 'student' ? $this->college : null, 'course' => $role === 'student' ? $this->course : null, 'section' => $role === 'student' ? '4-2' : null,
            ]));
        }
    }

    private function submitOnline(): int
    {
        $this->actingAs($this->a['student'])->get(route('complaints.create'))->assertOk();
        $this->post(route('complaints.create'), [
            'submission_token' => session('complaint_submission_token'),
            'complainant_type' => 'Student', 'complainant_age' => '20', 'complainant_gender' => 'Female',
            'complainant_name' => 'Inv Student', 'complainant_email' => $this->a['student']->email,
            'complainant_student_no' => '26-11111', 'complainant_college' => $this->college, 'complainant_course' => $this->course,
            'complainant_section' => '4-2', 'complainant_contact' => '09181234567',
            'incident_datetime' => date('Y-m-d', strtotime('-1 day')) . 'T10:00', 'incident_location' => 'Library',
            'complaint_details' => 'Investigation workflow test.', 'has_evidence' => 'no',
            'respondent_identity' => ['n1' => 'unknown'], 'respondent_description' => ['n1' => 'Tall, red jacket.'], 'respondent_observed_sex' => ['n1' => 'Male'],
            'witness_mode' => 'none',
        ])->assertRedirect(route('complaints.create'));
        $this->assertStringContainsString('Case Number', (string) session('complaint_success'),
            json_encode(session('complaint_errors')) . json_encode(session('complaint_field_errors')));

        return (int) DB::table('complaints')->where('submitted_by_account_id', $this->a['student']->account_id)->orderByDesc('complaint_id')->value('complaint_id');
    }

    private function act(string $who, int $caseId, array $post)
    {
        return $this->actingAs($this->a[$who])->post(route('cases.show') . '?id=' . $caseId, $post);
    }

    private function page(string $who, int $caseId)
    {
        return $this->actingAs($this->a[$who])->get(route('cases.show') . '?id=' . $caseId)->assertOk();
    }

    private function caseStatus(int $caseId): string
    {
        return (string) CaseRecord::findCase($caseId)['status'];
    }

    private function verify(int $caseId): void
    {
        $this->act('head', $caseId, ['case_action' => 'assign', 'coordinator_account_id' => $this->a['coordinator']->account_id, 'remarks' => 'Verified.']);
    }

    public function test_new_complaint_stays_submitted_with_role_specific_labels(): void
    {
        $caseId = $this->submitOnline();
        $this->assertSame(CaseRecord::STATUS_SUBMITTED, $this->caseStatus($caseId));
        $this->get(route('complaints.create'))->assertSee('Current Status <strong>Complaint Submitted</strong>', false);

        // Complainant: "Complaint Submitted" in Case Details and Track My Cases, never "Pending Verification".
        $this->get(route('complaints.case_details') . '?id=' . $caseId)->assertOk()
            ->assertSee('Complaint Submitted')->assertDontSee('Pending Verification')->assertDontSee('<div class="value">Under Investigation</div>', false);
        $this->get(route('complaints.my_cases'))->assertOk()->assertSee('"status_label":"Complaint Submitted"', false)->assertDontSee('Pending Verification');

        // SDRU: the same stored status reads "Pending Verification".
        $this->page('head', $caseId)->assertSee('id="caseStatusPill">Pending Verification</span>', false)->assertDontSee('<span class="status-pill">Complaint Submitted', false);
        $this->page('staff', $caseId)->assertSee('Pending Verification');
        $this->actingAs($this->a['head'])->get(route('cases.index'))->assertOk()->assertSee('Pending Verification')
            ->assertSee('<option value="Submitted"', false);

        // Before verification nobody can forward it or start the investigation.
        $this->act('head', $caseId, ['case_action' => 'forward_to_respondents']);
        $this->assertContains('This complaint is awaiting SDRU Head verification. Assign a discipline coordinator to verify it first.', (array) session('case_errors'));
        $this->act('head', $caseId, ['case_action' => 'start_investigation']);
        $this->assertSame(CaseRecord::STATUS_SUBMITTED, $this->caseStatus($caseId));
    }

    public function test_verification_sets_verified_and_assignment_does_not_start_the_investigation(): void
    {
        $caseId = $this->submitOnline();
        $this->page('head', $caseId)->assertSee('id="openAssignModal"', false);
        $this->verify($caseId);
        $case = CaseRecord::findCase($caseId);
        $this->assertSame([CaseRecord::STATUS_VERIFIED, (int) $this->a['coordinator']->account_id, null],
            [$case['status'], (int) $case['assigned_coordinator_account_id'], $case['investigation_started_at']], json_encode(session('case_errors')));
        $this->assertDatabaseHas('case_history', ['complaint_id' => $caseId, 'action' => 'Complaint Verified',
            'previous_status' => CaseRecord::STATUS_SUBMITTED, 'new_status' => CaseRecord::STATUS_VERIFIED]);
        $this->assertDatabaseMissing('case_history', ['complaint_id' => $caseId, 'new_status' => 'Under Investigation']);
        $this->assertSame(1, DB::table('notifications')->where('account_id', $this->a['student']->account_id)
            ->where('message', 'like', '%is now Verified.%')->count());
        $this->actingAs($this->a['student'])->get(route('complaints.case_details') . '?id=' . $caseId)->assertSee('<div class="value">Verified</div>', false);

        // Once assigned, the Assign button is replaced by the coordinator's name, on every visit.
        foreach ([1, 2] as $visit) {
            $this->page('head', $caseId)->assertDontSee('id="openAssignModal"', false)
                ->assertSeeInOrder(['<div class="muted"><i class="bi bi-person-check"></i> Discipline Coordinator</div>', '<strong>Inv Coordinator</strong>'], false);
        }

        // A direct second assignment is refused: same coordinator, same status, no new history.
        $historyCount = DB::table('case_history')->where('complaint_id', $caseId)->count();
        $this->act('head', $caseId, ['case_action' => 'assign', 'coordinator_account_id' => $this->a['other_coordinator']->account_id, 'remarks' => 'Again.']);
        $this->assertContains('This case is already assigned to a discipline coordinator.', (array) session('case_errors'));
        $case = CaseRecord::findCase($caseId);
        $this->assertSame([CaseRecord::STATUS_VERIFIED, (int) $this->a['coordinator']->account_id], [$case['status'], (int) $case['assigned_coordinator_account_id']]);
        $this->assertSame($historyCount, DB::table('case_history')->where('complaint_id', $caseId)->count());
    }

    public function test_only_start_investigation_is_offered_and_direct_requests_cannot_bypass_it(): void
    {
        $caseId = $this->submitOnline();
        $this->verify($caseId);

        // Coordinator's Investigation panel: only Start Investigation (with the SweetAlert confirmation), on every visit.
        foreach ([1, 2] as $visit) {
            $this->page('coordinator', $caseId)->assertSee('value="start_investigation"', false)->assertSee('data-swal-confirm="Start the investigation', false)
                ->assertDontSee('id="openUpdateModal"', false)->assertDontSee('id="openForwardModal"', false);
        }

        // Direct requests before the start are refused and change nothing.
        $this->act('coordinator', $caseId, ['case_action' => 'case_update', 'update_type' => 'other', 'update_type_other' => 'Note', 'details' => 'Early.']);
        $this->assertContains('Start the investigation before adding case updates.', (array) session('case_errors'));
        $this->act('coordinator', $caseId, ['case_action' => 'forward_to_respondents']);
        $this->assertContains('The assigned discipline coordinator must start the investigation before the case can be forwarded or respondents managed.', (array) session('case_errors'));
        $this->assertSame(0, DB::table('case_approvals')->where('complaint_id', $caseId)->count());
        $this->assertSame(0, DB::table('case_updates')->where('complaint_id', $caseId)->count());

        // Only the assigned discipline coordinator can start it.
        foreach (['head', 'staff', 'other_coordinator', 'reformer'] as $who) {
            $this->act($who, $caseId, ['case_action' => 'start_investigation']);
            $this->assertSame(CaseRecord::STATUS_VERIFIED, $this->caseStatus($caseId), $who);
            $this->assertNotEmpty((array) session('case_errors'), $who . ' was refused with an error');
        }
        $this->act('head', $caseId, ['case_action' => 'start_investigation']);
        $this->assertContains('Only the assigned discipline coordinator can start the investigation.', (array) session('case_errors'));
        $this->assertSame(0, DB::table('case_history')->where('complaint_id', $caseId)->where('action', 'Investigation Started')->count());
    }

    public function test_start_investigation_changes_status_records_it_once_and_unlocks_the_actions(): void
    {
        $caseId = $this->submitOnline();
        $this->verify($caseId);

        $this->act('coordinator', $caseId, ['case_action' => 'start_investigation']);
        $case = CaseRecord::findCase($caseId);
        $this->assertSame(['Under Investigation', (int) $this->a['coordinator']->account_id], [$case['status'], (int) $case['investigation_started_by_account_id']], json_encode(session('case_errors')));
        $this->assertNotNull($case['investigation_started_at']);
        $this->assertDatabaseHas('case_history', ['complaint_id' => $caseId, 'action' => 'Investigation Started', 'previous_status' => CaseRecord::STATUS_VERIFIED,
            'new_status' => 'Under Investigation', 'created_by_account_id' => $this->a['coordinator']->account_id]);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'Investigation Started')->where('description', 'like', '%' . $case['case_number'] . '%')->exists());
        $this->assertSame(1, DB::table('notifications')->where('account_id', $this->a['head']->account_id)->where('type', 'investigation_started')->count());

        // A second start is refused: no duplicate history, status unchanged.
        $this->act('coordinator', $caseId, ['case_action' => 'start_investigation']);
        $this->assertContains('The investigation has already been started for this case.', (array) session('case_errors'));
        $this->assertSame(1, DB::table('case_history')->where('complaint_id', $caseId)->where('action', 'Investigation Started')->count());

        // Start Investigation is replaced by Add Case Update and Forward, and stays that way after a refresh.
        // Forward keeps its own requirement (a respondent who can receive it); the start alone does not enable it.
        foreach ([1, 2] as $visit) {
            $page = $this->page('coordinator', $caseId)->assertDontSee('value="start_investigation"', false)->assertSee('id="openUpdateModal"', false);
            $this->assertMatchesRegularExpression('/id="openForwardModal"[^>]*disabled title="Add a respondent with an email, or link a respondent account, before forwarding\."/', $page->getContent());
        }
        $this->actingAs($this->a['student'])->get(route('complaints.case_details') . '?id=' . $caseId)->assertSee('<div class="value">Under Investigation</div>', false);

        // Case updates are now accepted (through the coordinator's usual Head-approval request).
        $this->act('coordinator', $caseId, ['case_action' => 'case_update', 'update_type' => 'other', 'update_type_other' => 'Note', 'details' => 'Interviewed the complainant.']);
        $this->assertSame(1, DB::table('case_approvals')->where('complaint_id', $caseId)->where('action_type', 'case_update')->count(), json_encode(session('case_errors')));
    }

    public function test_existing_processed_cases_are_unaffected(): void
    {
        $caseId = DB::table('complaints')->insertGetId(['case_number' => 'IW-' . random_int(10000, 99999), 'complaint_title' => 'Processed case',
            'submitted_by_account_id' => $this->a['student']->account_id, 'complainant_name' => 'Inv Student', 'complainant_type' => 'Student',
            'case_classification' => 'Minor Offense', 'incident_datetime' => now()->subDays(20), 'incident_location' => 'Gym', 'complaint_details' => 'Old.',
            'status' => 'Under Investigation', 'assigned_coordinator_account_id' => $this->a['coordinator']->account_id, 'submitted_at' => now()->subDays(20)]);

        $this->page('coordinator', $caseId)->assertSee('id="openUpdateModal"', false)->assertSee('id="openForwardModal"', false)
            ->assertDontSee('value="start_investigation"', false);
        $this->act('coordinator', $caseId, ['case_action' => 'start_investigation']);
        $this->assertSame('Under Investigation', $this->caseStatus($caseId));
        $this->assertNull(CaseRecord::findCase($caseId)['investigation_started_at']);
        $this->assertSame(0, DB::table('case_history')->where('complaint_id', $caseId)->count());
        $this->act('coordinator', $caseId, ['case_action' => 'case_update', 'update_type' => 'other', 'update_type_other' => 'Note', 'details' => 'Still works.']);
        $this->assertSame(1, DB::table('case_approvals')->where('complaint_id', $caseId)->where('action_type', 'case_update')->count(), json_encode(session('case_errors')));

        // No "Pending Verification" rows remain in the data; every unverified complaint is stored as Submitted.
        $this->assertSame(0, DB::table('complaints')->where('status', 'Pending Verification')->count());
    }

    public function test_login_page_links_to_the_public_privacy_policy(): void
    {
        $this->get(route('auth.login'))->assertOk()
            ->assertSee('<a href="' . route('auth.privacy') . '?from=login">Privacy Policy</a>', false)
            ->assertDontSee('privacyModal', false);
        $this->assertGuest();
        $this->get(route('auth.privacy') . '?from=login')->assertOk()
            ->assertSee('<h1>Privacy Policy</h1>', false)->assertSee('Data Privacy Act of 2012')
            ->assertSee('class="legal-back" href="' . route('auth.login') . '"', false)
            ->assertSee('name="viewport"', false)->assertSee('theme-toggle', false);
        $this->get(route('auth.privacy'))->assertOk()->assertSee('class="legal-back" href="' . route('auth.create_acc') . '"', false);
    }
}
