<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReformationReport extends Model
{
    protected $table = 'reformation_reports';
    protected $primaryKey = 'report_id';
    protected $guarded = [];

    public static function forCase($complaintId): array
    {
        return DB::table('reformation_reports as r')->leftJoin('accounts as coordinator', 'r.coordinator_account_id', '=', 'coordinator.account_id')
            ->where('r.complaint_id', $complaintId)->orderByDesc('r.created_at')->orderByDesc('r.report_id')
            ->select('r.*', 'coordinator.first_name as coordinator_first_name', 'coordinator.last_name as coordinator_last_name', 'coordinator.role as coordinator_role')->get()->all();
    }

    public static function add($complaintId, $coordinatorAccountId, $title, array $file): int
    {
        return (int) DB::table('reformation_reports')->insertGetId([
            'complaint_id' => $complaintId, 'coordinator_account_id' => $coordinatorAccountId, 'report_title' => $title,
            'original_filename' => $file['original_filename'], 'stored_filename' => $file['stored_filename'],
            'file_path' => $file['file_path'], 'mime_type' => $file['mime_type'], 'file_size' => $file['file_size'], 'created_at' => now(),
        ], 'report_id');
    }

    public static function find($reportId, $columns = ['*']): ?object
    {
        return DB::table('reformation_reports as r')->join('complaints as c', 'c.complaint_id', '=', 'r.complaint_id')
            ->where('r.report_id', $reportId)->select('r.*', 'c.case_number', 'c.status', 'c.submitted_by_account_id',
                'c.assigned_coordinator_account_id', 'c.assigned_reformation_coordinator_account_id', 'c.case_source')->first();
    }
}
