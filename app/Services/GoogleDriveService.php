<?php

namespace App\Services;

use App\Helpers\GoogleAuth;
use App\Helpers\Security;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Evidence storage in SDRU personnel's own Google Drives (there is no central
 * SDRU Google account).
 *
 * Every file has one Drive owner: a DARIS account plus the connection that
 * holds the file. 'personal' is that account's own Google connection
 * (Head, Discipline / Reformation Coordinator); 'office' is the shared office
 * connection that an SDRU Staff member set up. Uploads go to a private
 * "DARIS Evidence" folder in the owner's Drive and are never shared: DARIS
 * requests only the drive.file scope, creates no permissions and shows no
 * Drive links. Downloads use the owner's connection, so any user who passes
 * DARIS's own case access check can open a file kept in someone else's Drive.
 *
 * Owner of a new upload (forEvidenceUpload):
 *  - Head / coordinators: their own connection;
 *  - SDRU Staff: the shared office connection;
 *  - complainants / respondents: the case's assigned Discipline Coordinator,
 *    else its Reformation Coordinator;
 * and the server's evidence folder when that connection is missing.
 */
class GoogleDriveService
{
    public const CONNECTION_PERSONAL = 'personal';
    public const CONNECTION_OFFICE = 'office';
    public const FOLDER_NAME = 'DARIS Evidence';
    private const FOLDER_MIME = 'application/vnd.google-apps.folder';
    private const PORTAL_ROLES = ['student', 'employee', 'private-individual'];
    private const OFFICE_ROLES = ['admin', 'sdr-staff', 'sdru-staff'];

    private array $config;
    private ?string $accessToken = null;
    private int $accountId;
    private ?string $connection;
    private ?int $ownerAccountId;
    private string $lastError = '';
    private bool $tokenRejected = false;
    private ?string $folderId = null;

    /**
     * Legacy form: the account's own connection, falling back to the office
     * one. Kept for evidence stored before owners were recorded.
     */
    public function __construct($unused = null, $accountId = 0, ?string $connection = null, ?int $ownerAccountId = null)
    {
        $this->accountId = (int) $accountId;
        $this->connection = $connection;
        $this->ownerAccountId = $ownerAccountId;
        $this->config = GoogleAuth::config();
    }

    /** The connection that holds a file with a recorded owner. */
    public static function forOwner(?int $ownerAccountId, string $connection): self
    {
        return new self(null, (int) $ownerAccountId, $connection, $ownerAccountId ?: null);
    }

    /** Why the last forEvidenceUpload() kept files on the server (for logs; no personal data). */
    public static string $lastSkipReason = '';

    /** Where a new upload by $uploaderAccountId should go, or null to keep it on the server. */
    public static function forEvidenceUpload(int $uploaderAccountId, ?int $complaintId = null): ?self
    {
        self::$lastSkipReason = '';
        if ($uploaderAccountId <= 0) return null;
        if (!GoogleAuth::isConfigured()) { self::$lastSkipReason = 'Google is not configured (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET).'; return null; }

        try {
            $role = Security::normalizeRole((string) DB::table('accounts')->where('account_id', $uploaderAccountId)->value('role'));
            $calendar = GoogleCalendarService::instance();

            if (in_array($role, GoogleCalendarService::PERSONAL_CONNECTION_ROLES, true)) {
                if ($calendar->userConnected($uploaderAccountId)) return self::forOwner($uploaderAccountId, self::CONNECTION_PERSONAL);
                self::$lastSkipReason = 'the uploader (account #' . $uploaderAccountId . ') has not connected Google in Settings.';
                return null;
            }
            if (in_array($role, self::OFFICE_ROLES, true)) {
                if ($calendar->isConnected()) return self::forOwner($calendar->officeConnectorAccountId(), self::CONNECTION_OFFICE);
                self::$lastSkipReason = 'the shared office Google account is not connected.';
                return null;
            }
            if (in_array($role, self::PORTAL_ROLES, true) && $complaintId) {
                $case = DB::table('complaints')->where('complaint_id', $complaintId)
                    ->first(['assigned_coordinator_account_id', 'assigned_reformation_coordinator_account_id']);
                foreach ([$case->assigned_coordinator_account_id ?? null, $case->assigned_reformation_coordinator_account_id ?? null] as $coordinatorId) {
                    if ((int) $coordinatorId > 0 && $calendar->userConnected((int) $coordinatorId)) {
                        return self::forOwner((int) $coordinatorId, self::CONNECTION_PERSONAL);
                    }
                }
                self::$lastSkipReason = 'no coordinator with a connected Google account is assigned to case #' . $complaintId . '.';
            } elseif (in_array($role, self::PORTAL_ROLES, true)) {
                self::$lastSkipReason = 'a new complaint has no assigned coordinator yet.';
            } else {
                self::$lastSkipReason = 'role "' . $role . '" does not store evidence in Drive.';
            }
        } catch (Throwable $exception) {
            Log::warning('DARIS Drive: could not choose an evidence owner; keeping the file on the server. ' . $exception->getMessage());
        }

        return null;
    }

    /** ['account_id' => ?int, 'connection' => ?string] recorded with each Drive file. */
    public function owner(): array
    {
        return ['account_id' => $this->ownerAccountId, 'connection' => $this->connection];
    }

    public function isAvailable(): bool
    {
        return $this->accessToken() !== null;
    }

    /** True when Google refused the stored grant (disconnected, revoked or expired access). */
    public function connectionRejected(): bool
    {
        return $this->tokenRejected;
    }

    /** Reason for the most recent Drive/API failure, for logs (never contains file contents). */
    public function lastError(): string
    {
        return trim($this->lastError);
    }

    /** Uploads into the owner's private "DARIS Evidence" folder; null on any failure. */
    public function upload($filePath, $filename, $mimeType): ?array
    {
        $token = $this->accessToken();
        if (!$token || !is_file($filePath)) return null;

        $folderId = $this->evidenceFolderId($token);
        if ($folderId === null) return null;

        $metadata = json_encode(['name' => basename($filename), 'description' => 'DARIS evidence', 'parents' => [$folderId]], JSON_THROW_ON_ERROR);
        $boundary = 'daris_' . bin2hex(random_bytes(12));
        $body = "--{$boundary}\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . $metadata . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: {$mimeType}\r\n\r\n"
            . file_get_contents($filePath) . "\r\n"
            . "--{$boundary}--\r\n";

        try {
            $response = $this->http(60)->withToken($token)
                ->withBody($body, 'multipart/related; boundary=' . $boundary)
                ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id');
        } catch (Throwable $exception) {
            $this->lastError = self::describeFailure(0, null, '', $exception->getMessage());
            return null;
        }

        $data = $response->json();
        if (!empty($data['id'])) {
            // No sharing link is stored or shown: files stay private to the owner's Drive.
            return ['drive_file_id' => $data['id'], 'drive_web_view_link' => null];
        }

        $this->lastError = self::describeFailure($response->status(), $data, $response->body(), '');

        return null;
    }

    public function download($fileId): ?string
    {
        $token = $this->accessToken();
        if (!$token || trim((string) $fileId) === '') return null;

        try {
            $response = $this->http(60)->withToken($token)
                ->get('https://www.googleapis.com/drive/v3/files/' . rawurlencode((string) $fileId) . '?alt=media');
        } catch (Throwable $exception) {
            $this->lastError = self::describeFailure(0, null, '', $exception->getMessage());
            return null;
        }

        if (!$response->successful()) {
            $this->lastError = self::describeFailure($response->status(), $response->json(), '', '');
            return null;
        }

        return $response->body();
    }

    /** Best-effort removal of a file DARIS uploaded (used when saving its record fails). */
    public function delete($fileId): bool
    {
        $token = $this->accessToken();
        if (!$token || trim((string) $fileId) === '') return false;

        try {
            return $this->http(30)->withToken($token)
                ->delete('https://www.googleapis.com/drive/v3/files/' . rawurlencode((string) $fileId))->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * The owner's "DARIS Evidence" folder, created on first use. With the
     * drive.file scope DARIS can only see folders it created itself, so the
     * search never touches the rest of the owner's Drive.
     */
    private function evidenceFolderId(string $token): ?string
    {
        if ($this->folderId !== null) return $this->folderId;

        try {
            $query = "name = '" . self::FOLDER_NAME . "' and mimeType = '" . self::FOLDER_MIME . "' and trashed = false";
            $found = $this->http(30)->withToken($token)->get('https://www.googleapis.com/drive/v3/files', [
                'q' => $query, 'spaces' => 'drive', 'fields' => 'files(id)', 'pageSize' => 1,
            ]);
            if ($found->successful() && !empty($found->json('files.0.id'))) {
                return $this->folderId = (string) $found->json('files.0.id');
            }

            $created = $this->http(30)->withToken($token)
                ->post('https://www.googleapis.com/drive/v3/files?fields=id', ['name' => self::FOLDER_NAME, 'mimeType' => self::FOLDER_MIME]);
            if ($created->successful() && !empty($created->json('id'))) {
                return $this->folderId = (string) $created->json('id');
            }
            $this->lastError = self::describeFailure($created->status(), $created->json(), $created->body(), '');
        } catch (Throwable $exception) {
            $this->lastError = self::describeFailure(0, null, '', $exception->getMessage());
        }

        return null;
    }

    private function accessToken(): ?string
    {
        if ($this->accessToken !== null) return $this->accessToken;
        $refreshToken = $this->refreshToken();
        if (!$refreshToken) {
            $this->lastError = 'The Google connection that holds this file is not connected to DARIS.';
            return null;
        }

        try {
            $response = $this->http(25)->asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'refresh_token',
                'client_id' => $this->config['client_id'] ?? '',
                'client_secret' => $this->config['client_secret'] ?? '',
                'refresh_token' => $refreshToken,
            ]);
        } catch (Throwable $exception) {
            $this->lastError = self::describeFailure(0, null, '', $exception->getMessage());
            return null;
        }

        $this->accessToken = $response->json('access_token');
        if ($this->accessToken === null) {
            // invalid_grant: the owner revoked DARIS's access, or the grant expired.
            $this->tokenRejected = in_array($response->json('error'), ['invalid_grant', 'unauthorized_client'], true) || $response->status() === 401;
            $this->lastError = self::describeFailure($response->status(), $response->json(), '', '');
        }

        return $this->accessToken;
    }

    private function http(int $timeout): PendingRequest
    {
        return Http::timeout($timeout)->withOptions(['verify' => (bool) ($this->config['verify_ssl'] ?? true)]);
    }

    /** Turns a Google API error payload into a short, human-readable reason. */
    private static function describeFailure($status, $data, $rawBody, $curlError): string
    {
        if ($curlError !== '') {
            return 'Network error contacting Google Drive: ' . $curlError;
        }

        $reason = trim((string) ($data['error']['errors'][0]['message'] ?? $data['error']['message'] ?? $data['error_description'] ?? (is_string($data['error'] ?? null) ? $data['error'] : '')));
        if ($reason === '') {
            $reason = trim(mb_strimwidth((string) $rawBody, 0, 200, '...'));
        }
        if ($status === 401 && stripos($reason, 'Active session is invalid') !== false) {
            $reason .= '. The saved Google grant is no longer valid - revoke this app at '
                . 'https://myaccount.google.com/permissions and reconnect it from Settings.';
        }
        if ($status === 403 && stripos($reason, 'SERVICE_DISABLED') !== false) {
            $reason .= '. Enable the Google Drive API for the project in the Cloud Console.';
        }

        return $status > 0 ? 'Google Drive returned HTTP ' . $status . ($reason !== '' ? ': ' . $reason : '') : $reason;
    }

    /**
     * Refresh token of the connection that holds the files: the owner's own
     * connection, the shared office connection, or (legacy rows) the given
     * account's connection falling back to the office one.
     */
    private function refreshToken(): ?string
    {
        if ($this->connection === self::CONNECTION_PERSONAL) {
            return $this->accountId > 0 ? $this->userRefreshToken($this->accountId) : null;
        }
        if ($this->connection === self::CONNECTION_OFFICE) {
            return $this->officeRefreshToken();
        }

        return ($this->accountId > 0 ? $this->userRefreshToken($this->accountId) : null) ?? $this->officeRefreshToken();
    }

    private function userRefreshToken(int $accountId): ?string
    {
        try {
            $token = trim((string) (GoogleCalendarService::instance()->userConnectionRow($accountId)['refresh_token'] ?? ''));
        } catch (Throwable) {
            return null;
        }

        return $token !== '' ? $token : null;
    }

    private function officeRefreshToken(): ?string
    {
        try {
            $token = DB::table('system_settings')->where('setting_key', 'google_calendar_refresh_token')->value('setting_value');
        } catch (Throwable) {
            return null;
        }

        return $token !== null && $token !== '' ? (string) $token : null;
    }
}
