<?php

namespace App\Http\Controllers;

use App\Exceptions\UserFacingError;
use App\Helpers\Courses;
use App\Helpers\OtherOption;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use App\Helpers\Security;
use App\Helpers\Sex;
use App\Http\Controllers\Concerns\CaseActions\CaseActionContext;
use App\Http\Controllers\Concerns\CaseActions\HandlesCaseDecisions;
use App\Http\Controllers\Concerns\CaseActions\HandlesReformationActions;
use App\Http\Controllers\Concerns\CaseActions\HandlesRespondentActions;
use App\Http\Controllers\Concerns\HandlesLegacyRequest;
use App\Http\Controllers\Concerns\RemembersBackLink;
use App\Http\Middleware\RequireRole;
use App\Models\AuditLog;
use App\Models\CaseApproval;
use App\Models\CaseRecord;
use App\Models\EvidenceLink;
use App\Models\CaseUpdate;
use App\Models\ComplaintAccountLink;
use App\Models\CounterStatement;
use App\Models\Hearing;
use App\Models\LegacyCaseDraft;
use App\Models\LegacyCase;
use App\Models\Message;
use App\Models\Notification;
use App\Models\ReformationRecord;
use App\Models\ReformationReport;
use App\Models\User;
use App\Services\CaseApprovalValidator;
use App\Services\CaseApprovalWorkflow;
use App\Services\FileUploadService;
use App\Services\Mailer;
use Exception;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;
use Throwable;
use App\Models\ReformationParticipant;
use App\Models\SubmissionVersion;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CaseController extends Controller
{
    use HandlesLegacyRequest;
    use HandlesCaseDecisions;
    use HandlesReformationActions;
    use HandlesRespondentActions;
    use RemembersBackLink;

    /** case_action => the method that performs it (see the Concerns\CaseActions traits). */
    private const CASE_ACTION_HANDLERS = [
        'classify' => 'classifyCase',
        'return' => 'returnCase',
        'reject' => 'rejectCase',
        'resolve' => 'resolveCase',
        'escalate' => 'escalateCase',
        'withdraw_escalation' => 'withdrawEscalation',
        'archive' => 'archiveCase',
        'unarchive' => 'unarchiveCase',
        'reopen' => 'reopenCase',
        'assign' => 'assignCoordinator',
        'start_investigation' => 'startInvestigation',
        'identify_witness' => 'identifyWitness',
        'case_update' => 'addCaseUpdate',
        'assign_reformation' => 'assignReformation',
        'reformation_start' => 'startReformation',
        'reformation_activity' => 'recordReformationActivity',
        'reformation_report_upload' => 'uploadReformationReport',
        'reformation_closure' => 'requestReformationClosure',
        'reformation_completed' => 'completeReformation',
        'create_respondent_account' => 'createRespondentAccount',
        'link_respondent_account' => 'linkRespondentAccount',
        'resend_respondent_invite' => 'resendRespondentInvite',
        'toggle_respondent_account' => 'toggleRespondentAccount',
        'forward_case_to_respondent' => 'forwardCaseToRespondent',
        'confirm_forward_case_to_respondent' => 'confirmForwardCaseToRespondent',
        'cancel_forward_case_to_respondent' => 'cancelForwardCaseToRespondent',
        'forward_to_respondents' => 'forwardToRespondents',
        'request_counter_revision' => 'requestCounterRevision',
        'proceed_counter_statement' => 'decideCounterStatement',
        'forward_counter_statement' => 'decideCounterStatement',
    ];


    // ---- HTTP entry points ---------------------------------------------------------

    /** Case Management list (?ajax=1 returns the filtered lists as JSON). */
    public function index(Request $request): View|JsonResponse|RedirectResponse
    {
        $this->bootLegacyRequest($request);
        if (($this->get['status'] ?? '') === 'Archived') {
            if (($this->get['ajax'] ?? '') === '1') {
                return $this->archivedSearchJson();
            }
            return redirect()->route('archived_cases.index', $request->except(['status', 'ajax']));
        }
        if (($this->get['ajax'] ?? '') === '1') {
            return $this->searchJson();
        }

        $viewData = $this->indexData();
        $filters = $viewData['filters'];
        $viewerRoleKey = role_key($this->user['role'] ?? '');

        return view('cases.index', $viewData + [
            'viewerRoleKey' => $viewerRoleKey,
            'caseActionLabel' => $viewerRoleKey === 'coordinator' ? 'View Case' : 'View Details',
            'canEncodeComplaint' => in_array($viewerRoleKey, RequireRole::GROUPS['intake'], true),
            // The Migrated Cases pill is a view of this page rather than a status.
            'migratedView' => in_array(strtolower((string) ($filters['case_source'] ?? '')), ['migrated', 'legacy'], true),
        ]);
    }

    /** Archived cases list (?ajax=1 returns JSON). */
    public function archivedIndex(Request $request): View|JsonResponse
    {
        $this->bootLegacyRequest($request);
        if (($this->get['ajax'] ?? '') === '1') {
            return $this->archivedSearchJson();
        }

        return view('archived_cases.index', $this->archivedIndexData());
    }

    /** Case details page for staff, coordinators and the Head of SDRU. */
    public function show(Request $request, ?int $caseId = null): View
    {
        $this->bootLegacyRequest($request);
        $complaintId = $caseId ?? (int) ($this->get['id'] ?? 0);
        $viewData = $this->showData($complaintId);
        $this->clearFlash();

        return view('cases.show', $this->presentShow($viewData, $complaintId) + [
            'readOnlyDetails' => $request->boolean('readonly'),
            'embeddedReformation' => $request->boolean('embed_reformation')
                && role_key($this->user['role'] ?? '') === 'reformation-coordinator',
            'embeddedCaseActions' => $request->boolean('embed_case_actions')
                && in_array(role_key($this->user['role'] ?? ''), ['sdr-staff', 'sdru-staff', 'coordinator'], true),
        ] + $this->caseBackLink($request, $complaintId));
    }

    /** Back button on the case page: see RemembersBackLink. */
    private function caseBackLink(Request $request, int $complaintId): array
    {
        [$url, $label] = $this->rememberedBackLink(
            $request,
            'case_back_url.' . $complaintId,
            '#/cases/(show|reformation_record\.php|versions\.php)$#'
        );

        return ['caseBackUrl' => $url, 'caseBackLabel' => $label];
    }

    /** Complete reformation session history for the assigned Reformation Coordinator. */
    public function reformationRecord(Request $request): View|Response
    {
        $this->bootLegacyRequest($request);
        $complaintId = (int) ($this->get['id'] ?? 0);
        $viewData = $this->showData($complaintId);

        if (role_key($this->user['role'] ?? '') !== 'reformation-coordinator') {
            return response('Access denied. Reformation Records are available only to Reformation Coordinators.', 403);
        }

        $reformationRecords = $viewData['reformationRecords'] ?? [];
        usort($reformationRecords, static function ($a, $b) {
            $dateA = strtotime($a['progress_date'] ?? $a['created_at'] ?? '0');
            $dateB = strtotime($b['progress_date'] ?? $b['created_at'] ?? '0');
            if ($dateA === $dateB) {
                return ((int) ($a['reformation_record_id'] ?? 0)) <=> ((int) ($b['reformation_record_id'] ?? 0));
            }
            return $dateA <=> $dateB;
        });
        $case = $viewData['case'];

        return view('cases.reformation_record', [
            'user' => $this->user,
            'complaintId' => $complaintId,
            'case' => $case,
            'respondents' => $viewData['respondents'],
            'reformationRecords' => $reformationRecords,
            'caseStatus' => $case['status'] ?? '',
            'attachmentUrl' => route('complaints.attachment'),
            'totalSessions' => count($reformationRecords),
            'pageTitle' => 'Complete Session History — ' . ($case['case_number'] ?? 'Case'),
        ] + $this->reformationRecordBackLink($request, $complaintId));
    }

    /**
     * "Back" on the session history returns to the page it was opened from
     * (Case Management, the case page, ...), falling back to Case Management.
     * Only same-host referrers are trusted.
     */
    private function reformationRecordBackLink(Request $request, int $complaintId): array
    {
        $fallback = ['backUrl' => route('cases.index'), 'backLabel' => 'Back to Case Management'];
        // An explicit local return path (set by the embedded workspace) wins.
        $return = (string) $request->query('return', '');
        if ($return !== '' && str_starts_with($return, '/') && !str_starts_with($return, '//')) {
            $returnPath = rtrim((string) parse_url($return, PHP_URL_PATH), '/');
            return ['backUrl' => $return, 'backLabel' => str_ends_with($returnPath, '/cases') ? 'Back to Case Management' : 'Back'];
        }
        $referer = (string) $request->headers->get('referer', '');
        $parts = $referer !== '' ? parse_url($referer) : false;
        if (!$parts || ($parts['host'] ?? '') !== $request->getHost()) {
            return $fallback;
        }

        $path = rtrim((string) ($parts['path'] ?? ''), '/');
        parse_str((string) ($parts['query'] ?? ''), $query);
        if (str_ends_with($path, '/cases/reformation_record.php')) {
            return $fallback;
        }
        if (str_ends_with($path, '/cases/show')) {
            // Never send the full page back into an embedded workspace view.
            unset($query['embed_reformation'], $query['embed_case_actions']);
            return ['backUrl' => route('cases.show', $query ?: ['id' => $complaintId]), 'backLabel' => 'Back to Case Details'];
        }
        if (str_ends_with($path, '/cases')) {
            return ['backUrl' => $referer, 'backLabel' => 'Back to Case Management'];
        }

        return ['backUrl' => $referer, 'backLabel' => 'Back'];
    }

    /** Every case-page form action (the posted case_action selects it). */
    public function action(Request $request): never
    {
        $this->bootLegacyRequest($request);
        $complaintId = (int) ($this->get['id'] ?? 0);
        $this->accessibleCase($complaintId);
        $this->handleAction($complaintId);
    }

    /** The case row, or an error page (404 missing / 403 not assigned to this coordinator). */
    private function accessibleCase(int $complaintId): array
    {
        $case = CaseRecord::findCase($complaintId);
        if (!$case) {
            $this->viewExit('errors.case-not-found', ['missingCaseId' => $complaintId], 404);
        }
        if (!$this->canAccessCaseRecord($case)) {
            $this->viewExit('errors.403', [
                'accessDeniedMessage' => 'Your account is not authorized to view this case.',
                'accessDeniedCaseId' => $complaintId,
            ], 403);
        }

        return $case;
    }

    /** Derived flags and labels for the case page. */
    private function presentShow(array $viewData, int $complaintId): array
    {
        $user = $viewData['user'];
        $case = $viewData['case'];
        $respondentAccounts = $viewData['respondentAccounts'] ?? [];
        $pendingApproval = $viewData['pendingApproval'] ?? null;
        $pendingApprovalState = $viewData['pendingApprovalState'] ?? null;
        $pendingApprovalForRequester = $viewData['pendingApprovalForRequester'] ?? null;
        $requesterApprovalState = $viewData['requesterApprovalState'] ?? null;
        $requesterApprovalReason = $requesterApprovalState['reason']['message'] ?? null;

        $caseUpdateAttachments = [];
        foreach (CaseUpdate::attachmentsForCase($complaintId) as $attachment) {
            $caseUpdateAttachments[(int) $attachment['update_id']][] = $attachment;
        }

        $statusMeta = [
            CaseRecord::STATUS_SUBMITTED => ['slug' => 'pending-verification', 'icon' => 'bi-hourglass-split'],
            CaseRecord::STATUS_VERIFIED => ['slug' => 'verified', 'icon' => 'bi-patch-check'],
            'Under Investigation' => ['slug' => 'under-investigation', 'icon' => 'bi-search'],
            'Returned for Revision' => ['slug' => 'returned', 'icon' => 'bi-arrow-return-left'],
            'Rejected' => ['slug' => 'rejected', 'icon' => 'bi-x-circle'],
            'Resolved' => ['slug' => 'resolved', 'icon' => 'bi-check2-circle'],
            'For Reformation' => ['slug' => 'for-reformation', 'icon' => 'bi-hourglass-split'],
            'Reformation in Progress' => ['slug' => 'reformation-in-progress', 'icon' => 'bi-arrow-repeat'],
            CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL => ['slug' => 'awaiting-reformation-approval', 'icon' => 'bi-hourglass-split'],
            'Reformation Completed' => ['slug' => 'reformation-completed', 'icon' => 'bi-patch-check'],
            'Escalated' => ['slug' => 'escalated', 'icon' => 'bi-arrow-up-circle'],
            'Archived' => ['slug' => 'archived', 'icon' => 'bi-archive'],
        ];
        $caseStatus = (string) ($case['status'] ?? '');
        $viewerRoleKey = strtolower(str_replace(['_', ' '], '-', $user['role'] ?? ''));
        $viewOnlyStaffRoles = ['sdr-staff', 'sdru-staff'];
        $isReformationCoordinator = $viewerRoleKey === 'reformation-coordinator';
        $isHeadViewer = in_array($viewerRoleKey, ['head-of-sdru', 'sdru-head'], true);
        $accountId = (int) ($user['account_id'] ?? 0);
        $assignedCoordinator = (int) ($case['assigned_coordinator_account_id'] ?? 0) === $accountId;
        $assignedReformation = (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) === $accountId;
        $classificationApprovalPending = (bool) array_filter(
            CaseApproval::findPendingForCase((int) $case['complaint_id']),
            static fn (array $approval): bool => ($approval['action_type'] ?? '') === 'classify'
        );
        $canManageRespondentAccounts = in_array($viewerRoleKey, $viewOnlyStaffRoles, true)
            || $isHeadViewer
            || ($viewerRoleKey === 'coordinator' && $assignedCoordinator)
            || ($viewerRoleKey === 'reformation-coordinator' && $assignedReformation);

        $caseRefreshTargets = '#caseStatusBanner,#case-overview,#complaint-details,#case-actions,#case-timeline,#case-approval-slot,#case-outcome-slot,#reformation-records-slot,#respondents';
        if (!$isReformationCoordinator) {
            $caseRefreshTargets .= ',#case-updates,#updateModalOverlay';
        } else {
            // The Add Reformation Session participant list shows each participant's current status; refresh it after every action.
            $caseRefreshTargets .= ',#reformationActivityModalOverlay';
        }
        if ($isReformationCoordinator) {
            // Rendered outside the (hover-animated) panel; refreshed so participant statuses stay current.
            $caseRefreshTargets .= ',#reformationPdfModalOverlay,#reformationReportModalOverlay';
        }

        $linkedForwardAccounts = array_values(array_filter($respondentAccounts,
            fn ($account) => !empty($account['linked_account_id']) && !empty($account['invitation_verified_at'])
                && ($account['account_status'] ?? '') === 'active' && in_array(($account['account_role'] ?? ''), CaseRecord::RESPONDENT_ACCOUNT_ROLES, true)));
        // A recipient must independently verify their invitation; an email or
        // pending invitation never grants case access.
        $canForwardToRespondents = $viewerRoleKey === 'coordinator'
            && $assignedCoordinator
            && $caseStatus === 'Under Investigation'
            && !empty($linkedForwardAccounts);
        // Refresh the Forward modal only where it is rendered (same condition as
        // the view): the AJAX refresh needs every listed section to exist, and a
        // missing one forces a full-page re-render.
        if ($canForwardToRespondents) {
            $caseRefreshTargets .= ',#forwardModalOverlay';
        }

        // Counter-statement submissions are grouped into one timeline entry.
        $history = $viewData['history'];
        $resubmission = $viewData['resubmission'] ?? null;
        if (!is_array($resubmission)) {
            foreach ($history as $historyItem) {
                $isResubmission = ($historyItem['action'] ?? '') === 'Submitted Revised Complaint'
                    || (($historyItem['previous_status'] ?? '') === 'Returned for Revision'
                        && ($historyItem['new_status'] ?? '') !== 'Returned for Revision'
                        && !empty($historyItem['revision_fields']));
                if (!$isResubmission) continue;

                $revisionFields = $historyItem['revision_fields'] ?? [];
                if (is_string($revisionFields)) {
                    $decodedFields = json_decode($revisionFields, true);
                    $revisionFields = is_array($decodedFields) ? $decodedFields : [];
                }
                $resubmission = $historyItem;
                $resubmission['revision_fields'] = is_array($revisionFields) ? $revisionFields : [];
                break;
            }
        }
        $timelineItems = [];
        $counterStatementGroup = null;
        foreach ($history as $historyItem) {
            if (($historyItem['action'] ?? '') === 'Counter-Statement Submitted') {
                if ($counterStatementGroup === null) {
                    $counterStatementGroup = [
                        'action' => 'Counter-Statement Submitted',
                        'created_at' => $historyItem['created_at'],
                        'oldest_at' => $historyItem['created_at'],
                        'count' => 0,
                        'actors' => [],
                    ];
                    $timelineItems[] = &$counterStatementGroup;
                }
                $counterStatementGroup['oldest_at'] = $historyItem['created_at'];
                $counterStatementGroup['count']++;
                $actor = timeline_person($historyItem);
                if ($actor !== 'Unassigned' && !in_array($actor, $counterStatementGroup['actors'], true)) {
                    $counterStatementGroup['actors'][] = $actor;
                }
                continue;
            }
            $timelineItems[] = $historyItem;
        }
        unset($counterStatementGroup);

        $caseHearings = $viewData['hearings'] ?? [];

        // Existing accounts that use an unlinked respondent's recorded email (shown on the respondent card).
        $respondentAccountMatches = [];
        if ($canManageRespondentAccounts) {
            foreach ($respondentAccounts as $respondentRow) {
                $recordedEmail = trim((string) ($respondentRow['email'] ?? ''));
                if ((!empty($respondentRow['linked_account_id']) && !empty($respondentRow['invitation_verified_at'])) || $recordedEmail === '') continue;
                $match = User::findByEmailInexact($recordedEmail);
                if (!$match) continue;
                $respondentAccountMatches[(int) $respondentRow['respondent_id']] = [
                    'name' => trim(($match['first_name'] ?? '') . ' ' . ($match['last_name'] ?? '')),
                    'email' => $match['email'],
                    'role' => account_role_label($match['role'] ?? ''),
                    'active' => ($match['status'] ?? '') === 'active',
                    'eligible' => $this->isRespondentAccountRole($match['role'] ?? ''),
                ];
            }
        }

        return array_merge($viewData, [
            'respondentAccountMatches' => $respondentAccountMatches,
            'complaintId' => $complaintId,
            'updates' => $viewData['updates'] ?? [],
            'updateTypes' => CaseUpdate::updateTypes(),
            'caseUpdateAttachments' => $caseUpdateAttachments,
            'reformationRecords' => $viewData['reformationRecords'] ?? [],
            'reformationReports' => $viewData['reformationReports'] ?? [],
            'respondentAccounts' => $respondentAccounts,
            'counterStatements' => $viewData['counterStatements'] ?? [],
            'pendingApproval' => $pendingApproval,
            'pendingApprovalState' => $pendingApprovalState,
            'pendingApprovalForRequester' => $pendingApprovalForRequester,
            'requesterApprovalState' => $requesterApprovalState,
            'pendingApprovalActionable' => (bool) ($pendingApprovalState['actionable'] ?? false),
            'pendingApprovalBlocked' => $pendingApproval !== null && !empty($pendingApprovalState['reason']['message']),
            'requesterApprovalReason' => $requesterApprovalReason,
            'requesterApprovalBlocked' => $pendingApprovalForRequester !== null
                && !($requesterApprovalState['actionable'] ?? false) && $requesterApprovalReason !== null,
            'attachmentUrl' => route('complaints.attachment'),
            'statusMeta' => $statusMeta,
            'caseStatus' => $caseStatus,
            'caseStatusSlug' => $statusMeta[$caseStatus]['slug'] ?? 'under-investigation',
            'caseStatusIcon' => $statusMeta[$caseStatus]['icon'] ?? 'bi-tag',
            'caseUpdatedAt' => $case['updated_at'] ?? $case['submitted_at'] ?? null,
            'resubmission' => $resubmission,
            'viewerRoleKey' => $viewerRoleKey,
            'canViewVersions' => SubmissionVersion::canView($this->user, $case),
            'reformationCandidates' => ReformationParticipant::candidates($case),
            'reformationParticipants' => $reformationParticipantRows = ReformationParticipant::forCase((int) $case['complaint_id']),
            'multiParticipantReformation' => ReformationParticipant::isMultiParticipant($reformationParticipantRows),
            'versionCount' => (int) DB::table('submission_versions')->where('complaint_id', (int) $case['complaint_id'])->count(),
            'viewOnlyStaffRoles' => $viewOnlyStaffRoles,
            'isViewOnlyStaff' => in_array($viewerRoleKey, $viewOnlyStaffRoles, true),
            'isReformationCoordinator' => $isReformationCoordinator,
            'isHeadViewer' => $isHeadViewer,
            'classificationApprovalPending' => $classificationApprovalPending,
            'canManageCase' => !in_array($viewerRoleKey, $viewOnlyStaffRoles, true)
                && ($viewerRoleKey !== 'coordinator' || $assignedCoordinator)
                && ($viewerRoleKey !== 'reformation-coordinator' || $assignedReformation),
            'canManageRespondentAccounts' => $canManageRespondentAccounts,
            'canIdentifyWitness' => in_array($viewerRoleKey, RequireRole::GROUPS['intake-manage'], true)
                && !in_array($caseStatus, ['Archived', 'Rejected'], true),
            'canDecideCounterStatement' => $isHeadViewer || ($viewerRoleKey === 'coordinator' && $assignedCoordinator),
            'caseLocked' => in_array($caseStatus, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed', 'Escalated', 'Archived', 'Rejected'], true),
            'caseRefreshTargets' => $caseRefreshTargets,
            'released' => !empty($case['respondent_released_at']),
            'visibility' => CaseRecord::respondentVisibility($complaintId),
            'visibilityLabels' => [
                'complaint_details' => 'Complaint Details (narrative)',
                'incident' => 'Incident date, time, and location',
                'hearings' => 'Scheduled hearings',
                'final_information' => 'Final information (outcome / action taken / remarks)',
            ],
            'linkedForwardAccounts' => $linkedForwardAccounts,
            'canForwardToRespondents' => $canForwardToRespondents,
            'hasLinkedAccounts' => !empty($linkedForwardAccounts),
            // Sections with nothing recorded are hidden; the section nav uses the same flags.
            'caseHearings' => $caseHearings,
            'hasRespondents' => !empty($viewData['respondents']),
            'hasWitnesses' => !empty($viewData['witnesses']),
            'hasEvidence' => !empty($viewData['evidence']) || !empty($viewData['evidenceLinks']),
            'hasCounterStatements' => !empty($viewData['counterStatements']),
            'hasHearings' => !empty($caseHearings),
            'hasTimeline' => !empty($history),
            'revisionFieldLabels' => [
                'complaint_details' => 'Complaint Description',
                'incident_date' => 'Incident Date', 'incident_time' => 'Incident Time',
                'incident_location' => 'Incident Location', 'respondents' => 'Respondent Information',
                'witnesses' => 'Witness Information', 'evidence' => 'Supporting Evidence',
            ],
            'jsonEncodeFlags' => JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
            'timelineItems' => $timelineItems,
        ]);
    }

    // ---- Workflow (ported from the original controller) ------------------------------

    private $staffRoles = ['admin', 'sdr staff', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head', 'head of sdru'];
    private $activeApprovalId = 0;
    private ?array $listPendingApprovalCaseActions = null;
    private ?array $listPendingParticipantReportCaseIds = null;


    private function indexData(): array {
        $filters = $this->filters($this->get);
        $migratedView = $this->isMigratedView($filters);

        $isCoordinator = $this->roleKey() === 'coordinator';
        $isReformationCoordinator = $this->roleKey() === 'reformation-coordinator';
        $showOnline = $this->showOnlineCases($filters);
        $showMigrated = $this->showMigratedCases($filters);

        $cases = $migratedView ? [] : ($showOnline ? CaseRecord::listCases($filters) : []);

        $assignedActive = $migratedView ? [] : ($isCoordinator
            ? ($showOnline
                ? CaseRecord::listCases(array_merge($filters, ['assigned_coordinator_account_id' => (int) $this->user['account_id']]))
                : [])
            : ($isReformationCoordinator
                ? ($showOnline
                    ? CaseRecord::listCases(array_merge($filters, ['assigned_reformation_coordinator_account_id' => (int) $this->user['account_id']]))
                    : [])
                : []));

        $assignedCases = $assignedActive;

        $filterError = session('case_filter_error') ?? '';
        session()->forget(['case_filter_error']);
        $statusCounts = $this->statusCounts($filters);

        return [
            'user' => $this->user,
            'cases' => $this->withListActions($cases),
            'assignedCases' => $this->withListActions($assignedCases),
            'migratedCases' => $this->withLegacyListActions($showMigrated ? CaseRecord::listLegacyCases($this->legacyFilters($filters)) : []),
            'archivedCases' => [],
            'migratedDraft' => $showMigrated && in_array($this->roleKey(), ['sdr-staff', 'sdru-staff'], true)
                ? LegacyCaseDraft::forAccount((int) $this->user['account_id']) : null,
            'canEditMigrated' => in_array($this->roleKey(), ['sdr-staff', 'sdru-staff'], true),
            'filters' => $filters,
            'statuses' => $this->activeStatuses(),
            'statusCounts' => $statusCounts,
            'classifications' => CaseRecord::getClassifications(),
            'coordinators' => CaseRecord::getCoordinators(),
            'reformationCoordinators' => CaseRecord::getCoordinators('reformation-coordinator'),
            'revisionFieldLabels' => [
                'complaint_details' => 'Complaint Description',
                'incident_date' => 'Incident Date',
                'incident_time' => 'Incident Time',
                'incident_location' => 'Incident Location',
                'respondents' => 'Respondent Information',
                'witnesses' => 'Witness Information',
                'evidence' => 'Supporting Evidence',
            ],
            'filterError' => $filterError,
        ];
    }

    /** Action-menu entries are presentation hints only; action() rechecks every permission and transition. */
    private function withListActions(array $rows): array
    {
        return array_map(function (array $case): array {
            $complaintId = (int) ($case['complaint_id'] ?? 0);
            // A classification proposal is independently reviewable and does
            // not freeze other case work. All other pending approvals do.
            $pendingHeadApproval = $complaintId > 0
                && in_array($complaintId, $this->blockingPendingApprovalCaseIds(), true);
            $case['pending_head_approval'] = $pendingHeadApproval;
            $case['pending_approval_notice'] = $pendingHeadApproval
                && in_array($this->roleKey(), ['coordinator', 'reformation-coordinator'], true);
            $case['coordinator_action_menu'] = $this->roleKey() === 'coordinator'
                && (int) ($case['assigned_coordinator_account_id'] ?? 0) === (int) ($this->user['account_id'] ?? 0)
                && !$pendingHeadApproval
                && in_array((string) ($case['status'] ?? ''), [
                    CaseRecord::STATUS_VERIFIED,
                    'Under Investigation',
                    'Returned for Revision',
                    'Resolved',
                    'Rejected',
                    'Escalated',
                ], true);
            $case['coordinator_allowed_actions'] = $case['coordinator_action_menu']
                ? $this->coordinatorTableActionsForStatus((string) ($case['status'] ?? ''))
                : [];
            $case['list_actions'] = $this->listActionsForCase($case);
            $assignedReformation = (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0)
                === (int) ($this->user['account_id'] ?? 0);
            $case['reformation_action_menu'] = $this->roleKey() === 'reformation-coordinator'
                && $assignedReformation
                && !$pendingHeadApproval
                && in_array((string) ($case['status'] ?? ''), [
                    'For Reformation',
                    'Reformation in Progress',
                ], true);
            if ($case['reformation_action_menu']) {
                $case['list_actions'] = array_values(array_filter(
                    $case['list_actions'],
                    static fn (array $listAction): bool => ($listAction['label'] ?? '') !== 'Start Reformation'
                ));
            }
            $isStaff = in_array($this->roleKey(), ['sdr-staff', 'sdru-staff'], true);
            $classificationApprovalPending = (bool) array_filter(
                CaseApproval::findPendingForCase($complaintId),
                static fn (array $approval): bool => ($approval['action_type'] ?? '') === 'classify'
            );
            $staffCanReturn = (string) ($case['status'] ?? '') === CaseRecord::STATUS_SUBMITTED && !(
                ($case['case_source'] ?? '') === CaseRecord::SOURCE_STAFF_ASSISTED
                && empty($case['submitted_by_account_id'])
            );
            // These are the staff workflows already rendered by the embedded
            // action workspace.  Do not expose archive or other role-owned
            // operations from the staff dropdown.
            $case['staff_action_menu'] = $isStaff && !$pendingHeadApproval && match ((string) ($case['status'] ?? '')) {
                CaseRecord::STATUS_SUBMITTED => $staffCanReturn,
                CaseRecord::STATUS_VERIFIED => !$classificationApprovalPending,
                'Under Investigation' => true,
                default => false,
            };
            if ($isStaff) {
                $case['list_actions'] = [];
            }
            if (in_array($this->roleKey(), ['head-of-sdru', 'sdru-head'], true)
                && ($case['status'] ?? '') === 'Resolved') {
                $candidates = ReformationParticipant::candidates($case);
                foreach ($case['list_actions'] as &$listAction) {
                    if (($listAction['case_action'] ?? '') === 'assign_reformation') {
                        $listAction['reformation_candidates'] = $candidates;
                    }
                }
                unset($listAction);
            }
            return $case;
        }, $rows);
    }

    private function listActionsForCase(array $case): array
    {
        $id = (int) ($case['complaint_id'] ?? 0);
        $status = (string) ($case['status'] ?? '');
        $role = $this->roleKey();
        $accountId = (int) ($this->user['account_id'] ?? 0);
        $assignedReformation = (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) === $accountId;
        $isHead = in_array($role, ['admin', 'head-of-sdru', 'sdru-head'], true);
        $isSdruHead = in_array($role, ['head-of-sdru', 'sdru-head'], true);
        $base = route('cases.show') . '?id=' . $id;
        $action = static function (
            string $label,
            string $icon,
            string $focus,
            string $group = 'Case Processing',
            string $description = '',
            bool $recommended = false,
            bool $reformationWorkspace = false,
            ?string $caseAction = null,
            ?string $modal = null,
            bool $tableAction = false
        ) use ($base): array {
            return [
                'label' => $label,
                'icon' => $icon,
                'url' => $base . '&focus=' . $focus . '#case-actions',
                'group' => $group,
                'description' => $description,
                'recommended' => $recommended,
                'reformation_workspace' => $reformationWorkspace,
                'case_action' => $caseAction,
                'modal' => $modal,
                'table_action' => $tableAction,
            ];
        };

        if ($isSdruHead) {
            return match ($status) {
                CaseRecord::STATUS_SUBMITTED => [
                    $action('Verify & Assign Coordinator', 'bi-person-check', '', 'Verification', 'Confirm the complaint and assign a discipline coordinator.', false, false, 'assign', 'assignment'),
                    $action('Update Classification', 'bi-tags', '', 'Verification', 'Review or correct the offense classification.', false, false, 'classify', 'classification'),
                    $action('Return for Revision', 'bi-arrow-return-left', '', 'Return or Reject', 'Send back to the complainant for corrections.', false, false, 'return', 'return'),
                    $action('Reject Complaint', 'bi-x-circle', '', 'Return or Reject', 'Decline the complaint with a stated reason.', false, false, 'reject', 'reject'),
                ],
                'Resolved' => [
                    $action('Assign Reformation Coordinator', 'bi-arrow-repeat', '', 'Reformation', 'Choose participants and a coordinator for reformation.', false, false, 'assign_reformation', 'reformation'),
                    $action('Unresolve Case', 'bi-arrow-counterclockwise', '', 'Case Processing', 'Reopen the case for further investigation.', false, false, 'reopen'),
                    $action('Archive Case', 'bi-archive', '', 'Case Processing', 'Close the case and move it to the archive.', false, false, 'archive'),
                ],
                'Rejected', 'Escalated' => [
                    $action('Archive Case', 'bi-archive', '', 'Case Processing', 'Close the case and move it to the archive.', false, false, 'archive'),
                ],
                default => [],
            };
        }

        if ($id > 0 && in_array($id, $this->blockingPendingApprovalCaseIds(), true)) {
            if (!$isHead) return [];

            $pendingActions = $this->listPendingApprovalCaseActions[$id] ?? [];
            $pendingAction = $pendingActions[0] ?? '';
            $reviewLabel = $isSdruHead
                ? match ($pendingAction) {
                    'resolve' => 'Review Resolution',
                    'escalate' => 'Review Escalation',
                    'reformation_report_submit', ReformationParticipant::REPORT_REVIEW_ACTION => 'Review Reformation Report',
                    default => 'Review Pending Approval',
                }
                : 'Review Pending Approval';
            $reviewActions = [$action($reviewLabel, 'bi-clipboard-check', 'approval', 'Approval Review', 'Review the pending request and approve or return it.')];
            if ($isSdruHead && in_array($id, $this->pendingParticipantReportCaseIds(), true)) {
                $reviewActions[] = $action('Review Participant Report', 'bi-person-check', 'approval', 'Approval Review', 'Review a participant report without locking other reformation work.');
            }
            return $reviewActions;
        }
        if ($status === 'Archived') {
            return $isHead ? [$action('Return to Active Cases', 'bi-arrow-counterclockwise', 'unarchive', 'Case Processing', 'Restore the case to the active case list.')] : [];
        }

        $actions = [];
        $closed = in_array($status, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed', 'Escalated', 'Rejected'], true);
        if ($isHead) {
            if ($status === CaseRecord::STATUS_SUBMITTED && empty($case['assigned_coordinator_account_id'])) {
                $actions[] = $action('Verify & Assign Coordinator', 'bi-person-check', 'assign', 'Case Processing', 'Confirm the complaint and assign a discipline coordinator.');
            } elseif (empty($case['assigned_coordinator_account_id']) && !$closed) {
                $actions[] = $action('Assign Discipline Coordinator', 'bi-person-plus', 'assign', 'Case Processing', 'Choose who will handle this case.');
            }
            if (!$closed) $actions[] = $action('Save Classification', 'bi-tags', 'classification', 'Case Processing', 'Review or correct the offense classification.');
            if ($status === 'Under Investigation') $actions[] = $action('Mark as Resolved', 'bi-check2-circle', 'resolve', 'Case Processing', 'Close the investigation with a resolution.');
            if ($status === 'Resolved') $actions[] = $action('Assign Reformation Coordinator', 'bi-arrow-repeat', 'reformation', 'Case Processing', 'Choose participants and a coordinator for reformation.');
            if (in_array($status, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Reformation Completed', 'Escalated', 'Rejected'], true)) {
                $actions[] = $action('Archive Case', 'bi-archive', 'archive', 'Case Processing', 'Close the case and move it to the archive.');
            }
        } elseif ($role === 'reformation-coordinator' && $assignedReformation) {
            if ($status === 'For Reformation') {
                $actions[] = $action(
                    'Start Reformation',
                    'bi-play-circle',
                    'reformation',
                    'Reformation Management',
                    'Begin the approved reformation plan.',
                    true,
                    true
                );
            }
        } elseif (in_array($role, ['sdr-staff', 'sdru-staff'], true) && !$closed) {
            $actions[] = $action('Update Case Classification', 'bi-pencil-square', 'classification');
            $actions[] = $action('Add Case Update', 'bi-plus-circle', 'update');
        }

        return $actions;
    }

    private function coordinatorTableActionsForStatus(string $status): array
    {
        return match ($status) {
            CaseRecord::STATUS_VERIFIED => ['start_investigation', 'classify'],
            'Under Investigation' => [
                'case_update', 'classify', 'create_respondent_account', 'link_respondent_account', 'resend_respondent_invite',
                'forward_to_respondents', 'forward_case_to_respondent', 'confirm_forward_case_to_respondent',
                'cancel_forward_case_to_respondent', 'request_counter_revision', 'proceed_counter_statement',
                'forward_counter_statement', 'resolve', 'reopen', 'escalate', 'withdraw_escalation', 'archive',
            ],
            'Returned for Revision' => ['case_update', 'classify'],
            'Resolved' => ['reopen', 'archive'],
            'Escalated' => ['withdraw_escalation', 'archive'],
            'Rejected' => ['archive'],
            default => [],
        };
    }

    /** Classification proposals wait for review without blocking other work. */
    private function blockingPendingApprovalCaseIds(): array
    {
        return array_keys(array_filter(
            $this->pendingApprovalActions(),
            static fn (array $actions): bool => (bool) array_filter($actions, static fn ($action): bool => $action !== 'classify')
        ));
    }

    private function pendingApprovalActions(): array
    {
        if ($this->listPendingApprovalCaseActions === null) {
            $this->listPendingApprovalCaseActions = DB::table('case_approvals')
                ->where('status', CaseApproval::STATUS_PENDING)
                ->whereNull('participant_id')
                ->orderByDesc('approval_id')
                ->get(['complaint_id', 'action_type'])
                ->groupBy('complaint_id')
                ->map(static fn ($approvals) => $approvals->pluck('action_type')->all())
                ->mapWithKeys(static fn ($actions, $id) => [(int) $id => $actions])
                ->all();
        }
        return $this->listPendingApprovalCaseActions;
    }

    private function pendingParticipantReportCaseIds(): array
    {
        if ($this->listPendingParticipantReportCaseIds === null) {
            $this->listPendingParticipantReportCaseIds = DB::table('case_approvals')
                ->where('status', CaseApproval::STATUS_PENDING)
                ->where('action_type', ReformationParticipant::REPORT_REVIEW_ACTION)
                ->whereNotNull('participant_id')
                ->distinct()
                ->pluck('complaint_id')
                ->map(static fn ($id) => (int) $id)
                ->all();
        }

        return $this->listPendingParticipantReportCaseIds;
    }

    private function withLegacyListActions(array $rows): array
    {
        $canEdit = in_array($this->roleKey(), ['sdr-staff', 'sdru-staff'], true);
        return array_map(static function (array $case) use ($canEdit): array {
            $case['list_actions'] = [];
            if ($canEdit && ($case['migration_review_status'] ?? '') !== 'Pending') {
                $case['list_actions'][] = [
                    'label' => 'Edit Migrated Case', 'icon' => 'bi-pencil-square',
                    'url' => route('legacy_cases.edit') . '?id=' . (int) $case['complaint_id'],
                ];
            }
            return $case;
        }, $rows);
    }

    /* The Migrated Cases pill is a view of this page, not a status: it keeps
     * only the migrated cases on screen. It reuses the case source filter so
     * the same view is reachable from the Case Source dropdown. */
    private function isMigratedView(array $filters) {
        return in_array(strtolower((string) ($filters['case_source'] ?? '')), ['migrated', 'legacy'], true);
    }

    private function activeStatuses() {
        return array_values(array_filter(CaseRecord::getStatuses(), fn($status) => $status !== 'Archived'));
    }

    /** Counts use the active non-status filters and the viewer's normal case scope. */
    private function statusCounts(array $filters): array
    {
        $countFilters = array_merge($filters, ['status' => '', 'statuses' => []]);
        $isCoordinator = $this->roleKey() === 'coordinator';
        $isReformationCoordinator = $this->roleKey() === 'reformation-coordinator';
        $rows = [];

        if ($this->showOnlineCases($countFilters)) {
            if ($isCoordinator) {
                $rows = CaseRecord::listCases(array_merge($countFilters, [
                    'assigned_coordinator_account_id' => (int) $this->user['account_id'],
                ]));
            } elseif ($isReformationCoordinator) {
                $rows = CaseRecord::listCases(array_merge($countFilters, [
                    'assigned_reformation_coordinator_account_id' => (int) $this->user['account_id'],
                ]));
            } else {
                $rows = CaseRecord::listCases($countFilters);
            }
        }

        if ($this->showMigratedCases($countFilters)) {
            $rows = array_merge($rows, CaseRecord::listLegacyCases($this->legacyFilters($countFilters)));
        }

        $counts = array_fill_keys($this->activeStatuses(), 0);
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            if (array_key_exists($status, $counts)) $counts[$status]++;
        }

        return $counts;
    }

    private function searchJson(): JsonResponse {

        try {
            $filters = $this->filters($this->get);
            $migratedView = $this->isMigratedView($filters);

            $isCoordinator = $this->roleKey() === 'coordinator';
            $isReformationCoordinator = $this->roleKey() === 'reformation-coordinator';
            $showOnline = $this->showOnlineCases($filters);
            $showMigrated = $this->showMigratedCases($filters);

            $cases = $migratedView ? [] : ($showOnline ? CaseRecord::listCases($filters) : []);

            $migratedCases = $showMigrated ? CaseRecord::listLegacyCases($this->legacyFilters($filters)) : [];

            $assignedActive = $migratedView ? [] : ($isCoordinator
                ? ($showOnline
                    ? CaseRecord::listCases(array_merge($filters, ['assigned_coordinator_account_id' => (int) $this->user['account_id']]))
                    : [])
                : ($isReformationCoordinator
                    ? ($showOnline
                        ? CaseRecord::listCases(array_merge($filters, ['assigned_reformation_coordinator_account_id' => (int) $this->user['account_id']]))
                        : [])
                    : []));

            $assignedCases = $assignedActive;

            $filterError = session('case_filter_error') ?? '';
            session()->forget(['case_filter_error']);

            $withStatusLabel = function (array $list, bool $legacy = false): array {
                $rows = $legacy ? $this->withLegacyListActions($list) : $this->withListActions($list);

                return array_map(function (array $row) use ($legacy): array {
                    $detailsUrl = case_show_url($row, true);

                    $row['status_label'] = case_status_label($row['status'] ?? '');
                    $row['actions_html'] = view('cases.partials.table-actions', [
                        'case' => $row,
                        'detailsUrl' => $detailsUrl,
                    ])->render();

                    return $row;
                }, $rows);
            };
            return response()->json([
                'success' => true,
                'cases' => $withStatusLabel($cases),
                'assignedCases' => $withStatusLabel($assignedCases),
                'migratedCases' => $withStatusLabel($migratedCases, true),
                'archivedCases' => [],
                'total' => count($cases),
                'statusCounts' => $this->statusCounts($filters),
                'filterError' => $filterError,
            ], 200, [], JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to filter cases right now.',
            ], 500);
        }
    }

    /* Online and staff-assisted complaints share the main case list; the
     * Case Source filter narrows it to one of them. */
    private function showOnlineCases(array $filters) {
        return in_array(strtolower((string) ($filters['case_source'] ?? '')), ['', 'online', 'staff_assisted'], true);
    }

    private function showMigratedCases(array $filters) {
        $source = strtolower((string) ($filters['case_source'] ?? ''));

        if (!in_array($source, ['', 'migrated', 'legacy'], true)) {
            return false;
        }

        if (!empty($filters['assigned_coordinator_account_id'])) {
            return false;
        }

        return true;
    }

    private function legacyFilters(array $filters) {
        $legacyFilters = [
            'search' => $filters['search'] ?? '',
            'status' => $filters['status'] ?? '',
            'statuses' => $filters['statuses'] ?? [],
            'classification' => $filters['classification'] ?? '',
            'date_from' => $filters['date_from'] ?? '',
            'date_to' => $filters['date_to'] ?? '',
            'month' => $filters['month'] ?? 0,
            'year' => $filters['year'] ?? 0,
            // Archived migrated cases belong to the dedicated Archived Cases page.
            'exclude_archived' => true,
        ];

        if ($this->roleKey() === 'coordinator') {
            $legacyFilters['assigned_coordinator_account_id'] = (int) ($this->user['account_id'] ?? 0);
        } elseif ($this->roleKey() === 'reformation-coordinator') {
            $legacyFilters['assigned_reformation_coordinator_account_id'] = (int) ($this->user['account_id'] ?? 0);
        }

        return $legacyFilters;
    }

    private function archivedIndexData(): array {
        $filters = $this->archivedFilters($this->get);
        $page = max(1, (int) ($this->get['page'] ?? 1));
        $result = CaseRecord::paginateArchivedCases($filters, $page, (int) $filters['per_page']);
        $cases = new LengthAwarePaginator(
            $result['data'],
            $result['total'],
            (int) $filters['per_page'],
            $page,
            ['path' => route('archived_cases.index'), 'query' => request()->except('page', 'ajax')]
        );

        $viewData = [
            'user' => $this->user,
            'cases' => $cases,
            'filters' => $filters,
            'classifications' => CaseRecord::getClassifications(),
            'message' => session('case_message') ?? null,
            'errors' => session('case_errors') ?? [],
        ];
        $this->clearFlash();
        return $viewData;
    }

    private function archivedSearchJson(): JsonResponse {

        try {
            $filters = $this->archivedFilters($this->get);
            $page = max(1, (int) ($this->get['page'] ?? 1));
            $result = CaseRecord::paginateArchivedCases($filters, $page, (int) $filters['per_page']);
            return response()->json([
                'success' => true,
                'cases' => $result['data'],
                'total' => $result['total'],
                'current_page' => $page,
                'per_page' => (int) $filters['per_page'],
                'last_page' => max(1, (int) ceil($result['total'] / (int) $filters['per_page'])),
            ], 200, [], JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to filter archived cases right now.',
            ], 500);
        }
    }

    private function showData(int $complaintId): array {

        $case = $this->accessibleCase($complaintId);

        if (!Message::isStaffRole($this->user['role'] ?? '')
            && !Message::canAccessCaseMessages($case, $this->user)) {
            $this->viewExit('errors.403', [
                'accessDeniedMessage' => 'You can view this case, but you are not authorized to access its conversation.',
                'accessDeniedCaseId' => $complaintId,
            ], 403);
        }

        $messageReceiver = Message::defaultCounterpartForCase($case, $this->user);

        if ($messageReceiver) {
            Message::markPairMessagesRead((int) $this->user['account_id'], (int) $messageReceiver['account_id']);
        }

        $approvalState = $this->approvalState($complaintId, $case);

        return [
            'user' => $this->user,
            'case' => $case,
            'respondents' => CaseRecord::getRespondents($complaintId),
            'witnesses' => CaseRecord::getWitnesses($complaintId),
            'evidence' => CaseRecord::getEvidence($complaintId),
            'evidenceLinks' => EvidenceLink::forComplaint($complaintId),
            'history' => CaseRecord::getHistory($complaintId),
            'coordinators' => CaseRecord::getCoordinators(),
            'reformationCoordinators' => CaseRecord::getCoordinators('reformation-coordinator'),
            'reformationRecords' => ReformationRecord::forCase($complaintId),
            'reformationReports' => ReformationReport::forCase($complaintId),
            'resubmission' => CaseRecord::getLatestRevisionSubmission($complaintId),
            'hearings' => Hearing::forComplaint($complaintId),
            'messages' => $messageReceiver
                ? Message::forPair((int) $this->user['account_id'], (int) $messageReceiver['account_id'])
                : [],
            'messageReceiver' => $messageReceiver,
            'message' => session('case_message') ?? null,
            'errors' => session('case_errors') ?? [],
            'updates' => CaseUpdate::forCase($complaintId),
            'classificationOptions' => $this->classificationOptions(),
            'respondentAccounts' => CaseRecord::respondentsWithAccounts($complaintId),
            'forwardPending' => session('case_forward_pending') ?? null,
            'counterStatements' => CounterStatement::forCase($complaintId),
            'pendingApproval' => $approvalState['headApproval'],
            'pendingApprovalState' => $approvalState['headApprovalState'],
            'pendingApprovalForRequester' => $approvalState['requesterApproval'],
            'requesterApprovalState' => $approvalState['requesterApprovalState'],
            'latestRejectedReformationApproval' => in_array($this->roleKey(), ['coordinator', 'reformation-coordinator'], true)
                ? $this->openReformationReturn($complaintId, $case)
                : null,
        ] + $this->intakeData($complaintId, $case);
    }

    /* Intake details of a staff-assisted complaint and the state of its
     * complainant account link (claim code / link requests). */
    private function intakeData(int $complaintId, array $case): array {
        $isStaffAssisted = ($case['case_source'] ?? '') === CaseRecord::SOURCE_STAFF_ASSISTED;
        // Complainant linking: SDRU staff, the Head, or the case's assigned discipline coordinator.
        $canManageIntake = $isStaffAssisted
            && (in_array($this->roleKey(), RequireRole::GROUPS['intake-manage'], true)
                || ($this->roleKey() === 'coordinator' && (int) ($case['assigned_coordinator_account_id'] ?? 0) === (int) ($this->user['account_id'] ?? 0)));
        $claimCodeFlash = session('staff_intake_claim_code');
        $unlinked = $isStaffAssisted && empty($case['submitted_by_account_id']);

        return [
            'isStaffAssisted' => $isStaffAssisted,
            'canManageIntake' => $canManageIntake,
            'complainantAccount' => $isStaffAssisted && !$unlinked ? User::findRow((int) $case['submitted_by_account_id']) : null,
            'activeClaimCode' => $canManageIntake && $unlinked ? ComplaintAccountLink::activeClaimCode($complaintId) : null,
            'pendingLinkInvites' => $canManageIntake && $unlinked ? ComplaintAccountLink::pendingInvitesForComplaint($complaintId) : [],
            'newClaimCode' => is_array($claimCodeFlash) && (int) ($claimCodeFlash['complaint_id'] ?? 0) === $complaintId ? (string) $claimCodeFlash['code'] : '',
            'intakeMessage' => session('staff_intake_message'),
            'intakeError' => session('staff_intake_error'),
        ];
    }

    /* The Head's latest "returned for revision" on this coordinator's reformation report/closure, while it is
     * still the newest reformation decision on an active reformation (legacy never displayed this banner because
     * its view did not read the variable; without these checks it would stay visible after resubmission/approval). */
    private function openReformationReturn(int $complaintId, array $case): ?array {
        if (($case['status'] ?? '') !== 'Reformation in Progress') return null;
        $rejected = CaseApproval::findLatestRejectedForRequester($complaintId, (int) $this->user['account_id']);
        if (!$rejected) return null;
        foreach (CaseApproval::forCase($complaintId) as $approval) {
            if (in_array($approval['action_type'] ?? '', ['reformation_report_submit', 'reformation_closure', 'reformation_completed'], true)) {
                return (int) $approval['approval_id'] === (int) $rejected['approval_id'] ? $rejected : null;
            }
        }
        return null;
    }

    private function approvalState($complaintId, array $case) {
        CaseApprovalWorkflow::reconcileForCase($complaintId, $case, $this->user);
        $case = CaseRecord::findCase($complaintId) ?: $case;

        $isHead = in_array($this->roleKey(), ['head-of-sdru', 'sdru-head'], true);
        $isCoordinator = in_array($this->roleKey(), ['coordinator', 'reformation-coordinator'], true);

        $headApproval = null;
        $headApprovalState = null;
        if ($isHead) {
            $headApproval = CaseApproval::findForCase((int) ($this->get['approval_id'] ?? 0), $complaintId);
            if ($headApproval === null) {
                $headApproval = CaseApproval::findPendingForCase($complaintId)[0] ?? null;
            }
            if ($headApproval !== null) {
                $headApprovalState = $this->approvalReviewState($headApproval, $case);
            }
        }

        $requesterApproval = null;
        $requesterApprovalState = null;
        if ($isCoordinator) {
            $accountId = (int) $this->user['account_id'];
            $requesterApproval = CaseApproval::findPendingForRequester($complaintId, $accountId);
            if ($requesterApproval === null) {
                $latest = CaseApproval::findLatestForRequester($complaintId, $accountId);
                if ($latest !== null && ($latest['status'] ?? '') === CaseApproval::STATUS_SUPERSEDED) {
                    $requesterApproval = $latest;
                }
            }
            if ($requesterApproval !== null) {
                $requesterApprovalState = $this->approvalReviewState($requesterApproval, $case);
            }
        }

        return [
            'headApproval' => $headApproval,
            'headApprovalState' => $headApprovalState,
            'requesterApproval' => $requesterApproval,
            'requesterApprovalState' => $requesterApprovalState,
        ];
    }

    private function approvalReviewState(array $approval, array $case) {
        $status = (string) ($approval['status'] ?? '');
        $reason = null;
        if ($status === CaseApproval::STATUS_PENDING) {
            $reason = $this->approvalStaleReason($approval, $case);
        } elseif ($status === CaseApproval::STATUS_SUPERSEDED) {
            $reason = CaseApprovalWorkflow::reasonForApproval($approval, $case);
        }

        return [
            'status' => $status,
            'label' => CaseApproval::statusLabel($status),
            'actionable' => $status === CaseApproval::STATUS_PENDING && $reason === null,
            'reason' => $reason,
        ];
    }

    private function classificationOptions() {
        return CaseApprovalValidator::classificationOptions();
    }

    private function classificationValidationError() {
        return CaseApprovalValidator::classificationValidationError($this->post);
    }

    private function approvalRequestValidationError($action, array $case, $complaintId) {
        return CaseApprovalValidator::requestError($action, $case, $this->post, $complaintId);
    }

    private function approvalExecutionAccessError(array $approval, array $case, $action) {
        return CaseApprovalValidator::requesterError($approval, $case, $action);
    }

    private function approvalStaleReason(array $approval, array $case) {
        return CaseApprovalWorkflow::staleReason($approval, $case, [
            'access_error' => [CaseApprovalValidator::class, 'requesterError'],
            'request_validator' => [CaseApprovalValidator::class, 'requestError'],
            'hearing_validator' => [CaseApprovalValidator::class, 'hearingError'],
        ]);
    }

    private function alreadyDecidedMessage(array $approval) {
        $label = (string) ($approval['action_label'] ?? 'This request');
        $status = (string) ($approval['status'] ?? '');
        if ($status === CaseApproval::STATUS_APPROVED) {
            return '"' . $label . '" was already approved and executed. No further decision is needed.';
        }
        if ($status === CaseApproval::STATUS_REJECTED) {
            return '"' . $label . '" was already rejected by the head. No further decision is needed.';
        }
        if ($status === CaseApproval::STATUS_SUPERSEDED) {
            return CaseApprovalWorkflow::reasonForApproval($approval, [])['message'];
        }
        return 'This approval request has already been reviewed.';
    }

    private function requireActionableApproval(array $approval, $complaintId) {
        $status = (string) ($approval['status'] ?? '');
        if ($status !== CaseApproval::STATUS_PENDING) {
            throw new Exception($this->alreadyDecidedMessage($approval));
        }

        $case = CaseRecord::findCase($complaintId);
        $reason = $this->approvalStaleReason($approval, is_array($case) ? $case : []);
        if ($reason === null) return $approval;

        CaseApprovalWorkflow::supersede($approval, $reason, is_array($case) ? $case : [], $this->user);
        session()->put('case_message', $reason['message'] . ' The request was closed automatically; no case action was executed.');
        throw new Exception($reason['message']);
    }

    private function recordApprovalRejection(array $approval, $complaintId, $reviewRemarks, $actorAccountId) {
        $actionType = (string) ($approval['action_type'] ?? '');
        $case = CaseRecord::findCase($complaintId);
        $caseStatus = (string) ($case['status'] ?? '');
        $actionLabel = (string) ($approval['action_label'] ?? $actionType);

        $historyAction = 'Approval Request Returned';
        if ($actionType === ReformationParticipant::REPORT_REVIEW_ACTION) {
            $historyAction = 'Participant Reformation Report Returned';
        } elseif ($actionType === 'reformation_closure') {
            $historyAction = 'Reformation Closure Returned';
        } elseif (in_array($actionType, ['reformation_report_submit', 'reformation_completed'], true)) {
            $historyAction = 'Reformation Report Returned';
        }

        // A returned report puts the case back in progress so the coordinator can revise and forward it again.
        $returnedReport = $actionType === 'reformation_report_submit' && $caseStatus === CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL
            && CaseRecord::setReformationReviewStatus($complaintId, $caseStatus, 'Reformation in Progress', $historyAction,
                $actionLabel . ' returned by the SDRU Head: ' . $reviewRemarks, $actorAccountId);
        if (!$returnedReport) {
            CaseRecord::createHistory([
                'complaint_id' => $complaintId,
                'action' => $historyAction,
                'previous_status' => $caseStatus !== '' ? $caseStatus : null,
                'new_status' => $caseStatus !== '' ? $caseStatus : null,
                'remarks' => $actionLabel . ' returned by the SDRU Head: ' . $reviewRemarks,
                'created_by_account_id' => $actorAccountId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $rejectedPayload = json_decode((string) ($approval['payload'] ?? ''), true);
        if (is_array($rejectedPayload) && !empty($rejectedPayload['_approval_files'])) {
            FileUploadService::removeSavedFiles((array) $rejectedPayload['_approval_files']);
        }

        Notification::createForUser(
            (int) ($approval['requested_by_account_id'] ?? 0),
            'case_action_rejected',
            'Case Action Rejected',
            'Your requested action "' . $actionLabel . '" for case ' . ($approval['case_number'] ?? ('Case #' . $complaintId)) . ' was rejected by the head. Feedback: ' . $reviewRemarks,
            'cases/show.php?id=' . $complaintId
        );

        AuditLog::record(
            $this->user,
            'Case Activity Approval',
            'Rejected "' . $actionLabel . '" for ' . ($approval['case_number'] ?? ('case #' . $complaintId)) . '. No case action was executed.'
        );
    }

    private function stageApprovalFiles($action, int $complaintId = 0) {
        $fileFields = [
            'case_update' => ['attachments'],
            'reformation_activity' => ['progress_attachments'],
        ];
        if (!isset($fileFields[$action])) return [];

        $stagedFiles = [];
        try {
            foreach ($fileFields[$action] as $field) {
                $uploads = $this->files[$field] ?? [];
                $errors = FileUploadService::validateFiles($uploads);
                if (!empty($errors)) throw new Exception(implode(' ', $errors));
                // Held for Head approval and re-validated from disk then, so kept on the server.
                $savedFiles = FileUploadService::saveToEvidence($uploads, (int) ($this->user['account_id'] ?? 0), $complaintId ?: null, null, false);
                if (!empty($savedFiles)) $stagedFiles[$field] = $savedFiles;
            }
            return $stagedFiles;
        } catch (Throwable $exception) {
            FileUploadService::removeSavedFiles($stagedFiles);
            throw $exception;
        }
    }

    private function approvalFilesFromPayload(array $payload) {
        if (empty($payload['_approval_files']) || !is_array($payload['_approval_files'])) return [];
        $files = [];
        foreach ($payload['_approval_files'] as $field => $entries) {
            $files[$field] = FileUploadService::validateStoredFiles((array) $entries);
        }
        return $files;
    }

    public function clearFlash() {
        session()->forget(['case_message', 'case_errors']);
    }

    private function caseRedirect($complaintId) {
        $redirect = route('cases.show') . '?id=' . (int) $complaintId;
        if (!empty($this->get['embed_reformation'])) {
            $redirect .= '&embed_reformation=1';
        }
        if (!empty($this->get['embed_case_actions'])) {
            $redirect .= '&embed_case_actions=1';
        }
        if ($this->activeApprovalId > 0) {
            $redirect .= '&approval_id=' . (int) $this->activeApprovalId;
        }
        return $redirect;
    }

    private function headCaseActionError(string $status, string $action): ?string
    {
        $allowedActions = match ($status) {
            CaseRecord::STATUS_SUBMITTED => ['reject', 'return', 'classify', 'assign'],
            'Resolved' => ['archive', 'reopen', 'assign_reformation'],
            'Rejected', 'Escalated' => ['archive'],
            default => [],
        };

        return in_array($action, $allowedActions, true)
            ? null
            : 'This action is not available to the SDRU Head for a case in its current status.';
    }

    private function caseTableActionResponse(int $complaintId, string $message, bool $success = true, int $status = 200): never
    {
        $case = CaseRecord::findCase($complaintId);
        if (!$case) {
            $this->jsonExit(['success' => false, 'message' => 'The case could not be refreshed.'], 404);
        }
        $this->jsonExit([
            'success' => $success,
            'message' => $message,
            'complaint_id' => $complaintId,
            'status' => (string) ($case['status'] ?? ''),
            'status_label' => case_status_label($case['status'] ?? ''),
        ], $status);
    }


    private function handleAction($complaintId): never {
        $action = $this->post['case_action'] ?? '';        $remarks = trim($this->post['remarks'] ?? '');
        $reviewRemarks = trim($this->post['review_remarks'] ?? '');
        $actorAccountId = (int) $this->user['account_id'];
        $approvalExecution = false;
        $approvalFiles = [];
        $approvalId = (int) ($this->post['approval_id'] ?? 0);
        $headTableAction = ($this->post['_head_table_action'] ?? '') === '1'
            && in_array($this->roleKey(), ['head-of-sdru', 'sdru-head'], true);
        $coordinatorTableAction = ($this->post['_case_table_action'] ?? '') === '1'
            && $this->roleKey() === 'coordinator';
        $tableAction = $headTableAction || $coordinatorTableAction;
        $tableActionError = null;
        $this->activeApprovalId = $action === 'approval_decision' ? $approvalId : 0;

        try {
            if ($action === 'approval_decision') {
                $headRoles = ['head-of-sdru', 'sdru-head'];
                if (!in_array($this->roleKey(), $headRoles, true)) {
                    throw new UserFacingError('Only the SDRU head can review case approvals.');
                }
                if (!CaseApproval::lockForReview($approvalId)) {
                    throw new UserFacingError('This approval request is currently being reviewed. Please try again.');
                }
                $approval = CaseApproval::findForCase($approvalId, $complaintId);
                $decision = $this->post['approval_decision'] ?? '';
                if (!$approval) {
                    throw new UserFacingError('This approval request is no longer available.');
                }
                if (!in_array($decision, ['approve', 'reject'], true)) {
                    throw new UserFacingError('Choose whether to approve or reject this request.');
                }
                $approval = $this->requireActionableApproval($approval, $complaintId);
                if ($decision === 'reject') {
                    if ($reviewRemarks === '') {
                        throw new UserFacingError('Review remarks / feedback are required when returning for revision.');
                    }
                    if (!CaseApproval::decide($approvalId, $actorAccountId, 'Rejected', $reviewRemarks)) {
                        throw new UserFacingError($this->alreadyDecidedMessage($approval));
                    }
                    $this->recordApprovalRejection($approval, $complaintId, $reviewRemarks, $actorAccountId);
                    session()->put('case_message', in_array($approval['action_type'] ?? '', ['reformation_report_submit', ReformationParticipant::REPORT_REVIEW_ACTION], true)
                        ? 'Reformation Report returned for revision. The coordinator can revise and forward it again.'
                        : 'Approval request rejected. No case action was executed.');
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $payload = json_decode($approval['payload'], true);
                if (!is_array($payload)) throw new UserFacingError('Approval request payload is invalid.');
                if ($approval['action_type'] === ReformationParticipant::REPORT_REVIEW_ACTION) {
                    $this->approveParticipantReformationReport($complaintId, $reviewRemarks, $actorAccountId, $approvalId, $approval);
                }
                if ($approval['action_type'] === 'reformation_report_submit') {
                    $this->approveReformationReport($complaintId, $reviewRemarks, $actorAccountId, $approvalId, $approval);
                }
                if (str_starts_with($approval['action_type'], 'hearing_')) {
                    $this->executeApprovedHearingAction($complaintId, $reviewRemarks, $actorAccountId, $approvalId, $approval, $payload);
                }
                if (empty($payload['case_action']) || !hash_equals((string) $approval['action_type'], (string) $payload['case_action'])) {
                    throw new UserFacingError('This request no longer matches a valid case action, so it cannot be executed.');
                }
                $approvalFiles = $this->approvalFilesFromPayload($payload);
                unset($payload['_approval_files'], $payload['approval_execution'], $payload['review_remarks']);
                $this->post = array_merge($this->post, $payload);
                unset($this->post['_approval_files'], $this->post['approval_execution']);
                $action = $payload['case_action'];
                $approvalExecution = true;
                $remarks = trim($this->post['remarks'] ?? '');
            }
            $case = CaseRecord::findCase($complaintId);
            $caseLabel = $case['case_number'] ?? ('Case #' . $complaintId);
            $caseStatus = $case['status'] ?? '';
            $isClosed = in_array($caseStatus, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed', 'Escalated', 'Archived'], true);
            $headRoles = ['head-of-sdru', 'sdru-head'];
            if (in_array($this->roleKey(), $headRoles, true) && !$approvalExecution && $action !== 'approval_decision') {
                $headActionError = $this->headCaseActionError((string) $caseStatus, (string) $action);
                if ($headActionError !== null) throw new UserFacingError($headActionError);
            }

            if ($lockError = CaseRecord::reformationCompletedLockError((string) $caseStatus, (string) $action)) {
                session()->put('case_errors', [$lockError]);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            if ($approvalExecution) {
                $approvalAccessError = $this->approvalExecutionAccessError($approval, $case, $action);
                if ($approvalAccessError !== null) {
                    $reason = CaseApprovalWorkflow::staleReason($approval, $case, [
                        'access_error' => [CaseApprovalValidator::class, 'requesterError'],
                    ]);
                    if ($reason !== null) {
                        CaseApprovalWorkflow::supersede($approval, $reason, $case, $this->user);
                    }
                    session()->put('case_message', ($reason['message'] ?? $approvalAccessError) . ' No case action was executed.');
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
            }
            $caseActorAccountId = $approvalExecution
                ? (int) ($approval['requested_by_account_id'] ?? $actorAccountId)
                : $actorAccountId;

            $isViewOnlyStaff = in_array($this->roleKey(), ['sdr-staff', 'sdru-staff'], true);
            // Case outcome decisions (resolve/unresolve, escalate/withdraw) and archiving belong to the coordinator (with Head approval) and the Head.
            $staffAllowedActions = ['return', 'classify', 'case_update', 'identify_witness', 'create_respondent_account', 'link_respondent_account', 'resend_respondent_invite'];
            if ($action === 'identify_witness' && !in_array($this->roleKey(), RequireRole::GROUPS['intake-manage'], true)) {
                session()->put('case_errors', ['Only SDRU staff or the SDRU Head can record a witness\'s identity.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            if ($isViewOnlyStaff && !in_array($action, $staffAllowedActions, true)) {
                session()->put('case_errors', ['Your role cannot perform this case action.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            if ($isViewOnlyStaff && $action === 'classify') {
                if (!in_array($caseStatus, [CaseRecord::STATUS_VERIFIED, 'Under Investigation'], true)) {
                    session()->put('case_errors', ['SDRU Staff can update case classification only after verification and while the case is under investigation.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $classificationPending = (bool) array_filter(
                    CaseApproval::findPendingForCase($complaintId),
                    static fn (array $approval): bool => ($approval['action_type'] ?? '') === 'classify'
                );
                if ($classificationPending) {
                    session()->put('case_errors', ['A classification update is already waiting for SDRU Head approval.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
            }
            if ($isViewOnlyStaff && $action === 'case_update' && $caseStatus !== 'Under Investigation') {
                session()->put('case_errors', ['SDRU Staff can add case updates only while the case is Under Investigation.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            if ($isViewOnlyStaff && $action === 'return'
                && $caseStatus !== CaseRecord::STATUS_SUBMITTED) {
                session()->put('case_errors', ['SDRU Staff can return a complaint for revision only while it is pending verification.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            if ($this->roleKey() === 'coordinator'
                && (int) ($case['assigned_coordinator_account_id'] ?? 0) !== (int) $this->user['account_id']) {
                session()->put('case_errors', ['You can only manage cases assigned to you.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            if ($coordinatorTableAction) {
                $allowedTableActions = $this->coordinatorTableActionsForStatus($caseStatus);
                if (!in_array($action, $allowedTableActions, true)) {
                    throw new UserFacingError('This action is not available for the case in its current status.');
                }
                if (in_array($action, ['create_respondent_account', 'forward_to_respondents'], true)
                    && CaseRecord::investigationNotStarted($caseStatus)) {
                    throw new UserFacingError('Start the investigation before managing respondent access.');
                }
                if ($action === 'create_respondent_account') {
                    $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
                    if (!$respondent) {
                        throw new UserFacingError('Select a valid respondent on this case.');
                    }
                    if (!empty($respondent['linked_account_id']) && !empty($respondent['invitation_verified_at'])) {
                        throw new UserFacingError('This respondent already has a linked account.');
                    }
                    if (!empty($respondent['invitation_token'])
                        && !CaseRecord::invitationIsExpired($respondent['invited_at'] ?? '')) {
                        throw new UserFacingError('A valid invitation is already pending for this respondent.');
                    }
                }
            }

            $headRoles = ['head-of-sdru', 'sdru-head'];
            if (in_array($this->roleKey(), $headRoles, true) && !$approvalExecution) {
                $verificationActions = ['assign', 'return', 'reject', 'classify'];
                if ($caseStatus === CaseRecord::STATUS_SUBMITTED && !in_array($action, $verificationActions, true)) {
                    session()->put('case_errors', ['This complaint is awaiting SDRU Head verification. Only verification decisions are available.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (in_array($action, ['return', 'reject'], true) && $caseStatus !== CaseRecord::STATUS_SUBMITTED) {
                    session()->put('case_errors', ['Complaints can only be returned or rejected while pending verification.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if ($action === 'assign' && !in_array($caseStatus, [CaseRecord::STATUS_SUBMITTED, CaseRecord::STATUS_VERIFIED], true)) {
                    session()->put('case_errors', ['A discipline coordinator can only be assigned while a case is pending verification or verified.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
            }

            $respondentManagerRoles = ['coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
            $respondentInviteStaffRoles = ['sdr-staff', 'sdru-staff'];
            $respondentInvitationOnlyActions = ['create_respondent_account', 'link_respondent_account', 'resend_respondent_invite'];
            $respondentInvitationActions = ['create_respondent_account', 'link_respondent_account', 'resend_respondent_invite', 'toggle_respondent_account', 'forward_to_respondents', 'forward_case_to_respondent', 'confirm_forward_case_to_respondent', 'cancel_forward_case_to_respondent'];
            if (in_array($action, $respondentInvitationActions, true)
                && !in_array($this->roleKey(), $respondentManagerRoles, true)
                && !(in_array($this->roleKey(), $respondentInviteStaffRoles, true) && in_array($action, $respondentInvitationOnlyActions, true))
            ) {
                session()->put('case_errors', ['Only the assigned coordinator, assigned reformation coordinator, or SDRU head can manage respondents or forward case information to them.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            $reformationActions = ['reformation_start', 'reformation_activity', 'reformation_report_upload', 'reformation_report_submit', 'reformation_closure', 'reformation_completed',
                ReformationParticipant::REPORT_REVIEW_ACTION];
            if ($this->roleKey() === 'coordinator'
                && (in_array($action, $reformationActions, true) || in_array($action, ['assign', 'assign_reformation'], true))
            ) {
                session()->put('case_errors', ['Discipline coordinators cannot assign coordinators or manage the reformation process.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            if ($this->roleKey() === 'reformation-coordinator') {
                if (!in_array($action, $reformationActions, true)) {
                    session()->put('case_errors', ['Reformation coordinators can only manage the reformation process for their assigned cases.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                if ((int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) !== (int) $this->user['account_id']) {
                    session()->put('case_errors', ['You can only manage cases assigned to you for reformation.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
            }

            $pendingCaseApprovals = array_filter(
                CaseApproval::findPendingForCase($complaintId),
                static fn (array $approval): bool => empty($approval['participant_id']) && ($approval['action_type'] ?? '') !== 'classify'
            );
            $independentParticipantReport = $action === ReformationParticipant::REPORT_REVIEW_ACTION
                && !$approvalExecution;
            if ($pendingCaseApprovals && !$approvalExecution && !$independentParticipantReport) {
                session()->put('case_errors', ['Pending Head Approval — editing is temporarily disabled.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            // Reformation is completed only by the Head approving the forwarded report; there is no
            // separate closure/completion request. Older approvals of these types may still be executed.
            if (in_array($action, ['reformation_closure', 'reformation_completed'], true) && !$approvalExecution) {
                session()->put('case_errors', ['Forward the Reformation Report to the SDRU Head instead. The Head\'s approval completes the reformation.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            if ($caseStatus === 'Rejected' && $action !== 'archive') {
                session()->put('case_errors', ['This case has been rejected and can no longer be modified except for archiving.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            // A complaint is not shared with respondents (or moved further along) until the SDRU Head has
            // verified it and the assigned discipline coordinator has started the investigation.
            if (CaseRecord::investigationNotStarted($caseStatus)) {
                $verified = $caseStatus === CaseRecord::STATUS_VERIFIED;
                if (in_array($action, $respondentInvitationActions, true)
                    || in_array($action, $reformationActions, true)
                    || in_array($action, ['assign_reformation', 'request_counter_revision', 'proceed_counter_statement', 'forward_counter_statement'], true)) {
                    session()->put('case_errors', [$verified
                        ? 'The assigned discipline coordinator must start the investigation before the case can be forwarded or respondents managed.'
                        : 'This complaint is awaiting SDRU Head verification. Assign a discipline coordinator to verify it first.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if ($action === 'case_update' && $this->roleKey() === 'coordinator') {
                    session()->put('case_errors', ['Start the investigation before adding case updates.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
            }

            if (in_array($action, ['reject', 'return', 'assign', 'classify', 'escalate'], true) && $isClosed) {
                session()->put('case_errors', ['This case is already closed and can no longer be modified.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            if ($action === 'case_update' && in_array($caseStatus, ['Escalated', 'Archived'], true)) {
                session()->put('case_errors', ['This case is ' . strtolower($caseStatus) . ' and can no longer be updated.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            // Only the assigned reformation coordinator starts reformation (For Reformation -> Reformation in Progress).
            if ($action === 'reformation_start' && !($caseStatus === 'For Reformation' || ($caseStatus === 'Reformation in Progress' && empty($case['reformation_started_at'])))) {
                session()->put('case_errors', ['Reformation can only be started for a case formally assigned to reformation.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            if ($action === 'reformation_start' && ($this->roleKey() !== 'reformation-coordinator'
                    || (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) !== (int) ($this->user['account_id'] ?? 0))) {
                session()->put('case_errors', ['Only the assigned reformation coordinator can start reformation.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            if ($action === 'reformation_activity' && $caseStatus !== 'Reformation in Progress') {
                session()->put('case_errors', ['Reformation progress can only be added while the case is resolved or in progress.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            if (in_array($action, ['reformation_activity', 'reformation_report_upload', 'reformation_report_submit', 'reformation_closure', 'reformation_completed', ReformationParticipant::REPORT_REVIEW_ACTION], true)
                && empty($case['reformation_started_at'])) {
                session()->put('case_errors', ['Start reformation before recording activities or preparing the final report.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            if (in_array($action, ['reformation_activity', 'reformation_report_upload'], true)) {
                $reportReviewState = CaseApproval::findLatestForCaseAction($complaintId, 'reformation_report_submit');
                $closureReviewState = CaseApproval::findLatestForCaseAction($complaintId, 'reformation_closure');
                $reportLocked = in_array(($reportReviewState['status'] ?? ''), ['Pending', 'Approved'], true)
                    && ($closureReviewState['status'] ?? '') !== 'Rejected';
                if ($reportLocked) {
                    session()->put('case_errors', ['Reformation activities and reports are locked while the submitted report or closure request is under review.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
            }
            if ($action === 'reformation_report_upload' && !in_array($caseStatus, ['Resolved', 'For Reformation', 'Reformation in Progress'], true)) {
                session()->put('case_errors', ['A reformation report can only be uploaded while the case is resolved or in progress.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            if ($action === 'classify') {
                $classificationError = $this->classificationValidationError();
                if ($classificationError !== null) {
                    session()->put('case_errors', [$classificationError]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
            }

            if ($action === ReformationParticipant::REPORT_REVIEW_ACTION && !$approvalExecution) {
                // Two or more participants: the coordinator forwards ONE participant's final report. Other
                // participants' progress does not block it; a pending request for the same participant does.
                if ($this->roleKey() !== 'reformation-coordinator') {
                    session()->put('case_errors', ['Only the assigned reformation coordinator can forward a participant\'s final report.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if ($forwardError = CaseApprovalValidator::requestError($action, $case, $this->post, $complaintId)) {
                    session()->put('case_errors', [$forwardError]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $participantId = (int) $this->post['participant_id'];
                if ((ReformationParticipant::reviewStates((int) $complaintId)[$participantId]['state'] ?? '') === 'Awaiting Approval') {
                    session()->put('case_errors', ['This participant\'s final report is already waiting for the SDRU Head\'s review.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $participantRow = DB::table('reformation_participants')->where('participant_id', $participantId)->first();
                $who = $participantRow->full_name . ' (' . $participantRow->participant_role . ')';
                $reportIds = DB::table('reformation_reports')->where('complaint_id', $complaintId)->where('participant_id', $participantId)
                    ->orderBy('report_id')->pluck('report_id')->map(fn ($id) => (int) $id)->all();
                $remarksForHead = trim((string) ($this->post['remarks'] ?? ''));
                $approval = CaseApproval::createForCase($complaintId, $actorAccountId, $action,
                    'Review Reformation Report: ' . $participantRow->full_name . ' (' . ucfirst((string) $participantRow->participant_role) . ')',
                    ['case_action' => $action, 'participant_id' => $participantId, 'report_ids' => $reportIds, 'remarks' => $remarksForHead], $participantId);
                CaseRecord::createHistory([
                    'complaint_id' => $complaintId, 'action' => 'Participant Reformation Report Forwarded',
                    'previous_status' => $caseStatus, 'new_status' => $caseStatus,
                    'remarks' => 'Final reformation report of ' . $who . ' forwarded to the SDRU Head.' . ($remarksForHead !== '' ? ' ' . $remarksForHead : ''),
                    'reformation_coordinator_account_id' => $actorAccountId, 'created_by_account_id' => $actorAccountId, 'created_at' => date('Y-m-d H:i:s'),
                ]);
                Notification::createForHeads('case_action_approval_needed', 'Case Action Approval Needed',
                    'The reformation coordinator forwarded the final reformation report of ' . $who . ' for case ' . $caseLabel . ' and is waiting for your review.',
                    'cases/show.php?id=' . $complaintId . '&approval_id=' . (int) ($approval['approval_id'] ?? 0));
                AuditLog::record($this->user, 'Reformation Report Submitted', 'Forwarded the final reformation report of ' . $who . ' on ' . $caseLabel . ' to the SDRU Head.');
                session()->put('case_message', 'Final report of ' . $who . ' forwarded to the SDRU Head. Other participants continue independently.');
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            // Classification proposals from SDRU staff and discipline coordinators
            // are reviewed by the Head before changing the case. The Head may
            // classify directly during the verification stage.
            $approvalRoles = ['coordinator', 'reformation-coordinator'];
            if ($action === 'classify') {
                $approvalRoles = array_merge($approvalRoles, ['sdr-staff', 'sdru-staff']);
            }
            $approvalActions = ['reject', 'assign', 'classify', 'escalate', 'withdraw_escalation', 'resolve', 'reopen', 'archive', 'unarchive', 'case_update', 'assign_reformation', 'reformation_report_submit'];
            $isRespondentDetailsUpdate = $action === 'case_update'
                && ($this->post['update_type'] ?? '') === 'additional_details';
            if (in_array($this->roleKey(), $approvalRoles, true)
                && in_array($action, $approvalActions, true)
                && !$isRespondentDetailsUpdate
                && !$approvalExecution
            ) {
                $approvalValidationError = $this->approvalRequestValidationError($action, $case, $complaintId);
                if ($approvalValidationError !== null) {
                    session()->put('case_errors', [$approvalValidationError]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                // Each case update is a distinct record for the Head to review;
                // other approval actions remain single-pending requests per case.
                $pendingApproval = $action === 'case_update'
                    ? null
                    : CaseApproval::findPendingForCaseAction($complaintId, $actorAccountId, $action);
                if ($action === 'classify') {
                    $pendingApproval = array_values(array_filter(
                        CaseApproval::findPendingForCase($complaintId),
                        static fn (array $approval): bool => ($approval['action_type'] ?? '') === 'classify'
                    ))[0] ?? null;
                }
                if ($pendingApproval) {
                    if ($action === 'classify') {
                        session()->put('case_errors', ['A case classification update is already waiting for the Head of SDRU’s approval.']);
                    } else {
                        session()->put('case_message', 'This action is already waiting for head approval.');
                    }
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                $payload = $this->post;
                unset($payload['csrf_token'], $payload['approval_id'], $payload['approval_execution'], $payload['_approval_files'],
                    $payload['_case_table_action'], $payload['_head_table_action']);
                try {
                    $stagedFiles = $this->stageApprovalFiles($action, (int) $complaintId);
                } catch (Throwable $exception) {
                    session()->put('case_errors', [$exception->getMessage()]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $payload['_approval_files'] = $stagedFiles;
                $approvalLabel = $action === 'case_update' && ($payload['update_type'] ?? '') === 'additional_details'
                    ? 'Update Respondent Details'
                    : ([
                        'reformation_report_submit' => 'Review Reformation Report',
                        'reformation_closure' => 'Approve Case Closure',
                    ][$action] ?? ucwords(str_replace('_', ' ', $action)));
                try {
                    $approval = CaseApproval::createForCase($complaintId, $actorAccountId, $action, $approvalLabel, $payload);
                } catch (Throwable $exception) {
                    FileUploadService::removeSavedFiles($stagedFiles);
                    session()->put('case_errors', [$exception->getMessage()]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                Notification::createForHeads(
                    'case_action_approval_needed',
                    'Case Action Approval Needed',
                    'A staff member submitted "' . ($approval['action_label'] ?? ucwords(str_replace('_', ' ', $action))) . '" for case ' . $caseLabel . ' and is waiting for your review.',
                    'cases/show.php?id=' . $complaintId . '&approval_id=' . (int) ($approval['approval_id'] ?? 0)
                );
                if ($this->roleKey() === 'coordinator' && $action === 'resolve') {
                    $recommendation = trim((string) ($payload['outcome'] ?? ''));
                    $remarksForHead = trim((string) ($payload['remarks'] ?? ''));
                    CaseRecord::createHistory([
                        'complaint_id' => (int) $complaintId,
                        'action' => 'Resolution Submitted for Head Approval',
                        'previous_status' => (string) $caseStatus,
                        'new_status' => (string) $caseStatus,
                        'remarks' => trim($recommendation . ($remarksForHead !== '' ? "\n\nRemarks: " . $remarksForHead : '')),
                        'assigned_coordinator_account_id' => (int) $actorAccountId,
                        'created_by_account_id' => (int) $actorAccountId,
                        'created_at' => now()->format('Y-m-d H:i:s'),
                    ]);
                    AuditLog::record($this->user, 'Resolution Submitted', 'Submitted a resolution recommendation for ' . $caseLabel . ' to the SDRU Head.');
                }
                if ($this->roleKey() === 'coordinator' && $action === 'case_update') {
                    CaseRecord::createHistory([
                        'complaint_id' => (int) $complaintId,
                        'action' => 'Investigation Update Submitted for Head Approval',
                        'previous_status' => (string) $caseStatus,
                        'new_status' => (string) $caseStatus,
                        'remarks' => trim((string) ($payload['details'] ?? '')),
                        'assigned_coordinator_account_id' => (int) $actorAccountId,
                        'created_by_account_id' => (int) $actorAccountId,
                        'created_at' => now()->format('Y-m-d H:i:s'),
                    ]);
                    AuditLog::record($this->user, 'Investigation Update Submitted', 'Submitted an investigation update for ' . $caseLabel . ' to the SDRU Head.');
                }
                $forwardedReport = $action === 'reformation_report_submit' && $caseStatus === 'Reformation in Progress'
                    && CaseRecord::setReformationReviewStatus($complaintId, $caseStatus, CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL,
                        'Reformation Report Submitted', trim((string) ($payload['remarks'] ?? '')) ?: null, $actorAccountId);
                if ($forwardedReport) {
                    AuditLog::record($this->user, 'Reformation Report Submitted', 'Forwarded the Reformation Report to the SDRU Head for ' . $caseLabel . '. Status: ' . CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL . '.');
                    session()->put('case_message', 'Reformation Report forwarded to the SDRU Head. The case is now ' . CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL . '.');
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (in_array($action, ['reformation_report_submit', 'reformation_closure'], true)) {
                    $historyAction = $action === 'reformation_report_submit' ? 'Reformation Report Submitted' : 'Reformation Closure Requested';
                    CaseRecord::createHistory([
                        'complaint_id' => $complaintId,
                        'action' => $historyAction,
                        'previous_status' => $caseStatus,
                        'new_status' => $caseStatus,
                        'remarks' => trim((string) ($payload['remarks'] ?? '')) ?: null,
                        'reformation_coordinator_account_id' => $actorAccountId,
                        'created_by_account_id' => $actorAccountId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    AuditLog::record($this->user, $historyAction, $historyAction . ' for ' . $caseLabel . '.');
                }
                session()->put('case_message', $action === 'classify'
                    ? 'Case classification updated successfully! The changes are now awaiting approval from the Head of SDRU.'
                    : 'Action submitted for head approval. The case was not changed.');
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            if ($action === 'case_update' && ($this->post['update_type'] ?? '') === 'additional_details') {
                $respondentId = (int) ($this->post['respondent_id'] ?? 0);
                $existingRespondents = CaseRecord::getRespondents($complaintId);
                if ($respondentId <= 0 && !empty($this->post['respondent_name'])) {
                    $matchingRespondents = array_values(array_filter(
                        $existingRespondents,
                        fn($respondent) => strcasecmp(trim((string) $respondent['full_name']), trim((string) $this->post['respondent_name'])) === 0
                    ));
                    if (count($matchingRespondents) === 1) {
                        $respondentId = (int) $matchingRespondents[0]['respondent_id'];
                    }
                }
                if ($respondentId <= 0 && count($existingRespondents) === 1) {
                    $respondentId = (int) $existingRespondents[0]['respondent_id'];
                }
                $existing = null;
                foreach ($existingRespondents as $respondent) {
                    if ((int) $respondent['respondent_id'] === $respondentId) {
                        $existing = $respondent;
                        break;
                    }
                }
                $respondentType = trim((string) ($this->post['respondent_type'] ?? ''));
                $respondentName = trim((string) ($this->post['respondent_name'] ?? ''));
                $respondentContact = PhoneNumber::normalize($this->post['respondent_contact'] ?? '');
                if ($respondentContact === null) {
                    session()->put('case_errors', [PhoneNumber::ERROR_MESSAGE]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $this->post['respondent_contact'] = $respondentContact;
                $respondentEmployeeNumber = trim((string) ($this->post['respondent_employee_no'] ?? ''));
                if ($respondentEmployeeNumber !== ''
                    && !\App\Helpers\EmployeeNumber::isAcceptable($respondentEmployeeNumber, $existing['employee_no'] ?? null)) {
                    session()->put('case_errors', ['Respondent employee number: ' . \App\Helpers\EmployeeNumber::ERROR_MESSAGE]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $respondentStudentNumber = trim((string) ($this->post['respondent_student_no'] ?? ''));
                if ($respondentStudentNumber !== ''
                    && !\App\Helpers\StudentNumber::isAcceptable($respondentStudentNumber, $existing['student_no'] ?? null)) {
                    session()->put('case_errors', ['Respondent student number: ' . \App\Helpers\StudentNumber::ERROR_MESSAGE]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (isset($this->post['respondent_name'])) {
                    $this->post['respondent_name'] = PersonName::normalize($this->post['respondent_name']);
                    $respondentName = $this->post['respondent_name'];
                }
                if (!$existing && empty($existingRespondents)) {
                    if ($respondentType === '' || $respondentName === '') {
                        session()->put('case_errors', ['Respondent type and full name are required to add the first respondent.']);
                        $this->redirectTo($this->caseRedirect($complaintId));
                    }
                } elseif (!$existing) {
                    session()->put('case_errors', ['Please select a valid respondent.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                $fieldMap = [
                    'respondent_type' => 'respondent_type', 'respondent_name' => 'full_name',
                    'respondent_gender' => 'gender', 'respondent_age' => 'age',
                    'respondent_student_no' => 'student_no', 'respondent_employee_no' => 'employee_no',
                    'respondent_college' => 'college', 'respondent_department' => 'office_department',
                    'respondent_course_year' => 'course_year', 'respondent_position' => 'position',
                    'respondent_affiliation' => 'affiliation', 'respondent_contact' => 'contact_info',
                    'respondent_email' => 'email', 'respondent_address' => 'address',
                    'respondent_details' => 'details', 'respondent_type_other' => 'respondent_type_other',
                ];
                // "Specify Respondent Type" is required for Other (an unchanged historical record may keep it blank).
                $effectiveType = trim((string) ($this->post['respondent_type'] ?? '')) ?: (string) ($existing['respondent_type'] ?? '');
                $typeOtherError = OtherOption::error($effectiveType, $this->post['respondent_type_other'] ?? '', 'Respondent Type',
                    $existing ? [$existing['respondent_type'] ?? '', $existing['respondent_type_other'] ?? ''] : null);
                if ($typeOtherError) {
                    session()->put('case_errors', [$typeOtherError]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $this->post['respondent_type_other'] = (string) OtherOption::specified($effectiveType, $this->post['respondent_type_other'] ?? '');
                $course = trim((string) ($this->post['respondent_course'] ?? ''));
                $section = Courses::normalizeSection($this->post['respondent_section'] ?? '');
                if ($section !== '' && !Courses::isValidSection($section)) {
                    session()->put('case_errors', ['Respondent Year & Section: ' . Courses::SECTION_ERROR]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (!Sex::isAcceptable($this->post['respondent_gender'] ?? '')) {
                    session()->put('case_errors', ['Please select Male or Female as the respondent\'s sex.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if ($course !== '' || $section !== '') {
                    $this->post['respondent_course_year'] = trim($course . ' | ' . $section, ' |');
                }
                $changes = [];
                $changedLabels = [];
                foreach ($fieldMap as $input => $column) {
                    $value = trim((string) ($this->post[$input] ?? ''));
                    if ($value !== '' && (string) ($existing[$column] ?? '') !== $value) {
                        $changes[$column] = $value;
                        $changedLabels[] = ucwords(str_replace('_', ' ', $column));
                    }
                }
                // Moving away from "Other" clears the old specification.
                if (!OtherOption::isOther($effectiveType) && trim((string) ($existing['respondent_type_other'] ?? '')) !== '') {
                    $changes['respondent_type_other'] = '';
                }
                if (empty($changes)) {
                    session()->put('case_errors', ['Please provide at least one new respondent detail.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (!$existing) {
                    $newRespondent = [
                        'respondent_type' => $respondentType,
                        'respondent_type_other' => $this->post['respondent_type_other'] ?: null,
                        'full_name' => $respondentName,
                        'gender' => trim((string) ($this->post['respondent_gender'] ?? '')),
                        'age' => trim((string) ($this->post['respondent_age'] ?? '')),
                        'student_no' => trim((string) ($this->post['respondent_student_no'] ?? '')),
                        'employee_no' => trim((string) ($this->post['respondent_employee_no'] ?? '')),
                        'college' => trim((string) ($this->post['respondent_college'] ?? '')),
                        'office_department' => trim((string) ($this->post['respondent_department'] ?? '')),
                        'course_year' => trim((string) ($this->post['respondent_course_year'] ?? '')),
                        'position' => trim((string) ($this->post['respondent_position'] ?? '')),
                        'affiliation' => trim((string) ($this->post['respondent_affiliation'] ?? '')),
                        'contact_info' => trim((string) ($this->post['respondent_contact'] ?? '')),
                        'email' => trim((string) ($this->post['respondent_email'] ?? '')),
                        'address' => trim((string) ($this->post['respondent_address'] ?? '')),
                        'details' => trim((string) ($this->post['respondent_details'] ?? '')),
                    ];
                    $respondentId = CaseRecord::createRespondent($complaintId, $newRespondent);
                } else {
                    CaseRecord::updateRespondent($respondentId, $complaintId, $changes, $caseActorAccountId);
                    if (($existing['identity_status'] ?? 'known') === 'unknown' && !empty($changes['full_name'])) {
                        $changedLabels[] = 'Identity (previously unidentified)';
                    }
                }
                $this->post['details'] = 'Added the following respondent details: ' . implode(', ', $changedLabels) . '.';
            }

            $handler = is_string($action) ? (self::CASE_ACTION_HANDLERS[$action] ?? null) : null;
            if ($handler !== null) {
                $this->{$handler}(new CaseActionContext(
                    complaintId: $complaintId, action: $action, remarks: $remarks,
                    case: $case, caseLabel: $caseLabel, caseStatus: $caseStatus,
                    actorAccountId: $actorAccountId, caseActorAccountId: $caseActorAccountId,
                    approvalExecution: $approvalExecution, approvalFiles: $approvalFiles,
                ));
            } else {
                session()->put('case_errors', ['Invalid case action.']);
            }
            if ($approvalExecution) {
                $approved = CaseApproval::findForCase($approvalId, $complaintId);
                if ($approved) {
                    try {
                        Notification::createForUser(
                            (int) $approved['requested_by_account_id'],
                            'case_action_approved',
                            'Case Action Approved',
                            'Your requested action "' . $approved['action_label'] . '" for case ' . $approved['case_number'] . ' was approved and executed.',
                            'cases/show.php?id=' . $complaintId
                        );
                    } catch (Throwable $notificationException) {
                        Log::error('SICMS approval notification failed for approval #' . $approvalId . ': ' . $notificationException->getMessage());
                    }
                }
                if (!CaseApproval::decide($approvalId, $actorAccountId, 'Approved', $reviewRemarks)) {
                    throw new UserFacingError($this->alreadyDecidedMessage($approved ?? $approval));
                }
                session()->put('case_message', 'Approved action executed successfully.');
            }
        } catch (HttpResponseException $earlyExit) {
            // redirectTo()/jsonExit() stand in for legacy header()+exit and must not be treated as failures.
            if ($tableAction) {
                $response = $earlyExit->getResponse();
                if ($response->isRedirection()) {
                    $errors = array_values(array_filter((array) session('case_errors', []), 'is_string'));
                    if ($errors) {
                        session()->forget('case_errors');
                        $this->caseTableActionResponse((int) $complaintId, $errors[0], false, 422);
                    }
                    $this->caseTableActionResponse((int) $complaintId, (string) session('case_message', 'Case action completed.'));
                }
                if ($response instanceof JsonResponse) {
                    $payload = $response->getData(true);
                    if (!empty($payload['success'])) {
                        $this->caseTableActionResponse((int) $complaintId, (string) ($payload['message'] ?? 'Case action completed.'));
                    }
                    $messages = $payload['errors'] ?? [$payload['message'] ?? 'The case action could not be completed.'];
                    $this->caseTableActionResponse((int) $complaintId, (string) reset($messages), false, $response->getStatusCode() >= 400 ? $response->getStatusCode() : 422);
                }
            }
            throw $earlyExit;
        } catch (UserFacingError $userFacing) {
            Log::error('SICMS case action "' . $action . '" rejected for complaint #' . (int) $complaintId . ': ' . $userFacing->getMessage());
            if ($approvalExecution) {
                $failed = CaseApproval::findForCase($approvalId, $complaintId);
                if ($failed) {
                    $failedCase = CaseRecord::findCase($complaintId);
                    CaseApprovalWorkflow::supersedeByMessage(
                        $failed,
                        $userFacing->getMessage(),
                        is_array($failedCase) ? $failedCase : [],
                        $this->user
                    );
                }
            }
            session()->put('case_errors', [$userFacing->getMessage()]);
            $tableActionError = $userFacing->getMessage();
        } catch (Throwable $exception) {
            Log::error('SICMS case action "' . $action . '" failed for complaint #' . (int) $complaintId . ': ' . $exception->getMessage());
            if ($approvalExecution) {
                $failed = CaseApproval::findForCase($approvalId, $complaintId);
                $failedCase = CaseRecord::findCase($complaintId);
                if ($failed && ($failed['status'] ?? '') === CaseApproval::STATUS_PENDING) {
                    CaseApprovalWorkflow::supersede(
                        $failed,
                        [
                            'code' => 'execution_failed',
                            'detail' => 'The approved action could not be completed automatically'
                                . ($reviewRemarks !== '' ? ' (head remarks: ' . $reviewRemarks . ')' : '')
                                . '. The coordinator must submit a new request if the action is still needed.',
                            'message' => CaseApprovalWorkflow::message(
                                'execution_failed',
                                'The approved action could not be completed automatically'
                                    . ($reviewRemarks !== '' ? ' (head remarks: ' . $reviewRemarks . ')' : '')
                                    . '. The coordinator must submit a new request if the action is still needed.'
                            ),
                        ],
                        is_array($failedCase) ? $failedCase : [],
                        $this->user
                    );
                }
            }
            session()->put('case_errors', ['Unable to complete this case action. No approval was granted; please submit a new request if the issue remains.']);
            $tableActionError = 'Unable to complete this case action. Please try again.';
        }

        if ($tableAction) {
            if ($tableActionError !== null) {
                $this->caseTableActionResponse((int) $complaintId, $tableActionError, false, 422);
            }
            $this->caseTableActionResponse((int) $complaintId, (string) session('case_message', 'Case action completed.'));
        }
        $this->redirectTo($this->caseRedirect($complaintId));
    }

    /** The SDRU Head approves one participant's final reformation report (completing the reformation once every participant is approved). */
    private function approveParticipantReformationReport($complaintId, $reviewRemarks, $actorAccountId, $approvalId, $approval): never
    {
        // One participant's final report: approve that participant only. The case is completed (and the
        // archive countdown starts) only once every participant's report is approved.
        // requireActionableApproval() has just re-run the forwarding checks for this participant.
        $participantId = (int) ($approval['participant_id'] ?? 0);
        $participantRow = DB::table('reformation_participants')->where('participant_id', $participantId)->where('complaint_id', $complaintId)->first();
        if (!$participantRow) throw new UserFacingError('The participant of this report is no longer part of the case.');
        $who = $participantRow->full_name . ' (' . $participantRow->participant_role . ')';
        $caseCompleted = DB::transaction(function () use ($approvalId, $actorAccountId, $reviewRemarks, $complaintId, $who) {
            if (!CaseApproval::decide($approvalId, $actorAccountId, 'Approved', $reviewRemarks)) {
                throw new UserFacingError('This report submission was already reviewed.');
            }
            CaseRecord::createHistory([
                'complaint_id' => $complaintId, 'action' => 'Participant Reformation Report Approved',
                'previous_status' => 'Reformation in Progress', 'new_status' => 'Reformation in Progress',
                'remarks' => 'Final reformation report of ' . $who . ' approved by the SDRU Head.' . ($reviewRemarks !== '' ? ' Remarks: ' . $reviewRemarks : ''),
                'created_by_account_id' => $actorAccountId, 'created_at' => now()->format('Y-m-d H:i:s'),
            ]);
            if (!ReformationParticipant::allReportsApproved((int) $complaintId)) return false;
            if (!CaseRecord::markReformationCompleted($complaintId, $actorAccountId,
                    'The final reformation reports of every participant were approved by the SDRU Head.')) {
                throw new UserFacingError('The reformation could not be marked as completed.');
            }
            return true;
        });
        Notification::createForUser(
            (int) $approval['requested_by_account_id'],
            'reformation_report_approved',
            'Reformation Report Approved',
            'The SDRU Head approved the final reformation report for case ' . $approval['case_number'] . '.'
                . ($caseCompleted ? ' Every participant is now approved; the reformation is completed.' : ''),
            'cases/show.php?id=' . $complaintId
        );
        AuditLog::record($this->user, 'Reformation Report Approved', 'Approved the final reformation report for ' . $approval['case_number'] . '.'
            . ($caseCompleted ? ' All participants approved; reformation completed.' : ''));
        session()->put('case_message', $caseCompleted
            ? 'Report approved. Every participant is now approved, so the case is Reformation Completed.'
            : 'Report approved. The case stays Reformation in Progress until every participant\'s report is approved.');
        $this->redirectTo($this->caseRedirect($complaintId));
    }

    /** The SDRU Head approves a forwarded Reformation Report, which completes the reformation. */
    private function approveReformationReport($complaintId, $reviewRemarks, $actorAccountId, $approvalId, $approval): never
    {
        // Approving the forwarded report completes the reformation (no separate closure request).
        // requireActionableApproval() has just re-run the submit checks, incl. every participant Completed.
        DB::transaction(function () use ($approvalId, $actorAccountId, $reviewRemarks, $complaintId) {
            if (!CaseApproval::decide($approvalId, $actorAccountId, 'Approved', $reviewRemarks)) {
                throw new UserFacingError('This report submission was already reviewed.');
            }
            // Safeguard (also for a legacy case-level review on a multi-participant case): the case is
            // completed only when every assigned participant has completed; otherwise nothing changes
            // and the request stays pending.
            if ($incomplete = ReformationParticipant::incompleteError((int) $complaintId)) {
                throw new UserFacingError($incomplete . ' The report review stays pending.');
            }
            if (!CaseRecord::markReformationCompleted($complaintId, $actorAccountId,
                    'Reformation Report approved by the SDRU Head.' . ($reviewRemarks !== '' ? ' Remarks: ' . $reviewRemarks : ''))) {
                throw new UserFacingError('The reformation could not be marked as completed.');
            }
        });
        Notification::createForUser(
            (int) $approval['requested_by_account_id'],
            'reformation_report_approved',
            'Reformation Report Approved',
            'The SDRU Head approved the Reformation Report for case ' . $approval['case_number'] . '. The reformation is now completed.',
            'cases/show.php?id=' . $complaintId
        );
        AuditLog::record($this->user, 'Reformation Report Approved', 'Approved the Reformation Report and completed the reformation for ' . $approval['case_number'] . '.');
        session()->put('case_message', 'Reformation Report approved. The case is now Reformation Completed.');
        $this->redirectTo($this->caseRedirect($complaintId));
    }

    /** The SDRU Head approves a coordinator's hearing request (schedule, update, or cancel/complete) and it is carried out. */
    private function executeApprovedHearingAction($complaintId, $reviewRemarks, $actorAccountId, $approvalId, $approval, $payload): never
    {
        $hearingId = (int) ($payload['hearing_id'] ?? 0);
        if ($approval['action_type'] === 'hearing_schedule') {
            $timestamp = strtotime(trim((string) ($payload['hearing_datetime'] ?? '')));
            if ($timestamp === false) throw new UserFacingError('The approved hearing date is invalid.');
            $now = date('Y-m-d H:i:s');
            $scheduled = Hearing::schedule([
                'complaint_id' => $complaintId,
                'scheduled_by_account_id' => (int) $approval['requested_by_account_id'],
                'hearing_datetime' => date('Y-m-d H:i:s', $timestamp),
                'venue' => trim($payload['venue'] ?? ''),
                'google_meet_link' => trim($payload['google_meet_link'] ?? ''),
                'remarks' => trim($payload['remarks'] ?? ''),
                'status' => 'Scheduled',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            if (!$scheduled) throw new UserFacingError('The approved hearing could not be scheduled.');
        } elseif ($approval['action_type'] === 'hearing_update') {
            $hearing = $hearingId > 0 ? Hearing::findHearing($hearingId) : null;
            $timestamp = strtotime(trim((string) ($payload['hearing_datetime'] ?? '')));
            if (!$hearing || (int) $hearing['complaint_id'] !== (int) $complaintId) {
                throw new UserFacingError('The hearing action is no longer valid for this case.');
            }
            if ($timestamp === false) throw new UserFacingError('The approved hearing date is invalid.');
            $updated = Hearing::updateHearing($hearingId, [
                'hearing_datetime' => date('Y-m-d H:i:s', $timestamp),
                'venue' => trim($payload['venue'] ?? ''),
                'google_meet_link' => trim($payload['google_meet_link'] ?? ''),
                'remarks' => trim($payload['remarks'] ?? ''),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            if (!$updated) throw new UserFacingError('The approved hearing could not be updated.');
        } elseif ($approval['action_type'] === 'hearing_cancel') {
            $hearing = $hearingId > 0 ? Hearing::findHearing($hearingId) : null;
            if (!$hearing || (int) $hearing['complaint_id'] !== (int) $complaintId) {
                throw new UserFacingError('The hearing action is no longer valid for this case.');
            }
            if (!Hearing::updateStatus($hearingId, ($payload['hearing_action'] ?? '') === 'cancel' ? 'Cancelled' : 'Completed')) {
                throw new UserFacingError('The approved hearing status could not be saved.');
            }
        } else {
            throw new UserFacingError('The approved hearing action is invalid.');
        }
        try {
            Notification::createForUser(
                (int) $approval['requested_by_account_id'],
                'case_action_approved',
                'Case Action Approved',
                'Your requested action "' . $approval['action_label'] . '" for case ' . $approval['case_number'] . ' was approved and executed.',
                'cases/show.php?id=' . $complaintId
            );
            AuditLog::record($this->user, 'Case Activity Approval', 'Approved and executed ' . $approval['action_label'] . ' for ' . ($approval['case_number'] ?? ('case #' . $complaintId)) . '.');
        } catch (Throwable $notificationException) {
            Log::error('SICMS approval notification failed for approval #' . $approvalId . ': ' . $notificationException->getMessage());
        }
        if (!CaseApproval::decide($approvalId, $actorAccountId, 'Approved', $reviewRemarks)) {
            throw new UserFacingError('This approval request was already reviewed.');
        }
        session()->put('case_message', 'Approved hearing action executed successfully.');
        $this->redirectTo($this->caseRedirect($complaintId));
    }

    private function counterStatementDecision($complaintId, $caseLabel, $actorAccountId, $decision) {
        if (!in_array($this->roleKey(), ['coordinator', 'head-of-sdru', 'sdru-head'], true)) {
            session()->put('case_errors', ['Only the assigned coordinator (or the SDRU head) can take this action.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $counterStatementId = (int) ($this->post['counter_statement_id'] ?? 0);
        if ($counterStatementId <= 0) {
            session()->put('case_errors', ['Please select a counter-statement.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $statement = CounterStatement::findRow($counterStatementId);
        if (!$statement || (int) $statement['complaint_id'] !== (int) $complaintId || $statement['status'] !== 'Submitted') {
            session()->put('case_errors', ['Only a submitted counter-statement on this case can be reviewed.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if (!empty($statement['coordinator_action'])) {
            $alreadyForwarded = $statement['coordinator_action'] === 'forwarded_to_complainant';
            if ($decision === 'proceed_to_investigation' && $alreadyForwarded
                && !empty($statement['complaint_response_submitted_at'])) {
                // allowed: advancing a statement that was forwarded and answered
            } elseif ($decision === 'proceed_to_investigation' && $alreadyForwarded) {
                session()->put('case_errors', ['This counter-statement was forwarded for the complainant response. Wait for the response before proceeding to investigation.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            } else {
                session()->put('case_errors', ['This counter-statement has already been reviewed by the coordinator.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
        }

        if (!CounterStatement::markCoordinatorAction($counterStatementId, $decision, $actorAccountId)) {
            session()->put('case_errors', ['This counter-statement has already been reviewed by the coordinator.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $respondentName = trim((string) ($statement['respondent_full_name'] ?? ''));
        if ($respondentName === '') {
            $respondentName = 'respondent #' . (int) $statement['respondent_id'];
        }

        if ($decision === 'proceed_to_investigation') {
            CaseRecord::recordCaseActivity(
                $complaintId,
                'Case Proceeded to Investigation',
                'Proceeded to investigation after reviewing the counter-statement of ' . $respondentName . ' on ' . $caseLabel . '.',
                $actorAccountId
            );
            AuditLog::record($this->user, 'Case Proceeded to Investigation', 'Proceeded to investigation after reviewing the counter-statement of ' . $respondentName . ' on ' . $caseLabel . '.');
            session()->put('case_message', 'Counter-statement reviewed. The case will continue through the investigation workflow.');
            return;
        }

        CaseRecord::recordCaseActivity(
            $complaintId,
            'Counter-Statement Forwarded to Complainant',
            'Forwarded the counter-statement of ' . $respondentName . ' to the complainant for response on ' . $caseLabel . '.',
            $actorAccountId
        );
        AuditLog::record($this->user, 'Counter-Statement Forwarded to Complainant', 'Forwarded the counter-statement of ' . $respondentName . ' to the complainant for response on ' . $caseLabel . '.');
        // Legacy only logged this, so the complainant was never told a statement awaited their response.
        $case = CaseRecord::findCase($complaintId);
        if ((int) ($case['submitted_by_account_id'] ?? 0) > 0) {
            Notification::createForUser(
                (int) $case['submitted_by_account_id'],
                'counter_statement_forwarded',
                'Counter-Statement Available',
                'A counter-statement for case ' . $caseLabel . ' was forwarded to you. Please review it and submit your response.',
                CaseRecord::caseDetailLink($complaintId)
            );
        }
        session()->put('case_message', 'Counter-statement forwarded to the complainant. The complainant may now review it and submit a response.');
    }

    private function isStaffRole($roleKey) {
        foreach ($this->staffRoles as $role) {
            if ($roleKey === strtolower(str_replace(['_', ' '], '-', $role))) {
                return true;
            }
        }

        return false;
    }

    private function roleKey() {
        return strtolower(str_replace(['_', ' '], '-', $this->user['role'] ?? ''));
    }

    private function filters(array $input) {
        $dateFrom = substr(trim((string) ($input['date_from'] ?? '')), 0, 10);
        $dateTo = substr(trim((string) ($input['date_to'] ?? '')), 0, 10);

        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            session()->put('case_filter_error', 'The start date must be on or before the end date.');
        }

        $requestedStatuses = $input['statuses'] ?? ($input['status'] ?? []);
        if (!is_array($requestedStatuses)) {
            $requestedStatuses = [$requestedStatuses];
        }
        $allowedStatuses = $this->activeStatuses();
        $statuses = array_values(array_unique(array_filter(array_map(
            static fn ($status) => substr(trim((string) $status), 0, 50),
            $requestedStatuses
        ), static fn ($status) => in_array($status, $allowedStatuses, true))));

        return [
            'search' => substr(trim((string) ($input['search'] ?? '')), 0, 255),
            'status' => count($statuses) === 1 ? $statuses[0] : '',
            'statuses' => $statuses,
            'classification' => substr(trim((string) ($input['classification'] ?? '')), 0, 100),
            'case_source' => substr(trim((string) ($input['case_source'] ?? '')), 0, 50),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'month' => ($month = (int) ($input['month'] ?? 0)) >= 1 && $month <= 12 ? $month : '',
            'year' => ($year = (int) ($input['year'] ?? 0)) >= 2000 && $year <= 2100 ? $year : '',
            'coordinator' => (int) ($input['coordinator'] ?? 0),
            'assigned_coordinator_account_id' => (int) ($input['coordinator'] ?? 0),
        ];
    }

    private function archivedFilters(array $input) {
        $dateFrom = substr(trim((string) ($input['date_from'] ?? '')), 0, 10);
        $dateTo = substr(trim((string) ($input['date_to'] ?? '')), 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) || !checkdate((int) substr($dateFrom, 5, 2), (int) substr($dateFrom, 8, 2), (int) substr($dateFrom, 0, 4))) {
            $dateFrom = '';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) || !checkdate((int) substr($dateTo, 5, 2), (int) substr($dateTo, 8, 2), (int) substr($dateTo, 0, 4))) {
            $dateTo = '';
        }
        $perPage = (int) ($input['per_page'] ?? 25);

        $filters = [
            'case_number' => substr(trim((string) ($input['case_number'] ?? '')), 0, 100),
            'search' => substr(trim((string) ($input['search'] ?? '')), 0, 255),
            'classification' => substr(trim((string) ($input['classification'] ?? '')), 0, 100),
            'case_source' => substr(trim((string) ($input['case_source'] ?? '')), 0, 50),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'sort' => in_array($input['sort'] ?? '', ['archive_date', 'case_number', 'classification'], true) ? $input['sort'] : 'archive_date',
            'direction' => ($input['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc',
            'per_page' => in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 25,
        ];
        if ($this->roleKey() === 'coordinator') {
            $filters['assigned_coordinator_account_id'] = (int) ($this->user['account_id'] ?? 0);
        } elseif ($this->roleKey() === 'reformation-coordinator') {
            $filters['assigned_reformation_coordinator_account_id'] = (int) ($this->user['account_id'] ?? 0);
        }
        return $filters;
    }

    private function canAccessCaseRecord(array $case) {
        if (($case['case_source'] ?? '') === LegacyCase::SOURCE_LEGACY) {
            return LegacyCase::canAccessCase($this->user, $case);
        }
        if ($this->roleKey() === 'coordinator') {
            return (int) ($case['assigned_coordinator_account_id'] ?? 0) === (int) ($this->user['account_id'] ?? 0);
        }
        if ($this->roleKey() === 'reformation-coordinator') {
            return (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) === (int) ($this->user['account_id'] ?? 0);
        }
        return true;
    }

private function respondentRowForAction($complaintId, $respondentId) {
        if ($respondentId <= 0) return null;
        foreach (CaseRecord::respondentsWithAccounts($complaintId) as $row) {
            if ((int) $row['respondent_id'] === $respondentId) {
                return $row;
            }
        }
        return null;
    }

    /* Only Student accounts may verify respondent invitations. */
    private function isRespondentAccountRole($role): bool {
        return in_array(Security::normalizeRole($role), CaseRecord::RESPONDENT_ACCOUNT_ROLES, true);
    }

    private function sendRespondentInvitation(int $complaintId, array $respondent, string $email, string $caseLabel, bool $isResend): void
    {
        $email = strtolower(trim($email));
        $recordedEmail = strtolower(trim((string) ($respondent['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $email !== $recordedEmail) {
            session()->put('case_errors', ['A valid respondent email address is required before sending the invitation.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        if (!empty($respondent['invitation_verified_at']) || !empty($respondent['linked_account_id'])) {
            session()->put('case_errors', ['This respondent has already verified their invitation.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }
        if (!$isResend && !empty($respondent['invitation_token'])
            && !CaseRecord::invitationIsExpired($respondent['invited_at'] ?? '')) {
            session()->put('case_errors', ['A valid invitation is already pending for this respondent. Use Resend Invitation if a replacement link is needed.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $token = bin2hex(random_bytes(32));
        if (!CaseRecord::storeRespondentInvitation($complaintId, (int) $respondent['respondent_id'], $token)) {
            session()->put('case_errors', ['The respondent invitation could not be prepared. Check the email address and try again.']);
            $this->redirectTo($this->caseRedirect($complaintId));
        }

        $activationUrl = $this->siteUrl('web/views/auth/activate.php?token=' . $token);
        $sent = Mailer::send($email, 'DARIS Case Invitation', Mailer::invitationEmailBody(
            (string) ($respondent['full_name'] ?? 'Student'), $activationUrl, $caseLabel, $isResend
        ));
        $case = CaseRecord::findCase($complaintId);
        CaseRecord::createHistory([
            'complaint_id' => $complaintId,
            'action' => $isResend ? 'Respondent Invitation Resent' : 'Respondent Invitation Sent',
            'previous_status' => (string) ($case['status'] ?? ''),
            'new_status' => (string) ($case['status'] ?? ''),
            'remarks' => ($isResend ? 'Resent' : 'Sent') . ' an invitation to ' . ($respondent['full_name'] ?? 'respondent') . ' (' . $email . ').',
            'assigned_coordinator_account_id' => !empty($case['assigned_coordinator_account_id']) ? (int) $case['assigned_coordinator_account_id'] : null,
            'created_by_account_id' => (int) ($this->user['account_id'] ?? 0),
            'created_at' => now()->format('Y-m-d H:i:s'),
        ]);
        AuditLog::record($this->user, $isResend ? 'Respondent Invitation Resent' : 'Respondent Invitation Sent',
            'Issued a case-specific invitation to ' . $email . ' for respondent ' . ($respondent['full_name'] ?? '') . ' on ' . $caseLabel . '.');
        session()->put('case_message', $sent
            ? 'Invitation sent to ' . $email . '. The student must use this link and verify that email before the case is linked.'
            : 'Invitation prepared for ' . $email . '; delivery could not be confirmed on this host. A copy is kept in storage/outbound_emails.');
    }

    private function siteUrl($path) {
        return Mailer::applicationUrl($path);
    }
}
