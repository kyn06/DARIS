<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Security;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GoogleCalendarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Connects Google Calendar / Gmail / Drive from Settings. Heads and
 * coordinators link their own Google account (per-user connection, which also
 * binds Google sign-in); other staff connect the shared office calendar.
 */
class GoogleCalendarConnectController extends Controller
{
    private const STAFF_ROLES = ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
    private const PER_USER_ROLES = GoogleCalendarService::PERSONAL_CONNECTION_ROLES;

    public function __invoke(Request $request): RedirectResponse|Response
    {
        $user = $request->user();
        $roleKey = Security::normalizeRole($user->role);

        if (!in_array($roleKey, self::STAFF_ROLES, true)) {
            return $this->toSettings('cal_error', 'Only SDRU staff can connect the office Google Calendar.');
        }

        $service = GoogleCalendarService::instance();

        if ($request->query('diag') === '1') {
            return response("Add this EXACT URL under 'Authorized redirect URIs' in Google Cloud Console:\n\n"
                . $service->redirectUri() . "\n\n"
                . 'Calendar API scope:  ' . $service->scopes() . "\n"
                . 'Client ID set:       ' . ($service->isConfigured() ? 'yes' : 'NO - set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env') . "\n", 200)
                ->header('Content-Type', 'text/plain; charset=utf-8');
        }

        if (!$service->isConfigured()) {
            return $this->toSettings('cal_error', 'Google Calendar is not configured. Set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in the .env file.');
        }
        if ($request->filled('error')) {
            return $this->toSettings('cal_error', 'Google Calendar connection was cancelled. You can try again from Settings.');
        }

        if (!$request->has('code')) {
            $request->session()->forget('google_calendar_oauth_state');
            return redirect()->away($service->authUrl());
        }

        $stateOk = $service->consumeState();
        $request->session()->forget('google_calendar_oauth_state');
        if (!$stateOk) {
            return $this->toSettings('cal_error', 'Invalid Google Calendar connection state. Please try again.');
        }

        $accountId = (int) $user->account_id;
        $usedPerUserConnection = in_array($roleKey, self::PER_USER_ROLES, true) && $accountId > 0;
        $result = $usedPerUserConnection
            ? $service->connectAsStaff($accountId, (string) $request->query('code'), true)
            : $service->handleCallback((string) $request->query('code'));

        if (empty($result['success'])) {
            return $this->toSettings('cal_error', $result['message'] ?? 'Could not connect Google. Please try again.');
        }
        // The staff member who connects the shared office account becomes the Drive owner of the evidence it stores.
        if (!$usedPerUserConnection) {
            $service->recordOfficeConnector($accountId);
        }

        $message = 'Google Calendar, Gmail, and Drive connected'
            . (!empty($result['email']) ? ' (' . $result['email'] . ')' : '')
            . '. New hearings will be added to the calendar automatically, and encrypted backups can be uploaded to Drive.';

        $redirect = redirect()->route('settings.index');

        // A verified Google identity linked from Settings becomes this account's
        // Google sign-in identity and updates the DARIS email to Google's email.
        if ($usedPerUserConnection && !empty($result['sub'])) {
            $bind = User::bindGoogleSub($accountId, (string) $result['sub'], (string) ($result['email'] ?? ''));
            if (empty($bind['success'])) {
                $redirect->with('cal_error', $bind['message']);
            } else {
                $message .= ' ' . $bind['message'];
            }
        }

        return $redirect->with('cal_message', $message);
    }

    private function toSettings(string $key, string $message): RedirectResponse
    {
        return redirect()->route('settings.index')->with($key, $message);
    }
}
