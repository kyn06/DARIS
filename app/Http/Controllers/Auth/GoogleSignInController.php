<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\GoogleAuth;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SecuritySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * "Sign in with Google" (OpenID Connect authorization-code flow). The ID token
 * is verified against Google's keys and the nonce before any claim is used;
 * account resolution rules live in User::loginWithGoogle().
 */
class GoogleSignInController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|Response
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $config = GoogleAuth::config();
        $clientId = trim((string) ($config['client_id'] ?? ''));
        $clientSecret = trim((string) ($config['client_secret'] ?? ''));
        $hostedDomains = GoogleAuth::googleDomains();
        $hostedDomain = count($hostedDomains) === 1
            ? $hostedDomains[0]
            : trim((string) ($config['hosted_domain'] ?? ''));
        $verifySsl = (bool) ($config['verify_ssl'] ?? true);

        if ($request->query('diag') === '1') {
            $idOk = $clientId !== '' && !str_starts_with($clientId, 'YOUR_');
            $secretOk = $clientSecret !== '' && !str_starts_with($clientSecret, 'YOUR_');
            return response("Add this EXACT URL under 'Authorized redirect URIs' in Google Cloud Console:\n\n"
                . $this->redirectUri($config) . "\n\n"
                . 'Client ID set:     ' . ($idOk ? 'yes' : 'NO - set GOOGLE_CLIENT_ID in .env') . "\n"
                . 'Client secret set: ' . ($secretOk ? 'yes' : 'NO - set GOOGLE_CLIENT_SECRET in .env') . "\n", 200)
                ->header('Content-Type', 'text/plain; charset=utf-8');
        }

        // The Terms of Service / Privacy Notice are acknowledged once after sign-in (EnsureTermsAccepted).
        if (!SecuritySettings::get()['google_signin_enabled']) {
            return $this->fail('Google sign-in is currently disabled by the system administrator. Please use your email and password instead.');
        }
        if (!GoogleAuth::isConfigured()) {
            return $this->fail('Google sign-in is not configured yet. Please set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in the .env file.');
        }
        if ($request->filled('error')) {
            return $this->fail('Google sign-in was cancelled. You can log in with your email and password instead.');
        }

        if (!$request->has('code')) {
            // Step 1: send the user to Google's consent screen.
            $state = bin2hex(random_bytes(16));
            $nonce = bin2hex(random_bytes(16));
            $request->session()->put(['google_oauth_state' => $state, 'google_oauth_nonce' => $nonce]);

            $params = [
                'client_id' => $clientId,
                'redirect_uri' => $this->redirectUri($config),
                'response_type' => 'code',
                'scope' => 'openid email profile',
                'state' => $state,
                'nonce' => $nonce,
                'access_type' => 'online',
                'prompt' => 'select_account',
            ];
            if (count($hostedDomains) === 1) {
                $params['hd'] = $hostedDomain;
            }

            return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
        }

        // Step 2: the redirect back from Google.
        $state = (string) $request->query('state', '');
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $nonce = (string) $request->session()->pull('google_oauth_nonce', '');
        if ($state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
            return $this->fail('Invalid Google sign-in state. Please try again.');
        }

        try {
            $tokens = Http::asForm()->timeout(20)->withOptions(['verify' => $verifySsl])->post('https://oauth2.googleapis.com/token', [
                'code' => (string) $request->query('code'),
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $this->redirectUri($config),
                'grant_type' => 'authorization_code',
            ])->json() ?? [];
        } catch (Throwable $exception) {
            $tokens = ['curl_error' => $exception->getMessage()];
        }

        if (empty($tokens['id_token'])) {
            $detail = $tokens['error_description'] ?? $tokens['curl_error'] ?? null;
            return $this->fail('Could not verify your Google account.' . ($detail ? ' (' . $detail . ')' : ' Please try again.'));
        }

        // A lost session must never silently skip replay protection.
        if ($nonce === '') {
            return $this->fail('Your Google sign-in session expired. Please try again.');
        }

        $verified = GoogleAuth::verifyIdToken((string) $tokens['id_token'], $nonce);
        if (empty($verified['ok'])) {
            Log::error('Google sign-in rejected: ' . ($verified['error'] ?? 'unknown'));
            return $this->fail('Could not verify your Google account. Please try again.');
        }

        $payload = $verified['payload'];
        $email = $verified['email'];

        if ($hostedDomains !== []) {
            $emailDomain = GoogleAuth::emailDomain($email);
            $isConfiguredTestGmail = $emailDomain === 'gmail.com'
                && in_array('gmail.com', GoogleAuth::testingGoogleDomains(), true)
                && trim((string) ($verified['hosted_domain'] ?? '')) === '';

            if ($emailDomain === ''
                || !in_array($emailDomain, $hostedDomains, true)
                || (!GoogleAuth::isAllowedHostedDomain($verified['hosted_domain']) && !$isConfiguredTestGmail)) {
                return $this->fail('Only approved Google accounts may use Google sign-in.');
            }
        }

        $firstName = trim((string) ($payload['given_name'] ?? ''));
        $lastName = trim((string) ($payload['family_name'] ?? ''));
        if ($firstName === '' || $lastName === '') {
            $nameParts = explode(' ', trim((string) ($payload['name'] ?? $email)));
            $firstName = $firstName !== '' ? $firstName : array_shift($nameParts);
            $lastName = $lastName !== '' ? $lastName : trim(implode(' ', $nameParts));
        }

        $result = User::loginWithGoogle([
            'email' => $email,
            'google_sub' => $verified['sub'],
            'first_name' => mb_substr($firstName, 0, 100),
            'last_name' => mb_substr($lastName !== '' ? $lastName : '-', 0, 100),
        ]);

        if (!$result) {
            return $this->fail(session('error') ?? 'Could not sign you in with Google. Please try again.');
        }

        $invitationToken = (string) $request->session()->get('respondent_invitation_token', '');
        if ($invitationToken !== '') {
            return redirect()->to(route('respondent.activate') . '?token=' . urlencode($invitationToken));
        }

        // Back to the page that sent a signed-out user here (e.g. a case link in an email).
        return redirect()->intended(route('dashboard'));
    }

    private function redirectUri(array $config): string
    {
        return !empty($config['redirect_uri']) ? (string) $config['redirect_uri'] : route('auth.google_signin');
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('auth.login')->with('error', $message);
    }
}
