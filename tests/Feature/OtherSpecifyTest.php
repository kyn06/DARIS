<?php

namespace Tests\Feature;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Helpers\OtherOption;
use App\Http\Controllers\ComplaintController;
use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Other/Others choices require a "Specify ..." value, which is saved beside
 * the category, kept through revisions, and shown on case pages and exports.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=OtherSpecifyTest
 */
class OtherSpecifyTest extends TestCase
{
    use DatabaseTransactions;

    private array $accounts = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        foreach (['staff' => 'sdru-staff', 'head' => 'head-of-sdru', 'student' => 'student'] as $key => $role) {
            $id = DB::table('accounts')->insertGetId([
                'first_name' => 'Other', 'last_name' => ucfirst($key), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'os-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000',
                'birthday' => '2004-01-01',
                'student_number' => $role === 'student' ? '26-' . random_int(10000, 99999) : null,
                'college' => $role === 'student' ? Colleges::all()[0] : null,
                'course' => $role === 'student' ? Courses::forCollege(Colleges::all()[0])[0] : null,
                'section' => $role === 'student' ? '4-2' : null,
            ]);
            $this->accounts[$key] = User::findOrFail($id);
        }
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'submission_token' => session('complaint_submission_token'),
            'complainant_type' => 'Others', 'complainant_type_other' => 'Alumni association officer',
            'complainant_name' => 'Olivia Others', 'complainant_email' => 'olivia@example.test', 'complainant_age' => '40',
            'complainant_contact' => '09181234567',
            'incident_datetime' => date('Y-m-d', strtotime('-1 day')) . 'T10:00', 'incident_location' => 'Gym',
            'complaint_details' => 'Other-specify test.', 'has_evidence' => 'no',
            'respondent_identity' => ['r1' => 'known'], 'respondent_type' => ['r1' => 'Other'],
            'respondent_type_other' => ['r1' => 'Food stall contractor'], 'respondent_name' => ['r1' => 'Carl Contractor'],
            'witness_mode' => 'known', 'witness_identity' => ['w1' => 'known'], 'witness_type' => ['w1' => 'Other'],
            'witness_type_other' => ['w1' => 'Visiting coach'], 'witness_name' => ['w1' => 'Vic Visitor'],
        ], $overrides);
    }

    private function submit(array $overrides = []): ?array
    {
        $this->actingAs($this->accounts['student'])->get(route('complaints.create'))->assertOk();
        $this->post(route('complaints.create'), $this->payload($overrides));
        if (!str_contains((string) session('complaint_success'), 'Case Number')) return null;

        return (array) DB::table('complaints')->where('submitted_by_account_id', $this->accounts['student']->account_id)->orderByDesc('complaint_id')->first();
    }

    public function test_other_choices_require_a_specification(): void
    {
        // A portal account files as its own role, so the complainant category is never
        // a free choice: the posted "Others" is replaced by the Student account role.
        $case = $this->submit(['complainant_type_other' => 'Alumni association officer', 'complainant_type' => 'Others']);
        $this->assertNotNull($case, json_encode(session('complaint_errors')) . json_encode(session('complaint_field_errors')));
        $this->assertSame('Student', $case['complainant_type'], 'The complainant type follows the account role.');
        $this->assertNull($case['complainant_type_other'], 'No specification is kept for a role the account cannot choose.');

        $this->assertNull($this->submit(['respondent_type_other' => ['r1' => '']]));
        $this->assertContains('Please specify the respondent type.', session('complaint_errors'));
        $this->assertNull($this->submit(['witness_type_other' => ['w1' => ' ']]));
        $this->assertContains('Please specify the witness type.', session('complaint_errors'));
    }

    public function test_specifications_are_saved_displayed_and_exported(): void
    {
        $case = $this->submit();
        $this->assertNotNull($case, json_encode(session('complaint_errors')) . json_encode(session('complaint_field_errors')));
        $this->assertSame('Student', $case['complainant_type'], 'The complainant type follows the account role.');
        $this->assertNull($case['complainant_type_other']);
        $respondent = CaseRecord::getRespondents($case['complaint_id'])[0];
        $this->assertSame(['Other', 'Food stall contractor'], [$respondent['respondent_type'], $respondent['respondent_type_other']]);
        $this->assertSame('Visiting coach', CaseRecord::getWitnesses($case['complaint_id'])[0]['person_type_other']);

        $this->actingAs($this->accounts['head'])->get(route('cases.show') . '?id=' . $case['complaint_id'])->assertOk()
            ->assertSee('Other: Food stall contractor')->assertSee('Other: Visiting coach');
        $this->actingAs($this->accounts['student'])->get(route('complaints.case_details') . '?id=' . $case['complaint_id'])->assertOk();
    }

    public function test_choosing_another_option_discards_a_typed_specification(): void
    {
        $case = $this->submit(['complainant_type' => 'Private Individual', 'complainant_relationship' => 'Parent',
            'complainant_relationship_other' => 'left over', 'respondent_type' => ['r1' => 'Employee']]);
        $this->assertNotNull($case);
        $this->assertNull($case['complainant_type_other']);
        $this->assertNull($case['complainant_relationship_other']);
        $this->assertNull(CaseRecord::getRespondents($case['complaint_id'])[0]['respondent_type_other']);
    }

    public function test_revision_keeps_specifications_and_accepts_unchanged_historical_other(): void
    {
        $case = $this->submit();
        $complaintId = (int) $case['complaint_id'];
        // A historical witness saved as "Other" before specifications were required.
        DB::table('complaint_witnesses')->where('complaint_id', $complaintId)->update(['person_type_other' => null]);
        $this->actingAs($this->accounts['head'])->post(route('cases.show') . '?id=' . $complaintId,
            ['case_action' => 'return', 'remarks' => 'Check people.', 'revision_fields' => ['respondents', 'witnesses']]);

        $revise = route('complaints.revise') . '?id=' . $complaintId;
        $reviseSubmit = route('complaints.revise_submit') . '?id=' . $complaintId; // where the revise form posts
        $this->actingAs($this->accounts['student'])->get($revise)->assertOk()->assertSee('Food stall contractor');
        $form = ComplaintController::peopleAsFormInput(CaseRecord::getRespondents($complaintId), CaseRecord::getWitnesses($complaintId));
        $this->assertSame('Food stall contractor', $form['respondent_type_other'][0], 'Shown again on the revision form.');
        $this->post($reviseSubmit, $form + ['revision_confirmation' => '1'])->assertRedirect(route('complaints.my_cases'));

        $this->assertSame('Food stall contractor', CaseRecord::getRespondents($complaintId)[0]['respondent_type_other']);
        $this->assertNull(CaseRecord::getWitnesses($complaintId)[0]['person_type_other'], 'The unchanged historical row was accepted as is.');
    }

    public function test_case_page_modals_and_staff_intake_require_specifications(): void
    {
        $case = $this->submit(['witness_mode' => 'unknown', 'witness_identity' => ['w1' => 'unknown'], 'witness_type' => [], 'witness_name' => []]);
        $complaintId = (int) $case['complaint_id'];
        $show = route('cases.show') . '?id=' . $complaintId;
        $respondent = CaseRecord::getRespondents($complaintId)[0];
        $witness = CaseRecord::getWitnesses($complaintId)[0];

        // Update Respondent Details: moving to Employee clears the specification; back to Other requires one.
        $this->actingAs($this->accounts['head'])->post($show, ['case_action' => 'case_update', 'update_type' => 'additional_details',
            'respondent_id' => $respondent['respondent_id'], 'respondent_type' => 'Other', 'respondent_type_other' => '', 'respondent_email' => 'carl@example.test']);
        $this->assertContains('Please specify the respondent type.', session('case_errors'));
        $this->post($show, ['case_action' => 'case_update', 'update_type' => 'additional_details', 'respondent_id' => $respondent['respondent_id'],
            'respondent_type' => 'Other', 'respondent_type_other' => 'Canteen supplier', 'respondent_email' => 'carl@example.test']);
        $this->assertSame('Canteen supplier', CaseRecord::getRespondents($complaintId)[0]['respondent_type_other']);

        // Identify Witness with type Other.
        $this->post($show, ['case_action' => 'identify_witness', 'witness_id' => $witness['witness_id'], 'witness_type' => 'Other', 'witness_name' => 'Gina Guest']);
        $this->assertContains('Please specify the witness type.', session('case_errors'));
        $this->post($show, ['case_action' => 'identify_witness', 'witness_id' => $witness['witness_id'], 'witness_type' => 'Other',
            'witness_type_other' => 'Guest speaker', 'witness_name' => 'Gina Guest']);
        $this->assertSame('Guest speaker', CaseRecord::getWitnesses($complaintId)[0]['person_type_other']);

        // Staff-assisted intake: reporter relationship "Other".
        $this->actingAs($this->accounts['staff'])->get(route('cases.encode'))->assertOk()->assertSee('Specify Relationship to Complainant');
        $intake = $this->payload([
            'submission_token' => session('staff_complaint_token'), 'complaint_source' => 'Walk-in', 'received_date' => date('Y-m-d', strtotime('-1 day')),
            'reported_on_behalf' => '1', 'reporter_name' => 'Rita Reporter', 'reporter_relationship' => 'Other', 'reporter_relationship_other' => '',
            'confirm_read_back' => '1', 'confirm_privacy_notice' => '1', 'confirm_not_duplicate' => '1',
        ]);
        $this->post(route('cases.encode'), $intake);
        $this->assertArrayHasKey('reporter_relationship_other', session('staff_complaint_field_errors'));
        $this->get(route('cases.encode'));
        $this->post(route('cases.encode'), ['submission_token' => session('staff_complaint_token'), 'reporter_relationship_other' => 'Class adviser'] + $intake);
        $encoded = CaseRecord::findCase(session('encode_receipt')['complaint_id']);
        $this->assertSame(['Other', 'Class adviser'], [$encoded['reporter_relationship'], $encoded['reporter_relationship_other']]);
        $this->actingAs($this->accounts['head'])->get(route('cases.show') . '?id=' . $encoded['complaint_id'])->assertSee('Rita Reporter (Other: Class adviser)');
    }

    public function test_migrated_case_forms_require_and_save_specifications(): void
    {
        $this->actingAs($this->accounts['staff'])->get(route('legacy_cases.create'))->assertOk()->assertSee('Specify Complainant Type');
        $base = ['legacy_action' => 'create', 'case_number' => 'OS-' . random_int(1000, 9999), 'case_classification' => 'Other',
            'custom_classification' => 'Historical test', 'complainant_name' => 'Hilda Historical', 'complainant_type' => 'Others',
            'status' => 'Resolved', 'has_respondents' => 'yes', 'respondent_type' => ['Other', 'Student'], 'respondent_name' => ['Old Vendor', 'Sam Student'],
            'respondent_type_other' => ['Ambulant vendor', ''], 'has_witnesses' => 'no', 'has_evidence' => 'no', 'has_hearings' => 'no'];

        $this->post(route('legacy_cases.index'), $base);
        $this->assertContains('Please specify the complainant type.', (array) session('legacy_case_errors'));

        $this->post(route('legacy_cases.index'), array_merge($base, ['complainant_type_other' => 'Former contractor']));
        $row = (array) DB::table('complaints')->where('case_number', $base['case_number'])->first();
        $this->assertSame('Former contractor', $row['complainant_type_other'] ?? null, json_encode(session('legacy_case_errors')));
        $respondents = CaseRecord::getRespondents($row['complaint_id']);
        $this->assertSame('Ambulant vendor', $respondents[0]['respondent_type_other']);
        $this->assertNull($respondents[1]['respondent_type_other'], 'The second row kept its own (empty) value: the lists stayed aligned.');
        $this->get(route('legacy_cases.show') . '?id=' . $row['complaint_id'])->assertOk()->assertSee('Others: Former contractor')->assertSee('Other: Ambulant vendor');

        // Reports and the Excel export carry the complainant specification, the only one they label.
        $this->actingAs($this->accounts['head'])->get(route('reports.index'))->assertOk()->assertSee('Others: Former contractor');
        ob_start();
        $excel = $this->get(route('reports.index') . '?export=excel&csrf_token=' . \App\Helpers\Security::csrfToken());
        $exported = ob_get_clean() . $excel->getContent();
        $this->assertStringContainsString('Former contractor', $exported);
    }
}
