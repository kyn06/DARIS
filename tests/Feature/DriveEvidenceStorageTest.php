<?php

namespace Tests\Feature;

use App\Models\CaseUpdate;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\GoogleCalendarService;
use App\Services\GoogleDriveService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

/**
 * Evidence in SDRU personnel's own Google Drives (no central SDRU account).
 * Google is faked with Http::fake, enforcing what the drive.file scope does
 * for real: a file can only be read with its owner's token, and DARIS sees
 * only folders it created. The fake fails the test on any sharing request.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev_enc_test php artisan test --filter=DriveEvidenceStorageTest
 */
class DriveEvidenceStorageTest extends TestCase
{
    use DatabaseTransactions, EvidenceFixtures;

    private array $a = [];
    private int $caseId;

    /** Fake Google state: refresh token => access token, files, folders, requests seen. */
    private array $tokens = [];
    private array $files = [];
    private array $folders = [];
    private array $requests = [];
    private bool $uploadsFail = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev_enc_test to run.');
        }
        config(['mail.default' => 'array', 'services.google.client_id' => 'test-client.apps.googleusercontent.com', 'services.google.client_secret' => 'test-secret']);
        (new \ReflectionProperty(\App\Helpers\GoogleAuth::class, 'config'))->setValue(null, null);
        URL::forceRootUrl('http://localhost');

        foreach (['head' => 'head-of-sdru', 'staff' => 'sdru-staff', 'coord' => 'coordinator', 'reformer' => 'reformation-coordinator',
                     'respondent' => 'student', 'complainant' => 'student', 'outsider' => 'student'] as $key => $role) {
            $this->a[$key] = User::findOrFail(DB::table('accounts')->insertGetId([
                'first_name' => 'Drive', 'last_name' => ucfirst($key), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'drive-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Male', 'phone_number' => '09170000000', 'birthday' => '2000-01-01',
            ]));
        }
        DB::table('system_settings')->whereIn('setting_key', ['google_calendar_refresh_token', 'google_calendar_email', 'google_calendar_connected_by_account_id'])->delete();
        $this->connect('coord', 'rt-coord');
        $this->connect('head', 'rt-head');

        $this->caseId = DB::table('complaints')->insertGetId(['case_number' => 'DRV-' . random_int(10000, 99999), 'complaint_title' => 'Drive evidence test',
            'complainant_name' => 'Drive Complainant', 'complainant_type' => 'Student', 'case_classification' => 'Minor Offense',
            'incident_datetime' => now()->subDays(5), 'incident_location' => 'Library', 'complaint_details' => 'Test', 'status' => 'Under Investigation',
            'submitted_by_account_id' => $this->a['complainant']->account_id, 'assigned_coordinator_account_id' => $this->a['coord']->account_id,
            'submitted_at' => now()->subDays(5), 'respondent_released_at' => now()->subDay(), 'case_source' => 'Online Submission']);
        DB::table('complaint_respondents')->insert(['complaint_id' => $this->caseId, 'full_name' => 'Drive Respondent', 'respondent_type' => 'Student',
            'account_id' => $this->a['respondent']->account_id, 'released_at' => now()->subDay(),
            'invitation_email' => $this->a['respondent']->email, 'invitation_verified_at' => now()->subDay()]);

        $this->fakeGoogle();
    }

    protected function tearDown(): void
    {
        $this->removeFixtureFiles();
        parent::tearDown();
    }

    private function connect(string $who, string $refreshToken): void
    {
        DB::table('user_google_connections')->updateOrInsert(['account_id' => $this->a[$who]->account_id],
            ['refresh_token' => $refreshToken, 'email' => 'g-' . $who . '-' . bin2hex(random_bytes(2)) . '@gmail.com', 'sub' => 'sub-' . $who . '-' . bin2hex(random_bytes(4)), 'created_at' => now(), 'updated_at' => now()]);
        $this->tokens[$refreshToken] = 'at-' . $refreshToken;
    }

    private function connectOffice(string $connectedBy): void
    {
        foreach (['google_calendar_refresh_token' => 'rt-office', 'google_calendar_email' => 'office@gmail.com'] as $key => $value) {
            DB::table('system_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => $value]);
        }
        GoogleCalendarService::instance()->recordOfficeConnector($this->a[$connectedBy]->account_id);
        $this->tokens['rt-office'] = 'at-rt-office';
    }

    /** A small Google API: tokens, a per-owner folder, private files readable only with the owner's token. */
    private function fakeGoogle(): void
    {
        Http::fake(function (HttpRequest $request) {
            $url = $request->url();
            $bearer = trim(str_replace('Bearer', '', (string) ($request->header('Authorization')[0] ?? '')));
            $this->requests[] = $request->method() . ' ' . $url;
            if (str_contains($url, '/permissions')) {
                $this->fail('DARIS must never create Drive sharing permissions.');
            }
            if (str_contains($url, 'oauth2.googleapis.com/token')) {
                $access = $this->tokens[$request['refresh_token'] ?? ''] ?? null;
                return $access ? Http::response(['access_token' => $access, 'expires_in' => 3600]) : Http::response(['error' => 'invalid_grant'], 400);
            }
            if ($request->method() === 'GET' && preg_match('#/drive/v3/files/([^/?]+)\?alt=media#', $url, $m)) {
                $file = $this->files[$m[1]] ?? null;
                return $file && $file['owner'] === $bearer ? Http::response($file['content']) : Http::response(['error' => ['message' => 'File not found']], 404);
            }
            if ($request->method() === 'DELETE' && preg_match('#/drive/v3/files/([^/?]+)#', $url, $m)) {
                if (($this->files[$m[1]]['owner'] ?? null) === $bearer) { unset($this->files[$m[1]]); return Http::response('', 204); }
                return Http::response('', 404);
            }
            if ($request->method() === 'GET' && str_contains($url, '/drive/v3/files')) {
                return Http::response(['files' => isset($this->folders[$bearer]) ? [['id' => $this->folders[$bearer]]] : []]);
            }
            if ($request->method() === 'POST' && str_contains($url, '/upload/drive/v3/files')) {
                if ($this->uploadsFail) return Http::response(['error' => ['message' => 'Backend Error']], 500);
                preg_match('/\{"name".*?\}\r\n/s', $request->body(), $meta);
                $metadata = json_decode(trim($meta[0] ?? '{}'), true);
                $this->assertSame([$this->folders[$bearer] ?? 'missing'], $metadata['parents'] ?? null, 'Uploads go into the owner\'s DARIS Evidence folder.');
                $id = 'file-' . count($this->files) . '-' . bin2hex(random_bytes(3));
                $parts = explode("\r\n\r\n", $request->body(), 3);
                $this->files[$id] = ['owner' => $bearer, 'content' => preg_replace('/\r\n--daris_[a-f0-9]+--\r\n$/', '', substr($parts[2] ?? '', 0))];
                return Http::response(['id' => $id]);
            }
            if ($request->method() === 'POST' && str_contains($url, '/drive/v3/files')) {
                $this->assertSame(GoogleDriveService::FOLDER_NAME, $request['name']);
                $this->assertSame('application/vnd.google-apps.folder', $request['mimeType']);
                $this->folders[$bearer] = 'folder-' . $bearer;
                return Http::response(['id' => $this->folders[$bearer]]);
            }

            return Http::response(['error' => 'unexpected ' . $url], 500);
        });
    }

    private function evidenceRow(int $id): object
    {
        return DB::table('complaint_evidence')->where('evidence_id', $id)->first();
    }

    private function addCaseUpdateWith(array $saved): int
    {
        CaseUpdate::add($this->caseId, $this->a['coord']->account_id, 'investigation', 'Investigation note', 'Under Investigation', $saved);

        return (int) DB::table('complaint_evidence')->where('complaint_id', $this->caseId)->orderByDesc('evidence_id')->value('evidence_id');
    }

    public function test_a_coordinators_upload_goes_to_their_own_folder_and_others_read_it_through_the_owner(): void
    {
        $saved = FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'finding.pdf')], $this->a['coord']->account_id, $this->caseId);
        $this->assertSame('google_drive', $saved[0]['storage_provider']);
        $this->assertSame([$this->a['coord']->account_id, GoogleDriveService::CONNECTION_PERSONAL, $this->a['coord']->account_id],
            [$saved[0]['drive_owner_account_id'], $saved[0]['drive_owner_connection'], $saved[0]['uploaded_by_account_id']]);
        $this->assertArrayHasKey('folder-at-rt-coord', array_flip($this->folders), 'A DARIS Evidence folder was created in the coordinator\'s Drive.');
        $this->assertNull($saved[0]['drive_web_view_link'], 'No Drive link is stored.');

        $evidenceId = $this->addCaseUpdateWith($saved);
        $row = $this->evidenceRow($evidenceId);
        $this->assertSame(['google_drive', (int) $this->a['coord']->account_id, 'personal', (int) $this->a['coord']->account_id],
            [$row->storage_provider, (int) $row->drive_owner_account_id, $row->drive_owner_connection, (int) $row->uploaded_by_account_id], 'Case updates keep the Drive file.');

        // The Head has a different Google account; the file is read with the coordinator's token.
        $response = $this->actingAs($this->a['head'])->get(route('complaints.attachment') . '?id=' . $evidenceId . '&mode=download')->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());

        // A second upload reuses the folder.
        FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'second.pdf')], $this->a['coord']->account_id, $this->caseId);
        $this->assertCount(1, array_filter($this->requests, fn ($r) => str_starts_with($r, 'POST') && str_contains($r, '/drive/v3/files?fields=id')), 'The folder is created only once.');

        // Case-level access: a complainant cannot open a case-update file, an unrelated student cannot either.
        $this->actingAs($this->a['complainant'])->get(route('complaints.attachment') . '?id=' . $evidenceId)->assertForbidden();
        $this->actingAs($this->a['outsider'])->get(route('complaints.attachment') . '?id=' . $evidenceId)->assertForbidden();
    }

    public function test_a_coordinators_case_update_waits_on_the_server_and_moves_to_their_drive_when_the_head_approves(): void
    {
        $this->actingAs($this->a['coord'])->post(route('cases.show') . '?id=' . $this->caseId, [
            'case_action' => 'case_update', 'update_type' => 'other', 'update_type_other' => 'Note', 'details' => 'Interview notes attached.',
            'attachments' => [$this->fixtureUpload('pdf', 'interview.pdf')],
        ]);
        $approval = DB::table('case_approvals')->where('complaint_id', $this->caseId)->where('action_type', 'case_update')->where('status', 'Pending')->first();
        $this->assertNotNull($approval, json_encode(session('case_errors')));
        $held = json_decode($approval->payload, true)['_approval_files']['attachments'][0] ?? null;
        $this->assertSame('local', $held['storage_provider'] ?? null, 'While waiting for approval the file is on the server.');
        $heldPath = FileUploadService::storagePath($held['file_path']);
        $this->assertFileExists($heldPath);
        $this->assertSame([], $this->files, 'Nothing is in Drive before approval.');

        $this->actingAs($this->a['head'])->post(route('cases.show') . '?id=' . $this->caseId, [
            'case_action' => 'approval_decision', 'approval_id' => $approval->approval_id, 'approval_decision' => 'approve',
        ]);
        $row = DB::table('complaint_evidence')->where('complaint_id', $this->caseId)->whereNotNull('update_id')->orderByDesc('evidence_id')->first();
        $this->assertNotNull($row, json_encode(session('case_errors')));
        $this->assertSame(['google_drive', (int) $this->a['coord']->account_id, 'personal', (int) $this->a['coord']->account_id],
            [$row->storage_provider, (int) $row->drive_owner_account_id, $row->drive_owner_connection, (int) $row->uploaded_by_account_id],
            'Once approved the file is in the requesting coordinator\'s DARIS Evidence folder.');
        $this->assertArrayHasKey($row->drive_file_id, $this->files);
        $this->assertFileDoesNotExist($heldPath, 'The server copy is removed after the move.');
        $this->actingAs($this->a['head'])->get(route('complaints.attachment') . '?id=' . $row->evidence_id . '&mode=download')->assertOk();
    }

    public function test_a_respondents_upload_goes_to_the_assigned_coordinators_drive_and_stays_case_scoped(): void
    {
        DB::table('counter_statements')->insert(['complaint_id' => $this->caseId, 'respondent_id' => DB::table('complaint_respondents')->where('complaint_id', $this->caseId)->value('respondent_id'),
            'respondent_account_id' => $this->a['respondent']->account_id, 'content' => 'Draft', 'status' => 'Draft', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($this->a['respondent'])->get(route('student.involved_case_show') . '?id=' . $this->caseId)->assertOk();
        $this->post(route('student.involved_case_action') . '?id=' . $this->caseId, [
            'csrf_token' => \App\Helpers\Security::csrfToken(), 'case_action' => 'upload_counter_evidence',
            'counter_evidence' => [$this->fixtureUpload('pdf', 'my-side.pdf')],
        ])->assertRedirect();

        $row = DB::table('complaint_evidence')->where('complaint_id', $this->caseId)->whereNotNull('counter_statement_id')->orderByDesc('evidence_id')->first();
        $this->assertNotNull($row, json_encode(session('counter_errors')));
        $this->assertSame(['google_drive', (int) $this->a['coord']->account_id, 'personal', (int) $this->a['respondent']->account_id],
            [$row->storage_provider, (int) $row->drive_owner_account_id, $row->drive_owner_connection, (int) $row->uploaded_by_account_id],
            'The respondent needs no Google account; the file is kept in the assigned coordinator\'s Drive.');

        $this->actingAs($this->a['respondent'])->get(route('complaints.attachment') . '?id=' . $row->evidence_id . '&mode=download')->assertOk();
        $this->actingAs($this->a['coord'])->get(route('complaints.attachment') . '?id=' . $row->evidence_id . '&mode=download')->assertOk();
        $this->actingAs($this->a['outsider'])->get(route('complaints.attachment') . '?id=' . $row->evidence_id)->assertForbidden();
        $this->actingAs($this->a['reformer'])->get(route('complaints.attachment') . '?id=' . $row->evidence_id)->assertForbidden();
    }

    public function test_portal_uploads_without_a_connected_coordinator_and_new_complaints_stay_on_the_server(): void
    {
        DB::table('complaints')->where('complaint_id', $this->caseId)->update(['assigned_coordinator_account_id' => $this->a['reformer']->account_id]);
        $saved = FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'x.pdf')], $this->a['complainant']->account_id, $this->caseId);
        $this->assertSame(['local', null, (int) $this->a['complainant']->account_id], [$saved[0]['storage_provider'], $saved[0]['drive_owner_connection'], (int) $saved[0]['uploaded_by_account_id']]);

        $new = FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'y.pdf')], $this->a['complainant']->account_id, null);
        $this->assertSame('local', $new[0]['storage_provider'], 'A complaint being filed has no coordinator yet.');
        FileUploadService::removeSavedFiles(array_merge($saved, $new));
    }

    public function test_staff_uploads_use_the_shared_office_connection_and_record_who_connected_it(): void
    {
        $this->assertNull(GoogleDriveService::forEvidenceUpload($this->a['staff']->account_id, $this->caseId), 'No office connection: kept on the server.');
        $this->connectOffice('staff');
        $saved = FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'encoded.pdf')], $this->a['staff']->account_id, $this->caseId);
        $this->assertSame(['google_drive', (int) $this->a['staff']->account_id, 'office'],
            [$saved[0]['storage_provider'], (int) $saved[0]['drive_owner_account_id'], $saved[0]['drive_owner_connection']]);

        $evidenceId = $this->addCaseUpdateWith($saved);
        $this->actingAs($this->a['head'])->get(route('complaints.attachment') . '?id=' . $evidenceId . '&mode=download')->assertOk();
    }

    public function test_failed_uploads_fall_back_to_the_server_and_unsaved_drive_copies_are_removed(): void
    {
        $this->uploadsFail = true;
        $saved = FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'f.pdf')], $this->a['coord']->account_id, $this->caseId);
        $this->assertSame('local', $saved[0]['storage_provider']);
        $this->assertNotNull(FileUploadService::storagePath($saved[0]['file_path']));
        FileUploadService::removeSavedFiles($saved);

        $this->uploadsFail = false;
        $saved = FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'g.pdf')], $this->a['coord']->account_id, $this->caseId);
        $this->assertArrayHasKey($saved[0]['drive_file_id'], $this->files);
        FileUploadService::removeSavedFiles($saved);
        $this->assertArrayNotHasKey($saved[0]['drive_file_id'], $this->files, 'A Drive copy whose record was not saved is deleted.');

        // Files held for Head approval stay on the server (they are re-validated from disk).
        $held = FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'h.pdf')], $this->a['coord']->account_id, $this->caseId, null, false);
        $this->assertSame('local', $held[0]['storage_provider']);
        $this->assertSame((int) $this->a['coord']->account_id, FileUploadService::validateStoredFiles($held)[0]['uploaded_by_account_id']);
        FileUploadService::removeSavedFiles($held);
    }

    public function test_revoked_disconnected_and_missing_files_are_reported_safely(): void
    {
        $evidenceId = $this->addCaseUpdateWith(FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'r.pdf')], $this->a['coord']->account_id, $this->caseId));
        $url = route('complaints.attachment') . '?id=' . $evidenceId . '&mode=download';

        // Access revoked in Google (refresh token rejected).
        unset($this->tokens['rt-coord']);
        $page = $this->actingAs($this->a['head'])->get($url)->assertNotFound()->getContent();
        $this->assertStringContainsString('which DARIS can no longer access', $page);
        $this->assertStringContainsString("Drive Coord's Google Drive", $page, 'SDRU users are told whose Drive to reconnect.');
        $upload = FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'after.pdf')], $this->a['coord']->account_id, $this->caseId);
        $this->assertSame('local', $upload[0]['storage_provider'], 'New uploads fall back to the server.');
        FileUploadService::removeSavedFiles($upload);

        // Disconnected in DARIS.
        $this->tokens['rt-coord'] = 'at-rt-coord';
        GoogleCalendarService::instance()->userDisconnect($this->a['coord']->account_id);
        $this->actingAs($this->a['head'])->get($url)->assertNotFound()->assertSee('which DARIS can no longer access', false);

        // Reconnected, but the owner deleted the file.
        $this->connect('coord', 'rt-coord');
        $this->files = [];
        $this->actingAs($this->a['head'])->get($url)->assertNotFound()->assertSee('could not be found in', false);
    }

    public function test_complainants_get_a_neutral_message_and_only_their_own_files(): void
    {
        $saved = FileUploadService::saveToEvidence([$this->fixtureUpload('pdf', 'complaint.pdf')], $this->a['complainant']->account_id, $this->caseId);
        $this->assertSame([(int) $this->a['coord']->account_id, 'personal'], [(int) $saved[0]['drive_owner_account_id'], $saved[0]['drive_owner_connection']]);
        $evidenceId = DB::table('complaint_evidence')->insertGetId(['complaint_id' => $this->caseId, 'original_filename' => 'complaint.pdf', 'stored_filename' => '',
            'file_path' => '', 'mime_type' => 'application/pdf', 'file_size' => 10, 'uploaded_at' => now()] + FileUploadService::trackingColumns($saved[0]));

        $this->actingAs($this->a['complainant'])->get(route('complaints.attachment') . '?id=' . $evidenceId . '&mode=download')->assertOk();
        $this->actingAs($this->a['outsider'])->get(route('complaints.attachment') . '?id=' . $evidenceId)->assertForbidden();

        $this->files = [];
        $page = $this->actingAs($this->a['complainant'])->get(route('complaints.attachment') . '?id=' . $evidenceId)->assertNotFound()->getContent();
        $this->assertSame('This attachment is temporarily unavailable. Please contact the SDRU office.', $page, 'No staff names or Drive details for complainants.');
    }
}
