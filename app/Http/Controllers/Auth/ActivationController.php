<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Security;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Notification;
use App\Models\User;
use App\Services\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Helpers\PhoneNumber;
use App\Helpers\Sex;

/** Case-specific respondent invitation verification and Student registration. */
class ActivationController extends Controller
{
    // Respondent types recorded on the case that fix the invited account's type.
    private const ROLE_BY_RESPONDENT_TYPE = ['Student' => 'student', 'Employee' => 'employee', 'Private Individual' => 'private-individual'];
    private const ROLE_LABELS = ['student' => 'Student', 'employee' => 'Employee', 'private-individual' => 'Private Individual'];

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
            'invitation' => $invitation ? ['email' => $invitation['invitation_email'], 'locked_role' => $this->lockedRole($invitation)] : null,
            'roleLabels' => self::ROLE_LABELS,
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
                ->withInput(['email' => $email])->with('error', 'A DARIS account already uses this email. Sign in to that account to verify the invitation.');
        }

        $firstName = trim((string) $request->input('first_name', ''));
        $lastName = trim((string) $request->input('last_name', ''));
        $password = (string) $request->input('password', '');
        if ($firstName === '' || $lastName === '') return $this->retry($token, 'Enter your first and last name.');
        if ($password !== (string) $request->input('confirm_password', '')) return $this->retry($token, 'Passwords do not match.');
        $passwordErrors = Security::strongPasswordErrors($password);
        if ($passwordErrors) return $this->retry($token, implode(' ', $passwordErrors));

        // A type fixed by the invitation cannot be changed by editing the form.
        $role = $this->lockedRole($invitation) ?? trim((string) $request->input('role', 'student'));
        if (!in_array($role, ['student', 'employee', 'private-individual'], true)) return $this->retry($token, 'Choose Student, Employee, or Private Individual.');
        $profileData = ['phone_number' => '', 'gender' => '', 'address' => ''];
        if ($role !== 'student') {
            if (!in_array(substr(strrchr($email, '@') ?: '', 1), ['gmail.com', 'clsu.edu.ph'], true)) return $this->retry($token, 'Use a @gmail.com or @clsu.edu.ph email address.');
            $profileData = [
                'phone_number' => PhoneNumber::normalize($request->input('phone_number', '')) ?: '',
                'gender' => trim((string) $request->input('gender', '')),
                'address' => trim((string) $request->input('address', '')),
                'birthday' => trim((string) $request->input('birthday', '')),
            ];
            if ($profileData['phone_number'] === '' || !Sex::isOption($profileData['gender']) || $profileData['address'] === '') return $this->retry($token, 'Enter your phone number, sex, and address.');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $profileData['birthday']) || $profileData['birthday'] > now()->format('Y-m-d')) return $this->retry($token, 'Enter a valid date of birth.');
            if ($role === 'employee') {
                foreach (['employee_number', 'department', 'position'] as $field) {
                    $profileData[$field] = trim((string) $request->input($field, ''));
                    if ($profileData[$field] === '') return $this->retry($token, 'Enter your employee number, College/Office/Department, and position.');
                    if ($field === 'employee_number' && !\App\Helpers\EmployeeNumber::isValid($profileData[$field])) return $this->retry($token, \App\Helpers\EmployeeNumber::ERROR_MESSAGE);
                }
                if (!\App\Helpers\Affiliations::contains($profileData['department'])) return $this->retry($token, \App\Helpers\Affiliations::ERROR);
            } else {
                $profileData['relationship_to_clsu'] = trim((string) $request->input('relationship_to_clsu', ''));
                if ($profileData['relationship_to_clsu'] === '') return $this->retry($token, 'Enter your relationship to CLSU.');
            }
        }

        $created = User::createAccount([
            'first_name' => $firstName, 'last_name' => $lastName, 'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role, 'status' => 'active',
            'phone_number' => $profileData['phone_number'] ?? '', 'gender' => $profileData['gender'] ?? '',
            'address' => $profileData['address'] ?? '', 'birthday' => $profileData['birthday'] ?? null,
            'employee_number' => $profileData['employee_number'] ?? null, 'department' => $profileData['department'] ?? null,
            'position' => $profileData['position'] ?? null, 'relationship_to_clsu' => $profileData['relationship_to_clsu'] ?? null,
        ]);
        if (!$created) return $this->retry($token, 'Could not create your account. Please try again.');

        $account = User::findByEmail($email);
        if (!$account || !$this->claim($request, $token, (int) $account['account_id'], $email)) {
            return $this->retry($token, 'Your account was created, but the invitation could not be verified. Sign in with this account and open the invitation again.');
        }

        User::startSession($account, ucwords(str_replace('-', ' ', $role)) . ' account created through a case invitation.');
        $request->session()->forget('respondent_invitation_token');
        return redirect()->route('dashboard')->with('success', 'Account created and invitation verified. The case is now available under Cases Involving Me.');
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
        $this->notifyInvitationAccepted((int) $invitation['complaint_id'], (string) $invitation['case_number'], $account);
        $request->session()->forget('respondent_invitation_token');
        return true;
    }

    /**
     * A respondent accepting the invitation is a case event the people running
     * the case must know about: notify the assigned discipline coordinator (in
     * DARIS and by email with a direct case link) and every Head of SDRU.
     * Runs once per verified invitation, because linkRespondent() consumes the
     * token. Failures are logged and never undo the respondent's link.
     */
    private function notifyInvitationAccepted(int $complaintId, string $caseNumber, ?array $account): void
    {
        try {
            $caseLabel = $caseNumber !== '' ? $caseNumber : (string) $complaintId;
            $title = 'Respondent Successfully Linked';
            $message = 'The Respondent for Case #' . $caseLabel . ' has successfully linked their account to DARIS. You may now continue the investigation or forward the case.';
            $link = 'cases/show.php?id=' . $complaintId;

            $assignedCoordinatorId = (int) (DB::table('complaints')->where('complaint_id', $complaintId)
                ->value('assigned_coordinator_account_id') ?? 0);
            if ($assignedCoordinatorId > 0) {
                $notified = Notification::createForUser($assignedCoordinatorId, 'respondent_invitation_accepted', $title, $message, $link, false) !== null;
                $emailStatus = $this->emailCoordinatorRespondentLinked($assignedCoordinatorId, $complaintId, $caseLabel);
                $outcome = 'In-system notification ' . ($notified ? 'created' : 'failed') . '; email ' . $emailStatus . '.';
            } else {
                $outcome = 'No discipline coordinator is assigned, so only the Heads of SDRU were notified.';
            }
            Notification::createForHeads('respondent_invitation_accepted', $title, $message, $link);

            AuditLog::record(null, 'Respondent Link Notification', 'Case ' . $caseLabel . ': ' . $outcome);
            Log::info('Respondent link notification', ['complaint_id' => $complaintId, 'case_number' => $caseLabel,
                'coordinator_account_id' => $assignedCoordinatorId ?: null, 'outcome' => $outcome]);
        } catch (\Throwable $exception) {
            Log::warning('Respondent link notification failed', ['complaint_id' => $complaintId, 'error' => $exception->getMessage()]);
        }
    }

    /** Returns 'delivered', 'failed' or 'skipped (...)'; each attempt is also logged by Mailer. */
    private function emailCoordinatorRespondentLinked(int $coordinatorId, int $complaintId, string $caseLabel): string
    {
        $email = (string) (DB::table('accounts')->where('account_id', $coordinatorId)->where('status', 'active')->value('email') ?? '');
        if (trim($email) === '') return 'skipped (no active coordinator email)';

        $delivered = Mailer::send($email, 'DARIS – Respondent Successfully Linked | Case #' . $caseLabel,
            Mailer::respondentLinkedEmailBody($caseLabel, Mailer::applicationUrl('cases/show/' . $complaintId)));
        if (!$delivered) {
            Log::warning('Respondent link email not delivered', ['complaint_id' => $complaintId, 'coordinator_account_id' => $coordinatorId]);
        }

        return $delivered ? 'delivered' : 'failed (see storage/app/outbound_emails)';
    }

    /**
     * The account type the invitation predetermines: the respondent type SDRU
     * recorded, when it is Student, Employee or Private Individual. Not locked
     * for Other/unrecorded types, or when the invited email could not register
     * as that type (non-student accounts need a @gmail.com or @clsu.edu.ph
     * address), so the respondent is never left unable to finish.
     */
    private function lockedRole(array $invitation): ?string
    {
        $role = self::ROLE_BY_RESPONDENT_TYPE[trim((string) ($invitation['respondent_type'] ?? ''))] ?? null;
        if ($role === null || $role === 'student') return $role;
        $domain = substr(strrchr(strtolower((string) ($invitation['invitation_email'] ?? '')), '@') ?: '', 1);

        return in_array($domain, ['gmail.com', 'clsu.edu.ph'], true) ? $role : null;
    }

    private function findInvitation(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $row = DB::selectOne("SELECT r.respondent_id, r.complaint_id, r.invitation_token, r.invitation_email, r.invited_at, r.respondent_type,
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
