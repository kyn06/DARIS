<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReformationRecord extends Model
{
    protected $table = 'reformation_records';
    protected $primaryKey = 'reformation_record_id';
    protected $guarded = [];
    protected $casts = ['progress_date' => 'date', 'next_session_date' => 'date'];

    public static function ensureColumns(): bool { return true; }

    public static function forCase($complaintId): array
    {
        return DB::table('reformation_records as r')->leftJoin('accounts as coordinator', 'r.coordinator_account_id', '=', 'coordinator.account_id')
            ->where('r.complaint_id', $complaintId)->orderByDesc('r.progress_date')->orderByDesc('r.reformation_record_id')
            ->select('r.*', 'coordinator.first_name as coordinator_first_name', 'coordinator.last_name as coordinator_last_name', 'coordinator.role as coordinator_role')->get()->all();
    }

    public static function attachments($recordId): array
    {
        return DB::table('complaint_evidence')->where('reformation_record_id', $recordId)->orderByDesc('uploaded_at')->orderByDesc('evidence_id')->get()->all();
    }

    public static function add($complaintId, $coordinatorAccountId, $activityName, $progressDate, $attendance, $progressStatus, $remarks, $nextSessionDate, array $files): int
    {
        return DB::transaction(function () use ($complaintId, $coordinatorAccountId, $activityName, $progressDate, $attendance, $progressStatus, $remarks, $nextSessionDate, $files) {
            $now = now();
            $id = DB::table('reformation_records')->insertGetId([
                'complaint_id' => $complaintId, 'coordinator_account_id' => $coordinatorAccountId,
                'activity' => trim((string) $activityName) !== '' ? $activityName : 'Reformation Session',
                'progress_date' => trim((string) $progressDate) !== '' ? $progressDate : $now->toDateString(),
                'attendance' => trim((string) $attendance) !== '' ? $attendance : 'Attended',
                'progress_status' => trim((string) $progressStatus) !== '' ? $progressStatus : 'Ongoing',
                'remarks' => trim((string) $remarks), 'next_session_date' => trim((string) $nextSessionDate) ?: null, 'created_at' => $now,
            ], 'reformation_record_id');
            foreach ($files as $file) {
                DB::table('complaint_evidence')->insert([
                    'complaint_id' => $complaintId, 'reformation_record_id' => $id,
                    'original_filename' => $file['original_filename'], 'stored_filename' => $file['stored_filename'],
                    'file_path' => $file['file_path'], 'mime_type' => $file['mime_type'], 'file_size' => $file['file_size'],
                    'uploaded_at' => $now, 'doc_type' => strtolower(pathinfo((string) $file['original_filename'], PATHINFO_EXTENSION)),
                ]);
            }
            return (int) $id;
        });
    }
}
