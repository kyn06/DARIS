<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Counter statements submitted by respondents on a case.
 *
 * A statement belongs to exactly one respondent (complaint_respondents.respondent_id)
 * and one respondent account. `status` is 'Draft' (editable) or 'Submitted'
 * (locked); a coordinator may return a submitted statement to 'Draft'.
 */
class CounterStatement extends Model
{
    use QueriesRows;

    protected $table = 'counter_statements';
    protected $primaryKey = 'counter_statement_id';
    protected $guarded = [];

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }

    public function respondentAccount(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondent_account_id', 'account_id');
    }

    /** The draft_version column is created by migration. */
    public static function ensureDraftVersionColumn(): bool
    {
        return true;
    }

    /* Full statement incl. complainant/case auth columns for access checks. */
    public static function findOwn($counterStatementId, $accountId): ?array
    {
        return static::selectRow('SELECT cs.*, r.full_name AS respondent_full_name, r.complaint_id,
                       c.case_number, c.submitted_by_account_id,
                       c.assigned_coordinator_account_id,
                       c.assigned_reformation_coordinator_account_id,
                       c.case_source
                FROM counter_statements cs
                INNER JOIN complaint_respondents r ON r.respondent_id = cs.respondent_id
                INNER JOIN complaints c ON c.complaint_id = cs.complaint_id
                WHERE cs.counter_statement_id = ? AND cs.respondent_account_id = ?
                LIMIT 1', [(int) $counterStatementId, (int) $accountId]);
    }

    /* Latest statement for a respondent's link to a case (or null). */
    public static function forRespondentCase($complaintId, $respondentId): ?array
    {
        return static::selectRow('SELECT cs.*, r.full_name AS respondent_full_name
                FROM counter_statements cs
                INNER JOIN complaint_respondents r ON r.respondent_id = cs.respondent_id
                WHERE cs.complaint_id = ? AND cs.respondent_id = ?
                ORDER BY cs.counter_statement_id DESC
                LIMIT 1', [(int) $complaintId, (int) $respondentId]);
    }

    /* Every statement on a case (staff view), newest first. */
    public static function forCase($complaintId): array
    {
        return static::selectRows('SELECT cs.*, r.full_name AS respondent_full_name,
                       acct.first_name AS account_first_name, acct.last_name AS account_last_name
                FROM counter_statements cs
                INNER JOIN complaint_respondents r ON r.respondent_id = cs.respondent_id
                LEFT JOIN accounts acct ON acct.account_id = cs.respondent_account_id
                WHERE cs.complaint_id = ?
                ORDER BY cs.counter_statement_id DESC', [(int) $complaintId]);
    }

    public static function attachments($counterStatementId): array
    {
        return static::selectRows('SELECT * FROM complaint_evidence WHERE counter_statement_id = ? AND removed_at IS NULL ORDER BY uploaded_at DESC, evidence_id DESC', [(int) $counterStatementId]);
    }

    public static function addAttachment($complaintId, $counterStatementId, array $file): bool
    {
        try {
            DB::table('complaint_evidence')->insert([
                'complaint_id' => (int) $complaintId,
                'counter_statement_id' => (int) $counterStatementId,
                'original_filename' => $file['original_filename'],
                'stored_filename' => $file['stored_filename'],
                'file_path' => $file['file_path'],
                'mime_type' => $file['mime_type'],
                'file_size' => (int) $file['file_size'],
                'uploaded_at' => now()->format('Y-m-d H:i:s'),
                'doc_type' => strtolower(pathinfo((string) $file['original_filename'], PATHINFO_EXTENSION)),
                'storage_provider' => (string) ($file['storage_provider'] ?? 'local'),
                'drive_file_id' => $file['drive_file_id'] ?? null,
                'drive_web_view_link' => $file['drive_web_view_link'] ?? null,
            ]);
        } catch (Throwable $exception) {
            throw new RuntimeException('Unable to save the evidence attachment record.', 0, $exception);
        }

        return true;
    }

    /* Remove an attachment from a Draft statement owned by the given account. */
    public static function removeAttachment($evidenceId, $counterStatementId, $respondentAccountId): bool
    {
        $row = static::selectRow('SELECT e.file_path, cs.status
             FROM complaint_evidence e
             INNER JOIN counter_statements cs ON cs.counter_statement_id = e.counter_statement_id
             WHERE e.evidence_id = ? AND e.counter_statement_id = ? AND cs.respondent_account_id = ?
             LIMIT 1', [(int) $evidenceId, (int) $counterStatementId, (int) $respondentAccountId]);
        if (!$row || $row['status'] !== 'Draft') return false;

        // An attachment that was part of a submitted version is kept (marked removed), not deleted.
        if (DB::table('submission_versions')->where('subject_type', SubmissionVersion::COUNTER_STATEMENT)->where('subject_id', (int) $counterStatementId)->exists()) {
            return DB::table('complaint_evidence')->where('evidence_id', (int) $evidenceId)->where('counter_statement_id', (int) $counterStatementId)
                ->whereNull('removed_at')->update(['removed_at' => now()->format('Y-m-d H:i:s'), 'removed_by_account_id' => (int) $respondentAccountId]) > 0;
        }
        $deleted = DB::table('complaint_evidence')->where('evidence_id', (int) $evidenceId)
            ->where('counter_statement_id', (int) $counterStatementId)->delete();
        if ($deleted <= 0) return false;

        \App\Services\FileUploadService::deleteStoredFile((string) $row['file_path']);

        return true;
    }

    /* Draft-or-later for a respondent link; creates the row on first access. */
    public static function ensureDraft($complaintId, $respondentId, $respondentAccountId): ?array
    {
        $existing = self::forRespondentCase($complaintId, $respondentId);
        if ($existing && $existing['status'] === 'Draft') {
            return $existing;
        }
        if ($existing && $existing['status'] !== 'Draft') {
            return null;
        }

        $now = now()->format('Y-m-d H:i:s');
        try {
            DB::table('counter_statements')->insert([
                'complaint_id' => (int) $complaintId,
                'respondent_id' => (int) $respondentId,
                'respondent_account_id' => (int) $respondentAccountId,
                'content' => '',
                'status' => 'Draft',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (Throwable) {
            return null;
        }

        return self::forRespondentCase($complaintId, $respondentId);
    }

    /* Save Draft / final submission text. Bumps draft_version so an older auto-save still queued in another tab cannot overwrite it. */
    public static function saveDraft($counterStatementId, $respondentAccountId, $content): bool
    {
        return DB::table('counter_statements')->where('counter_statement_id', (int) $counterStatementId)
            ->where('respondent_account_id', (int) $respondentAccountId)->where('status', 'Draft')
            ->update(['content' => $content, 'draft_version' => DB::raw('draft_version + 1'), 'updated_at' => now()->format('Y-m-d H:i:s')]) > 0;
    }

    public static function saveDraftVersioned($counterStatementId, $respondentAccountId, $content, $expectedVersion): array
    {
        try {
            $affected = DB::update("UPDATE counter_statements
                 SET content = ?, draft_version = draft_version + 1, updated_at = NOW()
                 WHERE counter_statement_id = ? AND respondent_account_id = ? AND status = 'Draft' AND draft_version = ?",
                [$content, (int) $counterStatementId, (int) $respondentAccountId, (int) $expectedVersion]);
        } catch (Throwable) {
            return ['status' => 'error'];
        }

        if ($affected !== 1) {
            $current = static::findRow($counterStatementId);
            return ['status' => 'conflict', 'version' => (int) ($current['draft_version'] ?? 0)];
        }

        return ['status' => 'saved', 'version' => (int) $expectedVersion + 1, 'updated_at' => now()->format('Y-m-d H:i:s')];
    }

    public static function submit($counterStatementId, $respondentAccountId)
    {
        return DB::transaction(function () use ($counterStatementId, $respondentAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            $updated = DB::update("UPDATE counter_statements
                 SET status = 'Submitted', submitted_at = COALESCE(submitted_at, ?), updated_at = ?
                 WHERE counter_statement_id = ? AND respondent_account_id = ? AND status = 'Draft'",
                [$now, $now, (int) $counterStatementId, (int) $respondentAccountId]);
            if ($updated <= 0) return false;

            // Each formal submission is a read-only version; a resubmission records the revision request it answers.
            $statement = static::findRow($counterStatementId);
            $request = !empty($statement['revision_requested_at']) ? [
                'requested_by_account_id' => (int) ($statement['revision_requested_by_account_id'] ?? 0) ?: null,
                'requested_by' => (string) (DB::table('accounts')->where('account_id', (int) ($statement['revision_requested_by_account_id'] ?? 0))
                    ->selectRaw("TRIM(CONCAT(first_name, ' ', last_name)) AS name")->value('name') ?? ''),
                'requested_at' => $statement['revision_requested_at'],
                'official_remarks' => (string) ($statement['revision_official_remarks'] ?? ''),
            ] : null;
            SubmissionVersion::record(SubmissionVersion::COUNTER_STATEMENT, (int) $statement['complaint_id'], (int) $counterStatementId, (int) $respondentAccountId, $request, $now);

            return $statement;
        });
    }

    /*
     * Staff action: send a submitted statement back to Draft for revision, with the
     * official reason shown to the respondent. Only while it awaits the coordinator's
     * decision: once Continue Investigation / Forward to Complainant is recorded it stays.
     * The submitted text is kept as a version first, so editing the draft never loses it.
     */
    public static function returnForRevision($counterStatementId, $respondentAccountId = null, string $officialRemarks = '', ?int $actorAccountId = null): bool
    {
        return DB::transaction(function () use ($counterStatementId, $officialRemarks, $actorAccountId) {
            $statement = static::findRow($counterStatementId);
            if (!$statement || $statement['status'] !== 'Submitted' || !empty($statement['coordinator_action'])) return false;
            SubmissionVersion::ensureBaseline(SubmissionVersion::COUNTER_STATEMENT, (int) $statement['complaint_id'], (int) $counterStatementId,
                (int) $statement['respondent_account_id'], $statement['submitted_at'] ?? null);
            $now = now()->format('Y-m-d H:i:s');

            return DB::table('counter_statements')->where('counter_statement_id', (int) $counterStatementId)->where('status', 'Submitted')
                ->whereNull('coordinator_action')
                ->update(['status' => 'Draft', 'updated_at' => $now, 'revision_official_remarks' => trim($officialRemarks) ?: null,
                    'revision_requested_by_account_id' => $actorAccountId, 'revision_requested_at' => $now]) > 0;
        });
    }

    public static function respondentAccountId($counterStatementId): ?array
    {
        return static::selectRow('SELECT respondent_account_id, complaint_id FROM counter_statements WHERE counter_statement_id = ? LIMIT 1', [(int) $counterStatementId]);
    }

    /*
     * Coordinator decision on a submitted counter-statement: 'proceed_to_investigation'
     * or 'forwarded_to_complainant'. Recorded once per statement; a statement forwarded
     * for a response may later be advanced to investigation.
     */
    public static function markCoordinatorAction($counterStatementId, $action, $accountId): bool
    {
        $now = now()->format('Y-m-d H:i:s');
        $allowed = ($action === 'proceed_to_investigation')
            ? "(coordinator_action IS NULL OR coordinator_action = 'forwarded_to_complainant')"
            : 'coordinator_action IS NULL';

        return DB::update("UPDATE counter_statements
             SET coordinator_action = ?,
                 coordinator_action_by_account_id = ?,
                 coordinator_action_at = ?,
                 forwarded_at = CASE WHEN ? = 'forwarded_to_complainant' THEN ? ELSE forwarded_at END,
                 updated_at = ?
             WHERE counter_statement_id = ? AND status = 'Submitted' AND $allowed",
            [$action, (int) $accountId, $now, $action, $now, $now, (int) $counterStatementId]) > 0;
    }

    /* The statement the coordinator forwarded to the complainant on a case, if any. */
    public static function forwardedForComplaint($complaintId): ?array
    {
        return static::selectRow("SELECT cs.*, r.full_name AS respondent_full_name
             FROM counter_statements cs
             INNER JOIN complaint_respondents r ON r.respondent_id = cs.respondent_id
             WHERE cs.complaint_id = ? AND cs.status = 'Submitted'
               AND cs.coordinator_action IN ('forwarded_to_complainant', 'proceed_to_investigation')
               AND cs.forwarded_at IS NOT NULL
             ORDER BY cs.counter_statement_id DESC
             LIMIT 1", [(int) $complaintId]);
    }

    /* Save a draft of the complainant's response to the forwarded statement. */
    public static function saveComplaintResponse($counterStatementId, $content): bool
    {
        return DB::table('counter_statements')->where('counter_statement_id', (int) $counterStatementId)
            ->where('coordinator_action', 'forwarded_to_complainant')->whereNull('complaint_response_submitted_at')
            ->update(['complaint_response_content' => $content, 'complaint_response_updated_at' => now()->format('Y-m-d H:i:s')]) > 0;
    }

    /* Submit the complainant's response (locks it; no further edits). */
    public static function submitComplaintResponse($counterStatementId, $content): bool
    {
        $now = now()->format('Y-m-d H:i:s');

        return DB::table('counter_statements')->where('counter_statement_id', (int) $counterStatementId)
            ->where('coordinator_action', 'forwarded_to_complainant')->whereNull('complaint_response_submitted_at')
            ->update(['complaint_response_content' => $content, 'complaint_response_submitted_at' => $now, 'complaint_response_updated_at' => $now]) > 0;
    }
}
