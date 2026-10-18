<?php

namespace App\Services;

use App\Helpers\GoogleAuth;
use App\Support\FieldEncryption;
use DateTime;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Google Calendar integration for hearings, plus the Google connections:
 *
 *  - the shared office-wide connection (system_settings
 *    google_calendar_refresh_token / google_calendar_email), and
 *  - per-user connections (user_google_connections): heads and coordinators
 *    link their own Google account so hearing events and correspondence come
 *    from their own Calendar/Gmail.
 *
 * Both refresh tokens are encrypted at rest (App\Support\FieldEncryption) and
 * read back decrypted by the database connection.
 *
 * `sub` is Google's immutable subject id for the linked account; the email
 * alone is not a safe identity because Workspace addresses can be reissued.
 */
class GoogleCalendarService
{
    /** Roles that link their own Google account; other SDRU staff use the shared office connection. */
    public const PERSONAL_CONNECTION_ROLES = ['head-of-sdru', 'sdru-head', 'coordinator', 'reformation-coordinator'];

    private array $config;
    private int $defaultAccountId = 0;
    private ?string $accessTokenCache = null;
    private ?int $accessTokenAccountId = null;

    private function __construct()
    {
        $this->config = GoogleAuth::config();
    }

    public static function instance($unused = null): self
    {
        return new self();
    }

    // ---- Per-user connections ---------------------------------------------

    public function userConnectionRow($accountId): ?array
    {
        try {
            $row = DB::table('user_google_connections')->where('account_id', (int) $accountId)->first(['refresh_token', 'email', 'sub']);
            if ($row && $this->googleIdentityInUseByAnotherAccount(
                (int) $accountId,
                (string) ($row->email ?? ''),
                (string) ($row->sub ?? '')
            )) {
                DB::table('user_google_connections')->where('account_id', (int) $accountId)->delete();
                return null;
            }
        } catch (Throwable) {
            return null;
        }

        return $row ? (array) $row : null;
    }

    public function userConnected($accountId): bool
    {
        $row = $this->userConnectionRow($accountId);
        return $row !== null && trim((string) ($row['refresh_token'] ?? '')) !== '';
    }

    public function userConnectedEmail($accountId): string
    {
        $row = $this->userConnectionRow($accountId);
        return $row !== null ? trim((string) ($row['email'] ?? '')) : '';
    }

    public function userConnect($accountId, $refreshToken, $email = '', $sub = ''): bool
    {
        $accountId = (int) $accountId;
        $refreshToken = (string) $refreshToken;
        if ($accountId <= 0 || $refreshToken === '') {
            return false;
        }

        if ($this->googleIdentityInUseByAnotherAccount($accountId, (string) $email, (string) $sub)) {
            return false;
        }

        try {
            DB::insert('INSERT INTO user_google_connections (account_id, refresh_token, email, `sub`, created_at, updated_at)
                VALUES (?, ?, ?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE refresh_token = VALUES(refresh_token), email = VALUES(email), `sub` = VALUES(`sub`), updated_at = NOW()',
                // The refresh token is encrypted at rest (FieldEncryption); readers get it decrypted.
                [$accountId, FieldEncryption::protect($refreshToken), (string) $email, (string) $sub]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function userDisconnect($accountId): bool
    {
        DB::table('user_google_connections')->where('account_id', (int) $accountId)->delete();
        return true;
    }

    /** Completes OAuth for a head/coordinator and stores their own refresh token. */
    public function connectAsStaff($accountId, $code, $verifySsl = true): array
    {
        $accountId = (int) $accountId;
        if ($accountId <= 0 || trim((string) $code) === '') {
            return ['success' => false, 'message' => 'Invalid connection request.'];
        }

        $result = $this->exchangeCode($code, $verifySsl);
        if (empty($result['success'])) {
            return ['success' => false, 'message' => $result['message'] ?? 'Could not connect Google. Please try again.'];
        }

        $refreshToken = (string) ($result['refreshToken'] ?? '');
        $email = (string) ($result['email'] ?? '');
        $subject = (string) ($result['sub'] ?? '');

        // Personal connections update the DARIS email and bind Google sign-in,
        // so Google's verified identity token is required.
        if ($email === '' || $subject === '') {
            return ['success' => false, 'message' => 'Google did not return a verified identity. No changes were made. Please reconnect and try again.'];
        }

        $currentSub = trim((string) DB::table('accounts')->where('account_id', $accountId)->value('google_sub'));
        if ($currentSub !== '' && !hash_equals($currentSub, $subject)) {
            return ['success' => false, 'message' => 'This DARIS account is already linked to a different Google account. No Google services were connected.'];
        }

        if ($this->googleIdentityInUseByAnotherAccount($accountId, $email, $subject)) {
            return ['success' => false, 'message' => 'This Google account is already in use by another DARIS account. It cannot be connected to Calendar, Gmail, or Drive here.'];
        }

        return $this->userConnect($accountId, $refreshToken, $email, $subject)
            ? ['success' => true, 'email' => $email, 'sub' => $subject]
            : ['success' => false, 'message' => 'Could not save your Google connection. Please try again.'];
    }

    /** A personal Google identity may belong to only one DARIS account. */
    private function googleIdentityInUseByAnotherAccount(int $accountId, string $email, string $sub): bool
    {
        $email = strtolower(trim($email));
        $sub = trim($sub);
        if ($accountId <= 0 || ($email === '' && $sub === '')) return false;

        $usedByAccount = DB::table('accounts')
            ->where('account_id', '<>', $accountId)
            ->where(function ($query) use ($email, $sub) {
                if ($email !== '') $query->whereRaw('LOWER(TRIM(email)) = ?', [$email]);
                if ($sub !== '') {
                    $email !== '' ? $query->orWhere('google_sub', $sub) : $query->where('google_sub', $sub);
                }
            })
            ->exists();

        if ($usedByAccount) return true;

        return DB::table('user_google_connections')
            ->where('account_id', '<>', $accountId)
            ->where(function ($query) use ($email, $sub) {
                if ($email !== '') $query->whereRaw('LOWER(TRIM(email)) = ?', [$email]);
                if ($sub !== '') {
                    $email !== '' ? $query->orWhere('sub', $sub) : $query->where('sub', $sub);
                }
            })
            ->exists();
    }

    // ---- Shared connection (system_settings) --------------------------------

    private function settingGet(string $key): ?string
    {
        try {
            $value = DB::table('system_settings')->where('setting_key', $key)->value('setting_value');
        } catch (Throwable) {
            return null;
        }

        return $value === null ? null : (string) $value;
    }

    private function settingSet(string $key, $value): bool
    {
        DB::insert('INSERT INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)',
            [$key, FieldEncryption::isKeyedSecret('system_settings', $key) ? FieldEncryption::protect((string) $value) : (string) $value, now()->format('Y-m-d H:i:s')]);
        return true;
    }

    private function settingDelete(string $key): bool
    {
        DB::table('system_settings')->where('setting_key', $key)->delete();
        return true;
    }

    public function isConfigured(): bool
    {
        return GoogleAuth::isConfigured();
    }

    public function isConnected(): bool
    {
        // Hearing pages scope this service to the signed-in account. Match
        // accessTokenFor(): prefer that account's connection, then fall back
        // to the shared office connection.
        if ($this->defaultAccountId > 0 && $this->userConnected($this->defaultAccountId)) {
            return true;
        }

        return (bool) $this->settingGet('google_calendar_refresh_token');
    }

    public function connectedEmail(): ?string
    {
        if ($this->defaultAccountId > 0) {
            $email = $this->userConnectedEmail($this->defaultAccountId);
            if ($email !== '') {
                return $email;
            }
        }

        return $this->settingGet('google_calendar_email');
    }

    public function disconnect(): void
    {
        $this->settingDelete('google_calendar_refresh_token');
        $this->settingDelete('google_calendar_email');
        $this->settingDelete('google_calendar_connected_by_account_id');
    }

    /** Records which DARIS account connected the shared office account (its Drive owner for evidence). */
    public function recordOfficeConnector($accountId): void
    {
        $this->settingSet('google_calendar_connected_by_account_id', (string) (int) $accountId);
    }

    /** The DARIS account that connected the shared office account, or null if unknown / not connected. */
    public function officeConnectorAccountId(): ?int
    {
        if (!$this->settingGet('google_calendar_refresh_token')) return null;
        $id = (int) $this->settingGet('google_calendar_connected_by_account_id');

        return $id > 0 ? $id : null;
    }

    // ---- OAuth flow -----------------------------------------------------------

    public function redirectUri(): string
    {
        $configured = trim((string) ($this->config['calendar_redirect_uri'] ?? ''));

        return $configured !== '' ? $configured : route('auth.google_connect_calendar');
    }

    public function authUrl(): string
    {
        $hostedDomains = GoogleAuth::googleDomains();
        $state = bin2hex(random_bytes(16));
        session()->put('google_calendar_oauth_state', $state);

        $params = [
            'client_id' => trim((string) ($this->config['client_id'] ?? '')),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => $this->scopes(),
            'state' => $state,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
        ];
        if (count($hostedDomains) === 1) {
            $params['hd'] = $hostedDomains[0];
        }

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    public function scopes(): string
    {
        return trim((string) ($this->config['calendar_scopes'] ?? 'https://www.googleapis.com/auth/calendar.events'));
    }

    public function consumeState(): bool
    {
        $sent = (string) request()->query('state', '');
        $expected = (string) session('google_calendar_oauth_state', '');

        return $sent !== '' && $expected !== '' && hash_equals($expected, $sent);
    }

    public function handleCallback($code, $verifySsl = true): array
    {
        $result = $this->exchangeCode($code, $verifySsl);
        if (empty($result['success'])) {
            return $result;
        }

        $this->settingSet('google_calendar_refresh_token', $result['refreshToken']);
        $this->settingSet('google_calendar_email', $result['email']);

        return $result;
    }

    /**
     * Exchanges an authorization code for a refresh token WITHOUT touching the
     * shared connection, so one person's Google account can never overwrite it.
     */
    private function exchangeCode($code, $verifySsl = true): array
    {
        $response = $this->httpJson('https://oauth2.googleapis.com/token', 'POST', [
            'code' => $code,
            'client_id' => trim((string) ($this->config['client_id'] ?? '')),
            'client_secret' => trim((string) ($this->config['client_secret'] ?? '')),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ], null, $verifySsl, true);

        $refreshToken = (string) ($response['refresh_token'] ?? '');
        if ($refreshToken === '') {
            return ['success' => false, 'message' => $response['error_description'] ?? $response['curl_error'] ?? 'Google did not return a refresh token.'];
        }

        // Only the signed ID token proves the email and `sub` came from Google;
        // the userinfo call is a fallback for a response without one.
        $sub = '';
        $email = '';
        $idToken = (string) ($response['id_token'] ?? '');
        if ($idToken !== '') {
            $verified = GoogleAuth::verifyIdToken($idToken);
            if (empty($verified['ok'])) {
                Log::error('Google connect rejected: ' . ($verified['error'] ?? 'unknown'));
                return ['success' => false, 'message' => 'Google could not verify this account, so the connection was not saved. Please reconnect and try again.'];
            }
            $sub = $verified['sub'];
            $email = $verified['email'];
        }

        if ($email === '') {
            $email = trim((string) $this->profileEmail($response['access_token'] ?? '', $verifySsl));
        }
        if ($email === '') {
            return ['success' => false, 'message' => 'Google did not return an account email for this connection, so the account could not be verified. Reconnect and make sure the Google account is not blocked by your Workspace admin.'];
        }
        if (!GoogleAuth::isGoogleEmail($email)) {
            return ['success' => false, 'message' => GoogleAuth::domainMessage(GoogleAuth::googleDomains())];
        }

        return ['success' => true, 'email' => $email, 'sub' => $sub, 'refreshToken' => $refreshToken];
    }

    private function profileEmail($accessToken, $verifySsl = true): ?string
    {
        if ($accessToken === '') {
            return null;
        }

        foreach (['https://www.googleapis.com/oauth2/v2/userinfo', 'https://openidconnect.googleapis.com/v1/userinfo'] as $endpoint) {
            $response = $this->httpJson($endpoint, 'GET', [], $accessToken, $verifySsl);
            $email = trim((string) ($response['email'] ?? ''));
            if ($email !== '') {
                return $email;
            }
        }

        return null;
    }

    // ---- Access tokens --------------------------------------------------------

    /** Access token for an account, falling back to the shared office connection. */
    public function accessTokenFor($accountId = 0): ?string
    {
        $accountId = (int) $accountId;
        if ($this->accessTokenCache !== null && $this->accessTokenAccountId === $accountId) {
            return $this->accessTokenCache;
        }

        $refreshToken = $accountId > 0 ? trim((string) ($this->userConnectionRow($accountId)['refresh_token'] ?? '')) : '';
        $refreshToken = $refreshToken ?: $this->settingGet('google_calendar_refresh_token');
        if (!$refreshToken) {
            return null;
        }

        $response = $this->httpJson('https://oauth2.googleapis.com/token', 'POST', [
            'grant_type' => 'refresh_token',
            'client_id' => trim((string) ($this->config['client_id'] ?? '')),
            'client_secret' => trim((string) ($this->config['client_secret'] ?? '')),
            'refresh_token' => $refreshToken,
        ], null, null, true);

        if (empty($response['access_token'])) {
            return null;
        }

        $this->accessTokenCache = $response['access_token'];
        $this->accessTokenAccountId = $accountId;

        return $this->accessTokenCache;
    }

    public function accessToken(): ?string
    {
        return $this->accessTokenFor($this->defaultAccountId);
    }

    /** Scopes subsequent calendar calls to one user's own Google account. */
    public function forAccount($accountId): self
    {
        $this->defaultAccountId = (int) $accountId;
        $this->accessTokenCache = null;
        $this->accessTokenAccountId = null;

        return $this;
    }

    // ---- Calendar API -----------------------------------------------------------

    public function createEvent(array $hearing, $withConference = false): array
    {
        if ($withConference && trim((string) ($hearing['google_meet_link'] ?? '')) !== '') {
            $withConference = false;
        }

        $event = $this->buildEventPayload($hearing, $withConference);
        $token = $this->accessToken();
        if (!$token) {
            return ['success' => false, 'message' => 'Google Calendar is not connected.'];
        }

        $url = 'https://www.googleapis.com/calendar/v3/calendars/primary/events' . ($withConference ? '?conferenceDataVersion=1' : '');
        $response = $this->httpJson($url, 'POST', $event, $token);
        if (empty($response['id'])) {
            return ['success' => false, 'message' => $this->apiError($response)];
        }

        return [
            'success' => true,
            'event_id' => $response['id'],
            'html_link' => $response['htmlLink'] ?? null,
            'hangout_link' => $response['hangoutLink'] ?? null,
        ];
    }

    public function updateEvent($eventId, array $hearing): array
    {
        $event = $this->buildEventPayload($hearing, false);
        $token = $this->accessToken();
        if (!$token || !preg_match('/^[A-Za-z0-9_\-]{3,}$/', (string) $eventId)) {
            return ['success' => false, 'message' => 'Google Calendar is not connected.'];
        }

        $response = $this->httpJson('https://www.googleapis.com/calendar/v3/calendars/primary/events/' . rawurlencode($eventId), 'PATCH', $event, $token);
        if (empty($response['id'])) {
            return ['success' => false, 'message' => $this->apiError($response)];
        }

        return ['success' => true, 'html_link' => $response['htmlLink'] ?? null, 'hangout_link' => $response['hangoutLink'] ?? null];
    }

    public static function isGoogleMeetLink(string $url): bool
    {
        $host = strtolower((string) parse_url(trim($url), PHP_URL_HOST));
        if (!in_array($host, ['meet.google.com', 'www.meet.google.com'], true)) {
            return false;
        }

        $segments = array_values(array_filter(explode('/', trim((string) parse_url(trim($url), PHP_URL_PATH), '/'))));
        $meetingCode = strtolower((string) end($segments));

        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+){2,}$/', $meetingCode) === 1;
    }

    /** Restricts a Meet space so participants need the host to admit them. */
    public function requireHostFirstMeetAccess(string $meetLink): array
    {
        if (!self::isGoogleMeetLink($meetLink)) {
            return ['success' => false, 'message' => 'A valid Google Meet link is required to apply host-first access.'];
        }

        $token = $this->accessToken();
        if (!$token) {
            return ['success' => false, 'message' => 'Google Calendar is not connected. Reconnect Google in Settings to apply restricted Meet access.'];
        }

        $segments = array_values(array_filter(explode('/', trim((string) parse_url(trim($meetLink), PHP_URL_PATH), '/'))));
        $meetingCode = rawurlencode((string) end($segments));
        $space = $this->httpJson('https://meet.googleapis.com/v2/spaces/' . $meetingCode, 'GET', [], $token);
        if (!empty($space['error'])) {
            return ['success' => false, 'message' => $this->meetAccessError($space)];
        }

        $spaceName = trim((string) ($space['name'] ?? ''));
        if (!preg_match('/^spaces\/([A-Za-z0-9_-]+)$/', $spaceName, $matches)) {
            return ['success' => false, 'message' => 'Google Meet did not return a valid meeting space. Please generate a new link.'];
        }

        $updated = $this->httpJson(
            'https://meet.googleapis.com/v2/spaces/' . rawurlencode($matches[1]) . '?updateMask=config.accessType',
            'PATCH',
            ['config' => ['accessType' => 'RESTRICTED']],
            $token
        );
        if (!empty($updated['error'])) {
            return ['success' => false, 'message' => $this->meetAccessError($updated)];
        }

        if (strtoupper((string) ($updated['config']['accessType'] ?? '')) !== 'RESTRICTED') {
            return ['success' => false, 'message' => 'Google Meet did not confirm restricted access for this link. The link was not returned.'];
        }

        return ['success' => true];
    }

    private function meetAccessError(array $response): string
    {
        $details = $response['error']['message'] ?? $response['error_description'] ?? '';
        $reason = strtolower((string) ($response['error']['status'] ?? '') . ' ' . $details);

        if (str_contains($reason, 'disabled') || str_contains($reason, 'has not been used')) {
            return 'The Google Meet API is not enabled for DARIS. Ask the Google Cloud administrator to enable it, then reconnect Google Calendar in Settings.';
        }
        if (str_contains($reason, 'scope') || str_contains($reason, 'permission') || str_contains($reason, 'forbidden')) {
            return 'Google access is missing permission to restrict Meet access. Reconnect Google Calendar in Settings and approve the Meet settings permission. If it still fails, ask the Google Workspace administrator to enable the Google Meet API.';
        }

        return 'Google Meet could not apply restricted access to this link. ' . ($details !== '' ? $details : 'Please try again or contact the Google Workspace administrator.');
    }

    public function deleteEvent($eventId): array
    {
        $token = $this->accessToken();
        if (!$token || !preg_match('/^[A-Za-z0-9_\-]{3,}$/', (string) $eventId)) {
            return ['success' => false, 'message' => 'Google Calendar is not connected.'];
        }

        $response = $this->httpJson('https://www.googleapis.com/calendar/v3/calendars/primary/events/' . rawurlencode($eventId), 'DELETE', [], $token);
        if (isset($response['error'])) {
            return ['success' => false, 'message' => $this->apiError($response)];
        }

        return ['success' => true];
    }

    public function upcomingEvents($maxResults = 10): array
    {
        $token = $this->accessToken();
        if (!$token) {
            return ['success' => false, 'events' => []];
        }

        $params = http_build_query([
            'maxResults' => max(1, min(50, (int) $maxResults)),
            'orderBy' => 'startTime',
            'singleEvents' => 'true',
            'timeMin' => gmdate('c', time() - 60),
        ]);
        $response = $this->httpJson('https://www.googleapis.com/calendar/v3/calendars/primary/events?' . $params, 'GET', [], $token);
        if (!empty($response['error'])) {
            return ['success' => false, 'events' => []];
        }

        $events = [];
        foreach (($response['items'] ?? []) as $item) {
            $events[] = [
                'id' => $item['id'] ?? '',
                'summary' => $item['summary'] ?? $item['description'] ?? 'Untitled',
                'start' => $item['start']['dateTime'] ?? ($item['start']['date'] ?? null),
                'link' => $item['htmlLink'] ?? '#',
                'hangout' => $item['hangoutLink'] ?? null,
            ];
        }

        return ['success' => true, 'events' => $events];
    }

    // ---- Helpers ------------------------------------------------------------------

    private function buildEventPayload(array $hearing, $includeConference = false): array
    {
        $venue = trim((string) ($hearing['venue'] ?? ''));
        $remarks = trim((string) ($hearing['remarks'] ?? ''));
        $meetLink = trim((string) ($hearing['google_meet_link'] ?? ''));

        $lines = [
            'Case: ' . ($hearing['case_number'] ?? ''),
            'Complainant: ' . ($hearing['complainant_name'] ?? ''),
            'Venue: ' . ($venue !== '' ? $venue : 'TBD'),
        ];
        if ($meetLink !== '') $lines[] = 'Google Meet: ' . $meetLink;
        if ($remarks !== '') $lines[] = 'Remarks: ' . $remarks;

        $datetime = new DateTime($hearing['hearing_datetime'], new DateTimeZone('Asia/Manila'));
        $end = (clone $datetime)->modify('+' . max(1, (int) ($this->config['event_duration_minutes'] ?? 60)) . ' minutes');

        $payload = [
            'summary' => 'Hearing - ' . ($hearing['case_number'] ?? ('Case #' . (int) ($hearing['complaint_id'] ?? 0))),
            'description' => implode("\n", $lines),
            'start' => ['dateTime' => $datetime->format('c'), 'timeZone' => 'Asia/Manila'],
            'end' => ['dateTime' => $end->format('c'), 'timeZone' => 'Asia/Manila'],
        ];
        if ($venue !== '') {
            $payload['location'] = $venue;
        }
        if ($includeConference && $meetLink === '') {
            $payload['conferenceData'] = [
                'createRequest' => [
                    'requestId' => 'sicms-hearing-' . (int) ($hearing['hearing_id'] ?? 0) . '-' . bin2hex(random_bytes(6)),
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                ],
            ];
        }

        return $payload;
    }

    private function apiError(array $response): string
    {
        $message = $response['error']['message'] ?? ($response['error_description'] ?? $response['curl_error'] ?? null);

        return $message === null ? 'Unknown error communicating with Google Calendar.' : 'Google Calendar error: ' . $message;
    }

    private function httpJson(string $url, string $method = 'GET', array $payload = [], $accessToken = null, $verifySsl = null, bool $formEncoded = false): array
    {
        $verifySsl = $verifySsl === null ? (bool) ($this->config['verify_ssl'] ?? true) : (bool) $verifySsl;

        try {
            $request = Http::timeout(25)->withOptions(['verify' => $verifySsl]);
            $request = $formEncoded ? $request->asForm() : $request->asJson();
            if (is_string($accessToken) && $accessToken !== '') {
                $request = $request->withToken($accessToken);
            }
            $response = $request->send($method, $url, $payload ? [$formEncoded ? 'form_params' : 'json' => $payload] : []);
        } catch (Throwable $exception) {
            return ['curl_error' => $exception->getMessage()];
        }

        return $response->json() ?? ['raw' => $response->body()];
    }
}
