<?php

namespace Tests\Feature;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Models\CaseRecord;
use App\Models\EvidenceLink;
use App\Models\LegacyCase;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

/**
 * Supporting evidence across the forms: one multi-file field, random stored
 * names with original names kept, optional evidence links, the same limits on
 * every form, and files/links shown on the case pages.
 *
 * Uploaded files really land in storage/app/evidence; every file a test
 * stores is deleted again in tearDown (the database rows roll back).
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=EvidenceUploadTest
 */
class EvidenceUploadTest extends TestCase
{
    use DatabaseTransactions;
    use EvidenceFixtures;

    private array $accounts = [];
    private int $lastEvidenceId = 0;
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
        $this->lastEvidenceId = (int) DB::table('complaint_evidence')->max('evidence_id');
        foreach (['staff' => 'sdru-staff', 'head' => 'head-of-sdru', 'student' => 'student', 'respondent' => 'respondent'] as $key => $role) {
            $id = DB::table('accounts')->insertGetId([
                'first_name' => 'Evidence', 'last_name' => ucfirst($key), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'ev-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000',
                'student_number' => $role === 'student' ? '26-' . random_int(10000, 99999) : null, 'birthday' => '2004-01-01',
                'college' => $role === 'student' ? $this->college : null, 'course' => $role === 'student' ? $this->course : null, 'section' => $role === 'student' ? '4-2' : null,
            ]);
            $this->accounts[$key] = User::findOrFail($id);
        }
    }

    protected function tearDown(): void
    {
        // Files stored during the test are not part of the rolled-back transaction.
        if (getenv('DARIS_MYSQL_TESTS') && $this->lastEvidenceId >= 0 && DB::connection()->getDriverName() === 'mysql') {
            foreach (DB::table('complaint_evidence')->where('evidence_id', '>', $this->lastEvidenceId)->pluck('file_path') as $path) {
                if ($path) FileUploadService::deleteStoredFile((string) $path);
            }
        }
        $this->removeFixtureFiles();
        parent::tearDown();
    }

    private function onlinePayload(array $overrides = []): array
    {
        return array_replace([
            'submission_token' => session('complaint_submission_token'),
            'complainant_type' => 'Student', 'complainant_age' => '20', 'complainant_gender' => 'Female',
            'complainant_name' => 'Evidence Student', 'complainant_email' => $this->accounts['student']->email,
            'complainant_student_no' => '26-11111', 'complainant_college' => $this->college, 'complainant_course' => $this->course,
            'complainant_section' => '4-2', 'complainant_contact' => '09181234567',
            'incident_datetime' => date('Y-m-d', strtotime('-1 day')) . 'T10:00', 'incident_location' => 'Library',
            'complaint_details' => 'Evidence upload test.',
            'respondent_identity' => ['n1' => 'unknown'], 'respondent_description' => ['n1' => 'Person in a blue cap.'],
            'witness_mode' => 'none', 'has_evidence' => 'yes',
        ], $overrides);
    }

    /** Submits an online complaint; returns the complaint row, or null with the errors in the session. */
    private function submitOnline(array $overrides = []): ?array
    {
        $this->actingAs($this->accounts['student'])->get(route('complaints.create'))->assertOk();
        $this->post(route('complaints.create'), $this->onlinePayload($overrides))->assertRedirect(route('complaints.create'));
        if (!str_contains((string) session('complaint_success'), 'Case Number')) return null;
        $row = DB::table('complaints')->where('submitted_by_account_id', $this->accounts['student']->account_id)->orderByDesc('complaint_id')->first();

        return $row ? (array) $row : null;
    }

    public function test_online_complaint_saves_several_files_under_random_names_and_links(): void
    {
        $page = $this->actingAs($this->accounts['student'])->get(route('complaints.create'))->assertOk();
        $page->assertSee('Allowed file types: <strong>PDF, DOCX, JPG, JPEG or PNG</strong>', false)->assertSee('5 MB per file</strong>', false)
            ->assertSee('name="evidence_links[]"', false)->assertSee('accept=".pdf,.docx,.jpg,.jpeg,.png"', false);

        $case = $this->submitOnline([
            'evidence' => [$this->fixtureUpload('png', 'SANTOS_Evidence_01.png'), $this->fixtureUpload('pdf', 'Letter to SDRU.pdf'), $this->fixtureUpload('docx', 'statement.docx')],
            'evidence_links' => ['https://www.facebook.com/groups/1/posts/2', 'drive.google.com/file/d/abc/view', '', 'https://www.facebook.com/groups/1/posts/2'],
        ]);
        $this->assertNotNull($case, json_encode(session('complaint_errors')));

        $files = CaseRecord::getEvidence($case['complaint_id']);
        $this->assertCount(3, $files);
        foreach ($files as $file) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}\.(png|pdf|docx)$/', $file['stored_filename']);
            $this->assertStringNotContainsString(pathinfo($file['original_filename'], PATHINFO_FILENAME), $file['stored_filename']);
            $this->assertFileExists(FileUploadService::storagePath($file['file_path']));
        }
        $this->assertEqualsCanonicalizing(['SANTOS_Evidence_01.png', 'Letter to SDRU.pdf', 'statement.docx'], array_column($files, 'original_filename'));

        $links = EvidenceLink::forComplaint($case['complaint_id']);
        $this->assertSame(['https://www.facebook.com/groups/1/posts/2', 'https://drive.google.com/file/d/abc/view'], array_column($links, 'url'));
        $this->assertSame(['facebook.com', 'drive.google.com'], array_column($links, 'host'));
        $this->assertSame((int) $this->accounts['student']->account_id, (int) $links[0]['added_by_account_id']);

        // The complainant's case page and the SDRU case page show both files and links.
        $this->get(route('complaints.case_details') . '?id=' . $case['complaint_id'])->assertOk()
            ->assertSee('Letter to SDRU.pdf')->assertSee('href="https://drive.google.com/file/d/abc/view" target="_blank" rel="noopener noreferrer nofollow"', false);
        $this->actingAs($this->accounts['head'])->get(route('cases.show') . '?id=' . $case['complaint_id'])->assertOk()
            ->assertSee('SANTOS_Evidence_01.png')->assertSee('Evidence Links')->assertSee('https://www.facebook.com/groups/1/posts/2');
    }

    public function test_evidence_stays_optional_and_yes_needs_a_file_or_a_link(): void
    {
        $this->assertNotNull($this->submitOnline(['has_evidence' => 'no']), 'No evidence is fine.');
        $this->assertNotNull($this->submitOnline(['evidence_links' => ['https://drive.google.com/x']]), 'A link alone is enough.');

        $this->assertNull($this->submitOnline());
        $this->assertContains('Attach at least one supporting evidence file or add an evidence link.', session('complaint_errors'));

        $this->assertNull($this->submitOnline(['evidence_links' => ['javascript:alert(document.cookie)']]));
        $this->assertStringContainsString('is not a valid evidence link', implode(' ', session('complaint_errors')));

        $this->assertNull($this->submitOnline(['evidence' => [$this->fixtureUpload('html', 'evidence.pdf')]]));
        $this->assertStringContainsString('evidence.pdf does not contain a PDF, DOCX, JPG, JPEG or PNG file.', implode(' ', session('complaint_errors')));
        $this->assertNull($this->submitOnline(['evidence' => [$this->fixtureUpload('pdf', 'big.pdf', FileUploadService::MAX_BYTES + 10)]]));
        $this->assertStringContainsString('big.pdf is larger than 5 MB.', implode(' ', session('complaint_errors')));

        // Answering "No" ignores anything still posted in the hidden field.
        $case = $this->submitOnline(['has_evidence' => 'no', 'evidence_links' => ['https://example.com/ignored'], 'evidence' => [$this->fixtureUpload('png', 'ignored.png')]]);
        $this->assertSame([], EvidenceLink::forComplaint($case['complaint_id']));
        $this->assertSame([], CaseRecord::getEvidence($case['complaint_id']));
    }

    public function test_staff_assisted_form_has_one_evidence_field_for_all_documents(): void
    {
        $page = $this->actingAs($this->accounts['staff'])->get(route('cases.encode'))->assertOk();
        $page->assertDontSee('intake_documents')->assertDontSee('Scanned Letter / Signed Intake Form')
            ->assertSee('Supporting Evidence Files')->assertSee('name="evidence[]"', false)->assertSee('name="evidence_links[]"', false);

        $this->post(route('cases.encode'), [
            'submission_token' => session('staff_complaint_token'), 'complaint_source' => 'Walk-in', 'received_date' => date('Y-m-d', strtotime('-1 day')), 'received_time' => '09:30',
            'complainant_type' => 'Private Individual', 'complainant_name' => 'Walk-in Evidence', 'complainant_age' => '45', 'complainant_contact' => '09171234567',
            'incident_datetime' => date('Y-m-d', strtotime('-2 days')) . 'T14:00', 'incident_location' => 'Main Gate', 'complaint_details' => 'Encoded with documents.',
            'respondent_identity' => ['n1' => 'unknown'], 'respondent_description' => ['n1' => 'Unknown driver.'], 'witness_mode' => 'none',
            'has_evidence' => 'yes', 'confirm_read_back' => '1', 'confirm_privacy_notice' => '1',
            'evidence' => [$this->fixtureUpload('jpeg', 'scanned letter.jpg'), $this->fixtureUpload('pdf', 'signed intake form.pdf'), $this->fixtureUpload('docx', 'referral memo.docx')],
            'evidence_links' => ['https://www.facebook.com/share/p/abc'],
        ])->assertRedirect();
        $receipt = session('encode_receipt');
        $this->assertIsArray($receipt, json_encode(session('staff_complaint_errors')));

        $files = CaseRecord::getEvidence($receipt['complaint_id']);
        $this->assertEqualsCanonicalizing(['scanned letter.jpg', 'signed intake form.pdf', 'referral memo.docx'], array_column($files, 'original_filename'));
        $this->assertSame((int) $this->accounts['staff']->account_id, (int) EvidenceLink::forComplaint($receipt['complaint_id'])[0]['added_by_account_id']);
        $this->get(route('cases.encode_receipt') . '?id=' . $receipt['complaint_id'])->assertOk()->assertSee('Evidence Received')->assertSee('3 files, 1 link');
    }

    public function test_revision_adds_and_removes_files_and_links_and_keeps_counter_statement_files(): void
    {
        $case = $this->submitOnline(['evidence' => [$this->fixtureUpload('png', 'first.png')], 'evidence_links' => ['https://example.com/post']]);
        $complaintId = (int) $case['complaint_id'];
        $file = CaseRecord::getEvidence($complaintId)[0];
        $link = EvidenceLink::forComplaint($complaintId)[0];

        // A respondent's counter-statement attachment on the same case.
        $respondentId = DB::table('complaint_respondents')->where('complaint_id', $complaintId)->value('respondent_id');
        $statementId = DB::table('counter_statements')->insertGetId(['complaint_id' => $complaintId, 'respondent_id' => $respondentId,
            'respondent_account_id' => $this->accounts['respondent']->account_id, 'content' => 'My side.', 'status' => 'Submitted']);
        $counterFileId = DB::table('complaint_evidence')->insertGetId(['complaint_id' => $complaintId, 'counter_statement_id' => $statementId,
            'original_filename' => 'counter.pdf', 'stored_filename' => 'counter-test.pdf', 'file_path' => 'storage/evidence/counter-test-missing.pdf']);

        $this->actingAs($this->accounts['head'])->post(route('cases.show') . '?id=' . $complaintId, [
            'case_action' => 'return', 'remarks' => 'Please add clearer evidence.', 'revision_fields' => ['evidence'],
        ]);
        $this->assertSame('Returned for Revision', CaseRecord::findCase($complaintId)['status']);
        $revise = route('complaints.revise') . '?id=' . $complaintId;
        $reviseSubmit = route('complaints.revise_submit') . '?id=' . $complaintId; // where the revise form posts
        $this->actingAs($this->accounts['student'])->get($revise)->assertOk()
            ->assertSee('first.png')->assertSee('name="remove_evidence_link[]"', false)->assertSee('https://example.com/post')
            ->assertDontSee('counter.pdf');

        // Removing every file and link is refused; the counter-statement file is not the complainant's to count or remove.
        $this->post($reviseSubmit, ['revision_confirmation' => '1', 'remove_evidence' => [$file['evidence_id'], $counterFileId], 'remove_evidence_link' => [$link['link_id']]]);
        $this->assertContains('At least one supporting evidence file or link must remain.', session('revision_errors'));

        // Replace the file with a new link; the counter-statement file id posted alongside is ignored.
        $this->post($reviseSubmit, ['revision_confirmation' => '1', 'remove_evidence' => [$file['evidence_id'], $counterFileId],
            'evidence_links' => ['https://drive.google.com/new-proof']])->assertRedirect();
        $this->assertEmpty(session('revision_errors'), json_encode(session('revision_errors')));
        $this->assertNotSame('Returned for Revision', CaseRecord::findCase($complaintId)['status']);
        $this->assertSame(['https://example.com/post', 'https://drive.google.com/new-proof'], array_column(EvidenceLink::forComplaint($complaintId), 'url'));
        // The removed file leaves the current evidence but is kept (marked removed) for the earlier version.
        $this->assertNotContains((int) $file['evidence_id'], array_map('intval', array_column(CaseRecord::getEvidence($complaintId), 'evidence_id')));
        $this->assertNotNull(DB::table('complaint_evidence')->where('evidence_id', $file['evidence_id'])->value('removed_at'));
        $this->assertDatabaseHas('complaint_evidence', ['evidence_id' => $counterFileId, 'removed_at' => null]);
        $this->assertFileExists(FileUploadService::storagePath($file['file_path']), 'Evidence referenced by an earlier version is not deleted.');
    }

    public function test_migrated_cases_keep_document_types_and_record_links(): void
    {
        $this->actingAs($this->accounts['staff'])->get(route('legacy_cases.create'))->assertOk()
            ->assertSee('Allowed file types: <strong>PDF, DOCX, JPG, JPEG or PNG</strong>', false)->assertSee('data-evidence-doc-types', false);
        $caseNumber = 'EV-' . random_int(10000, 99999);
        $base = ['case_classification' => 'Other', 'custom_classification' => 'Evidence test', 'complainant_name' => 'Carla Complainant',
            'complainant_type' => 'Private Individual', 'status' => 'Resolved', 'has_respondents' => 'no', 'has_witnesses' => 'no', 'has_hearings' => 'no'];
        $this->post(route('legacy_cases.index'), $base + ['legacy_action' => 'create', 'case_number' => $caseNumber, 'has_evidence' => 'yes',
            'evidence' => [$this->fixtureUpload('pdf', 'resolution.pdf'), $this->fixtureUpload('png', 'minutes page 1.png')],
            'evidence_doc_type' => ['resolution', 'supporting'], 'evidence_links' => ['https://drive.google.com/folder/old-case']]);
        $case = (array) DB::table('complaints')->where('case_number', $caseNumber)->first();
        $this->assertNotEmpty($case, json_encode(session('legacy_case_errors')));
        $complaintId = (int) $case['complaint_id'];

        $files = array_column(CaseRecord::getEvidence($complaintId), null, 'original_filename');
        $this->assertSame('resolution', $files['resolution.pdf']['doc_type']);
        $this->assertSame('supporting', $files['minutes page 1.png']['doc_type']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}\.png$/', $files['minutes page 1.png']['stored_filename']);
        $this->get(route('legacy_cases.show') . '?id=' . $complaintId)->assertOk()->assertSee('https://drive.google.com/folder/old-case')->assertSee('resolution.pdf');

        // Edit (returned for revision): remove the link, add another; an invalid link is refused first.
        DB::table('complaints')->where('complaint_id', $complaintId)->update(['migration_review_status' => LegacyCase::REVIEW_RETURNED]);
        $link = EvidenceLink::forComplaint($complaintId)[0];
        $this->get(route('legacy_cases.edit') . '?id=' . $complaintId)->assertOk()->assertSee('name="remove_evidence_link[]"', false)->assertSee('has_evidence" value="yes" checked', false);
        $update = $base + ['legacy_action' => 'update', 'complaint_id' => $complaintId, 'case_number' => $caseNumber, 'has_evidence' => 'yes', 'update_remarks' => 'Links.'];
        $this->post(route('legacy_cases.index'), $update + ['evidence_links' => ['ftp://old.example.org/file']]);
        $this->assertStringContainsString('is not a valid evidence link', implode(' ', (array) session('legacy_case_errors')));
        // As in the browser, the form is shown again (which shows and clears the errors), keeping the typed links.
        $this->get(route('legacy_cases.edit') . '?id=' . $complaintId)->assertOk()->assertSee('value="ftp://old.example.org/file"', false);
        $this->post(route('legacy_cases.index'), $update + ['remove_evidence_link' => [$link['link_id']], 'evidence_links' => ['https://www.facebook.com/old-post']]);
        $this->assertEmpty(session('legacy_case_errors'), json_encode(session('legacy_case_errors')));
        $this->assertSame(['https://www.facebook.com/old-post'], array_column(EvidenceLink::forComplaint($complaintId), 'url'));
        $this->assertCount(2, CaseRecord::getEvidence($complaintId), 'Files not marked for removal are kept.');

        // A single upload on the case page uses the same rules and names.
        // (once the head has approved the record)
        DB::table('complaints')->where('complaint_id', $complaintId)->update(['migration_review_status' => LegacyCase::REVIEW_APPROVED]);
        DB::table('case_approvals')->where('complaint_id', $complaintId)->where('status', \App\Models\CaseApproval::STATUS_PENDING)
            ->update(['status' => \App\Models\CaseApproval::STATUS_APPROVED]);
        $this->post(route('legacy_cases.show') . '?id=' . $complaintId, ['legacy_action' => 'add_evidence', 'doc_type' => 'supporting', 'evidence_single' => $this->fixtureUpload('exe', 'scan.pdf')]);
        $this->assertStringContainsString('scan.pdf does not contain', implode(' ', (array) session('legacy_case_errors')));
    }
}
