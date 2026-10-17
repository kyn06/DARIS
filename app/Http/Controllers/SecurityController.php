<?php

namespace App\Http\Controllers;

use App\Helpers\Security;
use App\Helpers\GoogleAuth;
use App\Models\AuditLog;
use App\Services\SecuritySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class SecurityController extends Controller
{
    public function index(): View
    {
        $accountsByRole = [];
        $totalAccounts = 0;
        $activeAccounts = 0;
        $inactiveAccounts = 0;

        try {
            foreach (DB::table('accounts')
                ->selectRaw('role, status, COUNT(*) AS account_count')
                ->groupBy('role', 'status')
                ->get() as $account) {
                $role = Security::normalizeRole($account->role ?? '');
                $status = strtolower(trim((string) ($account->status ?? '')));
                $count = (int) $account->account_count;
                $accountsByRole[$role] = ($accountsByRole[$role] ?? 0) + $count;
                $totalAccounts += $count;
                if ($status === 'active') $activeAccounts += $count;
                else $inactiveAccounts += $count;
            }
        } catch (Throwable) {
            // Keep the page available and show zero values if the account store is unavailable.
        }

        $sessionWindowMinutes = max(1, (int) config('session.lifetime', 120));
        $activeSessions = [];
        $activeSessionCount = 0;
        try {
            if (Schema::hasTable('login_sessions')) {
                $sessionsQuery = DB::table('login_sessions')
                    ->whereNull('revoked_at')
                    ->where('last_seen_at', '>=', now()->subMinutes($sessionWindowMinutes)->format('Y-m-d H:i:s'));
                $activeSessionCount = (clone $sessionsQuery)->count();

                $activeSessions = DB::table('login_sessions')
                    ->leftJoin('accounts', 'accounts.account_id', '=', 'login_sessions.account_id')
                    ->whereNull('login_sessions.revoked_at')
                    ->where('login_sessions.last_seen_at', '>=', now()->subMinutes($sessionWindowMinutes)->format('Y-m-d H:i:s'))
                    ->orderByDesc('login_sessions.last_seen_at')
                    ->limit(10)
                    ->get([
                        'accounts.email', 'accounts.first_name', 'accounts.last_name',
                        'login_sessions.device_type', 'login_sessions.ip_address', 'login_sessions.last_seen_at',
                    ])->map(fn ($row) => (array) $row)->all();
            }
        } catch (Throwable) {
            $activeSessions = [];
            $activeSessionCount = 0;
        }

        $recentSignIns = [];
        try {
            if (Schema::hasTable('audit_logs')) {
                $recentSignIns = DB::table('audit_logs')
                    ->where('action', 'User Login')
                    ->orderByDesc('created_at')
                    ->limit(8)
                    ->get(['user_name', 'user_role', 'ip_address', 'user_agent', 'created_at'])
                    ->map(fn ($row) => (array) $row)->all();
            }
        } catch (Throwable) {
            $recentSignIns = [];
        }

        $roleRows = [
            ['label' => 'System Admin', 'description' => 'System and account administration', 'roles' => ['sysad']],
            ['label' => 'Head SDRU', 'description' => 'Case oversight and decisions', 'roles' => ['head-of-sdru', 'sdru-head']],
            ['label' => 'SDRU Coordinator', 'description' => 'Coordinates cases and hearings', 'roles' => ['coordinator']],
            ['label' => 'Reformation Coordinator', 'description' => 'Manages participant progress', 'roles' => ['reformation-coordinator']],
            ['label' => 'SDRU Staff', 'description' => 'Processes assigned cases', 'roles' => ['sdru-staff', 'sdr-staff', 'admin']],
            ['label' => 'Complainants', 'description' => 'Submits and tracks complaints', 'roles' => ['student', 'employee', 'private-individual']],
        ];
        foreach ($roleRows as &$roleRow) {
            $roleRow['count'] = array_sum(array_map(fn ($role) => $accountsByRole[$role] ?? 0, $roleRow['roles']));
        }
        unset($roleRow);

        $securitySettings = SecuritySettings::get();
        $googleConfigured = GoogleAuth::isConfigured();

        return view('security.index', [
            'pageTitle' => 'Security',
            'pageBreadcrumb' => 'System / Security',
            'pageDescription' => 'Review account access, authentication, and sign-in activity.',
            'totalAccounts' => $totalAccounts,
            'activeAccounts' => $activeAccounts,
            'inactiveAccounts' => $inactiveAccounts,
            'activeSessions' => $activeSessions,
            'activeSessionCount' => $activeSessionCount,
            'sessionWindowMinutes' => $sessionWindowMinutes,
            'recentSignIns' => $recentSignIns,
            'roleRows' => $roleRows,
            'googleConfigured' => $googleConfigured,
            'securitySettings' => $securitySettings,
            'settingsSuccess' => session('security_settings_success'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'google_authorized_domains' => ['required', 'string', 'max:500'],
            'login_max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'login_lockout_minutes' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        $domains = array_values(array_unique(array_filter(array_map(
            static fn ($domain) => strtolower(ltrim(trim($domain), '@')),
            explode(',', $validated['google_authorized_domains'])
        ))));
        foreach ($domains as $domain) {
            if (!filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                return back()->withInput()->withErrors(['google_authorized_domains' => 'Enter valid domains separated by commas.']);
            }
        }
        if ($domains === []) {
            return back()->withInput()->withErrors(['google_authorized_domains' => 'Enter at least one authorized domain.']);
        }

        $googleEnabled = $request->boolean('google_signin_enabled');
        if ($googleEnabled && !GoogleAuth::isConfigured()) {
            return back()->withInput()->withErrors(['google_signin_enabled' => 'Set Google OAuth credentials before enabling Google sign-in.']);
        }

        $values = [
            'google_signin_enabled' => $googleEnabled,
            'google_authorized_domains' => implode(', ', $domains),
            'login_lockout_enabled' => $request->boolean('login_lockout_enabled'),
            'login_max_attempts' => (int) $validated['login_max_attempts'],
            'login_lockout_minutes' => (int) $validated['login_lockout_minutes'],
        ];

        try {
            SecuritySettings::save($values);
        } catch (Throwable) {
            return back()->withInput()->withErrors(['security_settings' => 'Unable to save security settings. Check that system settings storage is available.']);
        }

        AuditLog::record($request->user(), 'Security Settings Updated', 'Updated Google sign-in and login lockout settings.');

        return redirect()->route('security.index')->with('security_settings_success', 'Security settings saved.');
    }
}
