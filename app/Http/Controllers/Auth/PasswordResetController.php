<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Security;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Forgot / reset password.
 *
 * The forgot page never reveals whether an account exists: every request that
 * passes the per-browser limiter shows the same sentence. The real rate limit
 * lives on the account row (one link per 60 s, three per hour), so clearing
 * cookies cannot bypass it. Reset links are single-use, hashed at rest and
 * expire after 60 minutes; a completed reset ends every signed-in session.
 */
class PasswordResetController extends Controller
{
    /** How many requests one browser may make before it is asked to slow down. */
    private const SESSION_MAX = 4;
    private const SESSION_WINDOW_SECONDS = 600;

    public function showForgot(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        return view('auth.forgot_password', [
            'errorMessage' => session('password_reset_error'),
            'successMessage' => session('password_reset_success'),
            'submittedEmail' => '',
        ]);
    }

    public function sendLink(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->backToForgot('password_reset_error', 'Please enter the email address on your DARIS account.');
        }

        $recent = $this->recentAttempts($request);
        if (count($recent) >= self::SESSION_MAX) {
            // Decided before the database is touched, so it reveals nothing.
            return $this->backToForgot('password_reset_error', 'Several reset links were requested from this browser just now. Please wait a few minutes and try again, or ask the SDRU office to reset it for you.');
        }
        $request->session()->put('password_reset_attempts', array_merge($recent, [time()]));

        $account = User::findByEmailInexact($email);
        if ($account) {
            $issued = User::createPasswordResetToken((int) $account['account_id']);

            if (!empty($issued['ok'])) {
                $resetUrl = Mailer::applicationUrl('reset_password.php?token=' . urlencode($issued['token']));
                $fullName = trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? ''));

                // Always the system mailbox, never the account's own Gmail.
                $sent = Mailer::send((string) $account['email'], 'Reset your DARIS password',
                    Mailer::passwordResetEmailBody($fullName, $resetUrl, User::PASSWORD_RESET_TTL_MINUTES));
                if (!$sent) {
                    Log::error('DARIS password reset email was not delivered for account ' . (int) $account['account_id'] . '.');
                }

                AuditLog::record($account, 'Password Reset Requested',
                    'A password reset link was requested from the sign-in page for ' . $account['email'] . '.');
            } else {
                Log::error('DARIS password reset refused for account ' . (int) $account['account_id'] . ': ' . (string) ($issued['error'] ?? 'unknown'));
            }
        }

        return $this->backToForgot('password_reset_success',
            'If that email address belongs to a DARIS account, a reset link is on its way. The link works for 60 minutes and can only be used once.');
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        // A signed-in visitor following an old link is sent back to their account.
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $token = trim((string) $request->query('token', ''));
        $account = $token !== '' ? User::findAccountByResetToken($token) : null;

        $validityNote = '';
        $expiresAt = $account !== null ? trim((string) ($account['password_reset_expires_at'] ?? '')) : '';
        if ($expiresAt !== '' && strtotime($expiresAt) !== false) {
            $validityNote = 'This link can be used once and expires at ' . date('M d, Y h:i A', strtotime($expiresAt)) . '.';
        }

        return view('auth.reset_password', [
            'token' => $token,
            'account' => $account,
            'renderForm' => $account !== null,
            'validityNote' => $validityNote,
            'errorMessage' => session('password_reset_link_error'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $token = trim((string) $request->input('reset_token', $request->query('token', '')));
        $account = $token !== '' ? User::findAccountByResetToken($token) : null;
        $retry = fn (string $message, string $query) => redirect()->to(route('auth.reset_password') . $query)
            ->with('password_reset_link_error', $message);

        if ($token === '' || !$account) {
            return $retry('This reset link is invalid or has expired. Please ask for a new one.',
                $token === '' ? '?invalid=1' : '?token=' . urlencode($token) . '&invalid=1');
        }

        $password = (string) $request->input('password', '');
        if ($password !== (string) $request->input('confirm_password', '')) {
            return $retry('Passwords do not match.', '?token=' . urlencode($token));
        }

        // Same policy as the account form and activation page.
        $passwordErrors = Security::strongPasswordErrors($password);
        if ($passwordErrors) {
            return $retry(implode(' ', $passwordErrors), '?token=' . urlencode($token));
        }

        $accountId = (int) $account['account_id'];
        if (!User::completePasswordReset($accountId, $password)) {
            return $retry('Could not save your new password. This link may have just been used. Please ask for a new one.', '?token=' . urlencode($token));
        }

        // Anyone signed in elsewhere loses that session.
        User::revokeAllLoginSessions($accountId);
        AuditLog::record($account, 'Password Reset Completed',
            'The password for ' . $account['email'] . ' was set again through a reset link. All signed-in sessions for this account were ended.');

        $request->session()->regenerate(true);

        return redirect()->route('auth.login')->with('success', 'Your password has been reset. Sign in with your new password.');
    }

    /** Timestamps of this browser's recent requests, oldest first. */
    private function recentAttempts(Request $request): array
    {
        $now = time();
        $attempts = $request->session()->get('password_reset_attempts', []);

        return array_values(array_filter(is_array($attempts) ? $attempts : [],
            static fn ($stamp) => is_int($stamp) && ($now - $stamp) < self::SESSION_WINDOW_SECONDS));
    }

    private function backToForgot(string $key, string $message): RedirectResponse
    {
        return redirect()->route('auth.forgot_password')->with($key, $message);
    }
}
