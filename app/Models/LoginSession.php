<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginSession extends Model
{
    protected $table = 'login_sessions';
    protected $primaryKey = 'session_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['last_login_at' => 'datetime', 'last_seen_at' => 'datetime', 'revoked_at' => 'datetime'];

    public static function register($accountId, $sessionId, $userAgent, $ipAddress)
    {
        return static::query()->updateOrCreate(['session_id' => $sessionId], [
            'account_id' => (int) $accountId,
            'device_type' => static::deviceType($userAgent),
            'ip_address' => $ipAddress,
            'user_agent' => substr((string) $userAgent, 0, 255),
            'last_login_at' => now(), 'last_seen_at' => now(), 'revoked_at' => null,
        ]);
    }

    public static function touchSession($sessionId): bool
    {
        return static::query()->whereKey($sessionId)->whereNull('revoked_at')->update(['last_seen_at' => now()]) > 0;
    }

    public static function ensureCurrent($accountId, $sessionId, $userAgent, $ipAddress): bool
    {
        static::register($accountId, $sessionId, $userAgent, $ipAddress);
        return true;
    }

    public static function forAccount($accountId, $currentSessionId): array
    {
        return static::query()->where('account_id', $accountId)->whereNull('revoked_at')
            ->orderByRaw('session_id = ? DESC', [$currentSessionId])->orderByDesc('last_seen_at')->get()
            ->map(function (self $session) use ($currentSessionId) { $session->is_current = $session->session_id === $currentSessionId; return $session->toArray(); })->all();
    }

    public static function revoke($sessionId, $accountId): bool
    {
        return static::query()->whereKey($sessionId)->where('account_id', $accountId)->whereNull('revoked_at')->update(['revoked_at' => now()]) > 0;
    }

    private static function deviceType($userAgent): string
    {
        $agent = strtolower((string) $userAgent);
        if (str_contains($agent, 'mobile') || str_contains($agent, 'android') || str_contains($agent, 'iphone')) return 'Mobile device';
        if (str_contains($agent, 'tablet') || str_contains($agent, 'ipad')) return 'Tablet';
        return 'Desktop browser';
    }
}
