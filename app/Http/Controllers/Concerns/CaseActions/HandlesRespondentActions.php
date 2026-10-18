<?php

namespace App\Http\Controllers\Concerns\CaseActions;

use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\CounterStatement;
use App\Models\Notification;
use App\Models\User;
use App\Services\Mailer;
use App\Services\UserGoogleMailer;
use Exception;
use Illuminate\View\View;

/**
 * Case-page respondent actions: respondent account invitations and linking, forwarding case information to respondents, and counter-statement decisions.
 *
 * Part of CaseController: each method runs one posted case_action from handleAction(),
 * after its permission and case-state checks, and uses the controller's request state and helpers.
 */
trait HandlesRespondentActions
{
    /** case_action 'create_respondent_account'. */
    private function createRespondentAccount(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
        if (!$respondent) {
            session()->put('case_errors', ['Please select a valid respondent.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        $email = strtolower(trim((string) ($this->post['account_email'] ?? ($respondent['email'] ?? ''))));
        $this->sendRespondentInvitation($complaintId, $respondent, $email, $caseLabel, false);
    }

    /** case_action 'link_respondent_account'. */
    private function linkRespondentAccount(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
        if (!$respondent) {
            session()->put('case_errors', ['Please select a valid respondent.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!empty($respondent['linked_account_id']) && !empty($respondent['invitation_verified_at'])) {
            session()->put('case_errors', ['This respondent already has a linked account.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $query = trim((string) ($this->post['account_search'] ?? ''));
        if ($query === '') {
            session()->put('case_errors', ['Please enter an account email or full name to search for.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $account = User::findByEmailInexact($query);
        if (!$account) {
            $matches = array_values(array_filter(
                User::searchAccounts($query, 10),
                fn($candidate) => strcasecmp(trim(($candidate['first_name'] ?? '') . ' ' . ($candidate['last_name'] ?? '')), $query) === 0
            ));
            if (count($matches) !== 1) {
                session()->put('case_errors', ['No unique existing account matched. Provide the exact account email.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            $account = $matches[0];
        }

        if (($account['status'] ?? '') !== 'active') {
            session()->put('case_errors', ['Only active Student accounts can receive an invitation.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!$this->isRespondentAccountRole($account['role'] ?? '')) {
            session()->put('case_errors', ['Only Student accounts can receive respondent invitations.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (strtolower((string) ($account['email'] ?? '')) !== strtolower((string) trim((string) ($respondent['email'] ?? '')))) {
            session()->put('case_errors', ['The account email does not match this respondent\'s recorded email. Update the respondent\'s email first, or create a new account.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        foreach (CaseRecord::respondentsWithAccounts($complaintId) as $otherRespondent) {
            if (!empty($otherRespondent['invitation_verified_at']) && (int) ($otherRespondent['linked_account_id'] ?? 0) === (int) $account['account_id']) {
                session()->put('case_errors', ['This account is already linked to another respondent on this case (' . $otherRespondent['full_name'] . ').']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
        }

        $this->sendRespondentInvitation($complaintId, $respondent, (string) $account['email'], $caseLabel, false);
    }

    /** case_action 'resend_respondent_invite'. */
    private function resendRespondentInvite(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
        if (!$respondent) {
            session()->put('case_errors', ['Please select a valid respondent.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!empty($respondent['invitation_verified_at']) || !empty($respondent['linked_account_id'])) {
            session()->put('case_errors', ['This respondent has already verified their invitation.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (empty($respondent['invitation_token']) && empty($respondent['invited_at'])) {
            session()->put('case_errors', ['No invitation has been sent to this respondent yet. Use Send Invitation first.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        $this->sendRespondentInvitation($complaintId, $respondent, (string) ($respondent['email'] ?? ''), $caseLabel, true);
    }

    /** case_action 'toggle_respondent_account'. */
    private function toggleRespondentAccount(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
        if (!$respondent) {
            session()->put('case_errors', ['Please select a valid respondent.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (empty($respondent['linked_account_id']) || empty($respondent['invitation_verified_at'])) {
            session()->put('case_errors', ['This respondent has no linked account yet.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!$this->isRespondentAccountRole($respondent['account_role'] ?? '')) {
            session()->put('case_errors', ['Only linked Student accounts can be managed from a case.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (($respondent['account_status'] ?? '') === 'active') {
            $newStatus = 'inactive';
            $actionLabel = 'Deactivated';
        } else {
            $newStatus = 'active';
            $actionLabel = 'Reactivated';
        }
        User::updateById((int) $respondent['linked_account_id'], [
            'status' => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        Notification::createForUser(
            (int) $respondent['linked_account_id'],
            'account_status_changed',
            'Account ' . $actionLabel,
            'Your respondent account for case ' . $caseLabel . ' was ' . strtolower($actionLabel) . ' by the SDRU. Please contact the office if this is unexpected.',
            'respondent/case_show.php?id=' . $complaintId
        );
        AuditLog::record($this->user, $actionLabel === 'Deactivated' ? 'Respondent Account Deactivated' : 'Respondent Account Reactivated', $actionLabel . ' account ' . $respondent['account_email'] . ' linked to respondent ' . $respondent['full_name'] . ' on ' . $caseLabel . '.');
        session()->put('case_message', 'Respondent account ' . strtolower($actionLabel) . '.');
    }

    /** case_action 'forward_case_to_respondent'. */
    private function forwardCaseToRespondent(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
        if (!$respondent) {
            session()->put('case_errors', ['Please select a valid respondent.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!empty($respondent['linked_account_id']) && !empty($respondent['invitation_verified_at'])) {
            session()->put('case_errors', ['This respondent already has a linked account.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $studentNo = trim((string) ($respondent['student_no'] ?? ''));
        $fullName = trim((string) ($respondent['full_name'] ?? ''));
        if ($studentNo === '') {
            session()->put('case_errors', ['No Student Number is recorded for this respondent. Add the Student Number through "Update Respondent Details" before forwarding the case.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $matches = User::findComplainantsByStudentNo($studentNo, $fullName);
        if (empty($matches)) {
            session()->put('case_errors', ['No existing account found.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $matches = array_values(array_filter(
            $matches,
            fn($match) => $this->isRespondentAccountRole($match['role'] ?? '')
        ));
        if (empty($matches)) {
            session()->put('case_errors', ['No respondent account matched this respondent.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        $nameMatches = array_values(array_filter($matches, fn($match) => !empty($match['name_matches'])));
        $candidates = !empty($nameMatches) ? $nameMatches : $matches;

        session()->put('case_forward_pending', [
            'complaint_id' => (int) $complaintId,
            'respondent_id' => (int) $respondent['respondent_id'],
            'candidates' => $candidates,
        ]);
        session()->put('case_message', 'A matching existing account was found for this respondent. Review the account below and confirm to link it.');
    }

    /** case_action 'confirm_forward_case_to_respondent'. */
    private function confirmForwardCaseToRespondent(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $pending = session('case_forward_pending') ?? null;
        $respondentId = (int) ($this->post['respondent_id'] ?? 0);
        $accountId = (int) ($this->post['account_id'] ?? 0);

        if (!$pending || (int) ($pending['complaint_id'] ?? 0) !== (int) $complaintId || (int) ($pending['respondent_id'] ?? 0) !== $respondentId) {
            session()->forget(['case_forward_pending']);
            session()->put('case_errors', ['The account search is no longer active. Run the search again before confirming.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        $respondent = $this->respondentRowForAction($complaintId, $respondentId);
        if (!$respondent) {
            session()->forget(['case_forward_pending']);
            session()->put('case_errors', ['Please select a valid respondent.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!empty($respondent['linked_account_id']) && !empty($respondent['invitation_verified_at'])) {
            session()->forget(['case_forward_pending']);
            session()->put('case_errors', ['This respondent already has a linked account.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $selected = null;
        foreach ($pending['candidates'] as $candidate) {
            if ((int) $candidate['account_id'] === $accountId) {
                $selected = $candidate;
                break;
            }
        }
        if (!$selected) {
            session()->forget(['case_forward_pending']);
            session()->put('case_errors', ['The selected account is no longer available. Run the search again.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (($selected['status'] ?? '') !== 'active') {
            session()->forget(['case_forward_pending']);
            session()->put('case_errors', ['Only active accounts can be linked to a respondent.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!$this->isRespondentAccountRole($selected['role'] ?? '')) {
            session()->forget(['case_forward_pending']);
            session()->put('case_errors', ['Only Student accounts can receive respondent invitations.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        session()->forget(['case_forward_pending']);
        $this->sendRespondentInvitation($complaintId, $respondent, (string) ($selected['email'] ?? ''), $caseLabel, false);
    }

    /** case_action 'cancel_forward_case_to_respondent'. */
    private function cancelForwardCaseToRespondent(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $pending = session('case_forward_pending') ?? null;
        if ($pending && (int) ($pending['complaint_id'] ?? 0) === (int) $complaintId) {
            session()->forget(['case_forward_pending']);
        }
        session()->put('case_message', 'The account search was cancelled.');
    }

    /** case_action 'forward_to_respondents'. */
    private function forwardToRespondents(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $caseStatus = $context->caseStatus;
        $actorAccountId = $context->actorAccountId;
        if ($caseStatus !== 'Under Investigation') {
            session()->put('case_errors', ['Case information can only be forwarded while the case is Under Investigation.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if ($this->roleKey() !== 'coordinator') {
            session()->put('case_errors', ['Only the assigned Discipline Coordinator can forward case information to respondents.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $linked = CaseRecord::linkedRespondentAccounts($complaintId);
        $selectedIds = array_filter(array_map('intval', (array) ($this->post['respondent_ids'] ?? [])), fn($id) => $id > 0);

        $linkedById = [];
        foreach ($linked as $account) {
            $linkedById[(int) $account['account_id']] = $account;
        }
        $recipients = [];
        foreach ($selectedIds as $accountId) {
            if (isset($linkedById[$accountId])) {
                $recipients[$accountId] = $linkedById[$accountId];
            }
        }

        if (!$selectedIds || count($recipients) !== count(array_unique($selectedIds))) {
            session()->put('case_errors', ['Only students who have verified their case invitation can receive case information. Send the invitation and wait for verification first.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if ($this->roleKey() === 'coordinator'
            && ($this->post['_case_table_action'] ?? '') === '1'
            && array_filter($recipients, static fn (array $account): bool => !empty($account['released_at']))) {
            session()->put('case_errors', ['The selected respondent has already received the complaint information.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $visibleKeys = (array) ($this->post['respondent_visibility'] ?? []);
        $visibility = [];
        foreach (CaseRecord::RESPONDENT_VISIBILITY_KEYS as $key) {
            $visibility[$key] = in_array($key, $visibleKeys, true);
        }

        CaseRecord::releaseToRespondents($complaintId, $actorAccountId, $visibility, array_keys($recipients));

        $caseUrl = $this->siteUrl('student/case-involving-me?id=' . $complaintId);
        $gmailer = UserGoogleMailer::instance();
        $toEmails = [];
        foreach ($recipients as $account) {
            $em = trim((string) ($account['email'] ?? ''));
            if ($em !== '') $toEmails[$em] = $em;
        }
        foreach ($toEmails as $em) {
            $subject = 'Case Information Forwarded to You';
            $body = Mailer::noticeEmailBody(
                'Dear Respondent',
                'The SDRU has forwarded the permitted details of case ' . $caseLabel . ' to you as a respondent. You can now review the case and file your counter-statement through DARIS.',
                $caseUrl,
                'View Case Details'
            );
            $sent = $gmailer->sendFromUser((int) $actorAccountId, $em, $subject, $body, 'DARIS');
            if (empty($sent['sent'])) {
                Mailer::send($em, $subject, $body);
            }
        }

        $releasedNames = array_map(
            fn($account) => trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? '') ?: $account['email']),
            $recipients
        );
        AuditLog::record($this->user, 'Case Forwarded to Respondent', 'Forwarded ' . $caseLabel . ' to verified Student account(s): ' . implode(', ', $releasedNames) . '.');
        session()->put('case_message', 'Case information forwarded to verified Student account(s). They can now review the permitted details and file their counter-statement.');
    }

    /** case_action 'request_counter_revision'. */
    private function requestCounterRevision(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $counterStatementId = (int) ($this->post['counter_statement_id'] ?? 0);
        if ($counterStatementId <= 0) {
            session()->put('case_errors', ['Please select a counter-statement.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        $statement = CounterStatement::findRow($counterStatementId);
        if (!$statement || (int) $statement['complaint_id'] !== (int) $complaintId || $statement['status'] !== 'Submitted') {
            session()->put('case_errors', ['Only a submitted counter-statement on this case can be returned for revision.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        // A revision can only be requested while the statement awaits the coordinator's decision.
        if (!empty($statement['coordinator_action'])) {
            session()->put('case_errors', ['A decision was already recorded for this counter-statement, so it can no longer be returned for revision.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $officialRemarks = trim((string) ($this->post['official_remarks'] ?? ''));
        if ($officialRemarks === '') {
            session()->put('case_errors', ['Please give the respondent the official reason for returning the counter-statement and what to correct.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!CounterStatement::returnForRevision($counterStatementId, (int) $statement['respondent_account_id'], $officialRemarks,
            (int) $this->user['account_id'])) {
            session()->put('case_errors', ['This counter-statement is no longer awaiting a decision. Refresh the page to see its current state.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        $respondent = $this->respondentRowForAction($complaintId, (int) $statement['respondent_id']);
        if ($respondent && !empty($respondent['invitation_verified_at'])
            && (int) ($respondent['linked_account_id'] ?? 0) === (int) $statement['respondent_account_id']) {
            Notification::createForUser(
                (int) $statement['respondent_account_id'],
                'counter_revision_requested',
                'Counter-Statement Revision Requested',
                'Your counter-statement for ' . $caseLabel . ' was returned for revision. SDRU remarks: ' . mb_strimwidth($officialRemarks, 0, 300, '…') . ' Please edit and resubmit it.',
                'student/case-involving-me?id=' . $complaintId
            );
        }

        if ($respondent && !empty($respondent['invitation_verified_at'])
            && (int) ($respondent['linked_account_id'] ?? 0) === (int) $statement['respondent_account_id']
            && !empty($respondent['account_email'])) {
            $respondentUrl = $this->siteUrl('student/case-involving-me?id=' . $complaintId);
            Mailer::send(
                $respondent['account_email'],
                'Counter-Statement Returned for Revision',
                Mailer::noticeEmailBody(
                    'Dear ' . trim(($respondent['account_first_name'] ?? '') . ' ' . ($respondent['account_last_name'] ?? '')),
                    'Your counter-statement for case ' . $caseLabel . ' was returned for revision by the SDRU. SDRU remarks: ' . $officialRemarks . ' Please log in to update your statement and resubmit it.',
                    $respondentUrl,
                    'Update My Counter-Statement'
                )
            );
        }

        AuditLog::record($this->user, 'Counter-Statement Revision', 'Returned the counter-statement for ' . ($respondent['full_name'] ?? ('respondent #' . (int) $statement['respondent_id'])) . ' on ' . $caseLabel . ' for revision.');
        session()->put('case_message', 'Counter-statement returned for revision. The respondent has been notified.');
    }

    /** case_action 'proceed_counter_statement' / 'forward_counter_statement'. */
    private function decideCounterStatement(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $action = $context->action;
        $caseLabel = $context->caseLabel;
        $actorAccountId = $context->actorAccountId;
        $caseRecord = CaseRecord::findCase($complaintId);
        $caseState = (string) ($caseRecord['status'] ?? '');
        if ($caseState !== '' && in_array($caseState, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed', 'Escalated', 'Archived'], true)) {
            throw new Exception('This case is already resolved and can no longer proceed to investigation.');
        }
        $this->counterStatementDecision(
            $complaintId,
            $caseLabel,
            $actorAccountId,
            $action === 'proceed_counter_statement' ? 'proceed_to_investigation' : 'forwarded_to_complainant'
        );
    }
}
