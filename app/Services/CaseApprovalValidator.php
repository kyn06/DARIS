<?php

namespace App\Services;

use App\Helpers\EmployeeNumber;
use App\Helpers\PhoneNumber;
use App\Helpers\Security;
use App\Models\CaseApproval;
use App\Models\CaseRecord;
use App\Models\CaseUpdate;
use App\Models\Hearing;
use App\Models\ReformationRecord;
use App\Models\ReformationReport;
use App\Models\User;
use App\Helpers\Courses;
use App\Helpers\OtherOption;
use App\Helpers\Sex;
use App\Helpers\StudentNumber;
use App\Models\ReformationParticipant;
use Illuminate\Support\Facades\DB;

class CaseApprovalValidator {
    public static $classifications = [
        'Cyberbullying',
        'Physical Assault',
        'Intimidation, Threat and Harassment',
        'Forging, falsifying public documents, and misinterpretation of fact',
        'Sexual Harassment',
        'Bringing Intoxicating Beverages/Drinks within the University Premises',
        'Plagiarism',
        'Attempted Rape',
        'Consummated Rape',
        'Public Disturbance',
        'Hazing',
    ];

    public static $revisionFields = ['complaint_details', 'incident_date', 'incident_time', 'incident_location', 'respondents', 'witnesses', 'evidence'];

    public static function classificationOptions() {
        $existing = is_array(CaseRecord::getClassifications()) ? CaseRecord::getClassifications() : [];
        return array_values(array_unique(array_merge(self::$classifications, $existing)));
    }

    public static function classificationValidationError(array $input) {
        $selected = trim((string) ($input['classification'] ?? ''));
        $classification = $selected;
        if ($selected === 'Others') $classification = trim((string) ($input['classification_other'] ?? ''));
        if ($classification === '') return 'Please select or specify a case classification.';
        if ($selected !== 'Others' && !in_array($selected, self::classificationOptions(), true)) return 'Please select a valid case classification.';
        if (strlen($classification) > 100) return 'The case classification is too long (maximum 100 characters).';
        return null;
    }

    /**
     * $pendingApproval is given only when an EXISTING pending request is re-checked (CaseApprovalWorkflow::staleReason),
     * never when a new request is created from user input.
     */
    public static function requestError($action, array $case, array $input, $complaintId, ?array $pendingApproval = null) {
        $status = $case['status'] ?? '';
        $remarks = trim((string) ($input['remarks'] ?? ''));

        if ($action === 'reject' && $remarks === '') {
            return 'Please provide a rejection note explaining why the complaint is being rejected.';
        }
        if ($action === 'return') {
            $revisionFields = array_values(array_intersect(self::$revisionFields, (array) ($input['revision_fields'] ?? [])));
            if ($remarks === '' || empty($revisionFields)) {
                return 'Revision remarks and at least one field to revise are required.';
            }
        }
        if ($action === 'classify') {
            return self::classificationValidationError($input);
        }
        if ($action === 'resolve') {
            if ($status !== 'Under Investigation') {
                return 'Only cases under investigation can be marked as resolved.';
            }
            if (trim((string) ($input['outcome'] ?? '')) === '') {
                return 'Please provide the outcome/resolution before marking the case as resolved.';
            }
        }
        if ($action === 'escalate') {
            if ($status !== 'Under Investigation') {
                return 'Only cases under investigation can be marked as escalated.';
            }
            if ($remarks === '') {
                return 'Please provide the reason for escalation before marking the case as escalated.';
            }
        }
        if ($action === 'withdraw_escalation' && $status !== 'Escalated') {
            return 'Only escalated cases can have their escalation withdrawn.';
        }
        if ($status === 'Rejected' && $action !== 'archive') {
            return 'This case has been rejected and can no longer be modified except for archiving.';
        }
        if ($action === 'archive' && !in_array($status, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Reformation Completed', 'Escalated', 'Rejected'], true)) {
            return 'Only resolved, escalated, or rejected cases can be archived.';
        }
        if ($action === 'unarchive' && $status !== 'Archived') {
            return 'Only archived cases can be returned to active cases.';
        }
        if ($action === 'reopen' && !in_array($status, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Reformation Completed'], true)) {
            return 'Only resolved cases can be opened again.';
        }
        if ($action === 'case_update') {
            $updateType = trim((string) ($input['update_type'] ?? ''));
            if ($updateType === 'other' && trim((string) ($input['update_type_other'] ?? '')) === '') {
                return 'Please specify the other update type.';
            }
            if (!in_array($updateType, array_keys(CaseUpdate::updateTypes()), true)) {
                return 'Please select a valid update type.';
            }
            if ($updateType !== 'additional_details' && trim((string) ($input['details'] ?? '')) === '') {
                return 'Please provide the details of this case update.';
            }
            if ($updateType === 'additional_details') {
                return self::respondentDetailsError($input, $complaintId);
            }
        }
        if ($action === 'reformation_activity') {
            if (trim((string) ($input['activity_name'] ?? '')) === '') {
                return 'Please provide the activity or intervention type.';
            }
            if (trim((string) ($input['progress_date'] ?? '')) === '') {
                return 'Please provide the session/activity date.';
            }
            $attendance = trim((string) ($input['attendance'] ?? ''));
            if (!in_array($attendance, ['Attended', 'Absent', 'Excused', 'Rescheduled'], true)) {
                return 'Please select a valid attendance status.';
            }
            if (!in_array(trim((string) ($input['progress_status'] ?? '')), ['Pending', 'Ongoing', 'Completed'], true)) {
                return 'Please select a valid progress status.';
            }
            if ($remarks === '') {
                return 'Please provide session notes / what happened.';
            }
        }
        if ($action === 'reformation_report_submit'
            && ReformationParticipant::isMultiParticipant(ReformationParticipant::forCase((int) $complaintId))
            && !self::isLegacyCaseLevelReview($pendingApproval, (int) $complaintId)) {
            return 'With two or more participants in reformation, each participant\'s final report is forwarded to the SDRU Head separately.';
        }
        if ($action === ReformationParticipant::REPORT_REVIEW_ACTION) {
            return self::participantReportError($case, $input, (int) $complaintId);
        }
        if (in_array($action, ['reformation_report_submit', 'reformation_completed'], true)) {
            $allowed = $action === 'reformation_report_submit'
                ? ['Reformation in Progress', CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL]
                : ['Reformation in Progress'];
            if (!in_array($status, $allowed, true)) {
                return 'Reformation can only be completed once the case is in progress.';
            }
            if (empty(ReformationReport::forCase($complaintId))) {
                return 'A reformation report must be uploaded before the case can be marked as completed.';
            }
            if (empty(ReformationRecord::forCase($complaintId))) {
                return 'At least one reformation activity must be recorded before completion.';
            }
            if ($error = ReformationParticipant::incompleteError((int) $complaintId)) return $error;
        }
        if ($action === 'reformation_closure') {
            if ($status !== 'Reformation in Progress') return 'Only an active reformation case can be submitted for closure.';
            if ($error = ReformationParticipant::incompleteError((int) $complaintId)) return $error;
            $reportReview = CaseApproval::findLatestForCaseAction($complaintId, 'reformation_report_submit');
            if (!$reportReview || ($reportReview['status'] ?? '') !== 'Approved') {
                return 'Case closure is available only after the SDRU Head has reviewed the submitted Reformation Report.';
            }
        }

        return null;
    }

    /**
     * A case-level Reformation Report review that was already pending before every multi-participant reformation
     * moved to participant-specific forwarding (earlier, several respondents without the complainant used the
     * case-level review). It can no longer be created for such a case, so a pending one is necessarily pre-existing:
     * the Head may still approve or return it, with the usual case-level checks (every participant Completed, sessions
     * and a report on file). New forwarding on these cases always uses the participant-specific workflow.
     */
    private static function isLegacyCaseLevelReview(?array $pendingApproval, int $complaintId): bool
    {
        return $pendingApproval !== null
            && ($pendingApproval['action_type'] ?? '') === 'reformation_report_submit'
            && ($pendingApproval['status'] ?? '') === CaseApproval::STATUS_PENDING
            && (int) ($pendingApproval['complaint_id'] ?? 0) === $complaintId
            && !empty($pendingApproval['approval_id']);
    }

    /**
     * Forwarding (and, at review time, approving) one participant's final report: only on a reformation with two or
     * more participants still in progress, for a participant of this case who is Completed, has their
     * own sessions and final report, and is not already approved. Other participants' progress does not matter.
     */
    private static function participantReportError(array $case, array $input, int $complaintId) {
        if (($case['status'] ?? '') !== 'Reformation in Progress') {
            return 'Only an active reformation case can have a participant\'s final report reviewed.';
        }
        $participants = ReformationParticipant::forCase($complaintId);
        if (!ReformationParticipant::isMultiParticipant($participants)) {
            return 'Participant-level forwarding applies only when two or more participants are in reformation.';
        }
        $participantId = (int) ($input['participant_id'] ?? 0);
        $participant = null;
        foreach ($participants as $row) {
            if ((int) $row['participant_id'] === $participantId) $participant = $row;
        }
        if (!$participant) return 'Please select a participant of this reformation case.';
        $name = $participant['full_name'] . ' (' . $participant['participant_role'] . ')';
        if (($participant['status'] ?? '') !== 'Completed') {
            return $name . ' must complete their reformation before their final report is forwarded.';
        }
        if (!DB::table('reformation_records')->where('complaint_id', $complaintId)->where('participant_id', $participantId)->exists()) {
            return 'At least one reformation activity must be recorded for ' . $name . ' before completion.';
        }
        if (!DB::table('reformation_reports')->where('complaint_id', $complaintId)->where('participant_id', $participantId)->exists()) {
            return 'A final reformation report must be uploaded for ' . $name . ' before it is forwarded.';
        }
        if ((ReformationParticipant::reviewStates($complaintId)[$participantId]['state'] ?? '') === 'Approved') {
            return 'The final report of ' . $name . ' has already been approved by the SDRU Head.';
        }

        return null;
    }

    private static function respondentDetailsError(array $input, $complaintId) {
        $respondents = CaseRecord::getRespondents($complaintId);
        $respondentId = (int) ($input['respondent_id'] ?? 0);
        if ($respondentId <= 0 && !empty($input['respondent_name'])) {
            $matchingRespondents = array_values(array_filter(
                $respondents,
                fn($respondent) => strcasecmp(trim((string) $respondent['full_name']), trim((string) $input['respondent_name'])) === 0
            ));
            if (count($matchingRespondents) === 1) {
                $respondentId = (int) $matchingRespondents[0]['respondent_id'];
            }
        }
        if ($respondentId <= 0 && count($respondents) === 1) {
            $respondentId = (int) $respondents[0]['respondent_id'];
        }
        $existing = null;
        foreach ($respondents as $respondent) {
            if ((int) $respondent['respondent_id'] === $respondentId) {
                $existing = $respondent;
                break;
            }
        }
        $respType = trim((string) ($input['respondent_type'] ?? ''));
        $respName = trim((string) ($input['respondent_name'] ?? ''));
        $respEmail = trim((string) ($input['respondent_email'] ?? ''));

        if ($respType === '') {
            return 'Please select a respondent type.';
        }
        if ($respName === '') {
            return 'Please provide the respondent full name.';
        }
        if ($respEmail === '' || !filter_var($respEmail, FILTER_VALIDATE_EMAIL)) {
            return 'Please provide a valid respondent email.';
        }
        if ($respType === 'Employee' && trim((string) ($input['respondent_employee_no'] ?? '')) === '') {
            return 'Employee number is required for employee respondents.';
        }
        if ($respType === 'Employee' && !EmployeeNumber::isAcceptable($input['respondent_employee_no'] ?? '', $existing['employee_no'] ?? null)) {
            return 'Respondent employee number: ' . EmployeeNumber::ERROR_MESSAGE;
        }
        $respStudentNo = trim((string) ($input['respondent_student_no'] ?? ''));
        if ($respType === 'Student' && $respStudentNo !== '' && !StudentNumber::isAcceptable($respStudentNo, $existing['student_no'] ?? null)) {
            return 'Respondent student number: ' . StudentNumber::ERROR_MESSAGE;
        }
        if (!empty($input['respondent_contact']) && !PhoneNumber::isValid($input['respondent_contact'])) {
            return PhoneNumber::ERROR_MESSAGE;
        }
        $typeOtherError = OtherOption::error($respType, $input['respondent_type_other'] ?? '', 'Respondent Type',
            $existing ? [$existing['respondent_type'] ?? '', $existing['respondent_type_other'] ?? ''] : null);
        if ($typeOtherError) {
            return $typeOtherError;
        }
        if (!Sex::isAcceptable($input['respondent_gender'] ?? '')) {
            return 'Please select Male or Female as the respondent\'s sex.';
        }
        $sectionInput = trim((string) ($input['respondent_section'] ?? ''));
        if ($sectionInput !== '' && !Courses::isValidSection($sectionInput)) {
            return 'Respondent Year & Section: ' . Courses::SECTION_ERROR;
        }
        if (!empty($respondents) && !$existing) {
            return 'Please select a valid respondent.';
        }
        $fieldMap = [
            'respondent_type' => 'respondent_type', 'respondent_name' => 'full_name',
            'respondent_gender' => 'gender', 'respondent_age' => 'age',
            'respondent_student_no' => 'student_no', 'respondent_employee_no' => 'employee_no',
            'respondent_college' => 'college', 'respondent_course_year' => 'course_year',
            'respondent_contact' => 'contact_info', 'respondent_email' => 'email',
            'respondent_address' => 'address', 'respondent_details' => 'details',
        ];
        $course = trim((string) ($input['respondent_course'] ?? ''));
        $section = trim((string) ($input['respondent_section'] ?? ''));
        $hasChanges = !$existing;
        if ($existing) {
            foreach ($fieldMap as $inputKey => $column) {
                $value = trim((string) ($input[$inputKey] ?? ''));
                if ($value !== '' && (string) ($existing[$column] ?? '') !== $value) {
                    $hasChanges = true;
                    break;
                }
            }
            if (!$hasChanges && ($course !== '' || $section !== '')) {
                $courseYear = trim($course . ' | ' . $section, ' |');
                $hasChanges = (string) ($existing['course_year'] ?? '') !== $courseYear;
            }
        }
        if (!$hasChanges) {
            return 'Please provide at least one new respondent detail.';
        }

        return null;
    }

    public static function requesterError(array $approval, array $case, $action) {
        $requesterId = (int) ($approval['requested_by_account_id'] ?? 0);
        $requester = $requesterId > 0 ? User::findRow($requesterId) : null;
        if (!$requester || ($requester['status'] ?? '') !== 'active') {
            return 'The account that requested this action is no longer active.';
        }

        $requesterRole = Security::normalizeRole($requester['role'] ?? '');
        // SDRU staff may propose only a classification; it has no coordinator
        // assignment requirement, but it must still be approved by the Head.
        if ($action === 'classify' && in_array($requesterRole, ['sdr-staff', 'sdru-staff'], true)) {
            return null;
        }

        $isReformationAction = in_array($action, ['reformation_activity', 'reformation_report_submit', 'reformation_closure', 'reformation_completed',
            ReformationParticipant::REPORT_REVIEW_ACTION], true);
        $expectedRole = $isReformationAction ? 'reformation-coordinator' : 'coordinator';
        if ($requesterRole !== $expectedRole) {
            return 'The requesting account no longer has the required coordinator role.';
        }

        $assignmentField = $isReformationAction
            ? 'assigned_reformation_coordinator_account_id'
            : 'assigned_coordinator_account_id';
        if ((int) ($case[$assignmentField] ?? 0) !== $requesterId) {
            return 'This case is no longer assigned to the coordinator who requested the action.';
        }

        return null;
    }

    public static function hearingError(array $approval, array $case, array $payload) {
        $actionType = (string) ($approval['action_type'] ?? '');
        if ($actionType === 'hearing_schedule') return null;

        $hearingId = (int) ($payload['hearing_id'] ?? 0);
        $hearing = $hearingId > 0 ? Hearing::findHearing($hearingId) : null;
        if (!$hearing || (int) $hearing['complaint_id'] !== (int) ($case['complaint_id'] ?? 0)) {
            return 'The hearing record this request refers to is no longer available on this case.';
        }

        if ($actionType === 'hearing_update' && strtotime(trim((string) ($payload['hearing_datetime'] ?? ''))) === false) {
            return 'The requested hearing date is no longer a valid date and time.';
        }

        return null;
    }

    public static function findCaseForApproval(array $approval) {
        $complaintId = (int) ($approval['complaint_id'] ?? 0);
        if ($complaintId <= 0) return [];
        $case = CaseRecord::findCase($complaintId);
        return is_array($case) ? $case : [];
    }
}
