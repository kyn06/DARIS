<?php

namespace App\Helpers;

use App\Services\SecuritySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class Security
{
    public const LOGOUT_FLAG = 'sicms:logged-out';

    public static function noStoreHeaders(?Response $response = null): ?Response
    {
        if (!$response) return null;
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, s-maxage=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        $response->headers->set('Surrogate-Control', 'no-store');
        return $response;
    }

    public static function isAuthenticated(): bool { return Auth::check(); }
    public static function loginUrl(): string { return route('auth.login'); }
    public static function redirectToLogin(): RedirectResponse { return redirect()->route('auth.login'); }

    public static function requireAuthenticatedPage(?Request $request = null): bool|RedirectResponse
    {
        return Auth::check() ? true : self::redirectToLogin();
    }

    public static function destroySession(bool $clearSiteData = true): void
    {
        Auth::logout();
        $request = request();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($clearSiteData) {
            self::clearSiteDataCache();
        }
    }

    public static function startSession(array $options = []): bool
    {
        // Laravel starts and configures the session through its middleware.
        return request()->hasSession();
    }

    public static function clearSiteDataCache(): bool
    {
        if (!headers_sent()) {
            header('Clear-Site-Data: "cache"');
            return true;
        }
        return false;
    }

    public static function ensureCsrfToken(): string
    {
        return request()->session()->token();
    }

    public static function csrfToken(): string
    {
        return request()->session()->token();
    }

    /** Hidden token field under the name the DARIS forms and scripts read ("csrf_token"). */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }

    public static function validateCsrfToken($token): bool
    {
        return is_string($token) && $token !== '' && hash_equals((string) request()->session()->token(), $token);
    }

    /** CSRF is enforced by the ValidateCsrfToken middleware on every POST. */
    public static function requireCsrfToken(): void
    {
    }

    public static function normalizeRole($role): string
    {
        return strtolower(str_replace(['_', ' '], '-', (string) $role));
    }

    public static function loginAttemptKey($email, ?Request $request = null): string
    {
        $request ??= request();
        return 'login:' . hash('sha256', strtolower(trim((string) $email)) . '|' . ($request->ip() ?? 'unknown'));
    }

    public static function isLoginLocked($email): bool
    {
        $settings = SecuritySettings::get();
        return $settings['login_lockout_enabled']
            && RateLimiter::tooManyAttempts(self::loginAttemptKey($email), (int) $settings['login_max_attempts']);
    }
    public static function loginLockRemaining($email): int { return RateLimiter::availableIn(self::loginAttemptKey($email)); }
    public static function recordFailedLogin($email): void
    {
        $settings = SecuritySettings::get();
        if ($settings['login_lockout_enabled']) {
            RateLimiter::hit(self::loginAttemptKey($email), (int) $settings['login_lockout_minutes'] * 60);
        }
    }
    public static function clearLoginAttempts($email): void { RateLimiter::clear(self::loginAttemptKey($email)); }

    public static function strongPasswordErrors($password): array
    {
        $password = (string) $password;
        $errors = [];
        if (strlen($password) < 12) $errors[] = 'Password must be at least 12 characters.';
        if (!preg_match('/[A-Z]/', $password)) $errors[] = 'Password must include an uppercase letter.';
        if (!preg_match('/[a-z]/', $password)) $errors[] = 'Password must include a lowercase letter.';
        if (!preg_match('/\d/', $password)) $errors[] = 'Password must include a number.';
        if (!preg_match('/[^A-Za-z0-9]/', $password)) $errors[] = 'Password must include a special character.';
        return $errors;
    }
}
