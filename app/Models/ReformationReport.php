<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A report file uploaded by the reformation coordinator for a case. */
class ReformationReport extends Model
{
    use QueriesRows;

    protected $table = 'reformation_reports';
    protected $primaryKey = 'report_id';
    protected $guarded = [];
    public $timestamps = false;

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }

    public static function forCase($complaintId): array
    {
        return static::selectRows('SELECT r.*, coordinator.first_name AS coordinator_first_name,
                       coordinator.last_name AS coordinator_last_name, coordinator.role AS coordinator_role,
                       p.full_name AS participant_name, p.participant_role
                FROM reformation_reports r
                LEFT JOIN accounts coordinator ON r.coordinator_account_id = coordinator.account_id
                LEFT JOIN reformation_participants p ON p.participant_id = r.participant_id AND p.complaint_id = r.complaint_id
                WHERE r.complaint_id = ?
                ORDER BY r.created_at DESC, r.report_id DESC', [(int) $complaintId]);
    }

    /** $participantId: the participant the report belongs to (two-participant cases); null for a case-level report. */
    public static function add($complaintId, $coordinatorAccountId, $title, array $file, ?int $participantId = null): int
    {
        return static::insertRow('reformation_reports', [
            'complaint_id' => (int) $complaintId,
            'participant_id' => $participantId,
            'coordinator_account_id' => (int) $coordinatorAccountId,
            'report_title' => $title,
            'original_filename' => $file['original_filename'],
            'stored_filename' => $file['stored_filename'],
            'file_path' => $file['file_path'],
            'mime_type' => $file['mime_type'],
            'file_size' => (int) $file['file_size'],
            'created_at' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public static function findReport($reportId): ?array
    {
        return static::selectRow('SELECT r.*, c.case_number, c.status,
                    c.submitted_by_account_id, c.assigned_coordinator_account_id,
                    c.assigned_reformation_coordinator_account_id, c.case_source
             FROM reformation_reports r
             INNER JOIN complaints c ON c.complaint_id = r.complaint_id
             WHERE r.report_id = ? LIMIT 1', [(int) $reportId]);
    }
}
