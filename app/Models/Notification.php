<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Notification extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'notification_id';
    protected $guarded = [];
    protected $casts = ['is_read' => 'boolean', 'created_at' => 'datetime', 'read_at' => 'datetime'];
    private const STAFF_ROLES = ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
    private const HEAD_ROLES = ['head-of-sdru', 'sdru-head'];

    public static function resolveLink($link, $account = null): string
    {
        $path = ltrim(trim((string) $link), '/');
        if ($path === '') return '';
        $path = preg_replace('#^(?:web/views/)+#i', '', $path);
        $parts = parse_url($path);
        $route = $parts['path'] ?? $path;
        $query = $parts['query'] ?? '';
        $role = strtolower(str_replace(['_', ' '], '-', (string) (is_array($account) ? ($account['role'] ?? '') : $account)));
        $studentPaths = ['complaints/case_details.php', 'complaints/create.php', 'complaints/draft.php', 'complaints/my_cases.php', 'complaints/revise.php'];
        if ($role !== '' && $role !== 'student' && in_array($route, $studentPaths, true)) {
            if (preg_match('/(?:^|&)id=(\d+)/', $query, $match)) {
                $legacy = DB::table('complaints')->where('complaint_id', $match[1])->value('case_source') === 'Legacy';
                $route = $legacy ? 'legacy-cases/show.php' : 'cases/show.php';
                $query = 'id=' . $match[1];
            } else { $route = 'cases/'; $query = ''; }
        }
        return $query === '' ? $route : $route . '?' . $query;
    }

    public static function createForUser($accountId, $type, $title, $message, $link = null)
    {
        if (!$accountId) return null;
        try {
            $account = DB::table('accounts')->where('account_id', $accountId)->first(['account_id', 'role']);
            $resolved = self::resolveLink($link, (array) ($account ?? []));
            return static::query()->create([
                'account_id' => (int) $accountId, 'type' => $type, 'title' => $title, 'message' => $message,
                'link' => $resolved !== '' ? $resolved : null, 'is_read' => false, 'created_at' => now(),
            ]);
        } catch (\Throwable) { return null; }
    }

    public static function createForStaff($type, $title, $message, $link = null): void
    {
        foreach (self::accountsByRoles(self::STAFF_ROLES) as $accountId) self::createForUser($accountId, $type, $title, $message, $link);
    }

    public static function createForHeads($type, $title, $message, $link = null): void
    {
        foreach (self::accountsByRoles(self::HEAD_ROLES) as $accountId) self::createForUser($accountId, $type, $title, $message, $link);
    }

    public static function notifyNewMessage($recipientAccountId, $senderName, $link = null)
    {
        return self::createForUser($recipientAccountId, 'message_received', 'New Message Received', 'You received a new message from ' . $senderName . '.', $link);
    }

    public static function unreadCount($accountId): int { return (int) static::query()->where('account_id', $accountId)->where('is_read', false)->count(); }
    public static function recentForUser($accountId, $limit = 5): array { return static::query()->where('account_id', $accountId)->latest('created_at')->limit(max(0, (int) $limit))->get()->all(); }
    public static function allForUser($accountId): array { return static::query()->where('account_id', $accountId)->latest('created_at')->get()->all(); }

    public static function filteredForUser($accountId, array $filters = []): array
    {
        return static::query()->where('account_id', $accountId)
            ->when(($filters['search'] ?? '') !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', '%' . $filters['search'] . '%')->orWhere('message', 'like', '%' . $filters['search'] . '%')->orWhere('type', 'like', '%' . $filters['search'] . '%')))
            ->when(($filters['read'] ?? '') === 'unread', fn ($q) => $q->where('is_read', false))
            ->when(($filters['read'] ?? '') === 'read', fn ($q) => $q->where('is_read', true))
            ->latest('created_at')->get()->all();
    }

    public static function markAsRead($notificationId, $accountId): bool { return static::query()->whereKey($notificationId)->where('account_id', $accountId)->update(['is_read' => true, 'read_at' => now()]) >= 0; }
    public static function belongsToAccount($notificationId, $accountId): bool { return static::query()->whereKey($notificationId)->where('account_id', $accountId)->exists(); }
    public static function markAllAsRead($accountId): bool { static::query()->where('account_id', $accountId)->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]); return true; }

    private static function accountsByRoles(array $roles): array
    {
        $normalized = array_map(fn ($role) => strtolower(str_replace(['_', ' '], '-', $role)), $roles);
        return DB::table('accounts')->where('status', 'active')->whereIn(DB::raw("LOWER(REPLACE(REPLACE(role, '_', '-'), ' ', '-'))"), $normalized)->pluck('account_id')->all();
    }
}
