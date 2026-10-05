<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CaseApproval;
use App\Models\CaseRecord;
use App\Models\Notification;
use App\Services\CaseApprovalValidator;
use App\Services\FileUploadService;
use Illuminate\Support\Facades\Log;
use Throwable;

class CaseApprovalWorkflow {
    const HISTORY_ACTION = 'Approval Request Superseded';
    const AUDIT_ACTION = 'Case Activity Approval';

    private static function reasonLabels() {
        return [
            'case_rejected' => 'the case has already been rejected',
            'case_archived' => 'the case has already been archived',
            'case_closed' => 'the case has already been closed or finalized',
            'case_status_changed' => 'the case status has already changed',
            'superseded_by_request' => 'a newer request for the same action already replaced it',
            'prerequisite_missing' => 'a requirement for this action is no longer met',
            'requester_inactive' => 'the requesting account is no longer active',
            'requester_role_changed' => 'the requesting account no longer holds the required role',
            'coordinator_unassigned' => 'the case is no longer assigned to the requesting coordinator',
            'hearing_invalid' => 'the hearing record for this request no longer exists on the case',
            'payload_invalid' => 'the submitted request data is no longer usable',
            'execution_failed' => 'an approved action could not be completed on the case',
        ];
    }

    public static function reasonPhrase($code) {
        $labels = self::reasonLabels();
        $code = (string) $code;
        return $labels[$code] ?? 'the case state has already changed';
    }

    private static function reason($code, $detail = null) {
        return [
            'code' => $code,
            'detail' => $detail !== null && trim((string) $detail) !== '' ? trim((string) $detail) : null,
            'message' => self::message($code, $detail),
        ];
    }

    public static function message($code, $detail = null) {
        $message = 'This review is no longer actionable because ' . self::reasonPhrase($code) . '.';
        if ($detail !== null && trim((string) $detail) !== '') {
            $message .= ' ' . trim((string) $detail);
        }
        return $message;
    }

    public static function closedStatuses() {
        return ['Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed', 'Escalated', 'Archived'];
    }

    public static function actionsBlockedWhenClosed() {
        return ['reject', 'return', 'assign', 'classify', 'escalate'];
    }

    private static function closedStateReason($actionType, $caseStatus) {
        if (!in_array($actionType, self::actionsBlockedWhenClosed(), true)) return null;
        if (!in_array($caseStatus, self::closedStatuses(), true)) return null;

        $detail = 'This case is ' . strtolower($caseStatus) . ' and can no longer be modified.';
        if (strcasecmp($caseStatus, 'Rejected') === 0) {
            $detail = 'This case has been rejected and can no longer be modified except for archiving.';
        }

        return self::reason(self::codeForCaseStatus($caseStatus, $detail), $detail);
    }

    private static function codeForCaseStatus($caseStatus, $detail) {
        $caseStatus = trim((string) $caseStatus);
        $detail = strtolower((string) $detail);

        if (strpos($detail, 'no longer active') !== false) return 'requester_inactive';
        if (strpos($detail, 'required coordinator role') !== false) return 'requester_role_changed';
        if (strpos($detail, 'no longer assigned to the coordinator') !== false) return 'coordinator_unassigned';
        if (strpos($detail, 'already been') !== false && strpos($detail, 'reviewed') !== false) return 'superseded_by_request';

        if (strcasecmp($caseStatus, 'Rejected') === 0) return 'case_rejected';
        if (strcasecmp($caseStatus, 'Archived') === 0) return 'case_archived';
        if (in_array($caseStatus, self::closedStatuses(), true)) return 'case_closed';

        if (strpos($detail, 'must be uploaded') !== false
            || strpos($detail, 'at least one reformation activity') !== false
            || strpos($detail, 'only after the sdru head has reviewed') !== false) {
            return 'prerequisite_missing';
        }

        if (strpos($detail, 'only cases under investigation') !== false
            || strpos($detail, 'only escalated cases') !== false
            || strpos($detail, 'only archived cases') !== false
            || strpos($detail, 'only resolved') !== false
            || strpos($detail, 'only resolved, escalated, or rejected') !== false
            || strpos($detail, 'only an active reformation case') !== false
            || strpos($detail, 'reformation can only be completed') !== false) {
            return 'case_status_changed';
        }

        if (strpos($detail, 'no longer be modified') !== false
            || strpos($detail, 'no longer be updated') !== false
            || strpos($detail, 'no longer be modified except for archiving') !== false) {
            return 'case_closed';
        }

        return 'case_status_changed';
    }

    public static function staleReason(array $approval, array $case, array $context = []) {
        if (($approval['status'] ?? '') !== CaseApproval::STATUS_PENDING) return null;

        $caseStatus = trim((string) ($case['status'] ?? ''));
        $actionType = (string) ($approval['action_type'] ?? '');
        $approvalId = (int) ($approval['approval_id'] ?? 0);
        $payload = $context['payload'] ?? json_decode((string) ($approval['payload'] ?? ''), true);

        if (!is_array($payload) || $payload === []) {
            return self::reason('payload_invalid', 'The stored request data could not be read, so it cannot be executed safely.');
        }

        $newer = CaseApproval::newerRequestExists((int) ($approval['complaint_id'] ?? 0), $actionType, $approvalId);
        if ($newer) {
            $newerStatus = CaseApproval::statusLabel($newer['status'] ?? '');
            return self::reason(
                'superseded_by_request',
                'A newer ' . strtolower((string) ($approval['action_label'] ?? $actionType)) . ' request (#' . (int) ($newer['approval_id'] ?? 0) . ') is now the current one and is marked "' . $newerStatus . '".'
            );
        }

        if (str_starts_with($actionType, 'legacy_')) {
            // Migrated-case requests are reviewed in the Legacy Cases module, which
            // owns its own validation; the coordinator rules below do not apply.
            return null;
        }

        $accessError = is_callable($context['access_error'] ?? null)
            ? call_user_func($context['access_error'], $approval, $case, $actionType)
            : null;
        if ($accessError !== null) {
            return self::reason(self::codeForCaseStatus($caseStatus, $accessError), $accessError);
        }

        if ($lockError = CaseRecord::reformationCompletedLockError($caseStatus, $actionType)) {
            return self::reason('case_closed', $lockError);
        }

        if (str_starts_with($actionType, 'hearing_')) {
            if (!is_callable($context['hearing_validator'] ?? null)) return null;
            $hearingError = call_user_func($context['hearing_validator'], $approval, $case, $payload);
            if ($hearingError !== null) {
                return self::reason('hearing_invalid', $hearingError);
            }
            return null;
        }

        if (empty($payload['case_action']) || !hash_equals($actionType, (string) $payload['case_action'])) {
            return self::reason('payload_invalid', 'The stored request data no longer matches the requested action, so it cannot be executed safely.');
        }

        if ($actionType === 'case_update' && in_array($caseStatus, ['Escalated', 'Archived'], true)) {
            return self::reason(
                strcasecmp($caseStatus, 'Archived') === 0 ? 'case_archived' : 'case_closed',
                'This case is ' . strtolower($caseStatus) . ' and can no longer be updated.'
            );
        }

        if (strcasecmp($caseStatus, 'Rejected') === 0 && $actionType !== 'archive') {
            return self::reason('case_rejected', 'This case has been rejected and can no longer be modified except for archiving.');
        }

        $closedReason = self::closedStateReason($actionType, $caseStatus);
        if ($closedReason !== null) return $closedReason;

        $requestError = is_callable($context['request_validator'] ?? null)
            // The pending request itself is passed along: re-checking an existing request (never creating one).
            ? call_user_func($context['request_validator'], $actionType, $case, $payload, (int) ($approval['complaint_id'] ?? 0), $approval)
            : null;
        if ($requestError !== null) {
            return self::reason(self::codeForCaseStatus($caseStatus, $requestError), $requestError);
        }

        return null;
    }

    public static function reasonForApproval(array $approval, array $case, array $context = []) {
        $status = (string) ($approval['status'] ?? '');
        if ($status === CaseApproval::STATUS_SUPERSEDED) {
            $code = (string) ($approval['stale_reason_code'] ?? '');
            $stored = trim((string) ($approval['review_remarks'] ?? ''));
            if ($stored !== '' && str_starts_with($stored, 'This review is no longer actionable because')) {
                return ['code' => $code, 'detail' => $stored, 'message' => $stored];
            }
            return self::reason($code !== '' ? $code : 'case_status_changed', $stored !== '' ? $stored : null);
        }

        if ($status !== CaseApproval::STATUS_PENDING) return null;

        return self::staleReason($approval, $case, $context);
    }

    public static function describe(array $approval) {
        $stored = trim((string) ($approval['review_remarks'] ?? ''));
        if ($stored !== '') return $stored;
        return self::message($approval['stale_reason_code'] ?? 'case_status_changed');
    }

    public static function reasonFromMessage($message, $caseStatus = '') {
        return self::reason(self::codeForCaseStatus((string) $caseStatus, (string) $message), $message);
    }

    public static function supersedeByMessage(array $approval, $message, array $case = [], $actor = null) {
        if (($approval['status'] ?? '') !== CaseApproval::STATUS_PENDING) return false;
        $reason = self::reasonFromMessage($message, $case['status'] ?? '');
        return self::supersede($approval, $reason, $case, $actor);
    }

    private static function contextForCase() {
        return [
            'access_error' => [CaseApprovalValidator::class, 'requesterError'],
            'request_validator' => [CaseApprovalValidator::class, 'requestError'],
            'hearing_validator' => [CaseApprovalValidator::class, 'hearingError'],
        ];
    }

    public static function reconcileForCase($complaintId, array $case, $actor = null, array $context = []) {
        $reconciled = [];
        if (!is_array($case) || $case === []) return $reconciled;

        $context = $context ?: self::contextForCase();
        $pendingApprovals = CaseApproval::findPendingForCase($complaintId);

        foreach ($pendingApprovals as $approval) {
            $reason = self::staleReason($approval, $case, $context);
            if ($reason === null) continue;
            if (self::supersede($approval, $reason, $case, $actor)) {
                $reconciled[] = array_merge($approval, [
                    'status' => CaseApproval::STATUS_SUPERSEDED,
                    'stale_reason_code' => $reason['code'],
                    'review_remarks' => $reason['message'],
                ]);
            }
        }

        return $reconciled;
    }

    public static function reconcileHeadQueue($actor = null) {
        $reconciled = [];
        $pending = CaseApproval::pendingForHead();

        foreach ($pending as $approval) {
            $case = CaseApprovalValidator::findCaseForApproval($approval);
            if (!is_array($case) || $case === []) continue;
            $reason = self::staleReason($approval, $case, self::contextForCase());
            if ($reason === null) continue;
            if (self::supersede($approval, $reason, $case, $actor)) {
                $reconciled[] = $approval;
            }
        }

        return $reconciled;
    }

    public static function supersede(array $approval, array $reason, array $case, $actor = null) {
        $approvalId = (int) ($approval['approval_id'] ?? 0);
        if ($approvalId <= 0) return false;

        $complaintId = (int) ($approval['complaint_id'] ?? 0);
        $caseStatus = trim((string) ($case['status'] ?? ''));
        $actionLabel = (string) ($approval['action_label'] ?? ($approval['action_type'] ?? 'case action'));
        $caseNumber = (string) ($approval['case_number'] ?? ($case['case_number'] ?? ('Case #' . $complaintId)));
        $actorAccountId = is_array($actor) ? (int) ($actor['account_id'] ?? 0) : (int) $actor;

        try {
            $updated = CaseApproval::markSuperseded($approvalId, $actorAccountId, $reason['code'], $reason['message']);
        } catch (Throwable $exception) {
            Log::error('SICMS stale approval #' . $approvalId . ' could not be superseded: ' . $exception->getMessage());
            return false;
        }

        if (!$updated) return false;

        self::discardStagedFiles($approval);

        if (($approval['action_type'] ?? '') === 'reformation_report_submit' && $caseStatus === CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL) {
            try {
                CaseRecord::setReformationReviewStatus($complaintId, $caseStatus, 'Reformation in Progress', 'Reformation Report Returned',
                    'The forwarded Reformation Report is no longer actionable: ' . $reason['message'], $actorAccountId);
                $caseStatus = 'Reformation in Progress';
            } catch (Throwable $exception) {
                Log::error('SICMS reformation status could not be restored for approval #' . $approvalId . ': ' . $exception->getMessage());
            }
        }

        if ($complaintId > 0) {
            try {
                CaseRecord::createHistory([
                    'complaint_id' => $complaintId,
                    'action' => self::HISTORY_ACTION,
                    'previous_status' => $caseStatus !== '' ? $caseStatus : null,
                    'new_status' => $caseStatus !== '' ? $caseStatus : null,
                    'remarks' => $actionLabel . ': ' . $reason['message'],
                    'created_by_account_id' => $actorAccountId > 0 ? $actorAccountId : null,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (Throwable $exception) {
                Log::error('SICMS stale approval history entry failed for approval #' . $approvalId . ': ' . $exception->getMessage());
            }
        }

        try {
            AuditLog::record(
                $actor,
                self::AUDIT_ACTION,
                'Marked "' . $actionLabel . '" for ' . $caseNumber . ' as no longer actionable. ' . $reason['message']
            );
        } catch (Throwable $exception) {
            Log::error('SICMS stale approval audit entry failed for approval #' . $approvalId . ': ' . $exception->getMessage());
        }

        try {
            Notification::createForUser(
                (int) ($approval['requested_by_account_id'] ?? 0),
                'case_action_no_longer_actionable',
                'Case Action No Longer Actionable',
                'Your requested action "' . $actionLabel . '" for case ' . $caseNumber . ' is no longer actionable. ' . $reason['message'],
                'cases/show.php?id=' . $complaintId
            );
        } catch (Throwable $exception) {
            Log::error('SICMS stale approval notification failed for approval #' . $approvalId . ': ' . $exception->getMessage());
        }

        return true;
    }

    private static function discardStagedFiles(array $approval) {
        $payload = json_decode((string) ($approval['payload'] ?? ''), true);
        if (!is_array($payload) || empty($payload['_approval_files'])) return;

        try {
            FileUploadService::removeSavedFiles((array) $payload['_approval_files']);
        } catch (Throwable $exception) {
            Log::error('SICMS stale approval file cleanup failed for approval #' . (int) ($approval['approval_id'] ?? 0) . ': ' . $exception->getMessage());
        }
    }
}
