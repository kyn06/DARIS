<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    protected $primaryKey = 'audit_log_id';
    protected $guarded = [];

    public static function record($user, $action, $description)
    {
        $user = is_object($user) ? get_object_vars($user) : (array) $user;
        $role = (string) ($user['role'] ?? 'System');
        $key = strtolower(str_replace(['_', ' '], '-', trim($role)));
        $allowed = ['admin', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head', 'respondent'];
        if (isset($user['role']) && !in_array($key, $allowed, true) && !($key === 'student' && $action === 'Screenshot Attempt')) return null;
        try {
            return static::query()->create([
                'account_id' => $user['account_id'] ?? null,
                'user_name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['email'] ?? 'System'),
                'user_role' => $role, 'action' => $action, 'description' => $description,
                'ip_address' => request()->ip(), 'user_agent' => substr((string) request()->userAgent(), 0, 255),
            ]);
        } catch (\Throwable) { return null; }
    }

    public static function filters(array $input): array
    {
        return ['search' => trim($input['search'] ?? ''), 'account_id' => (int) ($input['account_id'] ?? 0),
            'role' => trim($input['role'] ?? ''), 'action' => trim($input['action'] ?? ''),
            'date_from' => self::dateValue($input['date_from'] ?? ''), 'date_to' => self::dateValue($input['date_to'] ?? ''),
            'page' => max(1, (int) ($input['page'] ?? 1))];
    }

    private static function filtered(array $filters)
    {
        return static::query()->when($filters['search'] ?? '', fn ($q, $v) => $q->where(fn ($q) => $q->where('user_name', 'like', "%$v%")
            ->orWhere('user_role', 'like', "%$v%")->orWhere('action', 'like', "%$v%")->orWhere('description', 'like', "%$v%")
            ->orWhere('ip_address', 'like', "%$v%") ->orWhere('user_agent', 'like', "%$v%")))
            ->when($filters['account_id'] ?? 0, fn ($q, $v) => $q->where('account_id', $v))
            ->when($filters['role'] ?? '', fn ($q, $v) => $q->where('user_role', $v))
            ->when($filters['action'] ?? '', fn ($q, $v) => $q->where('action', $v))
            ->when($filters['date_from'] ?? '', fn ($q, $v) => $q->where('created_at', '>=', $v . ' 00:00:00'))
            ->when($filters['date_to'] ?? '', fn ($q, $v) => $q->where('created_at', '<=', $v . ' 23:59:59'));
    }

    public static function listLogs(array $filters, $perPage = 25): array { return self::filtered($filters)->orderByDesc('created_at')->orderByDesc('audit_log_id')->offset(((int) ($filters['page'] ?? 1) - 1) * $perPage)->limit($perPage)->get()->all(); }
    public static function countLogs(array $filters): int { return self::filtered($filters)->count(); }
    public static function exportRows(array $filters): array { return self::filtered($filters)->orderByDesc('created_at')->orderByDesc('audit_log_id')->limit(1000)->get()->all(); }
    public static function filterOptions(): array { return ['users' => DB::table('audit_logs')->select('account_id', 'user_name')->whereNotNull('account_id')->distinct()->orderBy('user_name')->get()->all(), 'roles' => DB::table('audit_logs')->whereNotNull('user_role')->distinct()->orderBy('user_role')->pluck('user_role')->all(), 'actions' => DB::table('audit_logs')->distinct()->orderBy('action')->pluck('action')->all()]; }

    private static function dateValue($value): string
    {
        $value = trim((string) $value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }
}
