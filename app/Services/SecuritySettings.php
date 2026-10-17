<?php

namespace App\Services;

use App\Helpers\GoogleAuth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class SecuritySettings
{
    private static ?array $cached = null;

    private const KEYS = [
        'google_signin_enabled' => 'security_google_signin_enabled',
        'google_authorized_domains' => 'security_google_authorized_domains',
        'login_lockout_enabled' => 'security_login_lockout_enabled',
        'login_max_attempts' => 'security_login_max_attempts',
        'login_lockout_minutes' => 'security_login_lockout_minutes',
    ];

    public static function get(): array
    {
        if (self::$cached !== null) return self::$cached;

        $defaults = [
            'google_signin_enabled' => GoogleAuth::isConfigured(),
            'google_authorized_domains' => implode(', ', self::configuredGoogleDomains()),
            'login_lockout_enabled' => true,
            'login_max_attempts' => 5,
            'login_lockout_minutes' => 15,
        ];

        try {
            if (!Schema::hasTable('system_settings')) return self::$cached = $defaults;
            $stored = DB::table('system_settings')
                ->whereIn('setting_key', array_values(self::KEYS))
                ->pluck('setting_value', 'setting_key')
                ->all();
        } catch (Throwable) {
            return self::$cached = $defaults;
        }

        foreach (self::KEYS as $name => $key) {
            if (!array_key_exists($key, $stored)) continue;
            $value = (string) $stored[$key];
            if (str_ends_with($name, '_enabled')) {
                $defaults[$name] = $value === '1';
            } elseif (in_array($name, ['login_max_attempts', 'login_lockout_minutes'], true)) {
                $defaults[$name] = max(1, (int) $value);
            } else {
                $defaults[$name] = $value;
            }
        }

        return self::$cached = $defaults;
    }

    public static function googleDomains(): array
    {
        $settings = self::get();
        $domains = self::normalizeDomains(explode(',', (string) $settings['google_authorized_domains']));
        return $domains !== [] ? $domains : self::configuredGoogleDomains();
    }

    public static function save(array $values): void
    {
        if (!Schema::hasTable('system_settings')) {
            throw new RuntimeException('System settings storage is unavailable.');
        }

        $now = now()->format('Y-m-d H:i:s');
        DB::transaction(function () use ($values, $now): void {
            foreach (self::KEYS as $name => $key) {
                DB::table('system_settings')->updateOrInsert(
                    ['setting_key' => $key],
                    ['setting_value' => (string) $values[$name], 'updated_at' => $now]
                );
            }
        });
        self::$cached = $values;
    }

    public static function configuredGoogleDomains(): array
    {
        $config = config('services.google', []);
        $domains = (array) ($config['hosted_domains'] ?? []);
        $single = trim((string) ($config['hosted_domain'] ?? ''));
        if ($single !== '') $domains[] = $single;
        $domains = array_merge($domains, (array) ($config['testing_google_domains'] ?? []));
        return self::normalizeDomains($domains);
    }

    private static function normalizeDomains(array $domains): array
    {
        $normalized = [];
        foreach ($domains as $domain) {
            $domain = strtolower(trim((string) $domain));
            $domain = ltrim($domain, '@');
            if ($domain !== '' && filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                $normalized[] = $domain;
            }
        }
        return array_values(array_unique($normalized));
    }
}
