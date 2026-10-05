<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Security;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

/** Case-specific respondent invitation verification and Student registration. */
class ActivationController extends Controller
{
    private const INVALID_MESSAGE = 'This invitation is invalid, expired, or has already been used. Ask the SDRU office to send a new invitation.';

    public function show(Request $request): View|RedirectResponse
    {
        $token = trim((string) $request->query('token', $request->session()->get('respondent_invitation_token', '')));
        $invitation = $token !== '' ? $this->findInvitation($token) : null;
        $errorMessage = session('activate_error');

        if (!$invitation) $errorMessage = $errorMessage ?: self::INVALID_MESSAGE;
        elseif ($request->user()) {
            if ($this->claim($request, $token)) {
                return redirect()->route('dashboard')->with('success', 'Invitation verified. The case is now available under Cases Involving Me.');
            }
            $errorMessage = 'Sign in with the Student account whose email matches this invitation. No case information is available until the invitation is verified.';
        } else {
            $request->session()->put('respondent_invitation_token', $token);
        }

        return view('auth.activate', [
            'token' => $token,
            'invitation' => $invitation ? ['email' => $invitation['invitation_email']] : null,
            'errorMessage' => $errorMessage,
            'successMessage' => null,
            'isAuthenticated' => $request->user() !== null,
        ]);
    }

    public function activate(Request $request): RedirectResponse
    {
        $token = trim((string) $request->input('invitation_token', $request->session()->get('respondent_invitation_token', '')));
        $invitation = $token !== '' ? $this->findInvitation($token) : null;
        if (!$invitation) return redirect()->route('respondent.activate')->with('activate_error', self::INVALID_MESSAGE);

        if ($request->user()) {
            if ($this->claim($request, $token)) return redirect()->route('dashboard')->with('success', 'Invitation verified. The case is now available under Cases Involving Me.');
            return redirect()->to(route('respondent.activate') . '?token=' . urlencode($token))
                ->with('activate_error', 'Sign in with the Student account whose email matches this invitation.');
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        if ($email !== strtolower(trim((string) $invitation['invitation_email']))) {
            return $this->retry($token, 'The account email must match the address this invitation was sent to.');
        }
        if (User::findByEmailInexact($email)) {
            return redirect()->route('auth.login')->with('respondent_invitation_token', $token)
                ->withInput(['email' => $email])->with('error', 'A Student account already uses this email. Sign in to that account to verify the invitation.');
        }

        $firstName = trim((string) $request->input('first_name', ''));
        $lastName = trim((string) $request->input('last_name', ''));
        $password = (string) $request->input('password', '');
        if ($firstName === '' || $lastName === '') return $this->retry($token, 'Enter your first and last name.');
        if ($password !== (string) $request->input('confirm_password', '')) return $this->retry($token, 'Passwords do not match.');
        $passwordErrors = Security::strongPasswordErrors($password);
        if ($passwordErrors) return $this->retry($token, implode(' ', $passwordErrors));

        $created = User::createAccount([
            'first_name' => $firstName, 'last_name' => $lastName, 'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'student', 'status' => 'active',
            'phone_number' => '', 'gender' => '', 'address' => '',
        ]);
        if (!$created) return $this->retry($token, 'Could not create your Student account. Please try again.');

        $account = User::findByEmail($email);
        if (!$account || !$this->claim($request, $token, (int) $account['account_id'], $email)) {
            return $this->retry($token, 'Your account was created, but the invitation could not be verified. Please sign in with this Student account and open the invitation again.');
        }

        User::startSession($account, 'Student account created through a case invitation.');
        $request->session()->forget('respondent_invitation_token');
        return redirect()->route('dashboard')->with('success', 'Student account created and invitation verified. The case is now available under Cases Involving Me.');
    }

    private function claim(Request $request, string $token, ?int $accountId = null, ?string $emailOverride = null): bool
    {
        $user = $request->user()?->getAttributes();
        $accountId = $accountId ?: (int) ($user['account_id'] ?? 0);
        $email = strtolower(trim((string) ($emailOverride ?? ($user['email'] ?? ''))));
        if ($accountId <= 0 && $email === '') return false;

        $invitation = $this->findInvitation($token);
        if (!$invitation || strtolower(trim((string) $invitation['invitation_email'])) !== $email) return false;
        if (!CaseRecord::linkRespondent((int) $invitation['complaint_id'], (int) $invitation['respondent_id'], $accountId, $token)) return false;

        $account = $user ?: User::findRow($accountId);
        if ($account) AuditLog::record($account, 'Respondent Invitation Verified', 'Verified a case-specific respondent invitation for case ' . $invitation['case_number'] . '.');
        $request->session()->forget('respondent_invitation_token');
        return true;
    }

    private function findInvitation(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $row = DB::selectOne("SELECT r.respondent_id, r.complaint_id, r.invitation_token, r.invitation_email, r.invited_at,
                   c.case_number, c.case_source
            FROM complaint_respondents r
            INNER JOIN complaints c ON c.complaint_id = r.complaint_id
            WHERE r.invitation_token = ? AND r.invitation_email IS NOT NULL
              AND (c.case_source IS NULL OR c.case_source <> 'Legacy')
            LIMIT 1", [$hash]);
        if (!$row || CaseRecord::invitationIsExpired((string) $row->invited_at)) return null;
        return (array) $row;
    }

    private function retry(string $token, string $message): RedirectResponse
    {
        return redirect()->to(route('respondent.activate') . '?token=' . urlencode($token))->with('activate_error', $message);
    }
}
