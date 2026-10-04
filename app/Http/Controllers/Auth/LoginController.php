<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Security;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginSession;
use App\Models\User;
use App\Support\Chatbot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            // logout redirects here with logged_out=1 so this page can raise the
            // browser-side flag protected pages read on a back/forward restore.
            'justLoggedOut' => $request->query('logged_out') === '1',
            'logoutFlagValue' => json_encode(Security::LOGOUT_FLAG),
            'successMessage' => session('success'),
            'errorMessage' => session('error'),
            'privacyError' => session('privacy_error'),
        ]);
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        // The public help chatbot posts JSON to this same public URL (some
        // shared hosts block requests to nested paths).
        if (str_contains(strtolower((string) $request->header('Content-Type')), 'application/json')) {
            return $this->chatbot($request);
        }

        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        // The Terms and Conditions agreement is required server-side too (the disabled button is only a convenience).
        // Checked before the credentials, so a missing agreement is never counted as a failed login attempt.
        if (!self::agreedToPrivacyPolicy($request)) {
            return redirect()->route('auth.login')->withInput($request->only('email'))
                ->with('privacy_error', self::PRIVACY_AGREEMENT_MESSAGE);
        }

        if (Security::isLoginLocked($email)) {
            return $this->lockedResponse($email);
        }

        $userData = $email !== '' ? User::findByEmail($email) : null;
        if ($userData && password_verify($password, (string) ($userData['password_hash'] ?? ''))) {
            if ($userData['status'] == 'inactive') {
                return redirect()->route('auth.login')->withInput($request->only('email'))
                    ->with('error', 'Your account is deactivated. Please contact the SDRU office.');
            }

            Security::clearLoginAttempts($email);
            User::startSession($userData, 'User logged in successfully.');

            return redirect()->route('dashboard');
        }

        Security::recordFailedLogin($email);
        if (Security::isLoginLocked($email)) {
            return $this->lockedResponse($email);
        }

        return redirect()->route('auth.login')->withInput($request->only('email'))->with('error', 'Invalid email or password.');
    }

    public const PRIVACY_AGREEMENT_MESSAGE = 'Please confirm that you have read and agree to the Terms and Conditions before logging in.';

    /** The login form's "I have read and agree to the Terms and Conditions" checkbox (also sent by the Google sign-in link). */
    public static function agreedToPrivacyPolicy(Request $request): bool
    {
        return (string) $request->input('privacy_agreement', '') === '1';
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            AuditLog::record($user->getAttributes(), 'User Logout', 'User logged out.');
            // Revoke the server-side record of this session too, so the session
            // list in Settings cannot keep offering a session that is gone.
            LoginSession::revoke($request->session()->getId(), (int) $user->account_id);
        }

        Security::destroySession(false);

        return redirect()->to(route('auth.login') . '?logged_out=1')
            ->header('Clear-Site-Data', '"cache"');
    }

    /** "Registration is closed" — kept for old links to the sign-up page. */
    public function createAccount(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('auth.login')
            ->with('error', 'New account registration is closed. Please contact the SDRU office if you need an account.');
    }

    private function chatbot(Request $request): JsonResponse
    {
        $message = trim((string) $request->json('message', $request->input('message', '')));
        if ($message === '') {
            return response()->json([
                'success' => true,
                'answer' => 'Please type a question so I can help you.',
                'suggestions' => Chatbot::defaultSuggestions(),
            ]);
        }

        return response()->json(['success' => true] + Chatbot::respond($message));
    }

    private function lockedResponse(string $email): RedirectResponse
    {
        $remainingMinutes = max(1, (int) ceil(Security::loginLockRemaining($email) / 60));

        return redirect()->route('auth.login')
            ->with('error', 'Too many failed login attempts. Please try again in ' . $remainingMinutes . ' minute(s).');
    }
}
