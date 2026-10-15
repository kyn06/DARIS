<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ComplaintIntake;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Encode Complaint submission and validation feedback.
 *
 * Root cause covered here: the shared date/time picker shows times as "02:30 PM", and the incident
 * date/time was composed as "Y-m-d\Th:i AM" - a value PHP cannot read. It passed the "required" check,
 * skipped the future/received-date checks, was saved as 1970-01-01, and after any other validation error
 * the incident date/time came back empty. The same applied to the online complaint form.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=EncodeComplaintValidationTest
 */
class EncodeComplaintValidationTest extends TestCase
{
    use DatabaseTransactions;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        $this->staff = User::findOrFail(DB::table('accounts')->insertGetId(['first_name' => 'Encode', 'last_name' => 'Validator', 'address' => 'Test',
            'role' => 'sdru-staff', 'status' => 'active', 'email' => 'ecv-test-' . bin2hex(random_bytes(3)) . '@example.test']));
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'submission_token' => session('staff_complaint_token'), 'complaint_source' => 'Walk-in', 'received_date' => date('Y-m-d', strtotime('-1 day')),
            'complainant_type' => 'Private Individual', 'complainant_name' => 'Valerie Validation', 'complainant_age' => '35', 'complainant_contact' => '09171234567',
            'incident_datetime' => date('Y-m-d', strtotime('-3 days')) . 'T14:00', 'incident_location' => 'Main Gate', 'complaint_details' => 'Encode validation test.',
            'respondent_identity' => ['n1' => 'unknown'], 'respondent_description' => ['n1' => 'Tall person in a red cap.'], 'witness_mode' => 'none',
            'has_evidence' => 'no', 'confirm_read_back' => '1', 'confirm_privacy_notice' => '1',
        ], $overrides);
    }

    private function submit(array $overrides = [])
    {
        $this->actingAs($this->staff)->get(route('cases.encode'))->assertOk();

        return $this->post(route('cases.encode'), $this->payload($overrides));
    }

    private function created(): ?object
    {
        // complainant_name is encrypted at rest, so it is compared after decryption.
        return DB::table('complaints')->where('encoded_by_account_id', $this->staff->account_id)->get()
            ->first(fn ($row) => $row->complainant_name === 'Valerie Validation');
    }

    public function test_incident_timestamp_reads_both_the_picker_time_and_24_hour_time(): void
    {
        $this->assertSame(strtotime('2026-10-01 14:30'), ComplaintIntake::incidentTimestamp('2026-10-01T14:30'));
        $this->assertSame(strtotime('2026-10-01 14:30'), ComplaintIntake::incidentTimestamp('2026-10-01T02:30 PM'));
        $this->assertSame(strtotime('2026-10-01 00:05'), ComplaintIntake::incidentTimestamp('2026-10-01T12:05 AM'));
        $this->assertNull(ComplaintIntake::incidentTimestamp(''));
        $this->assertNull(ComplaintIntake::incidentTimestamp('not a date'));
    }

    public function test_a_picker_formatted_incident_time_is_saved_correctly_not_as_1970(): void
    {
        $day = date('Y-m-d', strtotime('-3 days'));
        $this->submit(['incident_datetime' => $day . 'T02:30 PM'])->assertRedirect();
        $this->assertIsArray(session('encode_receipt'), json_encode(session('staff_complaint_field_errors')) . json_encode(session('staff_complaint_errors')));
        $this->assertSame($day . ' 14:30:00', $this->created()->incident_datetime);
    }

    public function test_an_unreadable_incident_date_is_a_field_error_and_nothing_is_saved(): void
    {
        $this->submit(['incident_datetime' => 'garbage'])->assertRedirect(route('cases.encode'));
        $this->assertSame('Please enter a valid incident date and time.', session('staff_complaint_field_errors')['incident_datetime'] ?? null);
        $this->assertNull($this->created());
    }

    public function test_a_future_picker_formatted_incident_is_still_rejected(): void
    {
        $this->submit(['incident_datetime' => date('Y-m-d', strtotime('+2 days')) . 'T02:30 PM'])->assertRedirect(route('cases.encode'));
        $this->assertSame('Incident date cannot be in the future.', session('staff_complaint_field_errors')['incident_datetime'] ?? null);
        $this->assertNull($this->created());
    }

    public function test_after_a_validation_error_the_incident_date_and_time_are_refilled(): void
    {
        $day = date('Y-m-d', strtotime('-3 days'));
        $this->submit(['incident_datetime' => $day . 'T02:30 PM', 'complainant_contact' => '', 'complainant_email' => ''])->assertRedirect(route('cases.encode'));
        $html = $this->get(route('cases.encode'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="incident_date" type="date" value="' . $day . '"/', $html, 'Date is kept.');
        $this->assertMatchesRegularExpression('/id="incident_time" type="time" value="14:30"/', $html, 'Time is kept (24-hour).');
    }

    public function test_contact_or_email_rule_is_reported_at_the_contact_field(): void
    {
        $this->submit(['complainant_contact' => '', 'complainant_email' => ''])->assertRedirect(route('cases.encode'));
        $this->assertSame('Record at least a contact number or an email so SDRU can reach the complainant.', session('staff_complaint_field_errors')['complainant_contact'] ?? null);
        $this->assertNull($this->created());
        // An email alone is enough.
        $this->submit(['complainant_contact' => '', 'complainant_email' => 'valerie@example.test'])->assertRedirect();
        $this->assertNotNull($this->created(), json_encode(session('staff_complaint_field_errors')));
    }

    public function test_section_messages_are_shown_in_their_section_with_a_counted_summary(): void
    {
        $this->submit([
            'respondent_identity' => ['n1' => 'known'], 'respondent_description' => [], 'respondent_name' => ['n1' => ''],
            'witness_mode' => 'known', 'has_evidence' => '', 'confirm_read_back' => '', 'complainant_age' => '',
        ])->assertRedirect(route('cases.encode'));
        $sections = session('staff_complaint_section_errors');
        $this->assertSame(['respondents', 'witnesses', 'evidence', 'confirmation'], array_keys($sections));

        $html = $this->get(route('cases.encode'))->assertOk()->getContent();
        // 1 field (age) + respondents + witnesses + evidence + confirmation = 5 highlighted items.
        $this->assertStringContainsString('Please correct 5 highlighted items below.', $html);
        $this->assertStringNotContainsString('Please correct the highlighted fields.', $html);
        foreach (['respondentSection' => 'Add at least one respondent', 'witnessSection' => 'Add at least one witness'] as $section => $message) {
            $this->assertMatchesRegularExpression('/id="' . $section . '".*?data-section-error><div>' . preg_quote($message, '/') . '/s', $html, $section);
        }
        $this->assertMatchesRegularExpression('/name="has_evidence" value="no".*?data-section-error><div>Please indicate whether the complainant submitted supporting evidence\./s', $html);
        $this->assertMatchesRegularExpression('/name="confirm_privacy_notice".*?data-section-error><div>Confirm that the encoded details were read back/s', $html);
        $this->assertMatchesRegularExpression('/id="complainant_age".*?class="field-error" role="alert">Complainant age is required\./s', $html);
    }

    public function test_no_generic_message_when_there_is_no_identifiable_field_error(): void
    {
        // An outdated form: a general message only, no "highlighted items" line.
        $this->actingAs($this->staff)->get(route('cases.encode'))->assertOk();
        $this->post(route('cases.encode'), $this->payload(['submission_token' => 'stale']))->assertRedirect(route('cases.encode'));
        $html = $this->get(route('cases.encode'))->assertOk()->getContent();
        $this->assertStringContainsString('This form is outdated.', $html);
        $this->assertStringNotContainsString('highlighted item', $html);
        $this->assertStringNotContainsString('Please correct the highlighted fields.', $html);
    }

    public function test_a_draft_saved_with_a_picker_time_restores_and_submits_correctly(): void
    {
        $day = date('Y-m-d', strtotime('-3 days'));
        $this->actingAs($this->staff)->get(route('cases.encode'))->assertOk();
        $draft = $this->payload(['incident_datetime' => $day . 'T02:30 PM']);
        unset($draft['submission_token']);
        $this->postJson(route('cases.encode_draft'), ['draft_action' => 'save', 'version' => 0, 'submission_token' => session('staff_complaint_token'), 'payload' => json_encode($draft)])->assertOk();

        $html = $this->get(route('cases.encode') . '?draft=continue')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="incident_date" type="date" value="' . $day . '"/', $html, 'An older draft value restores the date.');
        $this->assertMatchesRegularExpression('/id="incident_time" type="time" value="14:30"/', $html, 'and the time.');
        $this->post(route('cases.encode'), $this->payload(['incident_datetime' => $day . 'T02:30 PM']))->assertRedirect();
        $this->assertSame($day . ' 14:30:00', $this->created()->incident_datetime, json_encode(session('staff_complaint_field_errors')));
        $this->assertSame(0, DB::table('complaint_drafts')->where('account_id', $this->staff->account_id)->count(), 'Submitting removes the draft.');
    }

    private function latestCaseNumber(): ?string
    {
        return DB::table('complaints')->where('encoded_by_account_id', $this->staff->account_id)
            ->orderByDesc('complaint_id')->value('case_number');
    }

    public function test_case_numbers_continue_across_days_and_reset_only_for_a_new_year(): void
    {
        DB::table('complaints')->where('case_number', 'like', 'SDRU-2001%')->delete();
        DB::table('complaints')->where('case_number', 'like', 'SDRU-2002%')->delete();

        $this->travelTo(now()->setDate(2001, 6, 1)->setTime(9, 0));
        $this->submit(['received_date' => '2001-06-01', 'incident_datetime' => '2001-05-25T14:00', 'confirm_not_duplicate' => '1'])->assertRedirect();
        $this->assertSame('SDRU-20010601-0001', $this->latestCaseNumber());

        $this->submit(['received_date' => '2001-06-01', 'incident_datetime' => '2001-05-25T14:00', 'confirm_not_duplicate' => '1'])->assertRedirect();
        $this->assertSame('SDRU-20010601-0002', $this->latestCaseNumber(), 'The sequence increments within the same day.');

        $this->travelTo(now()->setDate(2001, 6, 2)->setTime(9, 0));
        $this->submit(['received_date' => '2001-06-02', 'incident_datetime' => '2001-05-25T14:00', 'confirm_not_duplicate' => '1'])->assertRedirect();
        $this->assertSame('SDRU-20010602-0003', $this->latestCaseNumber(), 'The next day keeps counting instead of resetting to 0001.');

        $this->travelTo(now()->setDate(2002, 1, 1)->setTime(9, 0));
        $this->submit(['received_date' => '2002-01-01', 'incident_datetime' => '2001-12-25T14:00', 'confirm_not_duplicate' => '1'])->assertRedirect();
        $this->assertSame('SDRU-20020101-0001', $this->latestCaseNumber(), 'A new year resets the sequence.');
    }
}
