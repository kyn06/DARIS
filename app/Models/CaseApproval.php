<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CaseApproval extends Model
{
    protected $table = 'case_approvals';
    protected $primaryKey = 'approval_id';
    protected $guarded = [];
    protected $casts = ['payload' => 'array', 'reviewed_at' => 'datetime'];

    public static function ensureSchema(): bool { return true; }
    public static function statuses(): array { return ['Pending', 'Approved', 'Rejected', 'Superseded']; }
    public static function statusLabel($status): string { return (string) $status; }
    public static function isSuperseded(array $approval): bool { return ($approval['status'] ?? '') === 'Superseded'; }

    public static function pendingForHead(): array { return DB::table('case_approvals as a')->join('complaints as c', 'c.complaint_id', '=', 'a.complaint_id')->where('a.status', 'Pending')->orderBy('a.created_at')->select('a.*', 'c.case_number')->get()->all(); }
    public static function supersededForHead($limit = 20): array { return static::query()->where('status', 'Superseded')->orderByDesc('approval_id')->limit(max(0, (int) $limit))->get()->all(); }

    public static function findForCase($approvalId, $complaintId): ?object
    {
        return DB::table('case_approvals as a')->join('complaints as c', 'c.complaint_id', '=', 'a.complaint_id')
            ->where('a.approval_id', $approvalId)->where('a.complaint_id', $complaintId)->select('a.*', 'c.case_number')->first();
    }
    public static function findPendingForCaseAction($complaintId, $requestedBy, $actionType): ?object { return static::query()->where('complaint_id', $complaintId)->where('requested_by_account_id', $requestedBy)->where('action_type', $actionType)->where('status', 'Pending')->latest('approval_id')->first(); }
    public static function findLatestForCaseAction($complaintId, $actionType): ?object { return static::query()->where('complaint_id', $complaintId)->where('action_type', $actionType)->latest('approval_id')->first(); }
    public static function findLatestForRequester($complaintId, $requestedBy): ?object { return static::query()->where('complaint_id', $complaintId)->where('requested_by_account_id', $requestedBy)->latest('approval_id')->first(); }
    public static function findPendingForRequester($complaintId, $requestedBy): ?object { return static::query()->where('complaint_id', $complaintId)->where('requested_by_account_id', $requestedBy)->where('status', 'Pending')->latest('approval_id')->first(); }
    public static function findPendingForCase($complaintId): array { return static::query()->where('complaint_id', $complaintId)->where('status', 'Pending')->orderByDesc('approval_id')->get()->all(); }

    public static function lockForReview($approvalId): ?object
    {
        return DB::transaction(fn () => static::query()->whereKey($approvalId)->where('status', 'Pending')->lockForUpdate()->first());
    }

    public static function createForCase($complaintId, $requestedBy, $actionType, $actionLabel, array $payload)
    {
        return static::query()->create(['complaint_id' => $complaintId, 'requested_by_account_id' => $requestedBy,
            'action_type' => $actionType, 'action_label' => $actionLabel, 'payload' => $payload, 'status' => 'Pending']);
    }

    public static function decide($approvalId, $reviewedBy, $status, $remarks = null): bool
    {
        return static::query()->whereKey($approvalId)->where('status', 'Pending')->update([
            'status' => $status, 'reviewed_by_account_id' => $reviewedBy, 'review_remarks' => $remarks, 'reviewed_at' => now(),
        ]) > 0;
    }

    public static function markSuperseded($approvalId, $reviewedBy, $reasonCode, $message): bool
    {
        return static::query()->whereKey($approvalId)->where('status', 'Pending')->update([
            'status' => 'Superseded', 'reviewed_by_account_id' => $reviewedBy, 'review_remarks' => $message,
            'stale_reason_code' => $reasonCode, 'reviewed_at' => now(),
        ]) > 0;
    }

    public static function newerRequestExists($complaintId, $actionType, $approvalId): bool
    {
        return static::query()->where('complaint_id', $complaintId)->where('action_type', $actionType)->where('approval_id', '>', $approvalId)->exists();
    }

    public static function description(array $approval): string
    {
        return (string) ($approval['action_label'] ?? $approval['action_type'] ?? 'Case approval request');
    }

    public static function findLatestRejectedForRequester($complaintId, $requestedBy): ?object
    {
        return static::query()->where('complaint_id', $complaintId)->where('requested_by_account_id', $requestedBy)
            ->where('status', 'Rejected')->whereIn('action_type', ['reformation_report_submit', 'reformation_closure', 'reformation_completed'])->latest('approval_id')->first();
    }

    public static function forCase($complaintId): array
    {
        return DB::table('case_approvals as a')->leftJoin('accounts as reviewer', 'reviewer.account_id', '=', 'a.reviewed_by_account_id')
            ->leftJoin('accounts as requester', 'requester.account_id', '=', 'a.requested_by_account_id')->where('a.complaint_id', $complaintId)->orderByDesc('a.approval_id')
            ->select('a.*', 'reviewer.first_name as reviewer_first_name', 'reviewer.last_name as reviewer_last_name', 'requester.first_name as requester_first_name', 'requester.last_name as requester_last_name')->get()->all();
    }
}
