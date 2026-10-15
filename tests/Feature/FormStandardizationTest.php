<?php

namespace Tests\Feature;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Models\CaseRecord;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * System-wide form standardization: Sex (Male/Female, legacy values kept),
 * typed Year & Section, unknown respondents/witnesses with identifying
 * descriptions, identification later, and revisions that never lose people.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=FormStandardizationTest
 */
class FormStandardizationTest extends TestCase
{
    use DatabaseTransactions;

    private array $accounts = [];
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
        foreach (['staff' => 'sdru-staff', 'head' => 'head-of-sdru', 'coordinator' => 'coordinator', 'reformation' => 'reformation-coordinator',
                     'student' => 'student', 'respondent' => 'respondent'] as $key => $role) {
            $this->accounts[$key] = $this->account($role, $key);
        }
    }

    private function account(string $role, string $key, array $extra = []): User
    {
        $id = DB::table('accounts')->insertGetId($extra + [
            'first_name' => 'Form', 'last_name' => ucfirst($key), 'address' => 'Test', 'role' => $role, 'status' => 'active',
            'email' => 'fs-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female',
            'phone_number' => '09170000000', 'student_number' => $role === 'student' ? '26-' . random_int(10000, 99999) : null,
            'college' => $role === 'student' ? Colleges::all()[0] : null, 'course' => $role === 'student' ? Courses::forCollege(Colleges::all()[0])[0] : null,
            'section' => $role === 'student' ? '4-2' : null, 'birthday' => '2004-01-01',
        ]);

        return User::findOrFail($id);
    }

    /** An online complaint with an unknown respondent, a known Employee then a known Student, and an unknown witness. */
    private function onlinePayload(array $overrides = []): array
    {
        return array_replace([
            'submission_token' => session('complaint_submission_token'),
            'complainant_type' => 'Student', 'complainant_age' => '20', 'complainant_gender' => 'Female',
            'complainant_name' => 'Form Student', 'complainant_email' => $this->accounts['student']->email,
            'complainant_student_no' => '26-11111', 'complainant_college' => $this->college, 'complainant_course' => $this->course,
            'complainant_section' => 'bsit 4-2', 'complainant_contact' => '09181234567',
            'incident_datetime' => date('Y-m-d', strtotime('-1 day')) . 'T10:00', 'incident_location' => 'Library',
            'complaint_details' => 'Standardization test.', 'has_evidence' => 'no',
            'respondent_identity' => ['n1' => 'unknown', 'n2' => 'known', 'n3' => 'known'],
            'respondent_description' => ['n1' => "Tall, wearing a red jacket\nand glasses."],
            'respondent_observed_sex' => ['n1' => 'Male'],
            // n2 is an Employee (its student fields are disabled, so not posted); n3 is a Student.
            'respondent_type' => ['n2' => 'Employee', 'n3' => 'Student'],
            'respondent_name' => ['n2' => 'Ella Employee', 'n3' => 'Sam Student'],
            'respondent_gender' => ['n2' => 'Female', 'n3' => 'Male'],
            'respondent_employee_no' => ['n2' => 'EMP-7'],
            'respondent_student_no' => ['n3' => '26-22222'],
            'respondent_college' => ['n3' => $this->college], 'respondent_course' => ['n3' => $this->course], 'respondent_section' => ['n3' => 'dvm 6-1'],
            'witness_mode' => 'unknown',
            'witness_identity' => ['w1' => 'unknown'],
            'witness_description' => ['w1' => 'Security guard on duty near the gate.'],
            'witness_observed_sex' => ['w1' => ''],
            'witness_statement' => ['w1' => "Was seen watching.\nDid not intervene."],
        ], $overrides);
    }

    private function submitOnline(array $overrides = []): array
    {
        $this->actingAs($this->accounts['student'])->get(route('complaints.create'))->assertOk()->assertSee('Year &amp; Section', false)->assertSee('Unknown Witness');
        $this->post(route('complaints.create'), $this->onlinePayload($overrides))->assertRedirect(route('complaints.create'));
        $this->assertStringContainsString('Case Number', (string) session('complaint_success'),
            json_encode(session('complaint_errors')) . json_encode(session('complaint_field_errors')));

        return (array) DB::table('complaints')->where('submitted_by_account_id', $this->accounts['student']->account_id)->orderByDesc('complaint_id')->first();
    }

    public function test_online_submission_saves_typed_section_unknown_people_and_keeps_mixed_type_fields_aligned(): void
    {
        $case = $this->submitOnline();
        // The student complainant's own Year & Section comes from Settings ("4-2"), not from the posted "bsit 4-2".
        $this->assertSame('4-2', $case['complainant_section']);
        $this->assertSame('Fourth Year', $case['complainant_year_level']);
        $this->assertSame($this->course . ' | 4-2', $case['complainant_course_year']);

        $respondents = CaseRecord::getRespondents($case['complaint_id']);
        $this->assertCount(3, $respondents);
        [$unknown, $employee, $student] = $respondents;
        $this->assertSame('unknown', $unknown['identity_status']);
        $this->assertSame('', $unknown['full_name']);
        $this->assertSame("Tall, wearing a red jacket\nand glasses.", $unknown['identifying_description']);
        $this->assertSame('Male', $unknown['gender'], 'Observed sex is stored as the sex.');
        $this->assertSame('EMP-7', $employee['employee_no']);
        $this->assertSame('', (string) $employee['student_no']);
        $this->assertSame('26-22222', $student['student_no'], 'The student number stays with the student even though the employee came first.');
        $this->assertSame($this->course . ' | DVM 6-1', $student['course_year']);
        $this->assertSame('Sixth Year', $student['year_level']);

        $witnesses = CaseRecord::getWitnesses($case['complaint_id']);
        $this->assertCount(1, $witnesses);
        $this->assertSame('unknown', $witnesses[0]['identity_status']);
        $this->assertSame('', $witnesses[0]['gender'], 'Observed sex "Unknown" is stored blank (reported as Unspecified).');
        $this->assertSame("Was seen watching.\nDid not intervene.", $witnesses[0]['statement']);

        $this->actingAs($this->accounts['head'])->get(route('cases.show') . '?id=' . $case['complaint_id'])->assertOk()
            ->assertSee('Unidentified respondent')->assertSee('red jacket')->assertSee('Observed Sex')->assertSee('Identify Witness');
    }

    public function test_validation_for_sex_section_and_witness_choices(): void
    {
        // The student complainant's own section and sex come from Settings: an invalid saved value is
        // reported with a pointer to Settings (posting other values does not change them).
        DB::table('accounts')->where('account_id', $this->accounts['student']->account_id)->update(['section' => '7-1', 'gender' => 'Prefer not to say']);
        $this->actingAs($this->accounts['student']->fresh())->get(route('complaints.create'));
        $this->post(route('complaints.create'), $this->onlinePayload(['complainant_section' => '4-2', 'complainant_gender' => 'Female']));
        $fields = session('complaint_field_errors');
        $this->assertSame(rtrim(Courses::SECTION_ERROR, '.') . '. Update it in Settings.', $fields['complainant_section']);
        $this->assertStringEndsWith('Update it in Settings.', $fields['complainant_gender']);
        DB::table('accounts')->where('account_id', $this->accounts['student']->account_id)->update(['section' => '4-2', 'gender' => 'Female']);
        $this->actingAs($this->accounts['student']->fresh());

        $this->get(route('complaints.create'));
        $this->post(route('complaints.create'), $this->onlinePayload(['witness_mode' => 'known', 'witness_identity' => ['w1' => 'known'], 'witness_name' => []]));
        $this->assertContains('Add at least one witness, or choose "No Witness" or "Unknown Witness".', session('complaint_errors'));

        $this->get(route('complaints.create'));
        $this->post(route('complaints.create'), $this->onlinePayload(['respondent_identity' => [], 'respondent_name' => [], 'respondent_type' => []]));
        $this->assertStringContainsString('Add at least one respondent', implode(' ', session('complaint_errors')));

        // No Witness: nothing saved even if witness fields were left in the form.
        $case = $this->submitOnline(['witness_mode' => 'none']);
        $this->assertCount(0, CaseRecord::getWitnesses($case['complaint_id']));
    }

    public function test_staff_assisted_form_uses_the_same_people_rules(): void
    {
        $this->actingAs($this->accounts['staff'])->get(route('cases.encode'))->assertOk()->assertSee('Unknown Respondent')->assertSee('Year &amp; Section', false);
        $payload = $this->onlinePayload([
            'submission_token' => session('staff_complaint_token'), 'complaint_source' => 'Walk-in', 'received_date' => date('Y-m-d', strtotime('-1 day')),
            'complainant_name' => 'Walk In Student', 'complainant_email' => 'walkin.fs@example.test',
            'confirm_read_back' => '1', 'confirm_privacy_notice' => '1',
        ]);
        $this->post(route('cases.encode'), $payload)->assertRedirect();
        $receipt = session('encode_receipt');
        $this->assertIsArray($receipt, json_encode(session('staff_complaint_errors')) . json_encode(session('staff_complaint_field_errors')));
        $respondents = CaseRecord::getRespondents($receipt['complaint_id']);
        $this->assertSame(['unknown', 'known', 'known'], array_column($respondents, 'identity_status'));
        $this->assertSame('BSIT 4-2', CaseRecord::findCase($receipt['complaint_id'])['complainant_section']);
    }

    public function test_revision_updates_people_in_place_and_never_drops_linked_or_described_people(): void
    {
        $case = $this->submitOnline();
        $complaintId = (int) $case['complaint_id'];
        $this->actingAs($this->accounts['head'])->post(route('cases.show') . '?id=' . $complaintId, [
            'case_action' => 'return', 'remarks' => 'Update respondents and witnesses.', 'revision_fields' => ['respondents', 'witnesses'],
        ]);
        [$unknown, $employee, $student] = CaseRecord::getRespondents($complaintId);
        // The employee respondent has since been linked to a DARIS account.
        DB::table('complaint_respondents')->where('respondent_id', $employee['respondent_id'])->update(['account_id' => $this->accounts['respondent']->account_id]);

        $revise = route('complaints.revise') . '?id=' . $complaintId;
        $reviseSubmit = route('complaints.revise_submit') . '?id=' . $complaintId; // where the revise form posts
        $this->actingAs($this->accounts['student'])->get($revise)->assertOk()->assertSee('red jacket')->assertSee('Ella Employee');

        // 1) Removing the linked respondent is refused and nothing changes.
        $form = \App\Http\Controllers\ComplaintController::peopleAsFormInput(CaseRecord::getRespondents($complaintId), CaseRecord::getWitnesses($complaintId));
        $withoutEmployee = $form;
        foreach ($withoutEmployee as $field => $values) {
            if (str_starts_with($field, 'respondent_') && is_array($values)) unset($withoutEmployee[$field][1]);
        }
        $this->post($reviseSubmit, $withoutEmployee + ['revision_confirmation' => '1'])->assertRedirect();
        $this->assertStringContainsString('cannot be removed', implode(' ', (array) session('revision_errors')));
        $this->assertCount(3, CaseRecord::getRespondents($complaintId));

        // 2) The complainant learns the unknown respondent's name: same row, identified, description kept.
        $form['respondent_identity'][0] = 'known';
        $form['respondent_type'][0] = 'Private Individual';
        $form['respondent_name'][0] = 'Rex Redjacket';
        $withoutSex = $form;
        $withoutSex['respondent_gender'][0] = ''; // even if the Sex field is cleared, the observed sex is kept
        $form = $withoutSex;
        $form['witness_statement'][0] = 'Updated statement.';
        $this->post($reviseSubmit, $form + ['revision_confirmation' => '1'])->assertRedirect(route('complaints.my_cases'));

        $after = CaseRecord::getRespondents($complaintId);
        $this->assertSame(array_column([$unknown, $employee, $student], 'respondent_id'), array_column($after, 'respondent_id'), 'Rows are updated in place, not re-created.');
        $this->assertSame('known', $after[0]['identity_status']);
        $this->assertSame('Rex Redjacket', $after[0]['full_name']);
        $this->assertSame("Tall, wearing a red jacket\nand glasses.", $after[0]['identifying_description']);
        $this->assertNotNull($after[0]['identified_at']);
        $this->assertSame('Male', $after[0]['gender'], 'The observed sex carries over when the person is identified.');
        $this->assertSame((int) $this->accounts['respondent']->account_id, (int) $after[1]['account_id'], 'The account link survives the revision.');
        $witness = CaseRecord::getWitnesses($complaintId)[0];
        $this->assertSame('unknown', $witness['identity_status']);
        $this->assertSame('Security guard on duty near the gate.', $witness['identifying_description']);
        $this->assertSame('Updated statement.', $witness['statement']);
    }

    public function test_sdru_identifies_unknown_people_later_and_keeps_the_original_description(): void
    {
        $case = $this->submitOnline();
        $complaintId = (int) $case['complaint_id'];
        $show = route('cases.show') . '?id=' . $complaintId;
        [$unknown] = CaseRecord::getRespondents($complaintId);
        $witness = CaseRecord::getWitnesses($complaintId)[0];

        // Respondent: through "Update Respondent Details".
        $this->actingAs($this->accounts['head'])->post($show, [
            'case_action' => 'case_update', 'update_type' => 'additional_details', 'respondent_id' => $unknown['respondent_id'],
            'respondent_type' => 'Student', 'respondent_name' => 'Ivan Identified', 'respondent_email' => 'ivan@example.test',
            'respondent_gender' => 'Male', 'respondent_section' => '3a',
        ]);
        $identified = CaseRecord::getRespondents($complaintId)[0];
        $this->assertSame('known', $identified['identity_status']);
        $this->assertSame('Ivan Identified', $identified['full_name']);
        $this->assertSame("Tall, wearing a red jacket\nand glasses.", $identified['identifying_description']);
        $this->assertSame((int) $this->accounts['head']->account_id, (int) $identified['identified_by_account_id']);
        $this->assertStringEndsWith('3-A', $identified['course_year']);

        // Witness: coordinators cannot; SDRU staff can.
        $this->actingAs($this->accounts['coordinator'])->post($show, ['case_action' => 'identify_witness', 'witness_id' => $witness['witness_id'], 'witness_type' => 'Employee', 'witness_name' => 'Gary Guard']);
        $this->assertSame('unknown', CaseRecord::getWitnesses($complaintId)[0]['identity_status']);
        $this->actingAs($this->accounts['staff'])->post($show, ['case_action' => 'identify_witness', 'witness_id' => $witness['witness_id'],
            'witness_type' => 'Employee', 'witness_name' => 'Gary Guard', 'witness_gender' => 'Male', 'witness_employee_no' => 'SG-1']);
        $after = CaseRecord::getWitnesses($complaintId)[0];
        $this->assertSame('known', $after['identity_status']);
        $this->assertSame('Gary Guard', $after['full_name']);
        $this->assertSame('Security guard on duty near the gate.', $after['identifying_description']);
        $this->assertDatabaseHas('case_history', ['complaint_id' => $complaintId, 'action' => 'Witness Identified']);

        $this->actingAs($this->accounts['head'])->get($show)->assertOk()->assertSee('Original identifying description')->assertSee('Gary Guard');
    }

    public function test_settings_offers_male_or_female_and_preserves_a_previously_recorded_value(): void
    {
        $legacy = $this->account('student', 'legacy', ['gender' => 'Prefer not to say']);
        $this->actingAs($legacy)->get(route('settings.index'))->assertOk()->assertSee('Prefer not to say (previously recorded)')->assertSee('Year &amp; Section', false);
        $profile = ['first_name' => 'Form', 'last_name' => 'Legacy', 'phone_number' => '09170000000', 'address' => 'Test', 'birthday' => '2004-01-01',
            'student_number' => $legacy->student_number, 'college' => $this->college, 'course' => $this->course, 'section' => 'bsit 5-1'];

        $this->post(route('settings.index'), $profile + ['gender' => 'Prefer not to say'])->assertOk();
        $row = (array) DB::table('accounts')->where('account_id', $legacy->account_id)->first();
        $this->assertSame('Prefer not to say', $row['gender'], 'Saving unchanged keeps the stored value.');
        $this->assertSame('BSIT 5-1', $row['section']);

        $male = $this->accounts['student'];
        $this->actingAs($male)->post(route('settings.index'), array_merge($profile, ['gender' => 'Prefer not to say', 'student_number' => $male->student_number]))->assertOk();
        $this->assertSame('Female', DB::table('accounts')->where('account_id', $male->account_id)->value('gender'), 'A new legacy value cannot be chosen.');

        $this->actingAs($legacy)->post(route('settings.index'), array_merge($profile, ['gender' => 'Female', 'section' => 'Fourth Year']))->assertOk();
        $this->assertSame('Prefer not to say', DB::table('accounts')->where('account_id', $legacy->account_id)->value('gender'), 'Invalid section blocks the whole save.');
    }

    public function test_respondents_by_sex_counts_observed_sex_of_unknown_respondents(): void
    {
        $filters = Report::normalizeFilters([]);
        $count = fn (array $data, string $label) => (int) (array_column($data['respondentsBySex'], 'total', 'label')[$label] ?? 0);
        $before = Report::getDashboardData($filters, false);
        $this->submitOnline();
        $after = Report::getDashboardData($filters, false);
        // Unknown respondent observed as Male + Sam Student (Male); Ella Employee (Female).
        $this->assertSame(2, $count($after, 'Male') - $count($before, 'Male'));
        $this->assertSame(1, $count($after, 'Female') - $count($before, 'Female'));
    }

    public function test_pages_load_for_all_six_roles(): void
    {
        $case = $this->submitOnline();
        foreach ($this->accounts as $key => $account) {
            $this->actingAs($account)->get(route('settings.index'))->assertOk()->assertSee('Sex');
            $this->get(route('dashboard'))->assertOk();
        }
        foreach (['staff', 'head'] as $key) {
            $this->actingAs($this->accounts[$key])->get(route('cases.show') . '?id=' . $case['complaint_id'])->assertOk();
            $this->get(route('cases.index'))->assertOk();
        }
        $this->actingAs($this->accounts['staff'])->get(route('legacy_cases.create'))->assertOk()->assertSee('Year &amp; Section', false);
        $this->actingAs($this->accounts['student'])->get(route('complaints.case_details') . '?id=' . $case['complaint_id'])->assertOk()->assertSee('Sex');
        $this->actingAs($this->accounts['head'])->get(route('reports.index'))->assertOk()->assertSee('<th>Sex</th>', false);
    }
}
