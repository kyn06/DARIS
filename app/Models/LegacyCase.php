<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LegacyCase extends Model
{
    public const SOURCE_ONLINE = 'Online Submission';
    public const SOURCE_LEGACY = 'Legacy';
    public const VIEW_ROLES = ['sdr-staff', 'sdru-staff', 'admin', 'head-of-sdru', 'coordinator', 'reformation-coordinator'];
    public const EDIT_ROLES = ['sdr-staff', 'sdru-staff'];
    public const ADD_ROLES = ['sdr-staff', 'sdru-staff'];
    public const APPROVE_ROLES = ['head-of-sdru', 'sdru-head'];
    public const REVIEW_PENDING = 'Pending Review';
    public const REVIEW_RETURNED = 'Returned for Revision';
    public const REVIEW_APPROVED = 'Approved';
    public const PENDING_APPROVAL = self::REVIEW_PENDING;
    public const CREATE_ACTION = 'legacy_case_create';

    protected $table = 'complaints';
    protected $primaryKey = 'complaint_id';

    public static function statuses(): array { return ['Under Investigation', 'Resolved', 'Escalated', 'Archived']; }
    public static function selectableStatuses(): array { return self::statuses(); }
    public static function canView(array $user): bool { return in_array(self::roleKey($user['role'] ?? ''), self::VIEW_ROLES, true); }
    public static function canEdit(array $user): bool { return in_array(self::roleKey($user['role'] ?? ''), self::EDIT_ROLES, true); }
    public static function canAdd(array $user): bool { return in_array(self::roleKey($user['role'] ?? ''), self::ADD_ROLES, true); }
    public static function canApprove(array $user): bool { return in_array(self::roleKey($user['role'] ?? ''), self::APPROVE_ROLES, true); }
    public static function roleKey($role): string { return strtolower(str_replace(['_', ' '], '-', (string) $role)); }

    public static function listCases(array $filters = [])
    {
        return CaseRecord::query()->where('case_source', self::SOURCE_LEGACY)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['classification'] ?? null, fn ($q, $v) => $q->where('case_classification', $v))
            ->when($filters['case_number'] ?? null, fn ($q, $v) => $q->where('case_number', 'like', '%' . $v . '%'))
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->whereYear(DB::raw('COALESCE(original_case_date, submitted_at)'), $v))
            ->orderByDesc(DB::raw('COALESCE(original_case_date, submitted_at)'))->get();
    }

    public static function find($complaintId, $columns = ['*'])
    {
        return CaseRecord::query()->whereKey($complaintId)->where('case_source', self::SOURCE_LEGACY)->first($columns);
    }

    public static function classifications(): array
    {
        return DB::table('complaints')->where('case_source', self::SOURCE_LEGACY)->whereNotNull('case_classification')
            ->distinct()->orderBy('case_classification')->pluck('case_classification')->all();
    }

    public static function statusCounts(array $filters = []): array
    {
        return DB::table('complaints')->where('case_source', self::SOURCE_LEGACY)
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->whereYear(DB::raw('COALESCE(original_case_date, submitted_at)'), $v))
            ->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->get()->all();
    }
}
