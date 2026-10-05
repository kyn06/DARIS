<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Security;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTermsAccepted;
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
        $invitationToken = trim((string) $request->query('invitation', ''));
        if ($invitationToken !== '') $request->session()->put('respondent_invitation_token', $invitationToken);
        $termsRequired = false;
        if ($request->user()) {
            // Signed in but the current Terms/Privacy version is not acknowledged yet: show the blocking modal here.
            $termsRequired = EnsureTermsAccepted::required($request->user()->getAttributes());
            if (!$termsRequired) {
                return redirect()->route('dashboard');
            }
        }

        return view('auth.login', [
            'termsRequired' => $termsRequired,
            'termsUser' => $termsRequired ? $request->user()->getAttributes() : [],
            'termsError' => session('terms_error'),
            // logout redirects here with logged_out=1 so this page can raise the
            // browser-side flag protected pages read on a back/forward restore.
            'justLoggedOut' => $request->query('logged_out') === '1',
            'logoutFlagValue' => json_encode(Security::LOGOUT_FLAG),
            'successMessage' => session('success'),
            'errorMessage' => session('error'),
            'invitationPending' => trim((string) $request->session()->get('respondent_invitation_token', '')) !== '',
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

        // The Terms of Service / Privacy Notice are acknowledged once after sign-in (EnsureTermsAccepted).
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

            $invitationToken = (string) $request->session()->get('respondent_invitation_token', '');
            if ($invitationToken !== '') {
                return redirect()->to(route('respondent.activate') . '?token=' . urlencode($invitationToken));
            }

            return redirect()->route('dashboard');
        }

        Security::recordFailedLogin($email);
        if (Security::isLoginLocked($email)) {
            return $this->lockedResponse($email);
        }

        return redirect()->route('auth.login')->withInput($request->only('email'))->with('error', 'Invalid email or password.');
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
