<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Hearing extends Model
{
    protected $table = 'hearings';
    protected $primaryKey = 'hearing_id';
    protected $guarded = [];
    protected $casts = ['hearing_datetime' => 'datetime'];

    public static function getStatuses(): array { return ['Scheduled', 'Cancelled', 'Completed']; }

    public static function listHearings(?array $user = null): array
    {
        return static::joined()->when($user && self::roleKey($user) === 'coordinator', fn ($q) => $q->where('c.assigned_coordinator_account_id', $user['account_id']))
            ->orderByDesc('h.hearing_datetime')->get()->all();
    }

    public static function getUpcoming($limit = 5): array
    {
        return static::joined()->where('h.status', 'Scheduled')->where('h.hearing_datetime', '>=', now())
            ->orderBy('h.hearing_datetime')->limit(max(0, (int) $limit))->get()->all();
    }

    public static function getSchedulableCases(?array $user = null): array
    {
        return DB::table('complaints')->where('status', 'Under Investigation')
            ->when($user && self::roleKey($user) === 'coordinator', fn ($q) => $q->where('assigned_coordinator_account_id', $user['account_id']))
            ->orderByDesc('submitted_at')->get(['complaint_id', 'case_number', 'complainant_name', 'case_classification', 'status'])->all();
    }

    public static function isSchedulableCase($complaintId, ?array $user = null): bool
    {
        return DB::table('complaints')->where('complaint_id', $complaintId)->where('status', 'Under Investigation')
            ->when($user && self::roleKey($user) === 'coordinator', fn ($q) => $q->where('assigned_coordinator_account_id', $user['account_id']))->exists();
    }

    public static function findHearing($hearingId): ?object { return static::joined()->where('h.hearing_id', $hearingId)->first(); }

    public static function forComplaint($complaintId): array
    {
        return static::joined()->where('h.complaint_id', $complaintId)->orderByDesc('h.hearing_datetime')->get()->all();
    }

    public static function schedule(array $data)
    {
        $hearing = static::query()->create($data);
        self::notifyHearingChange((int) $hearing->complaint_id, 'scheduled', (string) $hearing->hearing_datetime);
        return $hearing->toArray();
    }

    public static function updateHearing($hearingId, array $data)
    {
        $hearing = static::query()->find($hearingId);
        if (!$hearing) return null;
        $hearing->fill($data)->save();
        self::notifyHearingChange((int) $hearing->complaint_id, 'updated', (string) ($data['hearing_datetime'] ?? $hearing->hearing_datetime));
        return $hearing->fresh()->toArray();
    }

    public static function updateStatus($hearingId, $status): bool
    {
        $hearing = static::query()->find($hearingId);
        if (!$hearing) return false;
        $hearing->status = $status;
        $hearing->save();
        if (in_array($status, ['Cancelled', 'Completed'], true)) self::notifyHearingChange((int) $hearing->complaint_id, strtolower($status), (string) $hearing->hearing_datetime);
        return true;
    }

    public static function forRespondent($accountId): array
    {
        return static::respondentQuery($accountId)->orderByDesc('h.hearing_datetime')->get()->all();
    }

    public static function getUpcomingForRespondent($accountId, $limit = 5): array
    {
        return static::respondentQuery($accountId)->where('h.status', 'Scheduled')->where('h.hearing_datetime', '>=', now())
            ->orderBy('h.hearing_datetime')->limit(max(0, (int) $limit))->get()->all();
    }

    private static function joined()
    {
        return DB::table('hearings as h')->join('complaints as c', 'h.complaint_id', '=', 'c.complaint_id')
            ->select('h.*', 'c.case_number', 'c.complainant_name', 'c.case_classification');
    }

    private static function respondentQuery($accountId)
    {
        return DB::table('hearings as h')->join('complaints as c', 'h.complaint_id', '=', 'c.complaint_id')
            ->join('complaint_respondents as r', 'r.complaint_id', '=', 'c.complaint_id')->where('r.account_id', $accountId)
            ->where(fn ($q) => $q->whereNull('c.case_source')->orWhere('c.case_source', '<>', 'Legacy'))
            ->whereNotNull('c.respondent_released_at')->select('h.*', 'c.case_number')->distinct();
    }

    private static function notifyHearingChange($complaintId, $verb, $scheduleText = ''): void
    {
        try {
            $case = CaseRecord::query()->find($complaintId);
            if (!$case) return;
            $when = $scheduleText ? ' for ' . date('M d, Y h:i A', strtotime($scheduleText)) : '';
            $accounts = DB::table('complaint_respondents')->where('complaint_id', $complaintId)->whereNotNull('account_id')->pluck('account_id');
            foreach ($accounts as $accountId) Notification::createForUser($accountId, 'hearing_updated', 'Hearing ' . ucfirst($verb),
                'A hearing' . $when . ' on case ' . $case->case_number . ' was ' . $verb . '.', 'respondent/case_show.php?id=' . $complaintId);
        } catch (\Throwable) {
        }
    }

    private static function roleKey(array $user): string { return strtolower(str_replace(['_', ' '], '-', $user['role'] ?? '')); }
}
