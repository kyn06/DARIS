<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CaseUpdate extends Model
{
    protected $table = 'case_updates';
    protected $primaryKey = 'update_id';
    protected $guarded = [];
    public const TYPES = [
        'additional_details' => 'Update Respondent Details', 'investigation_update' => 'Investigation Update',
        'additional_evidence' => 'Additional Evidence', 'clarification' => 'Clarification', 'warning' => 'Notice of Warning',
        'settlement' => 'Settlement', 'agreement' => 'Agreement', 'administrative' => 'Administrative Update', 'other' => 'Other',
    ];

    public static function updateTypes(): array { return self::TYPES; }
    public static function stages(): array { return ['Archived' => 'Post-Archive Update', 'Resolved' => 'Post-Resolution Update']; }
    public static function stageLabel($status): string { return self::stages()[$status] ?? 'Case Update'; }

    public static function forCase($complaintId): array
    {
        return DB::table('case_updates as u')->leftJoin('accounts as author', 'u.author_account_id', '=', 'author.account_id')
            ->where('u.complaint_id', $complaintId)->orderByDesc('u.created_at')->orderByDesc('u.update_id')
            ->select('u.*', 'author.first_name as author_first_name', 'author.last_name as author_last_name', 'author.role as author_role')->get()->all();
    }

    public static function attachments($updateId): array
    {
        return DB::table('complaint_evidence')->where('update_id', $updateId)->orderByDesc('uploaded_at')->orderByDesc('evidence_id')->get()->all();
    }

    public static function attachmentsForCase($complaintId): array
    {
        return DB::table('complaint_evidence')->where('complaint_id', $complaintId)->whereNotNull('update_id')
            ->orderByDesc('update_id')->orderByDesc('uploaded_at')->orderByDesc('evidence_id')->get()->all();
    }

    public static function add($complaintId, $authorAccountId, $updateType, $details, $statusSnapshot, array $files): int
    {
        return DB::transaction(function () use ($complaintId, $authorAccountId, $updateType, $details, $statusSnapshot, $files) {
            $now = now();
            $id = DB::table('case_updates')->insertGetId([
                'complaint_id' => $complaintId, 'author_account_id' => $authorAccountId, 'update_type' => $updateType,
                'details' => $details, 'case_status_snapshot' => $statusSnapshot, 'created_at' => $now,
            ], 'update_id');
            foreach ($files as $file) {
                DB::table('complaint_evidence')->insert([
                    'complaint_id' => $complaintId, 'update_id' => $id,
                    'original_filename' => $file['original_filename'], 'stored_filename' => $file['stored_filename'],
                    'file_path' => $file['file_path'], 'mime_type' => $file['mime_type'], 'file_size' => $file['file_size'],
                    'uploaded_at' => $now, 'doc_type' => strtolower(pathinfo((string) $file['original_filename'], PATHINFO_EXTENSION)),
                ]);
            }
            return (int) $id;
        });
    }
}
