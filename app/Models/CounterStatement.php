<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CounterStatement extends Model
{
    protected $table = 'counter_statements';
    protected $primaryKey = 'counter_statement_id';
    protected $guarded = [];
    protected $casts = ['submitted_at' => 'datetime', 'forwarded_at' => 'datetime'];

    public static function ensureDraftVersionColumn(): bool { return true; }

    public static function findOwn($counterStatementId, $accountId): ?object
    {
        return DB::table('counter_statements as cs')->join('complaint_respondents as r', 'r.respondent_id', '=', 'cs.respondent_id')
            ->join('complaints as c', 'c.complaint_id', '=', 'cs.complaint_id')->where('cs.counter_statement_id', $counterStatementId)
            ->where('cs.respondent_account_id', $accountId)->select('cs.*', 'r.full_name as respondent_full_name', 'r.complaint_id',
                'c.case_number', 'c.submitted_by_account_id', 'c.assigned_coordinator_account_id', 'c.assigned_reformation_coordinator_account_id', 'c.case_source')->first();
    }

    public static function forRespondentCase($complaintId, $respondentId): ?object
    {
        return DB::table('counter_statements as cs')->join('complaint_respondents as r', 'r.respondent_id', '=', 'cs.respondent_id')
            ->where('cs.complaint_id', $complaintId)->where('cs.respondent_id', $respondentId)
            ->orderByDesc('cs.counter_statement_id')->select('cs.*', 'r.full_name as respondent_full_name')->first();
    }

    public static function forCase($complaintId): array
    {
        return DB::table('counter_statements as cs')->join('complaint_respondents as r', 'r.respondent_id', '=', 'cs.respondent_id')
            ->leftJoin('accounts as acct', 'acct.account_id', '=', 'cs.respondent_account_id')->where('cs.complaint_id', $complaintId)
            ->orderByDesc('cs.counter_statement_id')->select('cs.*', 'r.full_name as respondent_full_name', 'acct.first_name as account_first_name', 'acct.last_name as account_last_name')->get()->all();
    }

    public static function attachments($id): array { return DB::table('complaint_evidence')->where('counter_statement_id', $id)->orderByDesc('uploaded_at')->orderByDesc('evidence_id')->get()->all(); }

    public static function addAttachment($complaintId, $counterStatementId, array $file): bool
    {
        DB::table('complaint_evidence')->insert([
            'complaint_id' => $complaintId, 'counter_statement_id' => $counterStatementId,
            'original_filename' => $file['original_filename'], 'stored_filename' => $file['stored_filename'],
            'file_path' => $file['file_path'], 'mime_type' => $file['mime_type'], 'file_size' => $file['file_size'],
            'uploaded_at' => now(), 'doc_type' => strtolower(pathinfo((string) $file['original_filename'], PATHINFO_EXTENSION)),
            'storage_provider' => $file['storage_provider'] ?? 'local', 'drive_file_id' => $file['drive_file_id'] ?? null,
            'drive_web_view_link' => $file['drive_web_view_link'] ?? null,
        ]);
        return true;
    }

    public static function removeAttachment($evidenceId, $counterStatementId, $respondentAccountId): bool
    {
        $statement = static::query()->whereKey($counterStatementId)->where('respondent_account_id', $respondentAccountId)->where('status', 'Draft')->exists();
        return $statement && DB::table('complaint_evidence')->where('evidence_id', $evidenceId)->where('counter_statement_id', $counterStatementId)->delete() > 0;
    }

    public static function ensureDraft($complaintId, $respondentId, $respondentAccountId): ?object
    {
        return DB::transaction(function () use ($complaintId, $respondentId, $respondentAccountId) {
            $existing = static::query()->where('complaint_id', $complaintId)->where('respondent_id', $respondentId)->lockForUpdate()->first();
            if ($existing) return $existing->status === 'Draft' ? $existing : null;
            $id = static::query()->insertGetId(['complaint_id' => $complaintId, 'respondent_id' => $respondentId,
                'respondent_account_id' => $respondentAccountId, 'content' => '', 'status' => 'Draft', 'created_at' => now(), 'updated_at' => now()]);
            return static::query()->find($id);
        });
    }

    public static function saveDraft($id, $accountId, $content): bool { return static::query()->whereKey($id)->where('respondent_account_id', $accountId)->where('status', 'Draft')->update(['content' => $content, 'updated_at' => now()]) > 0; }

    public static function saveDraftVersioned($id, $accountId, $content, $expectedVersion): array
    {
        $updated = static::query()->whereKey($id)->where('respondent_account_id', $accountId)->where('status', 'Draft')->where('draft_version', $expectedVersion)
            ->update(['content' => $content, 'draft_version' => DB::raw('draft_version + 1'), 'updated_at' => now()]);
        if (!$updated) return ['status' => 'conflict', 'version' => (int) (static::query()->whereKey($id)->value('draft_version') ?? 0)];
        return ['status' => 'saved', 'version' => (int) $expectedVersion + 1, 'updated_at' => now()->toDateTimeString()];
    }

    public static function submit($id, $accountId)
    {
        $updated = static::query()->whereKey($id)->where('respondent_account_id', $accountId)->where('status', 'Draft')
            ->update(['status' => 'Submitted', 'submitted_at' => DB::raw('COALESCE(submitted_at, NOW())'), 'updated_at' => now()]);
        return $updated ? static::query()->find($id) : false;
    }

    public static function returnForRevision($id, $accountId): bool { return static::query()->whereKey($id)->where('status', 'Submitted')->update(['status' => 'Draft', 'updated_at' => now()]) > 0; }
    public static function respondentAccountId($id): ?object { return static::query()->whereKey($id)->first(['respondent_account_id', 'complaint_id']); }

    public static function markCoordinatorAction($id, $action, $accountId): bool
    {
        $query = static::query()->whereKey($id)->where('status', 'Submitted');
        if ($action === 'proceed_to_investigation') $query->where(fn ($q) => $q->whereNull('coordinator_action')->orWhere('coordinator_action', 'forwarded_to_complainant'));
        else $query->whereNull('coordinator_action');
        $data = ['coordinator_action' => $action, 'coordinator_action_by_account_id' => $accountId, 'coordinator_action_at' => now(), 'updated_at' => now()];
        if ($action === 'forwarded_to_complainant') $data['forwarded_at'] = now();
        return $query->update($data) > 0;
    }

    public static function forwardedForComplaint($complaintId): ?object
    {
        return DB::table('counter_statements as cs')->join('complaint_respondents as r', 'r.respondent_id', '=', 'cs.respondent_id')
            ->where('cs.complaint_id', $complaintId)->where('cs.status', 'Submitted')->whereIn('cs.coordinator_action', ['forwarded_to_complainant', 'proceed_to_investigation'])
            ->whereNotNull('cs.forwarded_at')->orderByDesc('cs.counter_statement_id')->select('cs.*', 'r.full_name as respondent_full_name')->first();
    }

    public static function saveComplaintResponse($id, $content): bool
    {
        return static::query()->whereKey($id)->where('coordinator_action', 'forwarded_to_complainant')->whereNull('complaint_response_submitted_at')
            ->update(['complaint_response_content' => $content, 'complaint_response_updated_at' => now()]) > 0;
    }

    public static function submitComplaintResponse($id, $content): bool
    {
        return static::query()->whereKey($id)->where('coordinator_action', 'forwarded_to_complainant')->whereNull('complaint_response_submitted_at')
            ->update(['complaint_response_content' => $content, 'complaint_response_submitted_at' => now(), 'complaint_response_updated_at' => now()]) > 0;
    }
}
