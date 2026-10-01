<?php

namespace App\Services;

use App\Helpers\GoogleAuth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Sends correspondence FROM a user's own connected Gmail via the Gmail API
 * (users.messages.send). Tokens live in `user_google_connections`, managed by
 * GoogleCalendarService. When the actor is not connected the caller falls back
 * to the shared SMTP Mailer.
 */
class UserGoogleMailer
{
    private array $config;

    private function __construct()
    {
        $this->config = GoogleAuth::config();
    }

    public static function instance($unused = null): self
    {
        return new self();
    }

    /**
     * @return array{sent:bool,reason?:string,id?:string} reason is one of
     *         not_connected (use SMTP), invalid, token, api.
     */
    public function sendFromUser($accountId, $to, $subject, $htmlBody, $fromName = 'DARIS'): array
    {
        $accountId = (int) $accountId;
        $to = trim((string) $to);
        $subject = trim((string) $subject);
        $fromName = trim((string) $fromName) ?: 'DARIS';

        if ($accountId <= 0 || $to === '' || $subject === '') {
            return ['sent' => false, 'reason' => 'invalid'];
        }

        $row = $this->userConnectionRow($accountId);
        if ($row === null || trim((string) ($row['refresh_token'] ?? '')) === '') {
            return ['sent' => false, 'reason' => 'not_connected'];
        }

        $accessToken = $this->userAccessToken($row);
        if ($accessToken === null || $accessToken === '') {
            return ['sent' => false, 'reason' => 'token'];
        }

        $fromEmail = trim((string) ($row['email'] ?? '')) !== '' ? (string) $row['email'] : $to;
        $raw = $this->rawMessage($to, $subject, (string) $htmlBody, $fromName, $fromEmail);
        $encoded = rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');

        $response = $this->httpJson('https://gmail.googleapis.com/gmail/v1/users/me/messages', ['raw' => $encoded], $accessToken);
        if (empty($response['id'])) {
            return ['sent' => false, 'reason' => 'api'];
        }

        return ['sent' => true, 'id' => (string) $response['id']];
    }

    private function userConnectionRow(int $accountId): ?array
    {
        try {
            $row = DB::table('user_google_connections')->where('account_id', $accountId)->first(['refresh_token', 'email']);
        } catch (Throwable) {
            return null;
        }

        return $row ? (array) $row : null;
    }

    private function userAccessToken(array $row): ?string
    {
        $response = $this->httpJson('https://oauth2.googleapis.com/token', [
            'grant_type' => 'refresh_token',
            'client_id' => trim((string) ($this->config['client_id'] ?? '')),
            'client_secret' => trim((string) ($this->config['client_secret'] ?? '')),
            'refresh_token' => (string) $row['refresh_token'],
        ]);

        return empty($response['access_token']) ? null : (string) $response['access_token'];
    }

    private function rawMessage($to, $subject, $htmlBody, $fromName, $fromEmail): string
    {
        $crlf = "\r\n";
        $headers = [
            'From: ' . $this->encodeName($fromName) . ' <' . $fromEmail . '>',
            'To: <' . $to . '>',
            'Subject: ' . $this->encodeName($subject),
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
        ];

        return implode($crlf, $headers) . $crlf . $crlf . $htmlBody;
    }

    private function encodeName($value): string
    {
        return '=?UTF-8?B?' . base64_encode((string) $value) . '?=';
    }

    private function httpJson(string $url, array $payload, ?string $accessToken = null): array
    {
        try {
            $request = Http::timeout(25)->withOptions(['verify' => (bool) ($this->config['verify_ssl'] ?? true)])->asJson();
            if ($accessToken) {
                $request = $request->withToken($accessToken);
            }
            $response = $request->post($url, $payload);
        } catch (Throwable $exception) {
            return ['curl_error' => $exception->getMessage()];
        }

        return $response->json() ?? ['raw' => $response->body()];
    }
}
