<?php

namespace App\Http\Controllers;

use App\Helpers\Security;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\CounterStatement;
use App\Models\Hearing;
use App\Models\Notification;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;
use App\Models\ReformationParticipant;

/**
 * Student case functions: the cases an account is linked to as respondent, and for a
 * case the SDRU has forwarded, the permitted details plus the counter-statement
 * (draft with autosave, evidence attachments, submission).
 */
class RespondentController extends Controller
{
    private const STAGE_LABELS = [
        'Complaint Submitted' => 'Complaint Submitted',
        'Under Investigation' => 'Investigation Started',
        'Returned for Revision' => 'Counter-Statement Returned for Revision',
        'Rejected Complaint' => 'Case Rejected',
        'Resolved Case' => 'Case Resolved',
        'Escalated Case' => 'Case Escalated',
        'Archived Case' => 'Case Archived',
        'Unarchived Case' => 'Case Reopened',
        'For Reformation' => 'For Reformation',
        'Reformation in Progress' => 'Reformation in Progress',
        'Reformation Completed' => 'Reformation Completed',
        'Counter-Statement Submitted' => 'Counter-Statement Submitted',
        'Counter-Statement Updated' => 'Counter-Statement Updated',
        'Respondent Account Activated' => 'Respondent Invitation Activated',
        'Forwarded to Respondent' => 'Case Forwarded to You',
        'Coordinator Assigned' => 'Case Assigned to Coordinator',
        'Hearing Scheduled' => 'Hearing Scheduled',
        'Hearing Cancelled' => 'Hearing Cancelled',
        'Hearing Completed' => 'Hearing Completed',
    ];

    public function cases(Request $request): View|Response
    {
        $user = $request->user()->getAttributes();
        if (!in_array(Security::normalizeRole($user['role'] ?? ''), ['student', 'employee', 'private-individual'], true)) {
            return response('Access denied.', 403);
        }

        $cases = [];
        foreach (CaseRecord::casesForRespondent((int) $user['account_id']) as $caseRow) {
            $statement = CounterStatement::forRespondentCase((int) $caseRow['complaint_id'], (int) $caseRow['respondent_id']);
            $cases[] = [
                'complaint_id' => (int) $caseRow['complaint_id'],
                'case_number' => $caseRow['case_number'],
                'case_classification' => $caseRow['case_classification'],
                'status' => $caseRow['status'],
                'submitted_at' => $caseRow['submitted_at'],
                'respondent_id' => (int) $caseRow['respondent_id'],
                'is_released' => !empty($caseRow['respondent_released_at']),
                'statement_status' => $statement ? $statement['status'] : null,
                'statement_submitted_at' => $statement ? $statement['submitted_at'] : null,
            ];
        }

        // During reformation, a respondent whose own final report was approved sees their case as Reformation Completed.
        $cases = ReformationParticipant::withViewerStatus($cases, (int) $user['account_id']);

        return view('respondent.cases', ['user' => $user, 'cases' => $cases, 'pageTitle' => 'Cases Involving Me']);
    }

    public function show(Request $request): View|Response
    {
        $user = $request->user()->getAttributes();
        $complaintId = (int) $request->query('id', 0);
        [$case, $link] = $this->accessibleCase($user, $complaintId);
        if (!$case) {
            return response('Access denied.', 403);
        }

        $case = ReformationParticipant::withViewerStatusOne($case, (int) $user['account_id']);
        $caseActive = in_array($case['status'], ['Under Investigation', 'Returned for Revision'], true);
        $statement = CounterStatement::forRespondentCase($complaintId, (int) $link['respondent_id']);
        if ($caseActive && (!$statement || $statement['status'] !== 'Submitted')) {
            $statement = CounterStatement::ensureDraft($complaintId, (int) $link['respondent_id'], (int) $user['account_id']);
        }
        // The respondent sees the official reason for a returned statement, never the internal SDRU note.
        if (is_array($statement)) unset($statement['revision_internal_notes'], $statement['revision_requested_by_account_id']);

        $caseStatus = $case['status'] ?? '';
        $finalStatuses = ['Resolved', 'Reformation Completed', 'Archived', 'Rejected', 'Escalated'];
        $statementStatus = $statement ? ($statement['status'] ?? '') : '';
        $isStudentAccount = in_array(Security::normalizeRole($user['role'] ?? ''), ['student', 'employee', 'private-individual'], true);
        $stageLabels = self::STAGE_LABELS;

        return view('respondent.case_show', [
            'user' => $user,
            'complaintId' => $complaintId,
            'case' => $case,
            'link' => $link,
            'visibility' => CaseRecord::respondentVisibility($complaintId),
            'statement' => $statement,
            'attachments' => $statement ? CounterStatement::attachments((int) $statement['counter_statement_id']) : [],
            'counterErrors' => session('counter_errors', []),
            'counterInfo' => session('counter_info', []),
            'hearings' => Hearing::forComplaint($complaintId),
            'timeline' => array_map(fn (array $event) => array_diff_key($event, ['remarks' => true, 'official_remarks' => true]), CaseRecord::respondentHistory($complaintId, (int) $user['account_id'])),
            'caseActive' => $caseActive,
            'statementDraft' => $statement && ($statement['status'] ?? '') === 'Draft',
            'myReformation' => ReformationParticipant::ownSummary($complaintId, (int) $user['account_id']),
            'pageTitle' => 'Case Details',
            'caseStatus' => $caseStatus,
            'isStudentAccount' => $isStudentAccount,
            'backHref' => $isStudentAccount ? route('complaints.my_cases') : route('student.involving_me'),
            'stageLabels' => $stageLabels,
            'stageLabel' => fn ($action) => $stageLabels[$action] ?? $action,
            'incidentDatetime' => !empty($case['incident_datetime']) ? strtotime((string) $case['incident_datetime']) : null,
            'finalStatuses' => $finalStatuses,
            'statementStatus' => $statementStatus,
            'csRequired' => !in_array($caseStatus, $finalStatuses, true) && $statementStatus !== 'Submitted',
            'hasFinalInfo' => in_array($caseStatus, $finalStatuses, true) || !empty($case['outcome']) || !empty($case['action_taken'])
                || !empty($case['resolution_date']) || !empty($case['remarks_notes']),
        ]);
    }

    public function action(Request $request): RedirectResponse|JsonResponse|Response
    {
        $user = $request->user()->getAttributes();
        $complaintId = (int) $request->query('id', 0);
        [$case, $link] = $this->accessibleCase($user, $complaintId);
        if (!$case) {
            return response('Access denied.', 403);
        }

        $respondentId = (int) $link['respondent_id'];
        $accountId = (int) $user['account_id'];
        $action = (string) $request->input('case_action', '');
        $caseActive = in_array($case['status'], ['Under Investigation', 'Returned for Revision'], true);
        $caseLabel = $case['case_number'] ?? ('Case #' . $complaintId);
        $isAutoSave = $action === 'autosave_counter_statement';
        $back = redirect()->to(route('student.involved_case_show') . '?id=' . $complaintId);

        try {
            if (!$caseActive) {
                if ($isAutoSave) return response()->json(['success' => false, 'message' => 'This case is no longer editable.'], 409);
                return $back->with('counter_errors', ['This case is closed. Counter-statements can no longer be edited.']);
            }

            $statement = CounterStatement::forRespondentCase($complaintId, $respondentId);

            if ($isAutoSave) {
                if (!$statement || $statement['status'] !== 'Draft' || (int) $statement['respondent_account_id'] !== $accountId) {
                    return response()->json(['success' => false, 'message' => 'There is no editable counter-statement draft on this case.'], 409);
                }
                $result = CounterStatement::saveDraftVersioned((int) $statement['counter_statement_id'], $accountId,
                    trim((string) $request->input('statement_content', '')), (int) $request->input('draft_version', 0));
                if ($result['status'] === 'conflict') {
                    return response()->json(['success' => false, 'conflict' => true, 'message' => 'A newer draft exists. Refresh before making more changes.'], 409);
                }
                if ($result['status'] !== 'saved') {
                    return response()->json(['success' => false, 'message' => 'Draft could not be saved.'], 500);
                }

                return response()->json(['success' => true, 'version' => $result['version'], 'updated_at' => $result['updated_at']]);
            }

            if ($action === 'save_draft' || $action === 'submit_counter_statement') {
                if (!$statement || $statement['status'] !== 'Draft') {
                    return $back->with('counter_errors', ['There is no editable counter-statement draft on this case.']);
                }
                $content = trim((string) $request->input('statement_content', ''));
                if ($content === '') {
                    return $back->with('counter_errors', ['Please write your counter-statement before saving.']);
                }

                CounterStatement::saveDraft((int) $statement['counter_statement_id'], $accountId, $content);

                if ($action === 'save_draft') {
                    AuditLog::record($user, 'Counter-Statement Draft', 'Saved a draft counter-statement on ' . $caseLabel . '.');
                    return $back->with('counter_errors', [])->with('counter_info', 'Draft counter-statement saved.');
                }

                if (!CounterStatement::submit((int) $statement['counter_statement_id'], $accountId)) {
                    return $back->with('counter_errors', ['Your counter-statement could not be submitted. Please try again.']);
                }
                CaseRecord::recordCaseActivity($complaintId, 'Counter-Statement Submitted',
                    'Respondent submitted their counter-statement for case ' . $caseLabel . '.', $accountId);
                $assignedCoordinatorId = (int) ($case['assigned_coordinator_account_id'] ?? 0);
                if ($assignedCoordinatorId > 0) {
                    Notification::createForUser($assignedCoordinatorId, 'counter_statement_submitted', 'Counter-Statement Submitted',
                        'A counter-statement was submitted for ' . $caseLabel . '.', 'cases/show.php?id=' . $complaintId);
                }
                Notification::createForHeads('counter_statement_submitted', 'Counter-Statement Submitted',
                    'A counter-statement was submitted for ' . $caseLabel . '.', 'cases/show.php?id=' . $complaintId);
                AuditLog::record($user, 'Counter-Statement Submitted', 'Submitted the counter-statement on ' . $caseLabel . '.');

                return $back->with('counter_errors', [])->with('counter_info', 'Counter-Statement Submitted. Your counter-statement for ' . $caseLabel
                    . ' was submitted for review on ' . now()->format('M d, Y h:i A') . '. Current status: ' . ($case['status'] ?? 'Under Review') . '.');
            }

            if ($action === 'upload_counter_evidence') {
                if (!$statement || $statement['status'] !== 'Draft') {
                    return $back->with('counter_errors', ['Evidence can only be attached while the counter-statement is a draft.']);
                }
                $files = $request->file('counter_evidence');
                $validationErrors = FileUploadService::validateFiles($files);
                if (!empty($validationErrors)) {
                    return $back->with('counter_errors', ['Unable to attach evidence: ' . implode(' ', $validationErrors)]);
                }
                if (!FileUploadService::normalizeUploadedFiles($files)) {
                    return $back->with('counter_errors', ['Please choose at least one file to attach.']);
                }

                $savedFiles = FileUploadService::saveToEvidence($files, $accountId, (int) $complaintId);
                foreach ($savedFiles as $savedFile) {
                    CounterStatement::addAttachment($complaintId, (int) $statement['counter_statement_id'], $savedFile);
                }
                AuditLog::record($user, 'Counter-Statement Evidence', 'Attached ' . count($savedFiles) . ' supporting file(s) to the counter-statement on ' . $caseLabel . '.');

                return $back->with('counter_errors', [])->with('counter_info', 'Supporting evidence attached to your counter-statement.');
            }

            if ($action === 'remove_counter_evidence') {
                $evidenceId = (int) $request->input('evidence_id', 0);
                if (!$statement || $evidenceId <= 0) {
                    return $back->with('counter_errors', ['Please select valid evidence to remove.']);
                }
                if (CounterStatement::removeAttachment($evidenceId, (int) $statement['counter_statement_id'], $accountId)) {
                    AuditLog::record($user, 'Counter-Statement Evidence', 'Removed a supporting file from the counter-statement on ' . $caseLabel . '.');
                    return $back->with('counter_errors', [])->with('counter_info', 'Supporting evidence removed.');
                }

                return $back->with('counter_errors', ['That file can no longer be removed.']);
            }

            return $back->with('counter_errors', ['Invalid action.']);
        } catch (Throwable) {
            if ($isAutoSave) return response()->json(['success' => false, 'message' => 'Unable to save your draft. Please try again.'], 500);
            return $back->with('counter_errors', ['Unable to update your counter-statement. Please try again.']);
        }
    }

    /** [case, respondent link] for a released, non-legacy case naming this account, or [null, null]. */
    private function accessibleCase(array $user, int $complaintId): array
    {
        $accountId = (int) $user['account_id'];
        if (!$this->isRespondent($user) && !CaseRecord::isAccountRespondentForCase($complaintId, $accountId)) {
            return [null, null];
        }

        $case = CaseRecord::findCase($complaintId);
        if (!$case || ($case['case_source'] ?? '') === 'Legacy' || !CaseRecord::isAccountRespondentForCase($complaintId, $accountId)
            || !CaseRecord::respondentReleased($complaintId)) {
            return [null, null];
        }

        $link = CaseRecord::respondentLink($complaintId, $accountId);
        if (!$link || empty($link['released_at'])) {
            return [null, null];
        }

        return [$case, $link];
    }

    private function isRespondent(array $user): bool
    {
        return false;
    }
}
