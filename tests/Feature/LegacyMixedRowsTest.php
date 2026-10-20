<?php

namespace Tests\Feature;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Models\CaseRecord;
use App\Models\LegacyCase;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Migrated Cases: respondent/witness rows of mixed types keep their own
 * details. Posts mirror the browser: each row's fields are keyed
 * (respondent_x[key]) and hidden type-specific fields are not submitted.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=LegacyMixedRowsTest
 */
class LegacyMixedRowsTest extends TestCase
{
    use DatabaseTransactions;

    private User $staff;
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
        $id = DB::table('accounts')->insertGetId(['first_name' => 'Legacy', 'last_name' => 'Staff', 'address' => 'Test', 'role' => 'sdru-staff',
            'status' => 'active', 'email' => 'lm-test-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000']);
        $this->staff = User::findOrFail($id);
        $this->college = Colleges::all()[0];
        $this->course = Courses::forCollege($this->college)[0];
    }

    /** Employee first, then Student, Private Individual and Other: the order that used to shift values. */
    private function mixedPeople(): array
    {
        return [
            'has_respondents' => 'yes',
            'respondent_type' => ['a' => 'Employee', 'b' => 'Student', 'c' => 'Private Individual', 'd' => 'Other'],
            'respondent_name' => ['a' => 'Emma Employee', 'b' => 'Sam Student', 'c' => 'Pia Private', 'd' => 'Otto Other'],
            'respondent_gender' => ['a' => 'Female', 'b' => 'Male', 'c' => 'Female', 'd' => 'Male'],
            'respondent_employee_no' => ['a' => 'EMP-1'], 'respondent_department' => ['a' => 'Office of Admissions'], 'respondent_position' => ['a' => 'Clerk'],
            'respondent_student_no' => ['b' => '26-0002'], 'respondent_college' => ['b' => $this->college], 'respondent_course' => ['b' => $this->course],
            'respondent_section' => ['b' => 'bsit 4-2'],
            'respondent_affiliation' => ['c' => 'Parents association', 'd' => 'Public market'],
            'respondent_type_other' => ['d' => 'Ambulant vendor'],
            'respondent_contact' => ['a' => '09170000001', 'b' => '09170000002', 'c' => '', 'd' => ''],
            'respondent_details' => ['a' => 'A details', 'b' => 'B details', 'c' => '', 'd' => 'D details'],
            'has_witnesses' => 'yes',
            'witness_type' => ['x' => 'Employee', 'y' => 'Student'],
            'witness_name' => ['x' => 'Wes Worker', 'y' => 'Wanda Student'],
            'witness_employee_no' => ['x' => 'EMP-9'], 'witness_position' => ['x' => 'Guard'],
            'witness_student_no' => ['y' => '26-0008'], 'witness_college' => ['y' => $this->college], 'witness_course' => ['y' => $this->course],
            'witness_section' => ['y' => '3a'],
            'witness_statement' => ['x' => 'Saw it.', 'y' => 'Heard it.'],
        ];
    }

    private function createCase(array $people): array
    {
        $caseNumber = 'LM-' . random_int(10000, 99999);
        $this->actingAs($this->staff)->get(route('legacy_cases.create'))->assertOk();
        $this->post(route('legacy_cases.index'), ['legacy_action' => 'create', 'case_number' => $caseNumber, 'case_classification' => 'Other',
            'custom_classification' => 'Mixed rows test', 'complainant_name' => 'Carla Complainant', 'complainant_type' => 'Private Individual',
            'status' => 'Resolved', 'has_evidence' => 'no', 'has_hearings' => 'no'] + $people);
        $row = DB::table('complaints')->where('case_number', $caseNumber)->first();
        $this->assertNotNull($row, json_encode(session('legacy_case_errors')));

        return (array) $row;
    }

    private function byName(array $rows): array
    {
        return array_column($rows, null, 'full_name');
    }

    public function test_create_keeps_each_persons_details_on_their_own_row(): void
    {
        $case = $this->createCase($this->mixedPeople());
        $respondents = $this->byName(CaseRecord::getRespondents($case['complaint_id']));

        $this->assertSame(['EMP-1', 'Office of Admissions', 'Clerk'], [$respondents['Emma Employee']['employee_no'], $respondents['Emma Employee']['office_department'], $respondents['Emma Employee']['position']]);
        $this->assertNull($respondents['Emma Employee']['student_no']);
        $this->assertSame('26-0002', $respondents['Sam Student']['student_no'], 'The student number belongs to the student, not the employee listed before them.');
        $this->assertSame($this->course . ' | BSIT 4-2', $respondents['Sam Student']['course_year']);
        $this->assertNull($respondents['Sam Student']['employee_no']);
        $this->assertSame('Parents association', $respondents['Pia Private']['affiliation']);
        $this->assertSame(['Other', 'Ambulant vendor', 'Public market'], [$respondents['Otto Other']['respondent_type'], $respondents['Otto Other']['respondent_type_other'], $respondents['Otto Other']['affiliation']]);
        $this->assertSame('09170000002', $respondents['Sam Student']['contact_info']);

        $witnesses = $this->byName(CaseRecord::getWitnesses($case['complaint_id']));
        $this->assertSame(['EMP-9', 'Guard', null], [$witnesses['Wes Worker']['employee_no'], $witnesses['Wes Worker']['position'], $witnesses['Wes Worker']['student_no']]);
        $this->assertSame(['26-0008', $this->course . ' | 3-A'], [$witnesses['Wanda Student']['student_no'], $witnesses['Wanda Student']['course_year']]);
    }

    public function test_edit_shows_every_stored_detail_and_saving_keeps_them(): void
    {
        $case = $this->createCase($this->mixedPeople());
        DB::table('complaints')->where('complaint_id', $case['complaint_id'])->update(['migration_review_status' => LegacyCase::REVIEW_RETURNED]);

        $edit = $this->get(route('legacy_cases.edit') . '?id=' . $case['complaint_id'])->assertOk();
        foreach (['EMP-1', 'Office of Admissions', '26-0002', 'BSIT 4-2', 'Parents association', 'Ambulant vendor', 'EMP-9', 'Guard', '26-0008', '3-A'] as $value) {
            $edit->assertSee($value);
        }
        // The department is a list choice: the stored one is the selected option.
        $this->assertMatchesRegularExpression('/<option value="Office of Admissions"[^>]*\bselected\b/', $edit->getContent());
        // Rows are keyed per person on the edit form.
        $edit->assertSee('name="respondent_student_no[s1]"', false);
        $edit->assertSee('name="witness_student_no[s1]"', false);

        // Save the form as a browser would: s0..s3 respondents (only visible fields), s0..s1 witnesses,
        // removing Pia (s2) and adding a new Employee respondent (n1).
        $people = [
            'has_respondents' => 'yes',
            'respondent_type' => ['s0' => 'Employee', 's1' => 'Student', 's3' => 'Other', 'n1' => 'Employee'],
            'respondent_name' => ['s0' => 'Emma Employee', 's1' => 'Sam Student', 's3' => 'Otto Other', 'n1' => 'Ned New'],
            'respondent_employee_no' => ['s0' => 'EMP-1', 'n1' => 'EMP-2026'], 'respondent_department' => ['s0' => 'Office of Admissions'], 'respondent_position' => ['s0' => 'Clerk'],
            'respondent_student_no' => ['s1' => '26-0002'], 'respondent_college' => ['s1' => $this->college], 'respondent_course' => ['s1' => $this->course],
            'respondent_section' => ['s1' => 'BSIT 4-2'], 'respondent_affiliation' => ['s3' => 'Public market'], 'respondent_type_other' => ['s3' => 'Ambulant vendor'],
            'has_witnesses' => 'yes',
            'witness_type' => ['s0' => 'Employee', 's1' => 'Student'], 'witness_name' => ['s0' => 'Wes Worker', 's1' => 'Wanda Student'],
            'witness_employee_no' => ['s0' => 'EMP-9'], 'witness_position' => ['s0' => 'Guard'],
            'witness_student_no' => ['s1' => '26-0008'], 'witness_college' => ['s1' => $this->college], 'witness_course' => ['s1' => $this->course], 'witness_section' => ['s1' => '3-A'],
            'witness_statement' => ['s0' => 'Saw it.', 's1' => 'Heard it (edited).'],
        ];
        $this->post(route('legacy_cases.index'), ['legacy_action' => 'update', 'complaint_id' => $case['complaint_id'], 'case_number' => $case['case_number'],
            'case_classification' => 'Other', 'custom_classification' => 'Mixed rows test', 'complainant_name' => 'Carla Complainant',
            'complainant_type' => 'Private Individual', 'status' => 'Resolved', 'has_evidence' => 'no', 'has_hearings' => 'no', 'update_remarks' => 'Edited.'] + $people);
        $this->assertEmpty(session('legacy_case_errors'), json_encode(session('legacy_case_errors')));

        $respondents = $this->byName(CaseRecord::getRespondents($case['complaint_id']));
        $names = array_keys($respondents);
        sort($names);
        $this->assertSame(['Emma Employee', 'Ned New', 'Otto Other', 'Sam Student'], $names, 'Pia was removed and Ned added.');
        $this->assertSame('EMP-2026', $respondents['Ned New']['employee_no']);
        $this->assertSame('26-0002', $respondents['Sam Student']['student_no']);
        $this->assertSame('Ambulant vendor', $respondents['Otto Other']['respondent_type_other']);
        $witnesses = $this->byName(CaseRecord::getWitnesses($case['complaint_id']));
        $this->assertSame(['26-0008', $this->course . ' | 3-A', 'Heard it (edited).'], [$witnesses['Wanda Student']['student_no'], $witnesses['Wanda Student']['course_year'], $witnesses['Wanda Student']['statement']]);
        $this->assertSame(['EMP-9', 'Guard'], [$witnesses['Wes Worker']['employee_no'], $witnesses['Wes Worker']['position']], 'Witness details the old edit form did not show are kept.');
    }

    public function test_failed_save_and_draft_restore_keep_rows_with_their_details(): void
    {
        $people = $this->mixedPeople();
        // A failed create (missing case number) shows the posted rows again, each with its own details.
        $this->actingAs($this->staff)->get(route('legacy_cases.create'));
        $this->post(route('legacy_cases.index'), ['legacy_action' => 'create', 'complainant_type' => 'Private Individual', 'status' => 'Resolved',
            'case_classification' => 'Other', 'custom_classification' => 'x', 'complainant_name' => 'Carla'] + $people);
        $this->assertNotEmpty(session('legacy_case_errors'));
        $page = $this->get(route('legacy_cases.create'))->assertOk();
        $page->assertSee('name="respondent_student_no[b]" value="26-0002"', false);
        $page->assertSee('name="respondent_employee_no[a]" value="EMP-1"', false);
        $page->assertSee('name="respondent_type_other[d]" value="Ambulant vendor"', false);
        // The restored rows stay visible and are submitted again: the yes/no answers are restored too.
        $page->assertSee('name="has_respondents" value="yes" checked', false);
        $page->assertSee('name="has_witnesses" value="yes" checked', false);
        $page->assertSee('name="has_hearings" value="no" checked', false);

        // An older draft saved as plain lists still restores row by row.
        DB::table('legacy_case_drafts')->where('account_id', $this->staff->account_id)->delete();
        DB::table('legacy_case_drafts')->insert(['account_id' => $this->staff->account_id, 'version' => 1, 'payload' => json_encode([
            'respondent_type' => ['Student'], 'respondent_name' => ['Listy Student'], 'respondent_student_no' => ['26-0100'],
        ])]);
        $this->get(route('legacy_cases.create'))->assertOk()->assertSee('name="respondent_student_no[0]" value="26-0100"', false)
            ->assertSee('name="has_respondents" value="yes" checked', false)
            ->assertSee('name="has_witnesses" value="no" checked', false);

        // Without a draft the form starts at "No".
        DB::table('legacy_case_drafts')->where('account_id', $this->staff->account_id)->delete();
        $this->get(route('legacy_cases.create'))->assertOk()->assertSee('name="has_respondents" value="no" checked', false);
    }

    public function test_failed_edit_keeps_witnesses_added_to_a_case_that_had_none(): void
    {
        $people = $this->mixedPeople();
        unset($people['witness_type'], $people['witness_name'], $people['witness_employee_no'], $people['witness_position'],
            $people['witness_student_no'], $people['witness_college'], $people['witness_course'], $people['witness_section'], $people['witness_statement']);
        $case = $this->createCase(['has_witnesses' => 'no'] + $people);
        DB::table('complaints')->where('complaint_id', $case['complaint_id'])->update(['migration_review_status' => LegacyCase::REVIEW_RETURNED]);
        $this->get(route('legacy_cases.edit') . '?id=' . $case['complaint_id'])->assertOk()->assertSee('name="has_witnesses" value="no" checked', false);

        // Witnesses added during the edit, but the save fails (blank case number).
        $this->post(route('legacy_cases.index'), ['legacy_action' => 'update', 'complaint_id' => $case['complaint_id'], 'case_number' => '',
            'case_classification' => 'Other', 'custom_classification' => 'Mixed rows test', 'complainant_name' => 'Carla Complainant',
            'complainant_type' => 'Private Individual', 'status' => 'Resolved', 'has_evidence' => 'no', 'has_hearings' => 'no',
            'has_respondents' => 'yes', 'respondent_type' => ['s0' => 'Employee'], 'respondent_name' => ['s0' => 'Emma Employee'],
            'has_witnesses' => 'yes', 'witness_type' => ['n1' => 'Student'], 'witness_name' => ['n1' => 'Nora New'], 'witness_student_no' => ['n1' => '26-0101']]);
        $this->assertNotEmpty(session('legacy_case_errors'));
        $this->get(route('legacy_cases.edit') . '?id=' . $case['complaint_id'])->assertOk()
            ->assertSee('name="witness_student_no[n1]" value="26-0101"', false)
            ->assertSee('name="has_witnesses" value="yes" checked', false);
    }
}
