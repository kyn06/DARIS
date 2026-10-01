<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Security;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Respondent account activation from the emailed invitation link: the
 * respondent sets a password, the account becomes active and the case
 * timeline records the activation. Links expire after 72 hours.
 */
class ActivationController extends Controller
{
    private const EXPIRED_MESSAGE = 'This activation link has expired. For your security, activation links are valid for 72 hours. '
        . 'Please contact the SDRU office or your assigned coordinator and ask them to resend your invitation. '
        . 'Your respondent account and case details are kept, and a new link will be emailed to you.';
    private const INVALID_MESSAGE = 'This activation link is no longer valid. It may have been replaced by a newer invitation, already used, or expired. '
        . 'Please use the link in your most recent invitation email, or contact the SDRU office to have a new link sent. '
        . 'If you already activated your account, you can log in with your password.';

    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $token = trim((string) $request->query('token', ''));
        $errorMessage = session('activate_error');
        $invitation = $token !== '' ? $this->findInvitation($token) : null;

        if ($invitation && CaseRecord::invitationIsExpired((string) ($invitation['invited_at'] ?? ''))) {
            $errorMessage = self::EXPIRED_MESSAGE;
            $invitation = null;
        } elseif (!$invitation && $errorMessage === null && !$request->has('success')) {
            $errorMessage = self::INVALID_MESSAGE;
        }

        $successMessage = session('activate_success');
        if ($request->has('success')) {
            $successMessage = $successMessage ?? 'Your account has been activated. You can now log in.';
        }

        return view('auth.activate', compact('token', 'invitation', 'errorMessage', 'successMessage'));
    }

    public function activate(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $token = trim((string) $request->input('invitation_token', $request->query('token', '')));
        $invitation = $token !== '' ? $this->findInvitation($token) : null;
        if ($invitation && CaseRecord::invitationIsExpired((string) ($invitation['invited_at'] ?? ''))) {
            return redirect()->route('respondent.activate')->with('activate_error', self::EXPIRED_MESSAGE);
        }

        if (!$token || !$invitation) {
            return redirect()->route('respondent.activate')->with('activate_error', self::INVALID_MESSAGE);
        }

        if (($invitation['account_status'] ?? '') === 'active') {
            return redirect()->route('auth.login')->with('error', 'This activation link has already been used. You can log in with your password.');
        }

        $retry = fn (string $message) => redirect()->to(route('respondent.activate') . '?token=' . urlencode($token))->with('activate_error', $message);

        $password = (string) $request->input('password', '');
        if ($password !== (string) $request->input('confirm_password', '')) {
            return $retry('Passwords do not match.');
        }

        $passwordErrors = Security::strongPasswordErrors($password);
        if ($passwordErrors) {
            return $retry(implode(' ', $passwordErrors));
        }

        $updated = DB::update("UPDATE accounts SET password_hash = ?, status = 'active', updated_at = ? WHERE account_id = ? AND role IN ('student', 'respondent')",
            [password_hash($password, PASSWORD_DEFAULT), now()->format('Y-m-d H:i:s'), (int) $invitation['account_id']]);
        if ($updated !== 1) {
            return $retry('Could not activate your account. Please try again.');
        }

        CaseRecord::clearRespondentInvitation((int) $invitation['complaint_id'], (int) $invitation['respondent_id']);

        CaseRecord::recordCaseActivity((int) $invitation['complaint_id'], 'Respondent Account Activated',
            'Respondent ' . $invitation['full_name'] . ' activated their portal account via the invitation link.',
            (int) $invitation['account_id']);

        AuditLog::record([
            'account_id' => (int) $invitation['account_id'],
            'email' => $invitation['email'],
            'first_name' => $invitation['first_name'],
            'last_name' => $invitation['last_name'],
            'role' => 'respondent',
        ], 'Account Activation', 'Respondent activated their account for case ' . $invitation['case_number'] . ' via invitation link.');

        $request->session()->regenerate(true);

        return redirect()->to(route('respondent.activate') . '?success=1')
            ->with('activate_success', 'Your account has been activated. You can now log in with the password you set.');
    }

    private function findInvitation(string $token): ?array
    {
        $row = DB::selectOne("SELECT r.respondent_id, r.complaint_id, r.full_name, r.invitation_token, r.invited_at,
                   a.account_id, a.email, a.first_name, a.last_name, a.status AS account_status,
                   a.role AS account_role, c.case_number, c.case_source
            FROM complaint_respondents r
            INNER JOIN complaints c ON c.complaint_id = r.complaint_id
            INNER JOIN accounts a ON a.account_id = r.account_id
            WHERE r.invitation_token = ? AND a.role IN ('student', 'respondent')
              AND (c.case_source IS NULL OR c.case_source <> 'Legacy')
            LIMIT 1", [$token]);

        return $row ? (array) $row : null;
    }
}
