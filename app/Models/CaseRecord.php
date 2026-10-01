<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CaseRecord extends Model
{
    protected $table = 'complaints';

    protected $primaryKey = 'complaint_id';

    protected $guarded = [];

    protected $casts = [
        'submitted_at' => 'datetime',
        'original_case_date' => 'datetime',
        'reformation_started_at' => 'datetime',
        'reformation_referred_at' => 'datetime',
        'reformation_completed_at' => 'datetime',
    ];

    public static function getStatuses(): array
    {
        return [
            'Under Investigation',
            'Returned for Revision',
            'Rejected',
            'Resolved',
            'Reformation in Progress',
            'Reformation Completed',
            'Escalated',
            'Archived',
        ];
    }

    public static function listCases(array $filters = [])
    {
        return static::query()
            ->when($filters['status'] ?? null, fn (Builder $query, $value) => $query->where('status', $value))
            ->when($filters['classification'] ?? null, fn (Builder $query, $value) => $query->where('case_classification', $value))
            ->when($filters['case_number'] ?? null, fn (Builder $query, $value) => $query->where('case_number', 'like', '%' . $value . '%'))
            ->when($filters['student_name'] ?? null, fn (Builder $query, $value) => $query->where('complainant_name', 'like', '%' . $value . '%'))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $value) => $query->where('submitted_at', '>=', $value . ' 00:00:00'))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $value) => $query->where('submitted_at', '<=', $value . ' 23:59:59'))
            ->when($filters['month'] ?? null, fn (Builder $query, $value) => $query->whereMonth('submitted_at', $value))
            ->when($filters['year'] ?? null, fn (Builder $query, $value) => $query->whereYear('submitted_at', $value))
            ->when($filters['assigned_coordinator_account_id'] ?? null, fn (Builder $query, $value) => $query->where('assigned_coordinator_account_id', $value))
            ->when($filters['assigned_reformation_coordinator_account_id'] ?? null, fn (Builder $query, $value) => $query->where('assigned_reformation_coordinator_account_id', $value))
            ->when(empty($filters['include_archived']), fn (Builder $query) => $query->where('status', '!=', 'Archived'))
            ->where(fn (Builder $query) => $query->whereNull('case_source')->orWhere('case_source', '!=', 'Legacy'))
            ->when($filters['search'] ?? null, function (Builder $query, $value) {
                $like = '%' . $value . '%';
                $query->where(fn (Builder $query) => $query
                    ->where('case_number', 'like', $like)
                    ->orWhere('complainant_name', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhere('case_classification', 'like', $like));
            })
            ->orderByDesc('submitted_at')
            ->get();
    }

    public static function findCase($complaintId): ?static
    {
        return static::query()->find($complaintId);
    }

    public static function getClassifications(): array
    {
        return DB::table('complaints')
            ->whereNotNull('case_classification')
            ->distinct()
            ->orderBy('case_classification')
            ->pluck('case_classification')
            ->all();
    }

    public static function getRespondents($complaintId): array
    {
        return DB::table('complaint_respondents')
            ->where('complaint_id', $complaintId)
            ->orderBy('respondent_id')
            ->get()
            ->all();
    }

    public static function getWitnesses($complaintId): array
    {
        return DB::table('complaint_witnesses')->where('complaint_id', $complaintId)->get()->all();
    }

    public static function getEvidence($complaintId): array
    {
        return DB::table('complaint_evidence')->where('complaint_id', $complaintId)->get()->all();
    }

    public static function getHistory($complaintId): array
    {
        return DB::table('case_history')
            ->where('complaint_id', $complaintId)
            ->orderBy('created_at')
            ->orderBy('history_id')
            ->get()
            ->all();
    }
}
