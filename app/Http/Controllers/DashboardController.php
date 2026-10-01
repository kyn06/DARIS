<?php

namespace App\Http\Controllers;

use App\Helpers\ProfileCompletion;
use App\Helpers\Security;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\CounterStatement;
use App\Models\Hearing;
use App\Models\Notification;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): Response|View
    {
        $user = Auth::user();
        abort_unless($user && $user->status === 'active', 403);
        $account = $user->toArray();
        $account['password_hash'] = $user->getAuthPassword();
        $accountId = (int) $user->account_id;
        $role = strtolower(str_replace(['_', ' '], '-', (string) $user->role));
        $student = $role === 'student';
        $respondent = $role === 'respondent';
        $coordinator = in_array($role, ['coordinator', 'reformation-coordinator'], true);
        $analytics = in_array($role, ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'], true);
        $canViewHearings = in_array($role, ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'head-of-sdru', 'sdru-head'], true);

        $studentCases = $student ? Complaint::forStudent($accountId, 5)->all() : [];
        $studentSummary = $student ? Complaint::summaryForStudent($accountId) : [];
        $studentForwardedCases = $student ? DB::table('complaint_respondents as r')->join('complaints as c', 'c.complaint_id', '=', 'r.complaint_id')
            ->where('r.account_id', $accountId)->whereNotNull('c.respondent_released_at')
            ->where(fn ($q) => $q->whereNull('c.case_source')->orWhere('c.case_source', '<>', 'Legacy'))
            ->select('c.complaint_id', 'c.case_number', 'c.case_classification', 'c.status', 'c.updated_at')
            ->orderByDesc('c.updated_at')->limit(5)->get()->all() : [];
        $respondentCases = $respondent ? DB::table('complaint_respondents as r')
            ->join('complaints as c', 'c.complaint_id', '=', 'r.complaint_id')
            ->where('r.account_id', $accountId)->whereNotNull('c.respondent_released_at')
            ->where(fn ($q) => $q->whereNull('c.case_source')->orWhere('c.case_source', '<>', 'Legacy'))
            ->select('c.complaint_id', 'c.case_number', 'c.case_classification', 'c.status', 'c.respondent_released_at', 'c.updated_at', 'r.respondent_id')
            ->orderByDesc('c.updated_at')->limit(10)->get()->all() : [];
        $respondentRequiredAction = [];
        foreach ($respondentCases as $case) {
            if (!in_array($case->status, ['Under Investigation', 'Returned for Revision'], true)) continue;
            $statement = CounterStatement::forRespondentCase((int) $case->complaint_id, (int) $case->respondent_id);
            if (!$statement || $statement->status !== 'Submitted') $respondentRequiredAction[] = $case;
        }

        $filters = Report::normalizeFilters($request->query());
        if ($role === 'reformation-coordinator') {
            $filters['reformation_coordinator'] = $accountId;
        }
        if ($role === 'coordinator') {
            $filters['coordinator'] = $accountId;
        }
        $summary = $student ? $studentSummary : [
            'total_cases' => 0, 'pending_cases' => 0, 'ongoing_cases' => 0,
            'resolved_cases' => 0, 'scheduled_hearings' => 0, 'total_students' => 0,
        ];
        $monthly = $statusRows = $caseRows = [];
        if ($analytics) {
            $summary = array_merge($summary, Report::summaryCards($filters));
            $monthly = Report::casesByMonth($filters);
            $statusRows = Report::groupedCases($filters, 'status');
            $caseRows = Report::reportRows($filters);
            $summary['ongoing_cases'] = collect($statusRows)->whereIn('label', ['Under Investigation', 'Reformation in Progress'])->sum('total');
            $hearingQuery = DB::table('hearings as h')->join('complaints as c', 'c.complaint_id', '=', 'h.complaint_id')
                ->where('h.status', 'Scheduled')->where('h.hearing_datetime', '>=', now())
                ->when($role === 'coordinator', fn ($q) => $q->where('c.assigned_coordinator_account_id', $accountId))
                ->when($role === 'reformation-coordinator', fn ($q) => $q->where('c.assigned_reformation_coordinator_account_id', $accountId));
            $summary['scheduled_hearings'] = (clone $hearingQuery)->count();
            $summary['total_students'] = DB::table('accounts')->where('role', 'student')->where('status', 'active')->count();
        }

        $hearings = match (true) {
            $student => Complaint::hearingsForStudent($accountId, 5)->all(),
            $respondent => Hearing::getUpcomingForRespondent($accountId, 5),
            $canViewHearings => array_slice(Hearing::listHearings($account), 0, 8),
            default => [],
        };
        $notifications = Notification::recentForUser($accountId, 5);
        $activities = $analytics ? AuditLog::listLogs(['page' => 1, 'account_id' => $coordinator ? $accountId : 0], 8) : [];
        $assignedCases = $role === 'coordinator'
            ? Report::assignedCasesForCoordinator($accountId)
            : ($role === 'reformation-coordinator' ? Report::assignedReformationCasesForCoordinator($accountId) : []);
        $respondentSummary = [
            'total' => count($respondentCases),
            'active' => count(array_filter($respondentCases, fn ($case) => in_array($case->status, ['Under Investigation', 'Returned for Revision'], true))),
            'resolved' => count(array_filter($respondentCases, fn ($case) => in_array($case->status, ['Resolved', 'Reformation Completed', 'Archived'], true))),
        ];

        $view = response()->view('dashboard.index', [
            'user' => $user, 'roleKey' => $role, 'roleLabel' => ucwords(str_replace('-', ' ', $role)),
            'displayName' => trim($user->first_name . ' ' . $user->last_name) ?: $user->email,
            'initials' => strtoupper(substr($user->first_name ?: $user->email, 0, 1) . substr($user->last_name ?? '', 0, 1)),
            'isStudent' => $student, 'isRespondent' => $respondent, 'isCoordinator' => $coordinator,
            'canViewAnalytics' => $analytics, 'profileMissingFields' => $student ? ProfileCompletion::missingFields($account) : [],
            'studentCases' => $studentCases, 'studentSummary' => $studentSummary,
            'studentForwardedCases' => $studentForwardedCases,
            'respondentCases' => $respondentCases, 'respondentRequiredAction' => $respondentRequiredAction, 'respondentSummary' => $respondentSummary,
            'assignedCases' => $assignedCases,
            'filters' => $filters, 'summary' => $summary, 'monthly' => $monthly, 'statusRows' => $statusRows,
            'caseRows' => $caseRows, 'hearings' => $hearings, 'notifications' => $notifications,
            'activities' => $activities, 'unreadCount' => Notification::unreadCount($accountId),
        ]);
        return Security::noStoreHeaders($view);
    }
}
