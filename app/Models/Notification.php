<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use App\Services\Mailer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Throwable;

class Notification extends Model
{
    use QueriesRows;

    protected $table = 'notifications';
    protected $primaryKey = 'notification_id';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['is_read' => 'boolean', 'created_at' => 'datetime', 'read_at' => 'datetime'];

    private const STAFF_ROLES = ['admin', 'sdr staff', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head', 'head of sdru'];
    private const HEAD_ROLES = ['head-of-sdru', 'sdru-head', 'head of sdru'];

    // Pages restricted to student accounts. A non-student recipient following one
    // of these is denied, so their link is redirected to the staff case page.
    private const STUDENT_ONLY_PATHS = [
        'complaints/case_details.php',
        'complaints/create.php',
        'complaints/draft.php',
        'complaints/my_cases.php',
        'complaints/revise.php',
    ];

    private static array $latestComplaintCache = [];
    private static array $legacyCaseCache = [];

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_id', 'account_id');
    }

    /**
     * Notification links are stored relative to the application root. Links saved
     * before clean URLs still carry the internal "web/views/" folder prefix, and
     * some rows were saved with the application base already attached, so both are
     * normalized here instead of rewriting historical rows.
     */
    /** Where clicking a notification takes this user (its page, or the notification list when it has no link). */
    public static function destinationUrl(array $notification, $account = null): string
    {
        $path = !empty($notification['link']) ? self::resolveLink($notification['link'], $account) : '';

        return $path !== '' ? url($path) : route('notifications.index');
    }

    public static function resolveLink($link, $account = null): string
    {
        $path = trim((string) $link);
        if ($path === '') {
            return '';
        }

        $path = ltrim($path, '/');
        $path = preg_replace('#^(?:web/views/)+#i', '', $path);

        $base = trim((string) (app()->runningInConsole() ? '' : request()->getBasePath()), '/');
        if ($base !== '' && stripos($path, $base . '/') === 0) {
            $path = substr($path, strlen($base) + 1);
        }
        foreach (['DARIS/', 'SICMS/', 'daris/'] as $legacyBase) {
            if (stripos($path, $legacyBase) === 0) {
                $path = substr($path, strlen($legacyBase));
            }
        }

        $query = '';
        $separator = strpos($path, '?');
        if ($separator !== false) {
            $query = substr($path, $separator + 1);
            $path = substr($path, 0, $separator);
        }

        $account = is_object($account) ? (array) (method_exists($account, 'toArray') ? $account->toArray() : $account) : $account;
        $role = strtolower(str_replace(['_', ' '], '-', (string) ($account['role'] ?? '')));
        $isPortalRole = in_array($role, ['student', 'employee', 'private-individual'], true);
        if ($role !== '' && !$isPortalRole && in_array($path, self::STUDENT_ONLY_PATHS, true)) {
            if (preg_match('/(?:^|&)id=(\d+)/', $query, $matches)) {
                $complaintId = (int) $matches[1];
                $path = self::isLegacyCase($complaintId) ? 'legacy-cases/show.php' : 'cases/show.php';
                $query = 'id=' . $complaintId;
            } else {
                $path = 'cases/';
                $query = '';
            }
        }

        // Staff case notifications used to store the PHP-style query URL. Send
        // coordinators to the clean thread route instead, preserving any other
        // notification query parameters such as an approval id.
        if ($role !== '' && !$isPortalRole && $path === 'cases/show.php'
            && preg_match('/(?:^|&)id=(\d+)(?:&|$)/', $query, $matches)) {
            $complaintId = (int) $matches[1];
            if (!self::isLegacyCase($complaintId)) {
                $path = 'cases/show/' . $complaintId;
                $query = trim(preg_replace('/(?:^|&)id=\d+/', '', $query), '&');
            }
        }

        // Submission confirmations saved before they carried a case id point at the
        // complaint form; send the student to their most recent case instead.
        if ($path === 'complaints/create.php' && $query === '' && $isPortalRole) {
            $latestComplaintId = self::latestComplaintId((int) ($account['account_id'] ?? 0));
            if ($latestComplaintId > 0) {
                $path = 'complaints/case_details.php';
                $query = 'id=' . $latestComplaintId;
            }
        }

        // Keep links written by older code readable while sending users to the
        // Laravel paths for these commonly used pages.
        $legacyPath = $path;
        $path = [
            'hearings/create.php' => 'hearings/create',
            'complaints/create.php' => 'complaints/create',
            'messages/index.php' => 'messages',
        ][$path] ?? $path;

        // Message notifications identify the other account with a query string
        // in older rows. Point them at the same thread URL used by the chat UI.
        if (in_array($legacyPath, ['messages/index.php', 'messages'], true)
            && preg_match('/(?:^|&)conversation_id=(\d+)(?:&|$)/', $query, $matches)) {
            $path = 'messages/t/' . (int) $matches[1];
            $query = trim(preg_replace('/(?:^|&)conversation_id=\d+/', '', $query), '&');
        }

        return $query === '' ? $path : $path . '?' . $query;
    }

    private static function latestComplaintId(int $accountId): int
    {
        if ($accountId <= 0) return 0;
        if (array_key_exists($accountId, self::$latestComplaintCache)) return self::$latestComplaintCache[$accountId];

        try {
            $id = (int) (DB::table('complaints')->where('submitted_by_account_id', $accountId)
                ->where('case_source', '<>', 'Legacy')->orderByDesc('complaint_id')->value('complaint_id') ?? 0);
        } catch (Throwable) {
            return 0;
        }

        return self::$latestComplaintCache[$accountId] = $id;
    }

    // Digitized historical cases live in the same table but are handled by the
    // Legacy Cases module, so their staff-facing page is a different one.
    private static function isLegacyCase(int $complaintId): bool
    {
        if ($complaintId <= 0) return false;
        if (array_key_exists($complaintId, self::$legacyCaseCache)) return self::$legacyCaseCache[$complaintId];

        try {
            $source = DB::table('complaints')->where('complaint_id', $complaintId)->value('case_source');
        } catch (Throwable) {
            return false;
        }

        return self::$legacyCaseCache[$complaintId] = strcasecmp((string) $source, 'Legacy') === 0;
    }

    private static function accountRole($accountId): ?array
    {
        try {
            $row = DB::table('accounts')->where('account_id', (int) $accountId)->first(['role']);
            return $row ? (array) $row : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function createForUser($accountId, $type, $title, $message, $link = null, bool $sendEmail = true): ?array
    {
        if (!$accountId) {
            return null;
        }

        try {
            $link = self::resolveLink($link, self::accountRole($accountId));
            if ($link === '') {
                $link = null;
            }

            $notification = static::createRow([
                'account_id' => (int) $accountId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'link' => $link,
                'is_read' => 0,
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]);

            if ($notification && $sendEmail) {
                self::sendEmailForNotification((int) $accountId, $title, $message, $link);
            }

            return $notification;
        } catch (Throwable) {
            return null;
        }
    }

    public static function createForStaff($type, $title, $message, $link = null): void
    {
        try {
            foreach (self::getAccountsByRoles(self::STAFF_ROLES) as $account) {
                self::createForUser($account['account_id'], $type, $title, $message, $link);
            }
        } catch (Throwable) {
        }
    }

    public static function createForHeads($type, $title, $message, $link = null): void
    {
        try {
            foreach (self::getAccountsByRoles(self::HEAD_ROLES) as $account) {
                self::createForUser($account['account_id'], $type, $title, $message, $link);
            }
        } catch (Throwable) {
        }
    }

    public static function notifyNewMessage($recipientAccountId, $senderName, $link = null): ?array
    {
        return self::createForUser($recipientAccountId, 'message_received', 'New Message Received',
            'You received a new message from ' . $senderName . '.', $link);
    }

    public static function unreadCount($accountId): int
    {
        try {
            return (int) DB::table('notifications')->where('account_id', (int) $accountId)->where('is_read', 0)->count();
        } catch (Throwable) {
            return 0;
        }
    }

    public static function recentForUser($accountId, $limit = 5): array
    {
        try {
            return static::selectRows('SELECT * FROM notifications WHERE account_id = ? ORDER BY created_at DESC LIMIT ?',
                [(int) $accountId, (int) $limit]);
        } catch (Throwable) {
            return [];
        }
    }

    public static function allForUser($accountId): array
    {
        try {
            return static::selectRows('SELECT * FROM notifications WHERE account_id = ? ORDER BY created_at DESC', [(int) $accountId]);
        } catch (Throwable) {
            return [];
        }
    }

    public static function filteredForUser($accountId, array $filters = []): array
    {
        $sql = 'SELECT * FROM notifications WHERE account_id = ?';
        $params = [(int) $accountId];
        if (($filters['search'] ?? '') !== '') {
            $sql .= ' AND (title LIKE ? OR message LIKE ? OR type LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (($filters['read'] ?? '') === 'unread') $sql .= ' AND is_read = 0';
        if (($filters['read'] ?? '') === 'read') $sql .= ' AND is_read = 1';
        $sql .= ' ORDER BY created_at DESC';

        return static::selectRows($sql, $params);
    }

    public static function markAsRead($notificationId, $accountId): bool
    {
        DB::table('notifications')->where('notification_id', (int) $notificationId)->where('account_id', (int) $accountId)
            ->update(['is_read' => 1, 'read_at' => now()->format('Y-m-d H:i:s')]);
        return true;
    }

    public static function belongsToAccount($notificationId, $accountId): bool
    {
        return DB::table('notifications')->where('notification_id', (int) $notificationId)->where('account_id', (int) $accountId)->exists();
    }

    public static function markAllAsRead($accountId): bool
    {
        DB::table('notifications')->where('account_id', (int) $accountId)->where('is_read', 0)
            ->update(['is_read' => 1, 'read_at' => now()->format('Y-m-d H:i:s')]);
        return true;
    }

    private static function sendEmailForNotification(int $accountId, $title, $message, $link = null): bool
    {
        try {
            $account = static::selectRow("SELECT email, first_name, last_name FROM accounts WHERE account_id = ? AND status = 'active' LIMIT 1", [$accountId]);
            if (!$account || empty($account['email'])) return false;

            $actionUrl = trim((string) $link);
            $actionUrl = $actionUrl !== '' ? Mailer::applicationUrl($actionUrl) : '';

            $name = trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? ''));
            $greeting = $name !== '' ? 'Dear ' . $name : 'Hello';
            $body = Mailer::noticeEmailBody($greeting, $message, $actionUrl, 'Open DARIS');

            return Mailer::send($account['email'], $title, $body);
        } catch (Throwable) {
            return false;
        }
    }

    private static function getAccountsByRoles(array $roles): array
    {
        $normalizedRoles = array_values(array_unique(array_map(fn ($role) => strtolower(str_replace(['_', ' '], '-', $role)), $roles)));
        $placeholders = implode(', ', array_fill(0, count($normalizedRoles), '?'));

        return static::selectRows("SELECT account_id FROM accounts WHERE status = 'active' AND LOWER(REPLACE(REPLACE(role, '_', '-'), ' ', '-')) IN ($placeholders)", $normalizedRoles);
    }
}
