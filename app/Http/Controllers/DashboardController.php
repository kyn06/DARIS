<?php

namespace App\Http\Controllers;

use App\Helpers\ProfileCompletion;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Complaint;
use App\Models\CounterStatement;
use App\Models\Hearing;
use App\Models\Notification;
use App\Models\Report;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\ReformationParticipant;
use Throwable;

/**
 * Role-specific dashboard: student (complainant + forwarded respondent cases),
 * respondent, SDRU staff / Head (office analytics), Discipline Coordinator and
 * Reformation Coordinator (their assigned cases). ?ajax=dashboard returns the
 * analytics as JSON for the filter bar.
 */
class DashboardController extends Controller
{
    private const ANALYTICS_ROLES = ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
    private const HEARING_ROLES = ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'head-of-sdru', 'sdru-head'];

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user()->getAttributes();
        $request->session()->put('role', $user['role']);
        $accountId = (int) $user['account_id'];

        $fullName = trim($user['first_name'] . ' ' . $user['last_name']);
        $displayName = $fullName ?: $user['email'];
        $role = $user['role'];
        $roleKey = role_key($role);
        $isDisciplineCoordinator = $roleKey === 'coordinator';
        $isReformationCoordinator = $roleKey === 'reformation-coordinator';
        $isCoordinator = $isDisciplineCoordinator || $isReformationCoordinator;
        $isStudent = ProfileCompletion::isPortalAccount($user);
        $isRespondent = false;
        $profileIncomplete = $isStudent && !ProfileCompletion::isComplete($user);
        $profileMissingFields = $isStudent ? ProfileCompletion::missingFields($user) : [];
        $roleLabel = layout_role_label($role);
        $initials = trim(strtoupper(substr($user['first_name'] ?? $user['email'], 0, 1) . substr($user['last_name'] ?? '', 0, 1))) ?: 'U';

        $canViewAnalytics = in_array($roleKey, self::ANALYTICS_ROLES, true);
        $canViewHearings = in_array($roleKey, self::HEARING_ROLES, true);
        // During reformation, a participant whose own final report was approved sees their case as Reformation Completed.
        $studentCases = $isStudent ? ReformationParticipant::withViewerStatus(Complaint::forStudent($accountId, 3), $accountId) : [];
        $studentForwardedCases = $isStudent
            ? ReformationParticipant::withViewerStatus(CaseRecord::casesForRespondent($accountId), $accountId)
            : [];

        // Respondent summary.
        $respondentCases = $isRespondent ? ReformationParticipant::withViewerStatus(CaseRecord::casesForRespondent($accountId), $accountId) : [];
        $respondentRequiredAction = [];
        $pending = $active = $resolved = 0;
        foreach ($respondentCases as $respondentCase) {
            if (empty($respondentCase['respondent_released_at'])) {
                continue;
            }
            $status = $respondentCase['status'] ?? '';
            $statement = (int) ($respondentCase['counter_updated_at'] ?? 0) > 0
                ? CounterStatement::forRespondentCase((int) $respondentCase['complaint_id'], (int) $respondentCase['respondent_id'])
                : null;
            if (in_array($status, ['Under Investigation', 'Returned for Revision'], true)) {
                $active++;
                if (!$statement || $statement['status'] !== 'Submitted') {
                    $pending++;
                    $respondentRequiredAction[] = $respondentCase;
                }
            }
            if (in_array($status, ['Resolved', 'Reformation Completed', 'Archived'], true)) {
                $resolved++;
            }
        }
        $respondentSummary = ['total' => count($respondentCases), 'active' => $active, 'pending' => $pending, 'resolved' => $resolved];
        $respondentUpcomingHearings = $isStudent ? Hearing::getUpcomingForRespondent($accountId, 3) : [];

        // Office analytics (respecting the filter bar).
        $query = $request->query();
        $filters = Report::normalizeFilters($query);
        if ($isDisciplineCoordinator) {
            // Coordinator dashboards are scoped server-side so query-string or
            // AJAX filters can never include another coordinator's cases.
            $filters['coordinator'] = $accountId;
        } elseif ($isReformationCoordinator) {
            $filters['report_scope'] = 'reformation';
            $filters['reformation_coordinator'] = $accountId;
        }
        $filterErrors = Report::validateFilters($query, $filters);
        $filterError = $filterErrors ? implode(' ', $filterErrors) : '';
        if ($filterError !== '') {
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }
        $reportData = $canViewAnalytics ? Report::getDashboardData($filters) : [
            'summary' => [], 'casesByMonth' => [], 'casesByClassification' => [], 'casesByStatus' => [],
            'casesByCollege' => [], 'hearingsByMonth' => [], 'casesBySex' => [], 'respondentsBySex' => [], 'rows' => [],
            'options' => ['statuses' => [], 'classifications' => [], 'colleges' => [], 'coordinators' => [], 'sexes' => [], 'year_levels' => [], 'departments' => []],
        ];

        $summary = array_merge([
            'total_cases' => 0, 'pending_verification_cases' => 0, 'verified_cases' => 0, 'under_investigation_cases' => 0, 'pending_cases' => 0, 'ongoing_cases' => 0,
            'resolved_cases' => 0, 'for_reformation_cases' => 0, 'reformation_in_progress_cases' => 0, 'reformation_completed_cases' => 0,
            'archived_cases' => 0, 'scheduled_hearings' => 0, 'total_students' => 0,
        ], $reportData['summary']);

        $chartData = [
            'casesByMonth' => $this->chartPayload($reportData['casesByMonth']),
            'casesByStatus' => $this->chartPayload(array_values(array_filter($reportData['casesByStatus'],
                fn ($row) => !in_array($row['label'], ['For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed'], true)))),
            'casesByClassification' => $this->chartPayload($reportData['casesByClassification']),
            'casesByCollege' => $this->chartPayload($reportData['casesByCollege']),
            'hearingsByMonth' => $this->chartPayload($reportData['hearingsByMonth']),
            'casesBySex' => $this->chartPayload($reportData['casesBySex']),
            'respondentsBySex' => $this->chartPayload($reportData['respondentsBySex']),
        ];

        $withStatusLabel = fn (array $list) => array_map(fn ($row) => $row + ['status_label' => case_status_label($row['status'] ?? '')], $list);
        $rows = $withStatusLabel($reportData['rows']);
        $options = $reportData['options'];
        $today = now()->format('Y-m-d');
        $newComplaintsToday = count(array_filter($rows, fn ($row) => substr((string) ($row['submitted_at'] ?? ''), 0, 10) === $today));

        $coordinatorAssignedCases = $isDisciplineCoordinator
            ? Report::assignedCasesForCoordinator($accountId, $filters)
            : ($isReformationCoordinator ? Report::assignedReformationCasesForCoordinator($accountId) : []);
        $coordinatorAssignedCases = $withStatusLabel($coordinatorAssignedCases);
        $coordinatorAssignedCount = count($coordinatorAssignedCases);
        $hasCoordinatorAssignedCases = $coordinatorAssignedCount > 0;

        // The dashboard list is an action queue, not a history of every case
        // assigned to the coordinator. Keep the complete set above for the
        // existing summary cards, but display only the active work that this
        // role can currently progress.
        $coordinatorActionStatuses = $isDisciplineCoordinator
            ? ['Verified', 'Under Investigation']
            : ($isReformationCoordinator ? ['For Reformation', 'Reformation in Progress'] : []);
        $coordinatorAssignedActionCases = array_slice(array_values(array_filter(
            $coordinatorAssignedCases,
            fn (array $case) => in_array($case['status'] ?? '', $coordinatorActionStatuses, true)
        )), 0, 5);

        $upcomingHearings = [];
        $todaysHearings = 0;
        if ($canViewHearings) {
            if ($isDisciplineCoordinator) {
                $coordinatorHearings = Hearing::listHearings($user);
                $todaysHearings = count(array_filter($coordinatorHearings, fn ($h) => $h['status'] === 'Scheduled' && substr($h['hearing_datetime'], 0, 10) === $today));
                $upcomingHearings = array_values(array_filter($coordinatorHearings, fn ($h) => $h['status'] === 'Scheduled' && strtotime($h['hearing_datetime']) >= time()));
                usort($upcomingHearings, fn ($left, $right) => strcmp($left['hearing_datetime'], $right['hearing_datetime']));
                $upcomingHearings = array_slice($upcomingHearings, 0, 3);
            } else {
                $upcomingHearings = Hearing::getUpcoming(6);
            }
        }
        if (!$isCoordinator) {
            foreach ($upcomingHearings as $hearing) {
                if (substr((string) ($hearing['hearing_datetime'] ?? ''), 0, 10) === $today) $todaysHearings++;
            }
        }

        $unreadNotificationCount = Notification::unreadCount($accountId);
        $recentNotifications = array_map(fn (array $notification) => $notification + ['destination' => Notification::destinationUrl($notification, $user)],
            Notification::recentForUser($accountId, 5));
        $recentActivities = $canViewAnalytics
            ? AuditLog::listLogs(['page' => 1, 'account_id' => $isCoordinator ? $accountId : 0], $isCoordinator ? 8 : 6)
            : [];

        $sysadOverview = null;
        if ($roleKey === 'sysad') {
            $databaseHealthy = false;
            try {
                DB::connection()->getPdo();
                $databaseHealthy = true;
            } catch (Throwable) {
            }

            $storageHealthy = is_dir(storage_path('app')) && is_writable(storage_path('app'));
            $applicationHealthy = !app()->isDownForMaintenance();
            $totalUsers = $activeUsers = $inactiveUsers = null;
            try {
                $totalUsers = User::query()->count();
                $activeUsers = User::query()->where('status', 'active')->count();
                $inactiveUsers = User::query()->where('status', 'inactive')->count();
            } catch (Throwable) {
            }

            $lastBackup = BackupService::listLocalBackups(1)[0] ?? null;
            $sysadOverview = [
                'totalUsers' => $totalUsers,
                'activeUsers' => $activeUsers,
                'inactiveUsers' => $inactiveUsers,
                'lastBackup' => $lastBackup,
                'lastBackupDate' => $lastBackup ? date('M d, Y', strtotime($lastBackup['created_at'])) : null,
                'lastBackupTime' => $lastBackup ? date('h:i A', strtotime($lastBackup['created_at'])) : null,
                'health' => [
                    'application' => $applicationHealthy,
                    'database' => $databaseHealthy,
                    'storage' => $storageHealthy,
                    'healthy' => $applicationHealthy && $databaseHealthy && $storageHealthy,
                ],
                'activities' => AuditLog::listLogs(['page' => 1], 5),
            ];
        }

        $quickActions = [
            ['label' => 'Submit Complaint', 'href' => route('complaints.create'), 'icon' => 'bi-send-plus', 'roles' => ['student', 'employee', 'private-individual']],
            ['label' => 'My Cases', 'href' => route('complaints.my_cases'), 'icon' => 'bi-folder-check', 'roles' => ['student', 'employee', 'private-individual']],
            ['label' => 'Create User', 'href' => route('accounts.index'), 'icon' => 'bi-person-plus', 'roles' => ['sysad']],
            ['label' => 'View Cases', 'href' => route('cases.index'), 'icon' => 'bi-folder2-open', 'roles' => ['admin', 'head-of-sdru', 'sdru-head']],
            ['label' => 'View Cases', 'href' => route('cases.index'), 'icon' => 'bi-folder2-open', 'roles' => ['sdr-staff', 'sdru-staff']],
            ['label' => 'Add Migrated Case', 'href' => route('legacy_cases.create'), 'icon' => 'bi-file-earmark-plus', 'roles' => ['sdr-staff', 'sdru-staff']],
            ['label' => 'Generate Report', 'href' => route('reports.index'), 'icon' => 'bi-file-earmark-bar-graph', 'roles' => ['admin', 'head-of-sdru', 'sdru-head']],
            ['label' => 'Generate Reports', 'href' => route('reports.index'), 'icon' => 'bi-file-earmark-bar-graph', 'roles' => ['sdr-staff', 'sdru-staff']],
            ['label' => 'Schedule Hearing', 'href' => route('hearings.index'), 'icon' => 'bi-calendar-plus', 'roles' => ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'head-of-sdru', 'sdru-head']],
            ['label' => 'View Assigned Cases', 'href' => route('cases.index'), 'icon' => 'bi-folder-check', 'roles' => ['coordinator', 'reformation-coordinator']],
            ['label' => 'Audit Logs', 'href' => route('audit_logs.index'), 'icon' => 'bi-shield-check', 'roles' => ['head-of-sdru', 'sdru-head']],
            ['label' => 'Chat', 'href' => route('messages.index'), 'icon' => 'bi-chat-dots', 'roles' => ['sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head']],
            ['label' => 'Notifications', 'href' => route('notifications.index'), 'icon' => 'bi-bell', 'roles' => ['coordinator', 'reformation-coordinator']],
            ['label' => 'Cases Involving Me', 'href' => route('student.involving_me'), 'icon' => 'bi-shield-shaded', 'roles' => ['student', 'employee', 'private-individual']],
        ];

        $statCards = $isCoordinator ? [
            ['key' => 'total_cases', 'label' => 'Total Assigned Cases', 'value' => $coordinatorAssignedCount, 'icon' => 'bi-folder-check', 'accent' => 'green', 'trend' => 'Assigned to you'],
            ['key' => 'verified_cases', 'label' => 'Verified', 'value' => $hasCoordinatorAssignedCases ? ($summary['verified_cases'] ?? 0) : 0, 'icon' => 'bi-patch-check', 'accent' => 'violet', 'trend' => 'Ready for you to start the investigation'],
            ['key' => 'under_investigation_cases', 'label' => 'Under Investigation', 'value' => $hasCoordinatorAssignedCases ? ($summary['under_investigation_cases'] ?? 0) : 0, 'icon' => 'bi-search', 'accent' => 'blue', 'trend' => 'Cases awaiting action'],
            ['key' => 'returned_for_revision_cases', 'label' => 'Returned for Revision', 'value' => $hasCoordinatorAssignedCases ? ($summary['returned_for_revision_cases'] ?? 0) : 0, 'icon' => 'bi-pencil-square', 'accent' => 'amber', 'trend' => 'Awaiting student revision'],
            ['key' => 'resolved_cases', 'label' => 'Resolved Cases', 'value' => $hasCoordinatorAssignedCases ? $summary['resolved_cases'] : 0, 'icon' => 'bi-check2-circle', 'accent' => 'teal', 'trend' => 'Completed cases'],
            ['key' => 'scheduled_hearings', 'label' => 'Scheduled Hearings', 'value' => $hasCoordinatorAssignedCases ? $summary['scheduled_hearings'] : 0, 'icon' => 'bi-calendar-week', 'accent' => 'indigo', 'trend' => $todaysHearings . ' scheduled today'],
        ] : [
            ['key' => 'total_cases', 'label' => 'Total Cases', 'value' => $summary['total_cases'], 'icon' => 'bi-briefcase', 'accent' => 'green', 'trend' => 'All recorded cases'],
            ['key' => 'ongoing_cases', 'label' => 'Active Cases', 'value' => $summary['ongoing_cases'], 'icon' => 'bi-activity', 'accent' => 'blue', 'trend' => 'Under investigation or assigned'],
            ['key' => 'pending_cases', 'label' => 'Pending Reviews', 'value' => $summary['pending_cases'], 'icon' => 'bi-hourglass-split', 'accent' => 'amber', 'trend' => 'Needs SDRU action'],
            ['key' => 'resolved_cases', 'label' => 'Resolved Cases', 'value' => $summary['resolved_cases'], 'icon' => 'bi-check2-circle', 'accent' => 'teal', 'trend' => 'Completed case work'],
            ['key' => 'scheduled_hearings', 'label' => 'Scheduled Hearings', 'value' => $summary['scheduled_hearings'], 'icon' => 'bi-calendar-week', 'accent' => 'indigo', 'trend' => 'Upcoming schedule'],
            ['key' => 'todays_hearings', 'label' => "Today's Hearings", 'value' => $todaysHearings, 'icon' => 'bi-calendar-day', 'accent' => 'violet', 'trend' => 'Remaining today'],
            ['key' => 'new_complaints_today', 'label' => 'New Complaints Today', 'value' => $newComplaintsToday, 'icon' => 'bi-inbox', 'accent' => 'rose', 'trend' => 'Based on report results'],
            ['key' => 'total_students', 'label' => 'Registered Students', 'value' => $summary['total_students'], 'icon' => 'bi-mortarboard', 'accent' => 'green', 'trend' => 'Student accounts'],
        ];

        if ($isReformationCoordinator) {
            $inProgressCount = count(array_filter($coordinatorAssignedCases, fn ($case) => ($case['status'] ?? '') === 'Reformation in Progress'));
            $completedCount = count(array_filter($coordinatorAssignedCases, fn ($case) => ($case['status'] ?? '') === 'Reformation Completed'));
            $statCards = [
                ['key' => 'total_cases', 'label' => 'Assigned Reformation Cases', 'value' => $coordinatorAssignedCount, 'icon' => 'bi-folder-check', 'accent' => 'green', 'trend' => 'Forwarded to you for reformation'],
                ['key' => 'for_reformation_cases', 'label' => 'For Reformation', 'value' => count(array_filter($coordinatorAssignedCases, fn ($case) => ($case['status'] ?? '') === 'For Reformation')), 'icon' => 'bi-hourglass-split', 'accent' => 'amber', 'trend' => 'Assigned, waiting for you to start'],
                ['key' => 'reformation_in_progress_cases', 'label' => 'Reformation in Progress', 'value' => $inProgressCount, 'icon' => 'bi-arrow-repeat', 'accent' => 'blue', 'trend' => 'Active reformation work'],
                ['key' => 'awaiting_reformation_approval_cases', 'label' => 'Awaiting Approval', 'value' => count(array_filter($coordinatorAssignedCases, fn ($case) => ($case['status'] ?? '') === CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL)), 'icon' => 'bi-hourglass-split', 'accent' => 'amber', 'trend' => 'Report forwarded to the SDRU Head'],
                ['key' => 'reformation_completed_cases', 'label' => 'Reformation Completed', 'value' => $completedCount, 'icon' => 'bi-patch-check', 'accent' => 'teal', 'trend' => 'Completed reformation cases'],
            ];
        }

        if ($request->query('ajax') === 'dashboard') {
            if (!$canViewAnalytics) {
                return response()->json(['success' => false, 'message' => 'Dashboard analytics access denied.'], 403);
            }

            return response()->json([
                'success' => true,
                'stats' => array_column($statCards, 'value', 'key'),
                'charts' => $chartData,
                'rows' => $rows,
                'assignedCases' => $coordinatorAssignedActionCases,
                'filters' => $filters,
                'filterError' => $filterError,
            ], 200, [], JSON_UNESCAPED_SLASHES);
        }

        return view('dashboard.index', compact(
            'user', 'fullName', 'displayName', 'role', 'roleKey', 'roleLabel', 'initials',
            'isDisciplineCoordinator', 'isReformationCoordinator', 'isCoordinator', 'isStudent', 'isRespondent',
            'profileIncomplete', 'profileMissingFields', 'canViewAnalytics', 'canViewHearings',
            'studentCases', 'studentForwardedCases', 'respondentCases', 'respondentRequiredAction',
            'respondentSummary', 'respondentUpcomingHearings', 'filters', 'filterErrors', 'filterError',
            'reportData', 'summary', 'chartData', 'rows', 'options', 'today', 'newComplaintsToday',
            'coordinatorAssignedCases', 'coordinatorAssignedActionCases', 'coordinatorAssignedCount', 'upcomingHearings', 'todaysHearings',
            'unreadNotificationCount', 'recentNotifications', 'recentActivities', 'quickActions', 'statCards', 'sysadOverview'
        ));
    }

    private function chartPayload(array $rows): array
    {
        return [
            'labels' => array_map(fn ($row) => $row['label'], $rows),
            'values' => array_map(fn ($row) => (int) $row['total'], $rows),
        ];
    }
}
