<?php

namespace App\Http\Controllers;

use App\Exceptions\UserFacingError;
use App\Helpers\Courses;
use App\Helpers\OtherOption;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use App\Helpers\Security;
use App\Helpers\Sex;
use App\Http\Controllers\Concerns\HandlesLegacyRequest;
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
use App\Services\ComplaintIntake;
use App\Services\FileUploadService;
use App\Services\Mailer;
use App\Services\UserGoogleMailer;
use Exception;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;
use Throwable;

class CaseController extends Controller
{
    use HandlesLegacyRequest;

    // ---- HTTP entry points ---------------------------------------------------------

    /** Case Management list (?ajax=1 returns the filtered lists as JSON). */
    public function index(Request $request): View|JsonResponse
    {
        $this->bootLegacyRequest($request);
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

        return view('cases.show', $this->presentShow($viewData, $complaintId));
    }

    /** Complete reformation session history for the assigned Reformation Coordinator. */
    public function reformationRecord(Request $request): View|\Illuminate\Http\Response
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
        ]);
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
        $canManageRespondentAccounts = $isHeadViewer
            || ($viewerRoleKey === 'coordinator' && $assignedCoordinator)
            || ($viewerRoleKey === 'reformation-coordinator' && $assignedReformation);

        $caseRefreshTargets = '#caseStatusBanner,#case-overview,#complaint-details,#case-actions,#case-timeline,#case-approval-slot,#case-outcome-slot,#reformation-records-slot,#respondents';
        if (!$isReformationCoordinator) {
            $caseRefreshTargets .= ',#case-updates,#updateModalOverlay';
        }
        if ($canManageRespondentAccounts) {
            $caseRefreshTargets .= ',#forwardModalOverlay';
        }
        if ($isReformationCoordinator) {
            // Rendered outside the (hover-animated) panel; refreshed so participant statuses stay current.
            $caseRefreshTargets .= ',#reformationPdfModalOverlay,#reformationReportModalOverlay';
        }

        $linkedForwardAccounts = array_values(array_filter($respondentAccounts,
            fn ($account) => !empty($account['linked_account_id']) && ($account['account_status'] ?? '') === 'active'));
        $emailOnlyForwardAccounts = array_values(array_filter($respondentAccounts,
            fn ($account) => empty($account['linked_account_id']) && trim((string) ($account['email'] ?? '')) !== ''));

        // Counter-statement submissions are grouped into one timeline entry.
        $history = $viewData['history'];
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
                if (!empty($respondentRow['linked_account_id']) || $recordedEmail === '') continue;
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
            'viewerRoleKey' => $viewerRoleKey,
            'canViewVersions' => \App\Models\SubmissionVersion::canView($this->user, $case),
            'reformationCandidates' => \App\Models\ReformationParticipant::candidates($case),
            'reformationParticipants' => $reformationParticipantRows = \App\Models\ReformationParticipant::forCase((int) $case['complaint_id']),
            'multiParticipantReformation' => \App\Models\ReformationParticipant::isMultiParticipant($reformationParticipantRows),
            'versionCount' => (int) \Illuminate\Support\Facades\DB::table('submission_versions')->where('complaint_id', (int) $case['complaint_id'])->count(),
            'viewOnlyStaffRoles' => $viewOnlyStaffRoles,
            'isViewOnlyStaff' => in_array($viewerRoleKey, $viewOnlyStaffRoles, true),
            'isReformationCoordinator' => $isReformationCoordinator,
            'isHeadViewer' => $isHeadViewer,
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
            'emailOnlyForwardAccounts' => $emailOnlyForwardAccounts,
            'hasLinkedAccounts' => !empty($linkedForwardAccounts) || !empty($emailOnlyForwardAccounts),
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


    private function indexData(): array {
        $filters = $this->filters($this->get);
        $archivedFilter = $this->isArchivedFilter($filters);
        $migratedView = $this->isMigratedView($filters);

        $isCoordinator = $this->roleKey() === 'coordinator';
        $isReformationCoordinator = $this->roleKey() === 'reformation-coordinator';
        $showOnline = $this->showOnlineCases($filters);
        $showMigrated = $this->showMigratedCases($filters);

        /* All Cases lists the active cases first and the archived cases last. */
        $archivedCases = $migratedView ? [] : $this->archivedRows($filters, $archivedFilter);
        $cases = $archivedFilter
            ? $archivedCases
            : ($migratedView ? [] : array_merge($showOnline ? CaseRecord::listCases($filters) : [], $archivedCases));

        $assignedActive = $migratedView ? [] : ($isCoordinator
            ? ($showOnline
                ? CaseRecord::listCases(array_merge($filters, ['assigned_coordinator_account_id' => (int) $this->user['account_id']]))
                : [])
            : ($isReformationCoordinator
                ? ($showOnline
                    ? CaseRecord::listCases(array_merge($filters, ['assigned_reformation_coordinator_account_id' => (int) $this->user['account_id']]))
                    : [])
                : []));

        $assignedCases = $archivedFilter ? $archivedCases : array_merge($assignedActive, $archivedCases);

        $filterError = session('case_filter_error') ?? '';
        session()->forget(['case_filter_error']);

        return [
            'user' => $this->user,
            'cases' => $cases,
            'assignedCases' => $assignedCases,
            'migratedCases' => ($showMigrated && !$archivedFilter) ? CaseRecord::listLegacyCases($this->legacyFilters($filters)) : [],
            'archivedCases' => ($archivedFilter || $migratedView) ? [] : $archivedCases,
            'migratedDraft' => $showMigrated && !$archivedFilter && in_array($this->roleKey(), ['sdr-staff', 'sdru-staff'], true)
                ? LegacyCaseDraft::forAccount((int) $this->user['account_id']) : null,
            'canEditMigrated' => in_array($this->roleKey(), ['sdr-staff', 'sdru-staff'], true),
            'filters' => $filters,
            'statuses' => $this->activeStatuses(),
            'classifications' => CaseRecord::getClassifications(),
            'coordinators' => CaseRecord::getCoordinators(),
            'filterError' => $filterError,
        ];
    }

    private function isArchivedFilter(array $filters) {
        return ($filters['status'] ?? '') === 'Archived';
    }

    /* The Migrated Cases pill is a view of this page, not a status: it keeps
     * only the migrated cases on screen. It reuses the case source filter so
     * the same view is reachable from the Case Source dropdown. */
    private function isMigratedView(array $filters) {
        return in_array(strtolower((string) ($filters['case_source'] ?? '')), ['migrated', 'legacy'], true);
    }

    /* Archived rows for the Archived filter, and for the default All Cases
     * view where they are listed underneath the active cases. Selecting a
     * specific active status keeps the list to that status only. */
    private function archivedRows(array $filters, bool $archivedFilter) {
        if (!$archivedFilter && ($filters['status'] ?? '') !== '') {
            return [];
        }

        return CaseRecord::listArchivedCasesAcrossSources($this->archivedStatusFilters($filters));
    }

    /* Query filters for the Archived status filter. Both case sources are
     * returned regardless of the stored case source, and coordinators or
     * reformation coordinators only ever see archived cases assigned to them
     * so every row they can open is also a case they may access. */
    private function archivedStatusFilters(array $filters) {
        $archivedFilters = [
            'search' => $filters['search'] ?? '',
            'classification' => $filters['classification'] ?? '',
            'case_source' => $filters['case_source'] ?? '',
            'date_from' => $filters['date_from'] ?? '',
            'date_to' => $filters['date_to'] ?? '',
            'month' => $filters['month'] ?? 0,
            'year' => $filters['year'] ?? 0,
        ];

        if ($this->roleKey() === 'coordinator') {
            $archivedFilters['assigned_coordinator_account_id'] = (int) $this->user['account_id'];
        } elseif ($this->roleKey() === 'reformation-coordinator') {
            $archivedFilters['assigned_reformation_coordinator_account_id'] = (int) $this->user['account_id'];
        } elseif (!empty($filters['coordinator'])) {
            $archivedFilters['assigned_coordinator_account_id'] = (int) $filters['coordinator'];
        }

        return $archivedFilters;
    }

    private function activeStatuses() {
        return array_values(array_filter(CaseRecord::getStatuses(), fn($status) => $status !== 'Archived'));
    }

    private function searchJson(): JsonResponse {

        try {
            $filters = $this->filters($this->get);
            $archivedFilter = $this->isArchivedFilter($filters);
            $migratedView = $this->isMigratedView($filters);

            $isCoordinator = $this->roleKey() === 'coordinator';
            $isReformationCoordinator = $this->roleKey() === 'reformation-coordinator';
            $showOnline = $this->showOnlineCases($filters);
            $showMigrated = $this->showMigratedCases($filters);

            $archivedCases = $migratedView ? [] : $this->archivedRows($filters, $archivedFilter);
            $cases = $archivedFilter
                ? $archivedCases
                : ($migratedView ? [] : array_merge($showOnline ? CaseRecord::listCases($filters) : [], $archivedCases));

            $migratedCases = ($showMigrated && !$archivedFilter) ? CaseRecord::listLegacyCases($this->legacyFilters($filters)) : [];
            $archivedCases = ($archivedFilter || $migratedView) ? [] : $archivedCases;

            $assignedActive = $migratedView ? [] : ($isCoordinator
                ? ($showOnline
                    ? CaseRecord::listCases(array_merge($filters, ['assigned_coordinator_account_id' => (int) $this->user['account_id']]))
                    : [])
                : ($isReformationCoordinator
                    ? ($showOnline
                        ? CaseRecord::listCases(array_merge($filters, ['assigned_coordinator_account_id' => (int) $this->user['account_id']]))
                        : [])
                    : []));

            $assignedCases = $archivedFilter ? $archivedCases : array_merge($assignedActive, $archivedCases);

            $filterError = session('case_filter_error') ?? '';
            session()->forget(['case_filter_error']);

            $withStatusLabel = fn (array $list) => array_map(fn ($row) => $row + ['status_label' => case_status_label($row['status'] ?? '')], $list);
            return response()->json([
                'success' => true,
                'cases' => $withStatusLabel($cases),
                'assignedCases' => $withStatusLabel($assignedCases),
                'migratedCases' => $withStatusLabel($migratedCases),
                'archivedCases' => $withStatusLabel($archivedCases),
                'total' => count($cases),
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
            'classification' => $filters['classification'] ?? '',
            'date_from' => $filters['date_from'] ?? '',
            'date_to' => $filters['date_to'] ?? '',
            'month' => $filters['month'] ?? 0,
            'year' => $filters['year'] ?? 0,
            // Archived migrated cases are listed at the bottom of the main case
            // table, so they are kept out of this list to avoid duplicates.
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
        $viewData = [
            'user' => $this->user,
            'cases' => CaseRecord::listArchivedCases($this->archivedFilters($this->get)),
            'filters' => $this->archivedFilters($this->get),
            'message' => session('case_message') ?? null,
            'errors' => session('case_errors') ?? [],
        ];
        $this->clearFlash();
        return $viewData;
    }

    private function archivedSearchJson(): JsonResponse {

        try {
            $cases = CaseRecord::listArchivedCases($this->archivedFilters($this->get));
            return response()->json([
                'success' => true,
                'cases' => $cases,
                'total' => count($cases),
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
        $canManageIntake = $isStaffAssisted
            && in_array($this->roleKey(), RequireRole::GROUPS['intake-manage'], true);
        $claimCodeFlash = session('staff_intake_claim_code');
        $unlinked = $isStaffAssisted && empty($case['submitted_by_account_id']);

        return [
            'isStaffAssisted' => $isStaffAssisted,
            'canManageIntake' => $canManageIntake,
            'canStaffRevise' => $isStaffAssisted && ($case['status'] ?? '') === 'Returned for Revision'
                && in_array($this->roleKey(), RequireRole::GROUPS['intake'], true),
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
        if ($actionType === \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION) {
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

    private function stageApprovalFiles($action) {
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
                $savedFiles = FileUploadService::saveToEvidence($uploads, (int) ($this->user['account_id'] ?? 0));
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
        if ($this->activeApprovalId > 0) {
            $redirect .= '&approval_id=' . (int) $this->activeApprovalId;
        }
        return $redirect;
    }


    private function handleAction($complaintId): never {
        $action = $this->post['case_action'] ?? '';        $remarks = trim($this->post['remarks'] ?? '');
        $reviewRemarks = trim($this->post['review_remarks'] ?? '');
        $actorAccountId = (int) $this->user['account_id'];
        $approvalExecution = false;
        $approvalFiles = [];
        $approvalId = (int) ($this->post['approval_id'] ?? 0);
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
                    session()->put('case_message', in_array($approval['action_type'] ?? '', ['reformation_report_submit', \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION], true)
                        ? 'Reformation Report returned for revision. The coordinator can revise and forward it again.'
                        : 'Approval request rejected. No case action was executed.');
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $payload = json_decode($approval['payload'], true);
                if (!is_array($payload)) throw new UserFacingError('Approval request payload is invalid.');
                if ($approval['action_type'] === \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION) {
                    // One participant's final report: approve that participant only. The case is completed (and the
                    // archive countdown starts) only once every participant's report is approved.
                    // requireActionableApproval() has just re-run the forwarding checks for this participant.
                    $participantId = (int) ($approval['participant_id'] ?? 0);
                    $participantRow = \Illuminate\Support\Facades\DB::table('reformation_participants')->where('participant_id', $participantId)->where('complaint_id', $complaintId)->first();
                    if (!$participantRow) throw new UserFacingError('The participant of this report is no longer part of the case.');
                    $who = $participantRow->full_name . ' (' . $participantRow->participant_role . ')';
                    $caseCompleted = \Illuminate\Support\Facades\DB::transaction(function () use ($approvalId, $actorAccountId, $reviewRemarks, $complaintId, $who) {
                        if (!CaseApproval::decide($approvalId, $actorAccountId, 'Approved', $reviewRemarks)) {
                            throw new UserFacingError('This report submission was already reviewed.');
                        }
                        CaseRecord::createHistory([
                            'complaint_id' => $complaintId, 'action' => 'Participant Reformation Report Approved',
                            'previous_status' => 'Reformation in Progress', 'new_status' => 'Reformation in Progress',
                            'remarks' => 'Final reformation report of ' . $who . ' approved by the SDRU Head.' . ($reviewRemarks !== '' ? ' Remarks: ' . $reviewRemarks : ''),
                            'created_by_account_id' => $actorAccountId, 'created_at' => now()->format('Y-m-d H:i:s'),
                        ]);
                        if (!\App\Models\ReformationParticipant::allReportsApproved((int) $complaintId)) return false;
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
                        'The SDRU Head approved the final reformation report of ' . $who . ' for case ' . $approval['case_number'] . '.'
                            . ($caseCompleted ? ' Every participant is now approved; the reformation is completed.' : ''),
                        'cases/show.php?id=' . $complaintId
                    );
                    AuditLog::record($this->user, 'Reformation Report Approved', 'Approved the final reformation report of ' . $who . ' for ' . $approval['case_number'] . '.'
                        . ($caseCompleted ? ' All participants approved; reformation completed.' : ''));
                    session()->put('case_message', $caseCompleted
                        ? 'Report of ' . $who . ' approved. Every participant is now approved, so the case is Reformation Completed.'
                        : 'Report of ' . $who . ' approved. The case stays Reformation in Progress until every participant\'s report is approved.');
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if ($approval['action_type'] === 'reformation_report_submit') {
                    // Approving the forwarded report completes the reformation (no separate closure request).
                    // requireActionableApproval() has just re-run the submit checks, incl. every participant Completed.
                    \Illuminate\Support\Facades\DB::transaction(function () use ($approvalId, $actorAccountId, $reviewRemarks, $complaintId) {
                        if (!CaseApproval::decide($approvalId, $actorAccountId, 'Approved', $reviewRemarks)) {
                            throw new UserFacingError('This report submission was already reviewed.');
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
                if (str_starts_with($approval['action_type'], 'hearing_')) {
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
            $staffAllowedActions = ['classify', 'case_update', 'resolve', 'reopen', 'archive', 'unarchive', 'escalate', 'withdraw_escalation', 'identify_witness'];
            if ($action === 'identify_witness' && !in_array($this->roleKey(), RequireRole::GROUPS['intake-manage'], true)) {
                session()->put('case_errors', ['Only SDRU staff or the SDRU Head can record a witness\'s identity.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }
            if ($isViewOnlyStaff && !in_array($action, $staffAllowedActions, true)) {
                session()->put('case_errors', ['Your role cannot perform this case action.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            if ($this->roleKey() === 'coordinator'
                && (int) ($case['assigned_coordinator_account_id'] ?? 0) !== (int) $this->user['account_id']) {
                session()->put('case_errors', ['You can only manage cases assigned to you.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            $headRoles = ['head-of-sdru', 'sdru-head'];
            $respondentManagerRoles = ['coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
            $respondentInvitationActions = ['create_respondent_account', 'link_respondent_account', 'resend_respondent_invite', 'toggle_respondent_account', 'forward_to_respondents', 'forward_case_to_respondent', 'confirm_forward_case_to_respondent', 'cancel_forward_case_to_respondent'];
            if (in_array($action, $respondentInvitationActions, true)
                && !in_array($this->roleKey(), $respondentManagerRoles, true)
            ) {
                session()->put('case_errors', ['Only the assigned coordinator, assigned reformation coordinator, or SDRU head can manage respondents or forward case information to them.']);
                $this->redirectTo($this->caseRedirect($complaintId));
            }

            $reformationActions = ['reformation_start', 'reformation_activity', 'reformation_report_upload', 'reformation_report_submit', 'reformation_closure', 'reformation_completed',
                \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION];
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
            if (in_array($action, ['reformation_activity', 'reformation_report_upload', 'reformation_report_submit', 'reformation_closure', 'reformation_completed', \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION], true)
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

            if ($action === \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION && !$approvalExecution) {
                // Complainant + respondent(s): the coordinator forwards ONE participant's final report. Other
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
                if ((\App\Models\ReformationParticipant::reviewStates((int) $complaintId)[$participantId]['state'] ?? '') === 'Awaiting Approval') {
                    session()->put('case_errors', ['This participant\'s final report is already waiting for the SDRU Head\'s review.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $participantRow = \Illuminate\Support\Facades\DB::table('reformation_participants')->where('participant_id', $participantId)->first();
                $who = $participantRow->full_name . ' (' . $participantRow->participant_role . ')';
                $reportIds = \Illuminate\Support\Facades\DB::table('reformation_reports')->where('complaint_id', $complaintId)->where('participant_id', $participantId)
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

            $coordinatorRoles = ['coordinator', 'reformation-coordinator'];
            $approvalActions = ['reject', 'assign', 'classify', 'escalate', 'withdraw_escalation', 'resolve', 'reopen', 'archive', 'unarchive', 'case_update', 'assign_reformation', 'reformation_report_submit'];
            $isRespondentDetailsUpdate = $action === 'case_update'
                && ($this->post['update_type'] ?? '') === 'additional_details';
            if (in_array($this->roleKey(), $coordinatorRoles, true)
                && in_array($action, $approvalActions, true)
                && !$isRespondentDetailsUpdate
                && !$approvalExecution
            ) {
                $approvalValidationError = $this->approvalRequestValidationError($action, $case, $complaintId);
                if ($approvalValidationError !== null) {
                    session()->put('case_errors', [$approvalValidationError]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                $pendingApproval = CaseApproval::findPendingForCaseAction($complaintId, $actorAccountId, $action);
                if ($pendingApproval) {
                    session()->put('case_message', 'This action is already waiting for head approval.');
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                $payload = $this->post;
                unset($payload['csrf_token'], $payload['approval_id'], $payload['approval_execution'], $payload['_approval_files']);
                try {
                    $stagedFiles = $this->stageApprovalFiles($action);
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
                    'A coordinator submitted "' . ($approval['action_label'] ?? ucwords(str_replace('_', ' ', $action))) . '" for case ' . $caseLabel . ' and is waiting for your review.',
                    'cases/show.php?id=' . $complaintId . '&approval_id=' . (int) ($approval['approval_id'] ?? 0)
                );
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
                session()->put('case_message', 'Action submitted for head approval. The case was not changed.');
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
                $this->autoLinkRespondent($complaintId, $respondentId, $caseLabel, (int) ($this->post['respondent_linked_account_id'] ?? 0));
            }

            if ($action === 'classify') {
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
            } elseif ($action === 'return') {
                $revisionFields = array_values(array_intersect(CaseApprovalValidator::$revisionFields, (array) ($this->post['revision_fields'] ?? [])));

                if ($remarks === '' || empty($revisionFields)) {
                    session()->put('case_errors', ['Revision remarks and at least one field to revise are required.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                CaseRecord::updateStatus($complaintId, 'Returned for Revision', null, $caseActorAccountId, $revisionFields, $remarks);
                AuditLog::record($this->user, 'Complaint Updates', 'Returned complaint ' . $caseLabel . ' for revision. Fields: ' . implode(', ', $revisionFields) . '.');
                session()->put('case_message', 'Complaint returned for revision.');
            } elseif ($action === 'reject') {
                if ($remarks === '') {
                    session()->put('case_errors', ['Please provide a rejection note explaining why the complaint is being rejected.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                CaseRecord::updateStatus($complaintId, 'Rejected', null, $caseActorAccountId, [], $remarks);
                AuditLog::record($this->user, 'Complaint Updates', 'Rejected complaint ' . $caseLabel . '.');
                session()->put('case_message', 'Complaint rejected.');
            } elseif ($action === 'resolve') {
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
            } elseif ($action === 'escalate') {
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
            } elseif ($action === 'withdraw_escalation') {
                if (($case['status'] ?? '') !== 'Escalated') {
                    session()->put('case_errors', ['Only escalated cases can have their escalation withdrawn.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                CaseRecord::updateStatus($complaintId, 'Under Investigation', $remarks, $caseActorAccountId);
                AuditLog::record($this->user, 'Case Escalation Withdrawn', 'Withdrew escalation for ' . $caseLabel . '. Status returned to Under Investigation.');
                session()->put('case_message', 'Escalation withdrawn. The case is now under investigation again.');
            } elseif ($action === 'archive') {
                $isAjax = ($this->request->header('X-Requested-With', '')) === 'XMLHttpRequest';

                if (!in_array($case['status'] ?? '', ['Resolved', 'For Reformation', 'Reformation in Progress', 'Reformation Completed', 'Escalated', 'Rejected'], true)) {
                    if ($isAjax && !$approvalExecution) {
                        $this->jsonExit(['success' => false, 'errors' => ['Only resolved, escalated, or rejected cases can be archived.']]);
                    }

                    session()->put('case_errors', ['Only resolved, escalated, or rejected cases can be archived.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                CaseRecord::updateStatus($complaintId, 'Archived', $remarks, $caseActorAccountId);
                AuditLog::record($this->user, 'Case Archival', 'Archived case ' . $caseLabel . '.');

                if ($isAjax && !$approvalExecution) {
                    $this->jsonExit(['success' => true, 'message' => 'This case has been moved to Archived Cases.', 'case_number' => $caseLabel]);
                }
                session()->put('case_message', 'Case archived.');
            } elseif ($action === 'unarchive') {
                if (($case['status'] ?? '') !== 'Archived') {
                    session()->put('case_errors', ['Only archived cases can be returned to active cases.']);
                    $this->redirectTo(route('archived_cases.index'));
                }

                CaseRecord::unarchiveCase($complaintId, $remarks, $caseActorAccountId);
                AuditLog::record($this->user, 'Case Unarchival', 'Returned archived case ' . $caseLabel . ' to active cases.');
                session()->put('case_message', 'Case unarchived and returned to active cases.');
            } elseif ($action === 'reopen') {
                if (!in_array(($case['status'] ?? ''), ['Resolved', 'For Reformation', 'Reformation in Progress', 'Reformation Completed'], true)) {
                    session()->put('case_errors', ['Only resolved cases can be opened again.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                CaseRecord::updateStatus($complaintId, 'Under Investigation', $remarks, $caseActorAccountId);
                AuditLog::record($this->user, 'Case Reopened', 'Reopened case ' . $caseLabel . '. Status returned to Under Investigation.');
                session()->put('case_message', 'Case opened again. Its status is now Under Investigation.');
            } elseif ($action === 'assign') {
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
            } elseif ($action === 'start_investigation') {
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
            } elseif ($action === 'identify_witness') {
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
            } elseif ($action === 'case_update') {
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
                        $savedFiles = FileUploadService::validateStoredFiles($approvedFiles);
                    } else {
                        $attachmentErrors = FileUploadService::validateFiles($this->files['attachments'] ?? []);
                        $hasAttachments = !empty(FileUploadService::normalizeUploadedFiles($this->files['attachments'] ?? []));

                        if (!empty($attachmentErrors)) {
                            session()->put('case_errors', ['Unable to attach evidence: ' . implode(' ', $attachmentErrors)]);
                            $this->redirectTo($this->caseRedirect($complaintId));
                        }

                        $savedFiles = $hasAttachments ? FileUploadService::saveToEvidence($this->files['attachments'], (int) ($this->user['account_id'] ?? 0)) : [];
                    }
                }
                if ($updateType === 'other') {
                    $details = 'Update type: ' . $otherUpdateType . "\n\n" . $details;
                }
                CaseUpdate::add($complaintId, $caseActorAccountId, $updateType, $details, $caseStatus, $savedFiles);

                $stageLabel = CaseUpdate::stageLabel($caseStatus);
                $typeLabel = CaseUpdate::updateTypes()[$updateType] ?? $updateType;
                AuditLog::record($this->user, 'Case Update', 'Added ' . $stageLabel . ' (' . $typeLabel . ') to ' . $caseLabel . '.');
                session()->put('case_message', 'Case update added. The case status was not changed.');
            } elseif ($action === 'assign_reformation') {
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
                [$reformationParticipants, $participantError] = \App\Models\ReformationParticipant::fromSelection($case, $reformationChoice, (array) ($this->post['reformation_respondents'] ?? []));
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
            } elseif ($action === 'reformation_start') {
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
            } elseif ($action === 'reformation_activity') {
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
                $caseParticipants = \App\Models\ReformationParticipant::forCase((int) $complaintId);
                $sessionParticipantId = null;
                if ($caseParticipants) {
                    $sessionParticipantId = (int) ($this->post['participant_id'] ?? 0);
                    if (!in_array($sessionParticipantId, array_map('intval', array_column($caseParticipants, 'participant_id')), true)) {
                        session()->put('case_errors', ['Please select the participant this session or activity is for.']);
                        $this->redirectTo($this->caseRedirect($complaintId));
                    }
                    $reviewState = \App\Models\ReformationParticipant::reviewStates((int) $complaintId)[$sessionParticipantId]['state'] ?? '';
                    if (in_array($reviewState, ['Awaiting Approval', 'Approved'], true)) {
                        session()->put('case_errors', [$reviewState === 'Approved'
                            ? 'This participant\'s final report was approved by the SDRU Head; their record can no longer change.'
                            : 'This participant\'s final report is awaiting the SDRU Head\'s review; their record is locked until it is returned or approved.']);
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
                    $savedFiles = FileUploadService::validateStoredFiles($approvedFiles);
                } else {
                    $attachmentErrors = FileUploadService::validateFiles($this->files['progress_attachments'] ?? []);
                    $hasAttachments = !empty(FileUploadService::normalizeUploadedFiles($this->files['progress_attachments'] ?? []));

                    if (!empty($attachmentErrors)) {
                        session()->put('case_errors', ['Unable to attach progress files: ' . implode(' ', $attachmentErrors)]);
                        $this->redirectTo($this->caseRedirect($complaintId));
                    }

                    $savedFiles = $hasAttachments ? FileUploadService::saveToEvidence($this->files['progress_attachments'], (int) ($this->user['account_id'] ?? 0)) : [];
                }
                // Ordinary progress is saved directly; the Head only reviews the forwarded Reformation Report.
                ReformationRecord::add($complaintId, $caseActorAccountId, $activityName, $progressDate, $attendance, $progressStatus, $remarks, $nextSessionDate, $savedFiles, $sessionParticipantId);
                AuditLog::record($this->user, 'Reformation Progress', 'Added a reformation session/progress update for ' . $caseLabel . '.');
                session()->put('case_message', 'Reformation session recorded successfully.');
            } elseif ($action === 'reformation_report_upload') {
                $reportTitle = trim((string) ($this->post['report_title'] ?? 'Reformation Report'));
                $reportFile = $this->files['reformation_report_file'] ?? [];

                // With both the complainant and respondent(s) in reformation, each report belongs to one participant
                // of this case. Uploading never changes the participant's status.
                $reportParticipant = null;
                $caseParticipants = \App\Models\ReformationParticipant::forCase((int) $complaintId);
                if (\App\Models\ReformationParticipant::isMultiParticipant($caseParticipants)) {
                    $reportParticipantId = (int) ($this->post['participant_id'] ?? 0);
                    foreach ($caseParticipants as $candidate) {
                        if ((int) $candidate['participant_id'] === $reportParticipantId) $reportParticipant = $candidate;
                    }
                    if ($reportParticipant === null) {
                        session()->put('case_errors', ['Please select which participant this reformation report belongs to.']);
                        $this->redirectTo($this->caseRedirect($complaintId));
                    }
                    $reviewState = \App\Models\ReformationParticipant::reviewStates((int) $complaintId)[(int) $reportParticipant['participant_id']]['state'] ?? '';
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

                $savedFiles = FileUploadService::saveToEvidence($reportFile, (int) ($this->user['account_id'] ?? 0));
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
            } elseif ($action === 'reformation_closure') {
                if ($caseStatus !== 'Reformation in Progress') {
                    session()->put('case_errors', ['Only an active reformation case can be closed.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if ($participantError = \App\Models\ReformationParticipant::incompleteError((int) $complaintId)) {
                    session()->put('case_errors', [$participantError]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                CaseRecord::markReformationCompleted($complaintId, $caseActorAccountId);
                AuditLog::record($this->user, 'Reformation Closure Approved', 'Approved final closure of reformation for ' . $caseLabel . '.');
                session()->put('case_message', 'Case closure approved. Reformation is now complete.');
            } elseif ($action === 'reformation_completed') {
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
                if ($participantError = \App\Models\ReformationParticipant::incompleteError((int) $complaintId)) {
                    session()->put('case_errors', [$participantError]);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                CaseRecord::markReformationCompleted($complaintId, $caseActorAccountId);
                AuditLog::record($this->user, 'Reformation Progress', 'Marked reformation as completed for ' . $caseLabel . '.');
                session()->put('case_message', 'Reformation marked as completed.');
            } elseif ($action === 'create_respondent_account') {
                $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
                if (!$respondent) {
                    session()->put('case_errors', ['Please select a valid respondent.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (!empty($respondent['linked_account_id'])) {
                    session()->put('case_errors', ['This respondent already has a linked account.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                $email = strtolower(trim((string) ($this->post['account_email'] ?? ($respondent['email'] ?? ''))));
                if ($email === '') {
                    session()->put('case_errors', ['Respondent email is required before sending the invitation.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    session()->put('case_errors', ['Please provide a valid email address for the respondent invitation.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (User::findByEmailInexact($email)) {
                    session()->put('case_errors', ['A DARIS account already uses ' . $email . ', so no new account was created. Check the email address; if this person already has a DARIS account, that account must be linked to the respondent instead of creating a new one.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                $firstName = PersonName::normalize($this->post['account_first_name'] ?? '');
                $lastName = PersonName::normalize($this->post['account_last_name'] ?? '');
                if ($firstName === '' || $lastName === '') {
                    session()->put('case_errors', ['First name and last name are required for the new account.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                $accountData = [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'password_hash' => null,
                    'role' => 'respondent',
                    'status' => 'inactive',
                    'phone_number' => (string) ($respondent['contact_info'] ?? '') !== '' ? substr($respondent['contact_info'], 0, 20) : '',
                    'gender' => (string) ($respondent['gender'] ?? '') !== '' ? $respondent['gender'] : '',
                    'birthday' => (string) ($respondent['birthday'] ?? '') !== '' ? $respondent['birthday'] : null,
                    'address' => (string) ($respondent['address'] ?? '') !== '' ? $respondent['address'] : '',
                    'student_number' => (string) ($respondent['student_no'] ?? '') !== '' ? $respondent['student_no'] : null,
                    'college' => (string) ($respondent['college'] ?? '') !== '' ? $respondent['college'] : null,
                    'course' => (string) ($respondent['course_year'] ?? '') !== '' ? $respondent['course_year'] : null,
                ];
                $createdAccount = User::createAccount($accountData);
                if (!$createdAccount) {
                    session()->put('case_errors', ['Could not create the respondent account. Please try again.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                CaseRecord::linkRespondent($complaintId, $respondent['respondent_id'], (int) $createdAccount->account_id);

                $token = bin2hex(random_bytes(32));
                CaseRecord::storeRespondentInvitation($complaintId, $respondent['respondent_id'], $token);
                $activationUrl = $this->siteUrl('web/views/auth/activate.php?token=' . $token);
                $invitationSent = Mailer::send(
                    $email,
                    'Activate Your DARIS Respondent Account',
                    Mailer::invitationEmailBody($firstName . ' ' . $lastName, $activationUrl, $caseLabel)
                );
                AuditLog::record($this->user, 'Respondent Account Created', 'Created respondent account ' . $email . ' for ' . $respondent['full_name'] . ' on ' . $caseLabel . '.');
                session()->put('case_message', $invitationSent
                    ? 'Respondent account created. Activation invitation sent to ' . $email . '.'
                    : 'Respondent account created. Invitation prepared for ' . $email . '; delivery to a mail server could not be confirmed on this host. A copy is kept in storage/outbound_emails.');
            } elseif ($action === 'link_respondent_account') {
                $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
                if (!$respondent) {
                    session()->put('case_errors', ['Please select a valid respondent.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (!empty($respondent['linked_account_id'])) {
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
                    session()->put('case_errors', ['Only active accounts can be linked to a respondent.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (!$this->isRespondentAccountRole($account['role'] ?? '')) {
                    session()->put('case_errors', ['Only student or respondent accounts can be linked as respondents.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (strtolower((string) ($account['email'] ?? '')) !== strtolower((string) trim((string) ($respondent['email'] ?? '')))) {
                    session()->put('case_errors', ['The account email does not match this respondent\'s recorded email. Update the respondent\'s email first, or create a new account.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                foreach (CaseRecord::respondentsWithAccounts($complaintId) as $otherRespondent) {
                    if ((int) ($otherRespondent['linked_account_id'] ?? 0) === (int) $account['account_id']) {
                        session()->put('case_errors', ['This account is already linked to another respondent on this case (' . $otherRespondent['full_name'] . ').']);
                        $this->redirectTo($this->caseRedirect($complaintId));
                    }
                }

                CaseRecord::linkRespondent($complaintId, $respondent['respondent_id'], (int) $account['account_id']);
                AuditLog::record($this->user, 'Respondent Account Linked', 'Linked account ' . $account['email'] . ' to respondent ' . $respondent['full_name'] . ' on ' . $caseLabel . '.');
                session()->put('case_message', 'Existing account linked to the respondent.');
            } elseif ($action === 'resend_respondent_invite') {
                $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
                if (!$respondent) {
                    session()->put('case_errors', ['Please select a valid respondent.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (empty($respondent['linked_account_id'])) {
                    session()->put('case_errors', ['This respondent has no linked account to invite.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (!$this->isRespondentAccountRole($respondent['account_role'] ?? '')) {
                    session()->put('case_errors', ['Only respondent accounts can receive respondent invitations.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (($respondent['account_status'] ?? '') === 'active') {
                    session()->put('case_errors', ['This respondent\'s account is already active. No invitation is needed.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (empty($respondent['account_pending_activation'])) {
                    session()->put('case_errors', ['This respondent already activated their account. Use the account status controls instead of sending a new invitation.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                // Every resend issues a fresh token; storing it replaces (and so invalidates) the previous link and restarts the 72-hour window.
                $token = bin2hex(random_bytes(32));
                CaseRecord::storeRespondentInvitation($complaintId, $respondent['respondent_id'], $token);
                $activationUrl = $this->siteUrl('web/views/auth/activate.php?token=' . $token);
                $invitationSent = Mailer::send(
                    $respondent['account_email'],
                    'Your DARIS Respondent Account Activation Link',
                    Mailer::invitationEmailBody(
                        trim(($respondent['account_first_name'] ?? '') . ' ' . ($respondent['account_last_name'] ?? '')),
                        $activationUrl,
                        $caseLabel,
                        true
                    )
                );
                AuditLog::record($this->user, 'Respondent Account Invited', 'Re-sent activation invitation to ' . $respondent['account_email'] . ' for ' . $caseLabel . ' (new link issued; the previous link no longer works).');
                session()->put('case_message', $invitationSent
                    ? 'A new activation invitation was sent to ' . $respondent['account_email'] . '. The previous link no longer works, and the new link is valid for ' . CaseRecord::INVITATION_VALID_HOURS . ' hours.'
                    : 'Activation invitation re-prepared for ' . $respondent['account_email'] . '; delivery to a mail server could not be confirmed on this host. A copy is kept in storage/outbound_emails.');
            } elseif ($action === 'toggle_respondent_account') {
                $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
                if (!$respondent) {
                    session()->put('case_errors', ['Please select a valid respondent.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (empty($respondent['linked_account_id'])) {
                    session()->put('case_errors', ['This respondent has no linked account yet.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (!$this->isRespondentAccountRole($respondent['account_role'] ?? '')) {
                    session()->put('case_errors', ['Only respondent accounts can be managed from a case.']);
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
            } elseif ($action === 'forward_case_to_respondent') {
                $respondent = $this->respondentRowForAction($complaintId, (int) ($this->post['respondent_id'] ?? 0));
                if (!$respondent) {
                    session()->put('case_errors', ['Please select a valid respondent.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }
                if (!empty($respondent['linked_account_id'])) {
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
            } elseif ($action === 'confirm_forward_case_to_respondent') {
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
                if (!empty($respondent['linked_account_id'])) {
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
                    session()->put('case_errors', ['Only student or respondent accounts can be linked as respondents.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                session()->forget(['case_forward_pending']);
                CaseRecord::linkRespondent($complaintId, $respondentId, $accountId);
                AuditLog::record($this->user, 'Respondent Account Linked', 'Linked existing account ' . ($selected['email'] ?? '') . ' to respondent ' . $respondent['full_name'] . ' on ' . $caseLabel . '.');
                session()->put('case_message', 'Respondent linked to the existing account. You can now forward the case information to them using the "Forward Case Information to Respondent" section.');
            } elseif ($action === 'cancel_forward_case_to_respondent') {
                $pending = session('case_forward_pending') ?? null;
                if ($pending && (int) ($pending['complaint_id'] ?? 0) === (int) $complaintId) {
                    session()->forget(['case_forward_pending']);
                }
                session()->put('case_message', 'The account search was cancelled.');
            } elseif ($action === 'forward_to_respondents') {
                if ($caseStatus === 'Submitted') {
                    session()->put('case_errors', ['Assign a coordinator to this case before forwarding it to the respondents.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                $linked = CaseRecord::linkedRespondentAccounts($complaintId);
                $selectedIds = array_filter(array_map('intval', (array) ($this->post['respondent_ids'] ?? [])), fn($id) => $id > 0);
                $selectedEmailRespondentIds = array_filter(array_map('intval', (array) ($this->post['respondent_email_ids'] ?? [])), fn($id) => $id > 0);
                $typedEmail = trim((string) ($this->post['respondent_extra_email'] ?? ''));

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

                $emailOnlyRespondents = [];
                foreach ($selectedEmailRespondentIds as $respondentId) {
                    $respondent = $this->respondentRowForAction($complaintId, $respondentId);
                    if (!$respondent || !empty($respondent['linked_account_id'])) continue;
                    $respEmail = trim((string) ($respondent['email'] ?? ''));
                    if ($respEmail === '' || !filter_var($respEmail, FILTER_VALIDATE_EMAIL)) continue;
                    $emailOnlyRespondents[] = $respondent;
                }

                if ($typedEmail !== '' && !filter_var($typedEmail, FILTER_VALIDATE_EMAIL)) {
                    session()->put('case_errors', ['Please provide a valid additional respondent email, or leave that field blank.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                if (empty($recipients) && empty($emailOnlyRespondents) && $typedEmail === '') {
                    session()->put('case_errors', ['Select at least one respondent, or provide a respondent email, before forwarding the case.']);
                    $this->redirectTo($this->caseRedirect($complaintId));
                }

                $visibleKeys = (array) ($this->post['respondent_visibility'] ?? []);
                $visibility = [];
                foreach (CaseRecord::RESPONDENT_VISIBILITY_KEYS as $key) {
                    $visibility[$key] = in_array($key, $visibleKeys, true);
                }

                if (!empty($recipients)) {
                    CaseRecord::releaseToRespondents($complaintId, $actorAccountId, $visibility, array_keys($recipients));
                } else {
                    CaseRecord::recordCaseActivity(
                        $complaintId,
                        'Forwarded to Respondent',
                        'Sent an email notice for ' . $caseLabel . ' to respondent(s) who do not yet have a DARIS account.',
                        $actorAccountId
                    );
                }

                $caseUrl = $this->siteUrl('respondent/case_show.php?id=' . $complaintId);
                $gmailer = UserGoogleMailer::instance();
                $toEmails = [];
                foreach ($recipients as $account) {
                    $em = trim((string) ($account['email'] ?? ''));
                    if ($em !== '') $toEmails[$em] = $em;
                }
                if ($typedEmail !== '') {
                    $toEmails[$typedEmail] = $typedEmail;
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

                $emailOnlyNotified = [];
                foreach ($emailOnlyRespondents as $respondent) {
                    $respEmail = trim((string) ($respondent['email'] ?? ''));
                    $subject = 'You Are Named as a Respondent on ' . $caseLabel;
                    $body = Mailer::respondentNoticeEmailBody(
                        'Dear ' . ($respondent['full_name'] ?? 'Respondent'),
                        'The SDRU has forwarded case ' . $caseLabel . ' information regarding you. Since you do not yet have a DARIS account, please contact the SDRU office directly to review the details and respond.',
                        null,
                        null
                    );
                    $sent = $gmailer->sendFromUser((int) $actorAccountId, $respEmail, $subject, $body, 'DARIS');
                    if (empty($sent['sent'])) {
                        Mailer::send($respEmail, $subject, $body);
                    }
                    $emailOnlyNotified[] = trim((string) ($respondent['full_name'] ?? $respEmail));
                }

                $releasedNames = array_map(
                    fn($account) => trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? '') ?: $account['email']),
                    $recipients
                );
                $allNotifiedNames = array_values(array_filter(array_merge($releasedNames, $emailOnlyNotified, $typedEmail !== '' ? [$typedEmail] : [])));
                AuditLog::record($this->user, 'Case Forwarded to Respondent', 'Forwarded ' . $caseLabel . ' to respondent(s): ' . implode(', ', $allNotifiedNames) . (empty($emailOnlyNotified) ? '' : ' (email-only recipients received a notice without DARIS portal access).'));
                session()->put('case_message', empty($recipients)
                    ? 'Email notice sent to the selected respondent(s). They have no DARIS account, so they cannot log in to view the case or submit a counter-statement.'
                    : 'Case information forwarded to the respondent(s). They can now review the permitted details and file their counter-statement.');
            } elseif ($action === 'request_counter_revision') {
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
                Notification::createForUser(
                    (int) $statement['respondent_account_id'],
                    'counter_revision_requested',
                    'Counter-Statement Revision Requested',
                    'Your counter-statement for ' . $caseLabel . ' was returned for revision. SDRU remarks: ' . mb_strimwidth($officialRemarks, 0, 300, '…') . ' Please edit and resubmit it.',
                    'respondent/case_show.php?id=' . $complaintId
                );

                $respondent = $this->respondentRowForAction($complaintId, (int) $statement['respondent_id']);
                if ($respondent && !empty($respondent['account_email'])) {
                    $respondentUrl = $this->siteUrl('respondent/case_show.php?id=' . $complaintId);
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
            } elseif ($action === 'proceed_counter_statement' || $action === 'forward_counter_statement') {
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
        }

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

        return [
            'search' => substr(trim((string) ($input['search'] ?? '')), 0, 255),
            'status' => substr(trim((string) ($input['status'] ?? '')), 0, 50),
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
        $filters = [
            'case_number' => substr(trim((string) ($input['case_number'] ?? '')), 0, 100),
            'student_name' => substr(trim((string) ($input['student_name'] ?? '')), 0, 255),
            'search' => substr(trim((string) ($input['search'] ?? '')), 0, 255),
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

    /* Automatic account linking whenever a respondent's details are added or
     * updated. Links only when an active SICMS account already exists with the
     * exact recorded email or student number. Never auto-creates accounts:
     * if only an email is present and no account matches, the respondent is
     * sent an external notice that they are named on the case. When an account
     * id was explicitly chosen in the respondent details form, that account is
     * linked directly instead of being resolved by email or student number. */
    /* Accounts that can act as a case respondent: invited respondent accounts and
     * existing student accounts named on a case. */
    private function isRespondentAccountRole($role): bool {
        return in_array(Security::normalizeRole($role), CaseRecord::RESPONDENT_ACCOUNT_ROLES, true);
    }

    private function autoLinkRespondent($complaintId, $respondentId, $caseLabel, $preferredAccountId = 0) {
        if ($respondentId <= 0) return;
        $respondent = $this->respondentRowForAction($complaintId, $respondentId);
        if (!$respondent) return;

        if (!empty($respondent['linked_account_id'])) return;

        $account = null;

        if ((int) $preferredAccountId > 0) {
            $candidate = User::findRow((int) $preferredAccountId);
            if ($candidate && ($candidate['status'] ?? '') === 'active'
                && $this->isRespondentAccountRole($candidate['role'] ?? '')) {
                $account = $candidate;
            }
        }

        $email = strtolower(trim((string) ($respondent['email'] ?? '')));
        $studentNo = trim((string) ($respondent['student_no'] ?? ''));

        if (!$account && $email !== '') {
            $candidate = User::findByEmailInexact($email);
            if ($candidate
                && ($candidate['status'] ?? '') === 'active'
                && $this->isRespondentAccountRole($candidate['role'] ?? '')) {
                $account = $candidate;
            }
        }
        if (!$account && $studentNo !== '') {
            $candidate = User::findActiveByStudentNumber($studentNo);
            if ($candidate && $this->isRespondentAccountRole($candidate['role'] ?? '')) {
                $account = $candidate;
            }
        }

        if (!$account) {
            if ($email !== '') {
                Mailer::send(
                    $email,
                    'You Are Named as a Respondent on ' . $caseLabel,
                    Mailer::respondentNoticeEmailBody((string) ($respondent['full_name'] ?? 'A Respondent'), $caseLabel)
                );
                AuditLog::record($this->user, 'Respondent Notice Sent', 'Sent external respondent notice to ' . $email . ' for ' . ($respondent['full_name'] ?? '') . ' on ' . $caseLabel . '. No matching active account was available for automatic linking.');
                $this->post['details'] = trim((string) ($this->post['details'] ?? '')) . ' An external notice was sent to ' . $email . ' (no matching account was available for automatic linking).';
            }
            return;
        }

        CaseRecord::linkRespondent($complaintId, $respondentId, (int) $account['account_id']);
        $accountName = trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? ''));
        Notification::createForUser(
            (int) $account['account_id'],
            'case_respondent_linked',
            'Linked as Respondent on ' . $caseLabel,
            'Your DARIS account has been automatically linked to case ' . $caseLabel . ' as the respondent. You can now view the case and submit a response.',
            'respondent/case_show.php?id=' . $complaintId
        );
        if ((int) $this->user['account_id'] !== (int) $account['account_id']) {
            Message::createMessage(
                (int) $this->user['account_id'],
                (int) $account['account_id'],
                'Your DARIS account has been automatically linked to case ' . $caseLabel . ' as the respondent. You can view the case and submit a response there.'
            );
        }
        AuditLog::record($this->user, 'Respondent Account Auto-Linked', 'Automatically linked account ' . $accountName . ' (' . $account['email'] . ') to respondent ' . ($respondent['full_name'] ?? '') . ' on ' . $caseLabel . '.');
        $this->post['details'] = trim((string) ($this->post['details'] ?? '')) . ' The respondent was automatically linked to the active DARIS account ' . $account['email'] . '.';
    }

    private function siteUrl($path) {
        return Mailer::applicationUrl($path);
    }
}
