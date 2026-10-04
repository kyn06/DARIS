<?php

namespace Tests\Feature;

use App\Models\CaseRecord;
use App\Models\ComplaintAccountLink;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Staff-assisted complaint submission, end to end.
 *
 * The app's SQL is MySQL-specific (GET_LOCK, REGEXP), so this runs against the
 * local MySQL development database inside a transaction that is rolled back.
 * Opt-in, so the default SQLite suite is unaffected:
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=StaffAssistedComplaintTest
 */
class StaffAssistedComplaintTest extends TestCase
{
    use DatabaseTransactions;

    private array $accounts = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || DB::connection()->getDatabaseName() !== 'daris_dev') {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        // APP_URL points at the XAMPP sub-folder; the test client serves from the root.
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');

        foreach (['staff' => 'sdru-staff', 'head' => 'head-of-sdru', 'coordinator' => 'coordinator', 'student' => 'student', 'other_student' => 'student'] as $key => $role) {
            $this->accounts[$key] = $this->account($role, $key);
        }
    }

    private function account(string $role, string $key): User
    {
        $id = DB::table('accounts')->insertGetId([
            'first_name' => 'Test', 'last_name' => ucfirst(str_replace('_', '', $key)),
            'email' => 'sa-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test',
            'address' => 'Test', 'role' => $role, 'status' => 'active',
            'student_number' => $role === 'student' ? '26-' . random_int(10000, 99999) : null,
        ]);

        return User::findOrFail($id);
    }

    private function encodePayload(array $overrides = []): array
    {
        return array_merge([
            'submission_token' => session('staff_complaint_token'),
            'complaint_source' => 'Walk-in',
            'received_date' => date('Y-m-d', strtotime('-1 day')),
            'received_time' => '09:30',
            'complainant_type' => 'Private Individual',
            'complainant_name' => 'Juana Dela Cruz',
            'complainant_age' => '45',
            'complainant_contact' => '09171234567',
            'complainant_email' => 'juana.walkin@example.test',
            'incident_datetime' => date('Y-m-d', strtotime('-2 days')) . 'T14:00',
            'incident_location' => 'Main Gate',
            'complaint_details' => 'Encoded walk-in complaint for testing.',
            'respondent_unknown' => '1',
            'witness_none' => '1',
            'has_evidence' => 'no',
            'confirm_read_back' => '1',
            'confirm_privacy_notice' => '1',
        ], $overrides);
    }

    /** Encodes a complaint as staff; returns [complaint row, claim code]. */
    private function encode(array $overrides = []): array
    {
        $this->actingAs($this->accounts['staff'])->get(route('cases.encode'))->assertOk();
        $response = $this->post(route('cases.encode'), $this->encodePayload($overrides));
        $response->assertRedirect();
        $receipt = session('encode_receipt');
        $this->assertIsArray($receipt, 'Encoding did not reach the receipt: ' . json_encode(session('staff_complaint_errors')) . json_encode(session('staff_complaint_field_errors')));

        return [CaseRecord::findCase($receipt['complaint_id']), (string) $receipt['claim_code']];
    }

    public function test_only_sdru_staff_can_open_the_encode_form(): void
    {
        $this->actingAs($this->accounts['staff'])->get(route('cases.encode'))->assertOk()->assertSee('Intake Details');
        foreach (['head', 'coordinator', 'student'] as $key) {
            $this->actingAs($this->accounts[$key])->get(route('cases.encode'))->assertForbidden();
        }
        $this->actingAs($this->accounts['staff'])->get(route('cases.index'))->assertSee('Encode Complaint');
        $this->actingAs($this->accounts['head'])->get(route('cases.index'))->assertDontSee('Encode Complaint');
    }

    public function test_encoding_creates_a_pending_verification_case_without_a_complainant_account(): void
    {
        [$case, $code] = $this->encode();

        $this->assertSame('Staff-Assisted', $case['case_source']);
        $this->assertSame('Submitted', $case['status'], 'Stored as Submitted; SDRU sees it as Pending Verification.');
        $this->assertNull($case['submitted_by_account_id']);
        $this->assertSame((int) $this->accounts['staff']->account_id, (int) $case['encoded_by_account_id']);
        $this->assertSame('Walk-in', $case['intake_channel']);
        $this->assertSame(date('Y-m-d', strtotime('-1 day')) . ' 09:30:00', $case['received_at']);
        $this->assertSame('Juana Dela Cruz', $case['complainant_name']);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{5}-[A-Z2-9]{5}$/', $code);
        $this->assertDatabaseHas('case_history', ['complaint_id' => $case['complaint_id'], 'action' => 'Complaint Encoded by Staff', 'new_status' => 'Submitted']);
        $this->assertDatabaseHas('notifications', ['account_id' => $this->accounts['head']->account_id, 'type' => 'staff_complaint_encoded']);
        $this->assertDatabaseHas('audit_logs', ['account_id' => $this->accounts['staff']->account_id, 'action' => 'Staff-Assisted Complaint Encoded']);
        $this->assertDatabaseMissing('complaint_account_links', ['complaint_id' => $case['complaint_id'], 'code_hash' => $code]);

        $this->get(route('cases.encode_receipt') . '?id=' . $case['complaint_id'])->assertOk()->assertSee($case['case_number']);
    }

    public function test_encoded_case_is_listed_with_online_cases_and_filterable_by_source(): void
    {
        [$case] = $this->encode();
        $this->actingAs($this->accounts['head']);

        $all = $this->getJson(route('cases.index') . '?ajax=1')->json('cases');
        $this->assertContains($case['case_number'], array_column($all, 'case_number'));
        $staffOnly = $this->getJson(route('cases.index') . '?ajax=1&case_source=staff_assisted')->json('cases');
        $this->assertContains($case['case_number'], array_column($staffOnly, 'case_number'));
        $this->assertSame(['Staff-Assisted'], array_values(array_unique(array_column($staffOnly, 'case_source'))));
        $onlineOnly = $this->getJson(route('cases.index') . '?ajax=1&case_source=online')->json('cases');
        $this->assertNotContains($case['case_number'], array_column($onlineOnly, 'case_number'));

        $this->get(route('cases.show') . '?id=' . $case['complaint_id'])->assertOk()->assertSee('Staff-Assisted Intake')->assertSee('awaiting SDRU Head verification', false);
    }

    public function test_pending_case_cannot_be_resolved_or_forwarded_before_verification(): void
    {
        [$case] = $this->encode();
        $show = route('cases.show') . '?id=' . $case['complaint_id'];

        $this->actingAs($this->accounts['staff'])->post($show, ['case_action' => 'resolve', 'outcome' => 'x']);
        $this->actingAs($this->accounts['head'])->post($show, ['case_action' => 'forward_to_respondents']);
        $this->assertSame('Submitted', CaseRecord::findCase($case['complaint_id'])['status']);
    }

    public function test_head_verification_by_assignment_moves_case_to_verified(): void
    {
        [$case] = $this->encode();
        $this->actingAs($this->accounts['head'])->post(route('cases.show') . '?id=' . $case['complaint_id'], [
            'case_action' => 'assign', 'coordinator_account_id' => $this->accounts['coordinator']->account_id, 'remarks' => 'Verified.',
        ]);

        $after = CaseRecord::findCase($case['complaint_id']);
        // Verification does not start the investigation; the assigned coordinator does that.
        $this->assertSame('Verified', $after['status']);
        $this->assertSame((int) $this->accounts['coordinator']->account_id, (int) $after['assigned_coordinator_account_id']);
        $this->assertDatabaseHas('case_history', ['complaint_id' => $case['complaint_id'], 'action' => 'Complaint Verified', 'previous_status' => 'Submitted', 'new_status' => 'Verified']);
    }

    public function test_return_for_revision_goes_to_encoder_and_staff_revision_returns_to_pending_verification(): void
    {
        [$case] = $this->encode();
        $this->actingAs($this->accounts['head'])->post(route('cases.show') . '?id=' . $case['complaint_id'], [
            'case_action' => 'return', 'remarks' => 'Clarify the location.', 'revision_fields' => ['incident_location'],
        ]);
        $this->assertSame('Returned for Revision', CaseRecord::findCase($case['complaint_id'])['status']);
        $this->assertDatabaseHas('notifications', ['account_id' => $this->accounts['staff']->account_id, 'type' => 'staff_complaint_returned']);

        $revise = route('cases.encode_revise') . '?id=' . $case['complaint_id'];
        $this->actingAs($this->accounts['staff'])->get($revise)->assertOk();
        $this->post($revise, ['incident_location' => 'Main Gate, guard house', 'revision_confirmation' => '1'])->assertRedirect();

        $after = CaseRecord::findCase($case['complaint_id']);
        $this->assertSame('Submitted', $after['status']);
        $this->assertSame('Main Gate, guard house', $after['incident_location']);
        // The complainant-side revise page is not reachable for an unlinked case.
        $this->actingAs($this->accounts['student'])->get(route('complaints.revise') . '?id=' . $case['complaint_id'])->assertForbidden();
    }

    public function test_claim_code_links_only_a_matching_account(): void
    {
        $student = $this->accounts['student'];
        [$case, $code] = $this->encode(['complainant_email' => $student->email]);
        $link = route('complaints.link');

        // Wrong code: generic failure, attempt counted.
        $this->actingAs($student)->post($link, ['link_action' => 'claim', 'case_number' => $case['case_number'], 'claim_code' => 'AAAAA-AAAAA']);
        $this->assertNull(CaseRecord::findCase($case['complaint_id'])['submitted_by_account_id']);
        $this->assertSame(1, (int) ComplaintAccountLink::activeClaimCode($case['complaint_id'])['failed_attempts']);

        // Right code, but an account that does not match the recorded complainant.
        $this->actingAs($this->accounts['other_student'])->post($link, ['link_action' => 'claim', 'case_number' => $case['case_number'], 'claim_code' => $code]);
        $this->assertNull(CaseRecord::findCase($case['complaint_id'])['submitted_by_account_id']);

        // Right code and matching account (code typed in lower case without the dash).
        $this->actingAs($student)->post($link, ['link_action' => 'claim', 'case_number' => $case['case_number'], 'claim_code' => strtolower(str_replace('-', '', $code))])
            ->assertRedirect(route('complaints.my_cases'));
        $after = CaseRecord::findCase($case['complaint_id']);
        $this->assertSame((int) $student->account_id, (int) $after['submitted_by_account_id']);
        $this->assertNotNull($after['complainant_linked_at']);
        $this->assertNull(ComplaintAccountLink::activeClaimCode($case['complaint_id']));
        $this->get(route('complaints.case_details') . '?id=' . $case['complaint_id'])->assertOk();

        // A used code cannot be replayed by anyone.
        $this->actingAs($this->accounts['other_student'])->post($link, ['link_action' => 'claim', 'case_number' => $case['case_number'], 'claim_code' => $code]);
        $this->assertSame((int) $student->account_id, (int) CaseRecord::findCase($case['complaint_id'])['submitted_by_account_id']);
    }

    public function test_matching_account_gets_a_link_request_it_must_confirm(): void
    {
        $student = $this->accounts['student'];
        [$case] = $this->encode(['complainant_type' => 'Student', 'complainant_email' => '', 'complainant_student_no' => $student->student_number,
            'complainant_college' => \App\Helpers\Colleges::all()[0],
            'complainant_course' => \App\Helpers\Courses::forCollege(\App\Helpers\Colleges::all()[0])[0],
            'complainant_section' => array_values(\App\Helpers\Courses::sections())[0][0]]);

        $this->assertNull($case['submitted_by_account_id']);
        $invites = ComplaintAccountLink::pendingInvitesForAccount((int) $student->account_id);
        $this->assertCount(1, $invites);
        $this->assertDatabaseHas('notifications', ['account_id' => $student->account_id, 'type' => 'complaint_link_request']);

        // Another account cannot accept someone else's request.
        $this->actingAs($this->accounts['other_student'])->post(route('complaints.link'), ['link_action' => 'accept_invite', 'link_id' => $invites[0]['link_id']]);
        $this->assertNull(CaseRecord::findCase($case['complaint_id'])['submitted_by_account_id']);

        $this->actingAs($student)->post(route('complaints.link'), ['link_action' => 'accept_invite', 'link_id' => $invites[0]['link_id']])
            ->assertRedirect(route('complaints.my_cases'));
        $this->assertSame((int) $student->account_id, (int) CaseRecord::findCase($case['complaint_id'])['submitted_by_account_id']);
        $this->get(route('complaints.my_cases'))->assertOk()->assertSee($case['case_number'])->assertSee('Link a Complaint');
    }

    public function test_link_page_lists_requests_for_the_signed_in_account_only(): void
    {
        $student = $this->accounts['student'];
        [$case] = $this->encode(['complainant_email' => $student->email]);

        $this->actingAs($student)->get(route('complaints.link'))->assertOk()->assertSee($case['case_number'])->assertSee('This Is Mine');
        $this->actingAs($this->accounts['other_student'])->get(route('complaints.link'))->assertOk()->assertDontSee($case['case_number']);
    }

    public function test_parent_guardian_source_requires_delivery_channel_and_reporter(): void
    {
        $this->actingAs($this->accounts['staff'])->get(route('cases.encode'));
        $this->post(route('cases.encode'), $this->encodePayload(['complaint_source' => 'Parent/Guardian']))
            ->assertRedirect(route('cases.encode'));
        $fields = session('staff_complaint_field_errors');
        $this->assertArrayHasKey('delivery_channel', $fields);
        $this->assertArrayHasKey('reporter_name', $fields);

        [$case] = $this->encode(['complaint_source' => 'Parent/Guardian', 'delivery_channel' => 'Letter',
            'reporter_name' => 'Pedro Dela Cruz', 'reporter_relationship' => 'Parent']);
        $this->assertSame('Letter', $case['intake_channel']);
        $this->assertSame(1, (int) $case['reported_on_behalf']);
        $this->assertSame('Parent', $case['reporter_relationship']);
    }

    public function test_possible_duplicate_requires_confirmation(): void
    {
        $this->encode();
        $this->get(route('cases.encode'));
        $this->post(route('cases.encode'), $this->encodePayload(['submission_token' => session('staff_complaint_token')]))->assertRedirect(route('cases.encode'));
        $this->assertNotEmpty(session('staff_complaint_duplicates'));

        [$second] = $this->encode(['confirm_not_duplicate' => '1']);
        $this->assertSame('Submitted', $second['status']);
    }

    public function test_online_submission_is_submitted(): void
    {
        $student = $this->accounts['student'];
        $this->actingAs($student)->get(route('complaints.create'))->assertOk();
        $this->post(route('complaints.create'), [
            'submission_token' => session('complaint_submission_token'),
            'complainant_type' => 'Private Individual', 'complainant_name' => 'Online Person', 'complainant_age' => '30',
            'complainant_email' => 'online.person@example.test', 'complainant_contact' => '09181234567',
            'incident_datetime' => date('Y-m-d', strtotime('-1 day')) . 'T10:00', 'incident_location' => 'Library',
            'complaint_details' => 'Online complaint.', 'respondent_unknown' => '1', 'witness_none' => '1', 'has_evidence' => 'no',
        ])->assertRedirect(route('complaints.create'));
        $this->assertStringContainsString('Case Number', (string) session('complaint_success'), json_encode(session('complaint_errors')));

        $row = (array) DB::table('complaints')->where('submitted_by_account_id', $student->account_id)->orderByDesc('complaint_id')->first();
        $this->assertSame('Submitted', $row['status']);
        $this->assertSame('Online Submission', $row['case_source']);
        $this->assertNull($row['encoded_by_account_id']);
    }
}
