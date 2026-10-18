<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

class AuditLog extends Model
{
    use QueriesRows;

    protected $table = 'audit_logs';
    protected $primaryKey = 'audit_log_id';
    protected $guarded = [];
    public $timestamps = false;

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_id', 'account_id');
    }

    /**
     * Records staff actions and authenticated-user screenshot/print attempts;
     * a null/absent user is recorded as "System".
     */
    public static function record($user, $action, $description): ?array
    {
        try {
            $accountId = null;
            $userName = 'System';
            $userRole = 'System';

            if ($user instanceof Model) {
                $user = $user->toArray();
            } elseif (is_object($user)) {
                $user = get_object_vars($user);
            }

            if (is_array($user)) {
                $accountId = isset($user['account_id']) ? (int) $user['account_id'] : null;
                $userName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['email'] ?? 'User');
                $userRole = $user['role'] ?? 'User';

                $roleKey = strtolower(str_replace(['_', ' '], '-', trim((string) $userRole)));
                $allowedRoles = ['admin', 'sysad', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
                $isPortalCaptureAttempt = in_array($roleKey, ['student', 'employee', 'private-individual'], true)
                    && in_array($action, ['Screenshot Attempt', 'Print Attempt'], true);

                if (!in_array($roleKey, $allowedRoles, true) && !$isPortalCaptureAttempt) {
                    return null;
                }
            }

            $request = app()->runningInConsole() ? null : request();

            return static::createRow([
                'account_id' => $accountId,
                'user_name' => $userName,
                'user_role' => $userRole,
                'action' => $action,
                'description' => $description,
                'ip_address' => $request ? ($request->header('X-Forwarded-For') ?: $request->ip()) : null,
                'user_agent' => $request ? substr((string) $request->userAgent(), 0, 255) : '',
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    public static function filters(array $input): array
    {
        return [
            'search' => trim((string) ($input['search'] ?? '')),
            'account_id' => (int) ($input['account_id'] ?? 0),
            'role' => trim((string) ($input['role'] ?? '')),
            'action' => trim((string) ($input['action'] ?? '')),
            'date_from' => self::dateValue($input['date_from'] ?? ''),
            'date_to' => self::dateValue($input['date_to'] ?? ''),
            'page' => max(1, (int) ($input['page'] ?? 1)),
        ];
    }

    public static function listLogs(array $filters, $perPage = 25): array
    {
        [$where, $params] = self::whereClause($filters);
        $params[] = (int) $perPage;
        $params[] = ((int) ($filters['page'] ?? 1) - 1) * (int) $perPage;

        return self::fetchAll("SELECT *
                FROM audit_logs
                $where
                ORDER BY created_at DESC, audit_log_id DESC
                LIMIT ? OFFSET ?", $params);
    }

    public static function countLogs(array $filters): int
    {
        [$where, $params] = self::whereClause($filters);
        $rows = self::fetchAll("SELECT COUNT(*) AS total FROM audit_logs $where", $params);

        return (int) ($rows[0]['total'] ?? 0);
    }

    public static function filterOptions(): array
    {
        return [
            'users' => self::fetchAll('SELECT DISTINCT account_id, user_name
                                       FROM audit_logs
                                       WHERE account_id IS NOT NULL
                                       ORDER BY user_name'),
            'roles' => self::singleColumn("SELECT DISTINCT user_role FROM audit_logs WHERE user_role IS NOT NULL AND user_role <> '' ORDER BY user_role"),
            'actions' => self::singleColumn('SELECT DISTINCT action FROM audit_logs ORDER BY action'),
        ];
    }

    public static function exportRows(array $filters): array
    {
        [$where, $params] = self::whereClause($filters);

        return self::fetchAll("SELECT *
                               FROM audit_logs
                               $where
                               ORDER BY created_at DESC, audit_log_id DESC
                               LIMIT 1000", $params);
    }

    private static function whereClause(array $filters): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = "(user_name LIKE ? OR user_role LIKE ?
                        OR REPLACE(REPLACE(user_role, '-', ' '), '_', ' ') LIKE ?
                        OR action LIKE ? OR description LIKE ? OR ip_address LIKE ? OR user_agent LIKE ?
                        OR DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') LIKE ?
                        OR DATE_FORMAT(created_at, '%b %d, %Y %h:%i %p') LIKE ?)";
            array_push($params, ...array_fill(0, 9, '%' . $filters['search'] . '%'));
        }
        if (!empty($filters['account_id'])) { $where[] = 'account_id = ?'; $params[] = (int) $filters['account_id']; }
        if (!empty($filters['role'])) { $where[] = 'user_role = ?'; $params[] = $filters['role']; }
        if (!empty($filters['action'])) { $where[] = 'action = ?'; $params[] = $filters['action']; }
        if (!empty($filters['date_from'])) { $where[] = 'created_at >= ?'; $params[] = $filters['date_from'] . ' 00:00:00'; }
        if (!empty($filters['date_to'])) { $where[] = 'created_at <= ?'; $params[] = $filters['date_to'] . ' 23:59:59'; }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    private static function fetchAll(string $sql, array $params = []): array
    {
        try {
            return static::selectRows($sql, $params);
        } catch (Throwable) {
            return [];
        }
    }

    private static function singleColumn(string $sql): array
    {
        return array_map(static fn (array $row) => reset($row), self::fetchAll($sql));
    }

    private static function dateValue($value): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value) ? (string) $value : '';
    }
}
