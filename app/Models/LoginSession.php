<?php

namespace App\Models;

use App\Helpers\GeoLocation;
use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Throwable;

/** Devices signed in to an account (Settings > Login Sessions). */
class LoginSession extends Model
{
    use QueriesRows;

    protected $table = 'login_sessions';
    protected $primaryKey = 'session_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_id', 'account_id');
    }

    public static function register($accountId, $sessionId, $userAgent, $ipAddress): bool
    {
        return self::ensureCurrent($accountId, $sessionId, $userAgent, $ipAddress);
    }

    public static function touchSession($sessionId): bool
    {
        try {
            DB::table('login_sessions')->where('session_id', (string) $sessionId)->whereNull('revoked_at')
                ->update(['last_seen_at' => now()->format('Y-m-d H:i:s')]);
            return true;
        } catch (Throwable) {
            // Session activity tracking is best effort; a read-only session table
            // must not prevent the Settings page from loading.
            return false;
        }
    }

    public static function ensureCurrent($accountId, $sessionId, $userAgent, $ipAddress): bool
    {
        $now = now()->format('Y-m-d H:i:s');
        $userAgent = (string) $userAgent;

        try {
            DB::table('login_sessions')->upsert([[
                'session_id' => (string) $sessionId,
                'account_id' => (int) $accountId,
                'device_type' => self::deviceType($userAgent),
                'ip_address' => (string) $ipAddress,
                'location' => GeoLocation::forIp((string) $ipAddress),
                'user_agent' => substr($userAgent, 0, 255),
                'last_login_at' => $now,
                'last_seen_at' => $now,
                'revoked_at' => null,
            ]], ['session_id'], ['account_id', 'device_type', 'ip_address', 'location', 'user_agent', 'last_seen_at', 'revoked_at']);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function isRevoked($sessionId): bool
    {
        return DB::table('login_sessions')->where('session_id', (string) $sessionId)->whereNotNull('revoked_at')->exists();
    }

    public static function forAccount($accountId, $currentSessionId): array
    {
        return static::selectRows('SELECT *, session_id = ? AS is_current FROM login_sessions WHERE account_id = ? AND revoked_at IS NULL ORDER BY is_current DESC, last_seen_at DESC',
            [(string) $currentSessionId, (int) $accountId]);
    }

    public static function revoke($sessionId, $accountId): bool
    {
        return DB::table('login_sessions')->where('session_id', (string) $sessionId)->where('account_id', (int) $accountId)
            ->whereNull('revoked_at')->update(['revoked_at' => now()->format('Y-m-d H:i:s')]) > 0;
    }

    /** Destroys another device's server-side session so a revoked login cannot continue. */
    public static function destroyPhpSession($sessionId): bool
    {
        $sessionId = (string) $sessionId;
        if ($sessionId === '' || $sessionId === Session::getId()) return false;

        try {
            return (bool) Session::getHandler()->destroy($sessionId);
        } catch (Throwable) {
            return false;
        }
    }

    private static function deviceType($userAgent): string
    {
        $agent = strtolower((string) $userAgent);
        if (str_contains($agent, 'mobile') || str_contains($agent, 'android') || str_contains($agent, 'iphone')) return 'Mobile device';
        if (str_contains($agent, 'tablet') || str_contains($agent, 'ipad')) return 'Tablet';
        return 'Desktop browser';
    }
}
