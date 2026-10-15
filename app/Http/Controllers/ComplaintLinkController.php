<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ComplaintAccountLink;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Complainant portal: link a complaint that SDRU staff encoded at the office
 * (staff-assisted) to the signed-in student's account, either with the claim
 * code from the acknowledgment slip or by confirming a link request SDRU sent
 * to this account.
 */
class ComplaintLinkController extends Controller
{
    private const MAX_CLAIMS_PER_HOUR = 10;

    public function show(Request $request): View
    {
        $user = $request->user()->getAttributes();

        return view('complaints.link', [
            'user' => $user,
            'invites' => ComplaintAccountLink::pendingInvitesForAccount((int) $user['account_id']),
            'linkError' => session('link_error'),
            'linkInfo' => session('link_info'),
            'oldCaseNumber' => session('link_old_case_number', ''),
        ]);
    }

    public function action(Request $request): RedirectResponse
    {
        $user = $request->user()->getAttributes();
        $back = redirect()->route('complaints.link');

        return match ((string) $request->input('link_action', '')) {
            'claim' => $this->claim($request, $user, $back),
            'accept_invite' => $this->acceptInvite($request, $user, $back),
            'decline_invite' => $this->declineInvite($request, $user, $back),
            default => $back->with('link_error', 'Invalid request.'),
        };
    }

    private function claim(Request $request, array $user, RedirectResponse $back): RedirectResponse
    {
        $caseNumber = strtoupper(trim((string) $request->input('case_number', '')));
        $code = (string) $request->input('claim_code', '');
        $back->with('link_old_case_number', $caseNumber);
        if ($caseNumber === '' || ComplaintAccountLink::normalizeCode($code) === '') {
            return $back->with('link_error', 'Enter the case number and the claim code from your SDRU acknowledgment slip.');
        }

        $limiterKey = 'complaint-claim:' . (int) $user['account_id'];
        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_CLAIMS_PER_HOUR)) {
            return $back->with('link_error', 'Too many attempts. Please try again in ' . max(1, (int) ceil(RateLimiter::availableIn($limiterKey) / 60)) . ' minute(s), or contact the SDRU office.');
        }
        RateLimiter::hit($limiterKey, 3600);

        $result = ComplaintAccountLink::claimWithCode($caseNumber, $code, $user);
        $complaint = $result['complaint'] ?? null;

        if ($result['status'] === 'linked' || $result['status'] === 'already_linked') {
            RateLimiter::clear($limiterKey);
            if ($result['status'] === 'already_linked') {
                return $this->alreadyLinkedRedirect($complaint);
            }
            $this->notifyLinked($complaint, $user, 'claim code');

            return $this->linkedRedirect($complaint);
        }
        if ($result['status'] === 'identity_mismatch') {
            Notification::createForUser((int) ($complaint['encoded_by_account_id'] ?? 0), 'complaint_link_attempt', 'Complaint Link Needs Review',
                'Someone entered the correct claim code for ' . $complaint['case_number'] . ' from an account whose email/student number does not match the recorded complainant. No link was made.',
                'cases/show.php?id=' . (int) $complaint['complaint_id']);
            AuditLog::record(null, 'Complainant Link Attempt Rejected', 'Account ' . $user['email'] . ' entered a valid claim code for ' . $complaint['case_number'] . ' but did not match the recorded complainant email or student number.');

            return $back->with('link_error', 'Your account details do not match the complainant details SDRU recorded for this case. Please contact or visit the SDRU office so they can confirm your identity and send a link request to your account.');
        }
        if ($result['status'] === 'locked') {
            Notification::createForUser((int) ($complaint['encoded_by_account_id'] ?? 0), 'complaint_claim_code_locked', 'Claim Code Locked',
                'The claim code for ' . $complaint['case_number'] . ' was locked after ' . ComplaintAccountLink::MAX_FAILED_ATTEMPTS . ' incorrect attempts. Issue a new code if the complainant asks for one.',
                'cases/show.php?id=' . (int) $complaint['complaint_id']);
            AuditLog::record(null, 'Complaint Claim Code Locked', 'The claim code for ' . $complaint['case_number'] . ' was locked after repeated incorrect attempts (last attempt from ' . $user['email'] . ').');
        }

        return $back->with('link_error', 'The case number or claim code is incorrect, expired, or no longer valid. Check your acknowledgment slip or contact the SDRU office.');
    }

    private function acceptInvite(Request $request, array $user, RedirectResponse $back): RedirectResponse
    {
        $complaint = ComplaintAccountLink::acceptInvite((int) $request->input('link_id', 0), $user);
        if (!$complaint) {
            return $back->with('link_error', 'This link request is no longer available.');
        }
        $this->notifyLinked($complaint, $user, 'confirmed link request');

        return $this->linkedRedirect($complaint);
    }

    private function linkedRedirect(array $complaint): RedirectResponse
    {
        return redirect()->route('complaints.my_cases')
            ->with('complaint_success', 'Complaint ' . $complaint['case_number'] . ' is now linked to your account. You can track it below.');
    }

    private function alreadyLinkedRedirect(array $complaint): RedirectResponse
    {
        return redirect()->route('complaints.my_cases')
            ->with('complaint_success', 'Complaint ' . $complaint['case_number'] . ' is already linked to your account. You can track it below.');
    }

    private function declineInvite(Request $request, array $user, RedirectResponse $back): RedirectResponse
    {
        $invite = ComplaintAccountLink::declineInvite((int) $request->input('link_id', 0), (int) $user['account_id']);
        if (!$invite) {
            return $back->with('link_error', 'This link request is no longer available.');
        }
        Notification::createForUser((int) ($invite['issued_by_account_id'] ?? 0), 'complaint_link_declined', 'Complaint Link Request Declined',
            'The account ' . $user['email'] . ' declined the link request for ' . $invite['case_number'] . '.',
            'cases/show.php?id=' . (int) $invite['complaint_id']);
        AuditLog::record(null, 'Complainant Link Request Declined', 'Account ' . $user['email'] . ' declined the link request for ' . $invite['case_number'] . '.');

        return $back->with('link_info', 'The request was declined. The complaint was not linked to your account.');
    }

    private function notifyLinked(array $complaint, array $user, string $method): void
    {
        $complaintId = (int) $complaint['complaint_id'];
        $caseNumber = (string) $complaint['case_number'];
        Notification::createForUser((int) $user['account_id'], 'complaint_linked', 'Complaint Linked to Your Account',
            'Complaint ' . $caseNumber . ', filed at the SDRU office, is now linked to your account.', 'complaints/case_details.php?id=' . $complaintId);
        Notification::createForUser((int) ($complaint['encoded_by_account_id'] ?? 0), 'complaint_linked', 'Complainant Linked an Account',
            'The complainant linked their DARIS account to ' . $caseNumber . '.', 'cases/show.php?id=' . $complaintId);
        Notification::createForHeads('complaint_linked', 'Complainant Linked an Account',
            'The complainant linked their DARIS account to ' . $caseNumber . '.', 'cases/show.php?id=' . $complaintId);
        // Student actions are not attributed in the audit log, so the account is named in the description.
        AuditLog::record(null, 'Complainant Account Linked', 'Linked ' . $caseNumber . ' to the DARIS account ' . $user['email'] . ' (' . $method . ').');
    }
}
