<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use App\Services\FileUploadService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** Post-resolution / post-archive updates added to a case by staff. */
class CaseUpdate extends Model
{
    use QueriesRows;

    protected $table = 'case_updates';
    protected $primaryKey = 'update_id';
    protected $guarded = [];
    public $timestamps = false;

    public const TYPES = [
        'additional_details' => 'Update Respondent Details',
        'investigation_update' => 'Investigation Update',
        'additional_evidence' => 'Additional Evidence',
        'clarification' => 'Clarification',
        'warning' => 'Notice of Warning',
        'settlement' => 'Settlement',
        'agreement' => 'Agreement',
        'administrative' => 'Administrative Update',
        'other' => 'Other',
    ];

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_account_id', 'account_id');
    }

    public static function updateTypes(): array
    {
        return self::TYPES;
    }

    public static function forCase($complaintId): array
    {
        return static::selectRows('SELECT u.*, author.first_name AS author_first_name,
                       author.last_name AS author_last_name, author.role AS author_role
                FROM case_updates u
                LEFT JOIN accounts author ON u.author_account_id = author.account_id
                WHERE u.complaint_id = ?
                ORDER BY u.created_at DESC, u.update_id DESC', [(int) $complaintId]);
    }

    public static function stages(): array
    {
        return ['Archived' => 'Post-Archive Update', 'Resolved' => 'Post-Resolution Update'];
    }

    public static function stageLabel($status): string
    {
        return self::stages()[$status] ?? 'Case Update';
    }

    public static function attachments($updateId): array
    {
        return static::selectRows('SELECT * FROM complaint_evidence WHERE update_id = ? ORDER BY uploaded_at DESC, evidence_id DESC', [(int) $updateId]);
    }

    public static function attachmentsForCase($complaintId): array
    {
        return static::selectRows('SELECT * FROM complaint_evidence
                WHERE complaint_id = ? AND update_id IS NOT NULL
                ORDER BY update_id DESC, uploaded_at DESC, evidence_id DESC', [(int) $complaintId]);
    }

    public static function add($complaintId, $authorAccountId, $updateType, $details, $statusSnapshot, array $files): int
    {
        return DB::transaction(function () use ($complaintId, $authorAccountId, $updateType, $details, $statusSnapshot, $files) {
            $createdAt = now()->format('Y-m-d H:i:s');
            $updateId = static::insertRow('case_updates', [
                'complaint_id' => (int) $complaintId,
                'author_account_id' => (int) $authorAccountId,
                'update_type' => $updateType,
                'details' => $details,
                'case_status_snapshot' => $statusSnapshot,
                'created_at' => $createdAt,
            ]);

            foreach ($files as $file) {
                DB::table('complaint_evidence')->insert([
                    'complaint_id' => (int) $complaintId,
                    'update_id' => $updateId,
                    'original_filename' => $file['original_filename'],
                    'stored_filename' => $file['stored_filename'],
                    'file_path' => $file['file_path'],
                    'mime_type' => $file['mime_type'],
                    'file_size' => (int) $file['file_size'],
                    'uploaded_at' => $createdAt,
                    'doc_type' => strtolower(pathinfo((string) $file['original_filename'], PATHINFO_EXTENSION)),
                ] + FileUploadService::trackingColumns($file));
            }

            return $updateId;
        });
    }
}
