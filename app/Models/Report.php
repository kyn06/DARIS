<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Report extends Model
{
    protected $table = 'complaints';
    public $timestamps = false;

    public static function normalizeFilters(array $input): array
    {
        return ['year' => self::yearValue($input['year'] ?? ''), 'month' => self::monthValue($input['month'] ?? ''),
            'date_from' => self::dateValue($input['date_from'] ?? ''), 'date_to' => self::dateValue($input['date_to'] ?? ''),
            'status' => trim((string) ($input['status'] ?? '')), 'classification' => trim((string) ($input['classification'] ?? '')),
            'coordinator' => (int) ($input['coordinator'] ?? 0), 'case_source' => trim((string) ($input['case_source'] ?? ''))];
    }

    public static function validateFilters(array $input, array $filters): array { return self::normalizeFilters($input); }

    private static function cases(array $filters = [])
    {
        return DB::table('complaints as c')->when($filters['status'] ?? '', fn ($q, $v) => $q->where('c.status', $v))
            ->when($filters['classification'] ?? '', fn ($q, $v) => $q->where('c.case_classification', $v))
            ->when($filters['coordinator'] ?? 0, fn ($q, $v) => $q->where('c.assigned_coordinator_account_id', $v))
            ->when($filters['reformation_coordinator'] ?? 0, fn ($q, $v) => $q->where('c.assigned_reformation_coordinator_account_id', $v))
            ->when($filters['year'] ?? '', fn ($q, $v) => $q->whereYear(DB::raw('COALESCE(c.original_case_date, c.submitted_at)'), $v))
            ->when($filters['month'] ?? '', fn ($q, $v) => $q->whereMonth(DB::raw('COALESCE(c.original_case_date, c.submitted_at)'), $v))
            ->when($filters['date_from'] ?? '', fn ($q, $v) => $q->whereDate(DB::raw('COALESCE(c.original_case_date, c.submitted_at)'), '>=', $v))
            ->when($filters['date_to'] ?? '', fn ($q, $v) => $q->whereDate(DB::raw('COALESCE(c.original_case_date, c.submitted_at)'), '<=', $v))
            ->when(in_array($filters['case_source'] ?? '', ['Legacy', 'Online Submission'], true), fn ($q) => ($filters['case_source'] === 'Legacy' ? $q->where('c.case_source', 'Legacy') : $q->where(fn ($q) => $q->whereNull('c.case_source')->orWhere('c.case_source', '<>', 'Legacy'))));
    }

    public static function summaryCards(array $filters): array
    {
        $query = self::cases($filters);
        return ['total_cases' => (clone $query)->count(), 'pending_cases' => (clone $query)->whereIn('c.status', ['Under Investigation', 'Returned for Revision'])->count(),
            'resolved_cases' => (clone $query)->whereIn('c.status', ['Resolved', 'Reformation in Progress', 'Reformation Completed'])->count(),
            'escalated_cases' => (clone $query)->where('c.status', 'Escalated')->count()];
    }

    public static function casesByMonth(array $filters): array { return self::cases($filters)->selectRaw("DATE_FORMAT(COALESCE(c.original_case_date, c.submitted_at), '%Y-%m') AS month, COUNT(*) AS total")->groupBy('month')->orderBy('month')->get()->all(); }
    public static function groupedCases(array $filters, $column): array { if (!in_array($column, ['status', 'case_classification', 'case_source', 'complainant_gender', 'complainant_type'], true)) return []; return self::cases($filters)->select("c.$column as label")->selectRaw('COUNT(*) AS total')->groupBy("c.$column")->orderBy('label')->get()->all(); }
    public static function casesByCoordinator(array $filters): array { return self::cases($filters)->leftJoin('accounts as a', 'a.account_id', '=', 'c.assigned_coordinator_account_id')->selectRaw("c.assigned_coordinator_account_id, CONCAT(COALESCE(a.first_name,''),' ',COALESCE(a.last_name,'')) AS coordinator_name, COUNT(*) AS total")->groupBy('c.assigned_coordinator_account_id', 'a.first_name', 'a.last_name')->get()->all(); }
    public static function hearingsByMonth(array $filters): array { return DB::table('hearings as h')->join('complaints as c', 'c.complaint_id', '=', 'h.complaint_id')->selectRaw("DATE_FORMAT(h.hearing_datetime, '%Y-%m') AS month, COUNT(*) AS total")->when($filters['year'] ?? '', fn ($q, $v) => $q->whereYear('h.hearing_datetime', $v))->groupBy('month')->orderBy('month')->get()->all(); }
    public static function reportRows(array $filters): array { return self::cases($filters)->select('c.*')->orderByDesc(DB::raw('COALESCE(c.original_case_date, c.submitted_at)'))->limit(10000)->get()->all(); }
    public static function getDashboardData(array $filters = [], $includeOptions = true): array { $data = ['summary' => self::summaryCards($filters), 'cases_by_month' => self::casesByMonth($filters), 'by_status' => self::groupedCases($filters, 'status'), 'by_classification' => self::groupedCases($filters, 'case_classification'), 'by_coordinator' => self::casesByCoordinator($filters)]; if ($includeOptions) $data['options'] = self::filterOptions(); return $data; }
    public static function assignedCasesForCoordinator($id): array { return self::cases(['coordinator' => (int) $id])->select('c.complaint_id', 'c.case_number', 'c.complainant_name', 'c.case_classification', 'c.status', 'c.updated_at as assigned_at')->orderByDesc('c.updated_at')->get()->all(); }
    public static function assignedReformationCasesForCoordinator($id): array { return self::cases()->where('c.assigned_reformation_coordinator_account_id', $id)->whereIn('c.status', ['Reformation in Progress', 'Reformation Completed'])->select('c.complaint_id', 'c.case_number', 'c.complainant_name', 'c.case_classification', 'c.status', 'c.reformation_completed_at', 'c.updated_at as assigned_at')->orderByDesc('c.updated_at')->get()->all(); }
    public static function getYearlyData(array $filters = [], $includeOptions = true): array { $data = ['summary' => self::summaryCards($filters), 'monthly' => self::casesByMonth($filters), 'rows' => self::reportRows($filters)]; if ($includeOptions) $data['options'] = self::filterOptions(); return $data; }
    public static function yearlyReportData(array $filters): array { return self::getYearlyData($filters, false); }
    public static function filterOptions(): array { return ['years' => DB::table('complaints')->selectRaw('DISTINCT YEAR(COALESCE(original_case_date, submitted_at)) AS year')->whereNotNull('submitted_at')->orderByDesc('year')->pluck('year')->all(), 'statuses' => DB::table('complaints')->distinct()->orderBy('status')->pluck('status')->all(), 'classifications' => DB::table('complaints')->whereNotNull('case_classification')->distinct()->orderBy('case_classification')->pluck('case_classification')->all()]; }

    private static function dateValue($value): string { $value = trim((string) $value); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : ''; }
    private static function monthValue($value): int { $month = (int) $value; return $month >= 1 && $month <= 12 ? $month : 0; }
    private static function yearValue($value): int { $year = (int) $value; return $year >= 2000 && $year <= (int) date('Y') + 1 ? $year : 0; }
}
