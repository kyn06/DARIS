<?php

namespace App\Http\Controllers\Concerns\CaseActions;

use App\Helpers\Courses;
use App\Helpers\OtherOption;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use App\Helpers\Sex;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\CaseUpdate;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use App\Services\CaseApprovalValidator;
use App\Services\ComplaintIntake;
use App\Services\FileUploadService;

/**
 * Case-page actions that move a case through its workflow: classification, return, rejection, resolution, escalation, archiving, coordinator assignment, investigation start, witness identification and case updates.
 *
 * Part of CaseController: each method runs one posted case_action from handleAction(),
 * after its permission and case-state checks, and uses the controller's request state and helpers.
 */
trait HandlesCaseDecisions
{
    /** case_action 'classify'. */
    private function classifyCase(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        $selected = trim((string) ($this->post['classification'] ?? ''));
        $classification = $selected;

        if ($selected === 'Others') {
            $classification = trim((string) ($this->post['classification_other'] ?? ''));
        }

        if ($classification === '') {
            session()->put('case_errors', ['Please select or specify a case classification.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if ($selected !== 'Others' && !in_array($selected, $this->classificationOptions(), true)) {
            session()->put('case_errors', ['Please select a valid case classification.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if (strlen($classification) > 100) {
            session()->put('case_errors', ['The case classification is too long (maximum 100 characters).']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::classifyCase($complaintId, $classification, $remarks, $caseActorAccountId);
        AuditLog::record($this->user, 'Case Classification', 'Classified ' . $caseLabel . ' as ' . $classification . '.');
        session()->put('case_message', 'Case classification saved.');
    }

    /** case_action 'return'. */
    private function returnCase(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        $revisionFields = array_values(array_intersect(CaseApprovalValidator::$revisionFields, (array) ($this->post['revision_fields'] ?? [])));

        if ($remarks === '' || empty($revisionFields)) {
            session()->put('case_errors', ['Revision remarks and at least one field to revise are required.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        // Revisions are made by the complainant through the normal revision flow, so a
        // staff-assisted complaint must be linked to the complainant's account first.
        if (($case['case_source'] ?? '') === CaseRecord::SOURCE_STAFF_ASSISTED && (int) ($case['submitted_by_account_id'] ?? 0) <= 0) {
            session()->put('case_errors', ['Link the complainant\'s DARIS account to this case before returning it for revision. The complainant makes the revisions.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::updateStatus($complaintId, 'Returned for Revision', null, $caseActorAccountId, $revisionFields, $remarks);
        AuditLog::record($this->user, 'Complaint Updates', 'Returned complaint ' . $caseLabel . ' for revision. Fields: ' . implode(', ', $revisionFields) . '.');
        session()->put('case_message', 'Complaint returned for revision.');
    }

    /** case_action 'reject'. */
    private function rejectCase(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        if ($remarks === '') {
            session()->put('case_errors', ['Please provide a rejection note explaining why the complaint is being rejected.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::updateStatus($complaintId, 'Rejected', null, $caseActorAccountId, [], $remarks);
        AuditLog::record($this->user, 'Complaint Updates', 'Rejected complaint ' . $caseLabel . '.');
        session()->put('case_message', 'Complaint rejected.');
    }

    /** case_action 'resolve'. */
    private function resolveCase(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseStatus = $context->caseStatus;
        $actorAccountId = $context->actorAccountId;
        $caseActorAccountId = $context->caseActorAccountId;
        if ($caseStatus !== 'Under Investigation') {
            session()->put('case_errors', ['Only cases under investigation can be marked as resolved.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $outcome = trim((string) ($this->post['outcome'] ?? ''));

        if ($outcome === '') {
            session()->put('case_errors', ['Please provide the outcome/resolution before marking the case as resolved.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::resolveCase($complaintId, $remarks, $outcome, $caseActorAccountId);

        $caseActor = $caseActorAccountId === $actorAccountId
            ? $this->user
            : (User::findRow($caseActorAccountId) ?: []);
        $actorName = trim(($caseActor['first_name'] ?? '') . ' ' . ($caseActor['last_name'] ?? '')) ?: 'SDRU';
        $closureMessage = 'Case ' . $caseLabel . ' has been resolved and is now closed. Thank you for your cooperation. Please contact the SDRU office if you have further concerns.';
        $closureRecipients = array_unique(array_filter([
            (int) ($case['submitted_by_account_id'] ?? 0),
            (int) ($case['assigned_coordinator_account_id'] ?? 0),
        ], fn($accountId) => $accountId > 0 && $accountId !== $caseActorAccountId));

        foreach ($closureRecipients as $recipientId) {
            Message::createMessage($caseActorAccountId, $recipientId, $closureMessage);
            Notification::notifyNewMessage(
                $recipientId,
                $actorName,
                'messages/index.php?conversation_id=' . $caseActorAccountId
            );
        }

        AuditLog::record($this->user, 'Case Resolution', 'Marked case ' . $caseLabel . ' as resolved.');
        session()->put('case_message', 'Case marked as resolved. A closure notice was sent to the complainant' . ((int) ($case['assigned_coordinator_account_id'] ?? 0) > 0 ? ' and the assigned coordinator' : '') . '.');
    }

    /** case_action 'escalate'. */
    private function escalateCase(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $caseLabel = $context->caseLabel;
        $caseStatus = $context->caseStatus;
        $caseActorAccountId = $context->caseActorAccountId;
        if ($caseStatus !== 'Under Investigation') {
            session()->put('case_errors', ['Only cases under investigation can be marked as escalated.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if ($remarks === '') {
            session()->put('case_errors', ['Please provide the reason for escalation before marking the case as escalated.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::escalateCase($complaintId, $remarks, $caseActorAccountId);
        AuditLog::record($this->user, 'Case Escalation', 'Marked case ' . $caseLabel . ' as escalated.');
        session()->put('case_message', 'Case marked as escalated. All case actions are now locked except archiving.');
    }

    /** case_action 'withdraw_escalation'. */
    private function withdrawEscalation(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        if (($case['status'] ?? '') !== 'Escalated') {
            session()->put('case_errors', ['Only escalated cases can have their escalation withdrawn.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::updateStatus($complaintId, 'Under Investigation', $remarks, $caseActorAccountId);
        AuditLog::record($this->user, 'Case Escalation Withdrawn', 'Withdrew escalation for ' . $caseLabel . '. Status returned to Under Investigation.');
        session()->put('case_message', 'Escalation withdrawn. The case is now under investigation again.');
    }

    /** case_action 'archive'. */
    private function archiveCase(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        $approvalExecution = $context->approvalExecution;
        $isAjax = ($this->request->header('X-Requested-With', '')) === 'XMLHttpRequest';

        if (!in_array($case['status'] ?? '', ['Resolved', 'For Reformation', 'Reformation in Progress', 'Reformation Completed', 'Escalated', 'Rejected'], true)) {
            if ($isAjax && !$approvalExecution) {
                $this->jsonExit(['success' => false, 'errors' => ['Only resolved, escalated, or rejected cases can be archived.']]);
            }

            session()->put('case_errors', ['Only resolved, escalated, or rejected cases can be archived.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if (($case['status'] ?? '') === 'Resolved'
            && empty($case['reformation_decision'])
            && !$approvalExecution
            && in_array($this->roleKey(), ['head-of-sdru', 'sdru-head'], true)) {
            // For a resolved case, choosing Archive is the Head's decision not
            // to refer the case to reformation. Record that decision before
            // moving it to Archived Cases so both resolved-case paths remain
            // available: archive now, or assign a reformation coordinator.
            CaseRecord::markNoReformation($complaintId, $remarks, $caseActorAccountId);
        }

        CaseRecord::updateStatus($complaintId, 'Archived', $remarks, $caseActorAccountId);
        AuditLog::record($this->user, 'Case Archival', 'Archived case ' . $caseLabel . '.');

        if ($isAjax && !$approvalExecution) {
            $this->jsonExit(['success' => true, 'message' => 'This case has been moved to Archived Cases.', 'case_number' => $caseLabel]);
        }
        session()->put('case_message', 'Case archived.');
    }

    /** case_action 'unarchive'. */
    private function unarchiveCase(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        if (($case['status'] ?? '') !== 'Archived') {
            session()->put('case_errors', ['Only archived cases can be returned to active cases.']);
            $this->redirectTo(route('archived_cases.index'));
        }

        CaseRecord::unarchiveCase($complaintId, $remarks, $caseActorAccountId);
        AuditLog::record($this->user, 'Case Unarchival', 'Returned archived case ' . $caseLabel . ' to active cases.');
        session()->put('case_message', 'Case unarchived and returned to active cases.');
    }

    /** case_action 'reopen'. */
    private function reopenCase(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        if (!in_array(($case['status'] ?? ''), ['Resolved', 'For Reformation', 'Reformation in Progress', 'Reformation Completed'], true)) {
            session()->put('case_errors', ['Only resolved cases can be opened again.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::updateStatus($complaintId, 'Under Investigation', $remarks, $caseActorAccountId);
        AuditLog::record($this->user, 'Case Reopened', 'Reopened case ' . $caseLabel . '. Status returned to Under Investigation.');
        session()->put('case_message', 'Case opened again. Its status is now Under Investigation.');
    }

    /** case_action 'assign'. */
    private function assignCoordinator(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $remarks = $context->remarks;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseStatus = $context->caseStatus;
        $caseActorAccountId = $context->caseActorAccountId;
        if ((int) ($case['assigned_coordinator_account_id'] ?? 0) > 0) {
            session()->put('case_errors', ['This case is already assigned to a discipline coordinator.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $coordinatorId = (int) ($this->post['coordinator_account_id'] ?? 0);
        $coordinators = CaseRecord::getCoordinators('coordinator');
        $validCoordinatorIds = array_map(fn($coordinator) => (int) $coordinator['account_id'], $coordinators);

        if ($coordinatorId <= 0 || !in_array($coordinatorId, $validCoordinatorIds, true)) {
            session()->put('case_errors', ['Please select a valid discipline coordinator.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        CaseRecord::assignCoordinator($complaintId, $coordinatorId, $remarks, $caseActorAccountId);
        AuditLog::record($this->user, 'Case Assignment', 'Assigned coordinator for ' . $caseLabel . '.');
        session()->put('case_message', $caseStatus === CaseRecord::STATUS_SUBMITTED
            ? 'Complaint verified and coordinator assigned. The coordinator starts the investigation.'
            : 'Coordinator assigned.');
    }

    /** case_action 'start_investigation'. */
    private function startInvestigation(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $case = $context->case;
        $caseLabel = $context->caseLabel;
        $caseStatus = $context->caseStatus;
        $actorAccountId = $context->actorAccountId;
        // Only the assigned discipline coordinator, only once, only after verification.
        if ($this->roleKey() !== 'coordinator' || (int) ($case['assigned_coordinator_account_id'] ?? 0) !== $actorAccountId) {
            session()->put('case_errors', ['Only the assigned discipline coordinator can start the investigation.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if ($caseStatus !== CaseRecord::STATUS_VERIFIED) {
            session()->put('case_errors', [$caseStatus === CaseRecord::STATUS_SUBMITTED
                ? 'The investigation can only be started after SDRU has verified the complaint.'
                : 'The investigation has already been started for this case.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!CaseRecord::startInvestigation($complaintId, $actorAccountId)) {
            session()->put('case_errors', ['The investigation could not be started. Refresh the page and try again.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        Notification::createForHeads(
            'investigation_started',
            'Investigation Started',
            'The assigned discipline coordinator started the investigation for case ' . $caseLabel . '.',
            'cases/show.php?id=' . $complaintId
        );
        AuditLog::record($this->user, 'Investigation Started', 'Started the investigation for ' . $caseLabel . '. Status: Under Investigation.');
        session()->put('case_message', 'Investigation started. The case is now Under Investigation.');
    }

    /** case_action 'identify_witness'. */
    private function identifyWitness(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $caseActorAccountId = $context->caseActorAccountId;
        $witnessId = (int) ($this->post['witness_id'] ?? 0);
        $type = trim((string) ($this->post['witness_type'] ?? ''));
        $name = PersonName::normalize($this->post['witness_name'] ?? '');
        $email = trim((string) ($this->post['witness_email'] ?? ''));
        $age = trim((string) ($this->post['witness_age'] ?? ''));
        $contact = PhoneNumber::normalize($this->post['witness_contact'] ?? '');
        $section = Courses::normalizeSection($this->post['witness_section'] ?? '');
        $course = Courses::canonical($this->post['witness_course'] ?? '');
        $errors = [];
        if (!in_array($type, ComplaintIntake::PERSON_TYPES, true)) $errors[] = 'Please select the witness type.';
        if ($typeOtherError = OtherOption::error($type, $this->post['witness_type_other'] ?? '', 'Witness Type')) $errors[] = $typeOtherError;
        if ($name === '') $errors[] = 'Please enter the witness\'s full name.';
        if (!Sex::isAcceptable($this->post['witness_gender'] ?? '')) $errors[] = 'Please select Male or Female as the witness\'s sex.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid witness email address.';
        if ($age !== '' && ComplaintIntake::personAge($age) === null) $errors[] = 'Please enter a valid witness age (1 to 120).';
        if ($contact === null) $errors[] = PhoneNumber::ERROR_MESSAGE;
        if ($section !== '' && !Courses::isValidSection($section)) $errors[] = 'Witness Year & Section: ' . Courses::SECTION_ERROR;
        $witnessStudentNumber = trim((string) ($this->post['witness_student_no'] ?? ''));
        if ($type === 'Student' && $witnessStudentNumber !== '' && !\App\Helpers\StudentNumber::isValid($witnessStudentNumber)) {
            $errors[] = 'Witness student number: ' . \App\Helpers\StudentNumber::ERROR_MESSAGE;
        }
        $witnessEmployeeNumber = trim((string) ($this->post['witness_employee_no'] ?? ''));
        if ($type === 'Employee' && $witnessEmployeeNumber !== '' && !\App\Helpers\EmployeeNumber::isValid($witnessEmployeeNumber)) {
            $errors[] = 'Witness employee number: ' . \App\Helpers\EmployeeNumber::ERROR_MESSAGE;
        }
        if ($errors) {
            session()->put('case_errors', $errors);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        $isStudent = $type === 'Student';
        $identified = CaseRecord::identifyWitness($complaintId, $witnessId, [
            'person_type' => $type,
            'person_type_other' => OtherOption::specified($type, $this->post['witness_type_other'] ?? ''),
            'full_name' => $name,
            'gender' => Sex::normalize($this->post['witness_gender'] ?? ''),
            'age' => ComplaintIntake::personAge($age),
            'student_no' => $isStudent ? trim((string) ($this->post['witness_student_no'] ?? '')) : '',
            'employee_no' => $type === 'Employee' ? trim((string) ($this->post['witness_employee_no'] ?? '')) : '',
            'course_year' => $isStudent ? (Courses::combine($course, $section) ?: trim($course . ' | ' . $section, ' |')) : '',
            'year_level' => $isStudent ? Courses::yearLevel($section) : '',
            'contact_info' => (string) $contact,
            'email' => $email,
        ], $caseActorAccountId);
        if (!$identified) {
            session()->put('case_errors', ['This witness was not found or has already been identified.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        AuditLog::record($this->user, 'Witness Identified', 'Recorded the identity of a previously unidentified witness (' . $name . ') on ' . $caseLabel . '.');
        session()->put('case_message', 'Witness identified. The original identifying description was kept on the record.');
    }

    /** case_action 'case_update'. */
    private function addCaseUpdate(CaseActionContext $context): void
    {
        $complaintId = $context->complaintId;
        $caseLabel = $context->caseLabel;
        $caseStatus = $context->caseStatus;
        $caseActorAccountId = $context->caseActorAccountId;
        $approvalExecution = $context->approvalExecution;
        $approvalFiles = $context->approvalFiles;
        $updateType = trim((string) ($this->post['update_type'] ?? ''));
        if ($updateType === 'other') {
            $otherUpdateType = substr(trim((string) ($this->post['update_type_other'] ?? '')), 0, 100);
            if ($otherUpdateType === '') {
                session()->put('case_errors', ['Please specify the other update type.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
        }
        $details = trim((string) ($this->post['details'] ?? ''));
        $allowedTypes = array_keys(CaseUpdate::updateTypes());

        if (!in_array($updateType, $allowedTypes, true)) {
            session()->put('case_errors', ['Please select a valid update type.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if ($details === '') {
            session()->put('case_errors', ['Please provide the details of this case update.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if ($updateType === 'additional_details') {
            $savedFiles = [];
        } else {
            $approvedFiles = ($approvalExecution && !empty($approvalFiles['attachments']))
                ? (array) $approvalFiles['attachments']
                : [];
            if (!empty($approvedFiles)) {
                // Held on the server for approval; now approved, they go to the requester's Drive.
                $savedFiles = FileUploadService::moveApprovedFilesToDrive(FileUploadService::validateStoredFiles($approvedFiles), $caseActorAccountId, (int) $complaintId);
            } else {
                $attachmentErrors = FileUploadService::validateFiles($this->files['attachments'] ?? []);
                $hasAttachments = !empty(FileUploadService::normalizeUploadedFiles($this->files['attachments'] ?? []));

                if (!empty($attachmentErrors)) {
                    session()->put('case_errors', ['Unable to attach evidence: ' . implode(' ', $attachmentErrors)]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                $savedFiles = $hasAttachments ? FileUploadService::saveToEvidence($this->files['attachments'], (int) ($this->user['account_id'] ?? 0), (int) $complaintId) : [];
            }
        }
        if ($updateType === 'other') {
            $details = 'Update type: ' . $otherUpdateType . "\n\n" . $details;
        }
        CaseUpdate::add($complaintId, $caseActorAccountId, $updateType, $details, $caseStatus, $savedFiles);

        $stageLabel = CaseUpdate::stageLabel($caseStatus);
        $typeLabel = CaseUpdate::updateTypes()[$updateType] ?? $updateType;
        if ($this->roleKey() === 'coordinator' && $updateType !== 'additional_details') {
            CaseRecord::createHistory([
                'complaint_id' => (int) $complaintId,
                'action' => $approvalExecution ? 'Investigation Update Approved' : 'Investigation Update Recorded',
                'previous_status' => (string) $caseStatus,
                'new_status' => (string) $caseStatus,
                'remarks' => $details,
                'assigned_coordinator_account_id' => (int) $caseActorAccountId,
                'created_by_account_id' => (int) $caseActorAccountId,
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]);
        }
        AuditLog::record($this->user, 'Case Update', 'Added ' . $stageLabel . ' (' . $typeLabel . ') to ' . $caseLabel . '.');
        session()->put('case_message', 'Case update added. The case status was not changed.');
    }
}
