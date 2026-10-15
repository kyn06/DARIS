<?php

namespace App\Http\Controllers\Concerns\CaseActions;

use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Notification;
use App\Models\ReformationRecord;
use App\Models\ReformationReport;
use App\Services\FileUploadService;
use App\Models\ReformationParticipant;

/**
 * Case-page reformation actions: assigning the reformation coordinator, starting the reformation, recording sessions, uploading and forwarding reports, and closing the reformation.
 *
 * Part of CaseController: each method runs one posted case_action from handleAction(),
 * after its permission and case-state checks, and uses the controller's request state and helpers.
 */
trait HandlesReformationActions
{
    /** case_action 'assign_reformation'. */
    private function assignReformation(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseStatus = $context->caseStatus;
        $caseActorAccountId = $context->caseActorAccountId;
        $isHeadRole = in_array($this->roleKey(), ['head-of-sdru', 'sdru-head'], true);

        if (!$isHeadRole) {
            session()->put('case_errors', ['Only the SDRU head can assign a reformation coordinator.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if ((int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) > 0) {
            session()->put('case_errors', ['This case is already assigned to a reformation coordinator.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if ($caseStatus !== 'Resolved') {
            session()->put('case_errors', ['A case must be resolved before it can be assigned to a reformation coordinator.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        // Who needs reformation, from the people on the case (None / Complainant / Respondent(s) / Both).
        $reformationChoice = (string) ($this->post['reformation_needed'] ?? '');
        [$reformationParticipants, $participantError] = ReformationParticipant::fromSelection($case, $reformationChoice, (array) ($this->post['reformation_respondents'] ?? []));
        if ($participantError !== null) {
            session()->put('case_errors', [$participantError]);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if ($reformationChoice === 'none') {
            CaseRecord::markNoReformation($complaintId, $remarks, $caseActorAccountId);
            AuditLog::record($this->user, 'Reformation Assignment', 'Recorded that no reformation is required for ' . $caseLabel . '.');
            session()->put('case_message', 'Recorded: no reformation required. The case can proceed to archival.');
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $reformationCoordinators = CaseRecord::getCoordinators('reformation-coordinator');
        $coordinatorId = (int) ($this->post['reformation_coordinator_account_id'] ?? 0);
        $hasReformationRole = $coordinatorId > 0 && in_array($coordinatorId, array_column($reformationCoordinators, 'account_id'), true);

        if (!$hasReformationRole) {
            session()->put('case_errors', ['Please select a valid reformation coordinator.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::assignReformationCoordinator($complaintId, $coordinatorId, $remarks, $caseActorAccountId, $reformationParticipants);
        AuditLog::record($this->user, 'Reformation Assignment', 'Assigned reformation coordinator for ' . $caseLabel . ' (participants: '
            . implode(', ', array_map(fn ($p) => $p['full_name'] . ' - ' . $p['participant_role'], $reformationParticipants)) . ').');
        session()->put('case_message', 'Reformation assigned. The case is now For Reformation until the coordinator starts it.');
    }

    /** case_action 'reformation_start'. */
    private function startReformation(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        if (!empty($case['reformation_started_at'])) {
            session()->put('case_message', 'Reformation has already been started for this case.');
        } else {
            CaseRecord::startReformation($complaintId, $caseActorAccountId);
            AuditLog::record($this->user, 'Reformation Started', 'Started the reformation process for ' . $caseLabel . '.');
            Notification::createForHeads(
                'reformation_started',
                'Reformation Started',
                'The assigned coordinator started reformation for case ' . $caseLabel . '.',
                'cases/show.php?id=' . $complaintId
            );
            session()->put('case_message', 'Reformation started successfully.');
        }
    }

    /** case_action 'reformation_activity'. */
    private function recordReformationActivity(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        $approvalExecution = $context->approvalExecution;
        $approvalFiles = $context->approvalFiles;
        $activityName = trim((string) ($this->post['activity_name'] ?? ''));
        $progressDate = trim((string) ($this->post['progress_date'] ?? date('Y-m-d')));
        $attendance = trim((string) ($this->post['attendance'] ?? 'Attended'));
        $progressStatus = trim((string) ($this->post['progress_status'] ?? ''));
        $remarks = trim((string) ($this->post['remarks'] ?? ''));
        $nextSessionDate = trim((string) ($this->post['next_session_date'] ?? ''));
        $nextSessionDate = $nextSessionDate !== '' && $progressStatus !== 'Completed' ? $nextSessionDate : null;

        $allowedAttendance = ['Attended', 'Absent', 'Excused', 'Rescheduled'];
        $allowedProgressStatuses = ['Pending', 'Ongoing', 'Completed'];

        // With participants, every session is recorded for one of them (progress and outcome are per person).
        $caseParticipants = ReformationParticipant::forCase((int) $complaintId);
        $sessionParticipantId = null;
        if ($caseParticipants) {
            $sessionParticipantId = (int) ($this->post['participant_id'] ?? 0);
            if (!in_array($sessionParticipantId, array_map('intval', array_column($caseParticipants, 'participant_id')), true)) {
                session()->put('case_errors', ['Please select the participant this session or activity is for.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            $reviewState = ReformationParticipant::reviewStates((int) $complaintId)[$sessionParticipantId]['state'] ?? '';
            if (in_array($reviewState, ['Awaiting Approval', 'Approved'], true)) {
                session()->put('case_errors', [$reviewState === 'Approved'
                    ? 'This participant\'s final report was approved by the SDRU Head; their record can no longer change.'
                    : 'This participant\'s final report is awaiting the SDRU Head\'s review; their record is locked until it is returned or approved.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            // A Completed participant receives no further sessions (unless their final report was returned for revision).
            $sessionParticipant = array_values(array_filter($caseParticipants, fn ($p) => (int) $p['participant_id'] === $sessionParticipantId))[0];
            if (!ReformationParticipant::acceptsSessions($sessionParticipant, $reviewState)) {
                session()->put('case_errors', [$sessionParticipant['full_name'] . ' has already completed their reformation; a new session cannot be added.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
        }

        if ($activityName === '') {
            session()->put('case_errors', ['Please provide the activity or intervention type.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if ($progressDate === '') {
            session()->put('case_errors', ['Please provide the session/activity date.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!in_array($attendance, $allowedAttendance, true)) {
            session()->put('case_errors', ['Please select a valid attendance status.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!in_array($progressStatus, $allowedProgressStatuses, true)) {
            session()->put('case_errors', ['Please select a valid progress status.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if ($remarks === '') {
            session()->put('case_errors', ['Please provide session notes / what happened.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $approvedFiles = ($approvalExecution && !empty($approvalFiles['progress_attachments']))
            ? (array) $approvalFiles['progress_attachments']
            : [];
        if (!empty($approvedFiles)) {
            // Held on the server for approval; now approved, they go to the requester's Drive.
            $savedFiles = FileUploadService::moveApprovedFilesToDrive(FileUploadService::validateStoredFiles($approvedFiles), $caseActorAccountId, (int) $complaintId);
        } else {
            $attachmentErrors = FileUploadService::validateFiles($this->files['progress_attachments'] ?? []);
            $hasAttachments = !empty(FileUploadService::normalizeUploadedFiles($this->files['progress_attachments'] ?? []));

            if (!empty($attachmentErrors)) {
                session()->put('case_errors', ['Unable to attach progress files: ' . implode(' ', $attachmentErrors)]);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            $savedFiles = $hasAttachments ? FileUploadService::saveToEvidence($this->files['progress_attachments'], (int) ($this->user['account_id'] ?? 0), (int) $complaintId) : [];
        }
        // Ordinary progress is saved directly; the Head only reviews the forwarded Reformation Report.
        ReformationRecord::add($complaintId, $caseActorAccountId, $activityName, $progressDate, $attendance, $progressStatus, $remarks, $nextSessionDate, $savedFiles, $sessionParticipantId);
        AuditLog::record($this->user, 'Reformation Progress', 'Added a reformation session/progress update for ' . $caseLabel . '.');
        session()->put('case_message', 'Reformation session recorded successfully.');
    }

    /** case_action 'reformation_report_upload'. */
    private function uploadReformationReport(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        $reportTitle = trim((string) ($this->post['report_title'] ?? 'Reformation Report'));
        $reportFile = $this->files['reformation_report_file'] ?? [];

        // With reformation participants, each report belongs to one assigned participant of this case
        // ("Report for"). Uploading never changes the participant's status.
        $reportParticipant = null;
        $caseParticipants = ReformationParticipant::forCase((int) $complaintId);
        if ($caseParticipants) {
            $reportParticipantId = (int) ($this->post['participant_id'] ?? 0);
            foreach ($caseParticipants as $candidate) {
                if ((int) $candidate['participant_id'] === $reportParticipantId) $reportParticipant = $candidate;
            }
            if ($reportParticipant === null) {
                session()->put('case_errors', ['Please select which participant this reformation report belongs to.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
        }
        // Per-participant final-report reviews exist only with two or more participants.
        if ($reportParticipant && ReformationParticipant::isMultiParticipant($caseParticipants)) {
            $reviewState = ReformationParticipant::reviewStates((int) $complaintId)[(int) $reportParticipant['participant_id']]['state'] ?? '';
            if (in_array($reviewState, ['Awaiting Approval', 'Approved'], true)) {
                session()->put('case_errors', ['The final report of this participant is ' . ($reviewState === 'Approved' ? 'already approved' : 'awaiting the SDRU Head\'s review')
                    . '; no new report can be added for them now.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
        }

        if (empty(FileUploadService::normalizeUploadedFiles($reportFile))) {
            session()->put('case_errors', ['Please select a reformation report file to upload.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $attachmentErrors = FileUploadService::validateFiles($reportFile);
        if (!empty($attachmentErrors)) {
            session()->put('case_errors', ['Unable to upload the reformation report: ' . implode(' ', $attachmentErrors)]);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        // reformation_reports keeps only a file path, so reports stay on the server.
        $savedFiles = FileUploadService::saveToEvidence($reportFile, (int) ($this->user['account_id'] ?? 0), (int) $complaintId, null, false);
        $fileData = $savedFiles[0] ?? null;
        if (!$fileData) {
            session()->put('case_errors', ['The reformation report could not be saved.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        ReformationReport::add($complaintId, $caseActorAccountId, $reportTitle, $fileData,
            $reportParticipant ? (int) $reportParticipant['participant_id'] : null);
        $reportFor = $reportParticipant ? ' for ' . $reportParticipant['full_name'] . ' (' . $reportParticipant['participant_role'] . ')' : '';
        AuditLog::record($this->user, 'Reformation Report Uploaded', 'Uploaded a reformation report' . $reportFor . ' on ' . $caseLabel . '.');
        session()->put('case_message', 'Reformation report uploaded successfully' . $reportFor . '.');
    }

    /** case_action 'reformation_closure'. */
    private function requestReformationClosure(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $caseStatus = $context->caseStatus;
        $caseActorAccountId = $context->caseActorAccountId;
        if ($caseStatus !== 'Reformation in Progress') {
            session()->put('case_errors', ['Only an active reformation case can be closed.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if ($participantError = ReformationParticipant::incompleteError((int) $complaintId)) {
            session()->put('case_errors', [$participantError]);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        CaseRecord::markReformationCompleted($complaintId, $caseActorAccountId);
        AuditLog::record($this->user, 'Reformation Closure Approved', 'Approved final closure of reformation for ' . $caseLabel . '.');
        session()->put('case_message', 'Case closure approved. Reformation is now complete.');
    }

    /** case_action 'reformation_completed'. */
    private function completeReformation(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $caseStatus = $context->caseStatus;
        $caseActorAccountId = $context->caseActorAccountId;
        if ($caseStatus !== 'Reformation in Progress') {
            session()->put('case_errors', ['Reformation can only be completed once the case is in progress.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $existingReports = ReformationReport::forCase($complaintId);
        if (empty($existingReports)) {
            session()->put('case_errors', ['A reformation report must be uploaded before the case can be marked as completed.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $existingActivities = ReformationRecord::forCase($complaintId);
        if (empty($existingActivities)) {
            session()->put('case_errors', ['At least one reformation activity must be recorded before completion.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if ($participantError = ReformationParticipant::incompleteError((int) $complaintId)) {
            session()->put('case_errors', [$participantError]);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::markReformationCompleted($complaintId, $caseActorAccountId);
        AuditLog::record($this->user, 'Reformation Progress', 'Marked reformation as completed for ' . $caseLabel . '.');
        session()->put('case_message', 'Reformation marked as completed.');
    }
}
