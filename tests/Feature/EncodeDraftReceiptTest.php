<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Encode Complaint drafts (manual + auto-save, restore, discard, stopped after
 * submission) and the acknowledgment receipt (print + Save as PDF, same content,
 * nothing confidential).
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=EncodeDraftReceiptTest
 */
class EncodeDraftReceiptTest extends TestCase
{
    use DatabaseTransactions;

    private User $staff;
    private User $student;
    private const NARRATIVE = 'CONFIDENTIAL-NARRATIVE the respondent pushed the complainant near the canteen.';
    private const DESCRIPTION = 'CONFIDENTIAL-DESCRIPTION tall person in a red cap.';

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        foreach (['staff' => 'sdru-staff', 'student' => 'student'] as $key => $role) {
            $this->{$key} = User::findOrFail(DB::table('accounts')->insertGetId(['first_name' => 'Encode', 'last_name' => ucfirst($key), 'address' => 'Test',
                'role' => $role, 'status' => 'active', 'email' => 'ed-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test']));
        }
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'submission_token' => session('staff_complaint_token'), 'complaint_source' => 'Walk-in', 'received_date' => date('Y-m-d', strtotime('-1 day')), 'received_time' => '09:30',
            'complainant_type' => 'Private Individual', 'complainant_name' => 'Delia Draft', 'complainant_age' => '41', 'complainant_contact' => '09171234567',
            'complainant_email' => 'delia.draft@example.test',
            'incident_datetime' => date('Y-m-d', strtotime('-2 days')) . 'T14:00', 'incident_location' => 'Main Gate', 'complaint_details' => self::NARRATIVE,
            'respondent_identity' => ['n1' => 'unknown'], 'respondent_description' => ['n1' => self::DESCRIPTION], 'witness_mode' => 'none',
            'has_evidence' => 'yes', 'evidence_links' => ['https://drive.google.com/file/d/proof/view'], 'confirm_read_back' => '1', 'confirm_privacy_notice' => '1',
        ], $overrides);
    }

    private function saveDraft(array $fields, int $version = 0, ?string $token = null)
    {
        return $this->postJson(route('cases.encode_draft'), ['draft_action' => 'save', 'version' => $version,
            'submission_token' => $token ?? session('staff_complaint_token'), 'payload' => json_encode($fields)]);
    }

    public function test_draft_saves_restores_and_discards_without_files(): void
    {
        $this->actingAs($this->staff)->get(route('cases.encode'))->assertOk()->assertSee('Save Draft')->assertSee('Changes save automatically as a draft.');
        $first = $this->saveDraft(['complainant_name' => 'Delia Draft', 'complaint_details' => 'Half-typed account', 'evidence' => 'C:\\fakepath\\photo.jpg',
            'evidence_links' => ['https://example.com/kept']])->assertOk()->json();
        $this->saveDraft(['complainant_name' => 'Delia Draft-Cruz', 'complaint_details' => 'Half-typed account', 'evidence_links' => ['https://example.com/kept']], $first['version'])->assertOk();
        $this->saveDraft(['complainant_name' => 'Stale window'], $first['version'])->assertStatus(409);

        $stored = json_decode(DB::table('complaint_drafts')->where('account_id', $this->staff->account_id)->value('payload'), true);
        $this->assertSame('staff_encode', $stored['_draft_kind']);
        $this->assertSame('Delia Draft-Cruz', $stored['complainant_name']);

        // Returning to the form offers the draft; continuing restores it and reminds staff to reattach files.
        $this->get(route('cases.encode'))->assertOk()->assertSee('You have an unfinished complaint saved')->assertSee('Continue Draft');
        $this->get(route('cases.encode') . '?draft=continue')->assertOk()->assertSee('value="Delia Draft-Cruz"', false)->assertSee('Half-typed account')
            ->assertSee('value="https://example.com/kept"', false)->assertSee('Please attach the files again before submitting')->assertDontSee('fakepath');

        $this->postJson(route('cases.encode_draft'), ['draft_action' => 'discard'])->assertOk();
        $this->assertSame(0, DB::table('complaint_drafts')->where('account_id', $this->staff->account_id)->count());
        // Students cannot use the staff draft endpoint.
        $this->actingAs($this->student)->postJson(route('cases.encode_draft'), ['draft_action' => 'discard'])->assertForbidden();
    }

    public function test_submission_clears_the_draft_stops_later_saves_and_is_not_duplicated(): void
    {
        $this->actingAs($this->staff)->get(route('cases.encode'))->assertOk();
        $this->saveDraft(['complainant_name' => 'Delia Draft'])->assertOk();
        $payload = $this->payload();
        $this->post(route('cases.encode'), $payload)->assertRedirect();
        $receipt = session('encode_receipt');
        $this->assertIsArray($receipt, json_encode(session('staff_complaint_errors')) . json_encode(session('staff_complaint_field_errors')));
        $this->assertSame(0, DB::table('complaint_drafts')->where('account_id', $this->staff->account_id)->count(), 'Submitting removes the draft.');

        // A late auto-save from the submitted page is refused and does not bring the draft back.
        $this->saveDraft(['complainant_name' => 'Late autosave'], 0, $payload['submission_token'])->assertStatus(409);
        $this->assertSame(0, DB::table('complaint_drafts')->where('account_id', $this->staff->account_id)->count());

        // Submitting the same form again (double click / resend) shows the same receipt, no second complaint.
        $this->post(route('cases.encode'), $payload)->assertRedirect(route('cases.encode_receipt') . '?id=' . $receipt['complaint_id']);
        $this->assertSame(1, DB::table('complaints')->where('encoded_by_account_id', $this->staff->account_id)->get()
            ->filter(fn ($row) => $row->complainant_name === 'Delia Draft')->count());
    }

    public function test_receipt_and_pdf_show_the_same_acknowledgment_without_confidential_details(): void
    {
        $this->actingAs($this->staff)->get(route('cases.encode'))->assertOk();
        $this->post(route('cases.encode'), $this->payload())->assertRedirect();
        $receipt = session('encode_receipt');
        $case = (array) DB::table('complaints')->where('complaint_id', $receipt['complaint_id'])->first();

        $page = $this->get(route('cases.encode_receipt') . '?id=' . $case['complaint_id'])->assertOk();
        $page->assertSee('Complaint submitted successfully.')->assertSee('Print Acknowledgment')->assertSee('Save as PDF')
            ->assertSee('COMPLAINT ACKNOWLEDGMENT')->assertSee('Complaint Reference Number')->assertSee($case['case_number'])
            ->assertSee('Intake Source')->assertSee('Walk-in')->assertSee('Date Submitted')->assertSee('1 link')
            ->assertSee('Discipline and Reformation Information System (DARIS)')->assertSee('Science City of Muñoz')
            ->assertSee($receipt['claim_code'])->assertSee('@page { size: A4', false)
            ->assertDontSee('CONFIDENTIAL-NARRATIVE')->assertDontSee('CONFIDENTIAL-DESCRIPTION')->assertDontSee('drive.google.com/file/d/proof')
            ->assertDontSee('09171234567')->assertDontSee('delia.draft@example.test');

        $pdf = $this->get(route('cases.encode_receipt_pdf') . '?id=' . $case['complaint_id'])->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'attachment; filename="DARIS-Acknowledgment-' . $case['case_number'] . '.pdf"');
        $raw = $pdf->getContent();
        $this->assertStringStartsWith('%PDF-', $raw);
        $text = $this->pdfText($raw);
        foreach (['COMPLAINT ACKNOWLEDGMENT', 'Complaint Reference Number', $case['case_number'], 'Intake Source', 'Walk-in', 'Date Submitted', 'Discipline and Reformation Information System (DARIS)', $receipt['claim_code'], 'Delia Draft'] as $expected) {
            $this->assertStringContainsString($expected, $text, "PDF contains $expected");
        }
        foreach (['CONFIDENTIAL-NARRATIVE', 'CONFIDENTIAL-DESCRIPTION', 'drive.google.com', '09171234567', 'delia.draft@example.test'] as $secret) {
            $this->assertStringNotContainsString($secret, $text, "PDF must not contain $secret");
        }
        $this->assertSame(1, preg_match_all('#/Type\s*/Page[^s]#', $raw), 'One A4 page.');
        $this->assertMatchesRegularExpression('#/MediaBox\s*\[0 0 595\.28 841\.89\]#', $raw, 'A4 portrait.');

        $this->actingAs($this->student)->get(route('cases.encode_receipt_pdf') . '?id=' . $case['complaint_id'])->assertForbidden();
    }

    /** Text drawn on the PDF's pages (FPDF compresses page streams with zlib). */
    private function pdfText(string $raw): string
    {
        $text = '';
        preg_match_all('#stream\r?\n(.*?)\r?\nendstream#s', $raw, $streams);
        foreach ($streams[1] as $stream) {
            $content = @gzuncompress($stream);
            if ($content === false) $content = $stream;
            preg_match_all('#\((.*?)(?<!\\\\)\)\s*Tj#s', $content, $strings);
            foreach ($strings[1] as $string) $text .= stripcslashes($string) . "\n";
        }

        return $text;
    }
}
