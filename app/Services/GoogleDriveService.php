<?php

namespace App\Services;

use App\Helpers\GoogleAuth;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Stores evidence uploads in Google Drive using the uploader's own Google
 * connection (Settings > Google), falling back to the shared office-wide one.
 */
class GoogleDriveService
{
    private array $config;
    private ?string $accessToken = null;
    private int $accountId;
    private string $lastError = '';

    public function __construct($unused = null, $accountId = 0)
    {
        $this->accountId = (int) $accountId;
        $this->config = GoogleAuth::config();
    }

    public function isAvailable(): bool
    {
        return $this->accessToken() !== null;
    }

    /** Reason for the most recent Drive/API failure, for surfacing in the UI. */
    public function lastError(): string
    {
        return trim($this->lastError);
    }

    public function upload($filePath, $filename, $mimeType): ?array
    {
        $token = $this->accessToken();
        if (!$token || !is_file($filePath)) return null;

        $metadata = json_encode(['name' => basename($filename), 'description' => 'DARIS attachment'], JSON_THROW_ON_ERROR);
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
                ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,webViewLink');
        } catch (Throwable $exception) {
            $this->lastError = self::describeFailure(0, null, '', $exception->getMessage());
            return null;
        }

        $data = $response->json();
        if (!empty($data['id'])) {
            return ['drive_file_id' => $data['id'], 'drive_web_view_link' => $data['webViewLink'] ?? ''];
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
        } catch (Throwable) {
            return null;
        }

        return $response->successful() ? $response->body() : null;
    }

    private function accessToken(): ?string
    {
        if ($this->accessToken !== null) return $this->accessToken;
        $refreshToken = $this->refreshToken();
        if (!$refreshToken) return null;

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

        $reason = trim((string) ($data['error']['errors'][0]['message'] ?? $data['error']['message'] ?? ''));
        if ($reason === '') {
            $reason = trim((string) $rawBody);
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

    /** Per-user refresh token first, then the shared office-wide connection. */
    private function refreshToken(): ?string
    {
        if ($this->accountId > 0) {
            try {
                $connection = GoogleCalendarService::instance()->userConnectionRow($this->accountId);
                $token = trim((string) ($connection['refresh_token'] ?? ''));
                if ($token !== '') {
                    return $token;
                }
            } catch (Throwable) {
                // Fall back to the shared connection.
            }
        }

        try {
            $token = DB::table('system_settings')->where('setting_key', 'google_calendar_refresh_token')->value('setting_value');
        } catch (Throwable) {
            return null;
        }

        return $token !== null && $token !== '' ? (string) $token : null;
    }
}
