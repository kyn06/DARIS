<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use App\Services\FileUploadService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** One logged reformation session for a case. */
class ReformationRecord extends Model
{
    use QueriesRows;

    protected $table = 'reformation_records';
    protected $primaryKey = 'reformation_record_id';
    protected $guarded = [];
    public $timestamps = false;

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_account_id', 'account_id');
    }

    /** Columns are created by migration; kept for callers of the original API. */
    public static function ensureColumns(): bool
    {
        return true;
    }

    public static function forCase($complaintId): array
    {
        return static::selectRows('SELECT r.*, coordinator.first_name AS coordinator_first_name,
                       coordinator.last_name AS coordinator_last_name, coordinator.role AS coordinator_role
                FROM reformation_records r
                LEFT JOIN accounts coordinator ON r.coordinator_account_id = coordinator.account_id
                WHERE r.complaint_id = ?
                ORDER BY r.progress_date DESC, r.reformation_record_id DESC', [(int) $complaintId]);
    }

    public static function attachments($recordId): array
    {
        return static::selectRows('SELECT * FROM complaint_evidence
             WHERE reformation_record_id = ?
             ORDER BY uploaded_at DESC, evidence_id DESC', [(int) $recordId]);
    }

    /** $participantId: the reformation participant this session is for (their progress is updated). */
    public static function add($complaintId, $coordinatorAccountId, $activityName, $progressDate, $attendance, $progressStatus, $remarks, $nextSessionDate, array $files, ?int $participantId = null): int
    {
        return DB::transaction(function () use ($complaintId, $coordinatorAccountId, $activityName, $progressDate, $attendance, $progressStatus, $remarks, $nextSessionDate, $files, $participantId) {
            $createdAt = now()->format('Y-m-d H:i:s');
            $recordId = static::insertRow('reformation_records', [
                'complaint_id' => (int) $complaintId,
                'participant_id' => $participantId,
                'coordinator_account_id' => (int) $coordinatorAccountId,
                'activity' => trim((string) $activityName) !== '' ? $activityName : 'Reformation Session',
                'progress_date' => trim((string) $progressDate) !== '' ? $progressDate : now()->format('Y-m-d'),
                'attendance' => trim((string) $attendance) !== '' ? $attendance : 'Attended',
                'progress_status' => trim((string) $progressStatus) !== '' ? $progressStatus : 'Ongoing',
                'remarks' => trim((string) $remarks),
                'next_session_date' => trim((string) $nextSessionDate) !== '' ? $nextSessionDate : null,
                'created_at' => $createdAt,
            ]);
            if ($participantId) ReformationParticipant::recordProgress($participantId, (string) $progressStatus, (string) $remarks);

            foreach ($files as $file) {
                DB::table('complaint_evidence')->insert([
                    'complaint_id' => (int) $complaintId,
                    'reformation_record_id' => $recordId,
                    'original_filename' => $file['original_filename'],
                    'stored_filename' => $file['stored_filename'],
                    'file_path' => $file['file_path'],
                    'mime_type' => $file['mime_type'],
                    'file_size' => (int) $file['file_size'],
                    'uploaded_at' => $createdAt,
                    'doc_type' => strtolower(pathinfo((string) $file['original_filename'], PATHINFO_EXTENSION)),
                ] + FileUploadService::trackingColumns($file));
            }

            return $recordId;
        });
    }
}
