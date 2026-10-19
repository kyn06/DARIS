<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security | DARIS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="{{ asset('css/sysad-security.css') }}?v=3">
</head>
<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')

        <div class="app-content">
            @include('layouts.topbar')

            <main class="sysad-security-page">
                <section class="security-summary-grid" aria-label="Account security overview">
                    <article class="security-summary-card">
                        <span class="security-summary-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
                        <div><span>Total Accounts</span><strong>{{ $totalAccounts }}</strong><small>All registered users</small></div>
                    </article>
                    <article class="security-summary-card">
                        <span class="security-summary-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span>
                        <div><span>Active Accounts</span><strong>{{ $activeAccounts }}</strong><small>Currently enabled</small></div>
                    </article>
                    <article class="security-summary-card">
                        <span class="security-summary-icon is-muted"><i class="bi bi-person-slash" aria-hidden="true"></i></span>
                        <div><span>Inactive Accounts</span><strong>{{ $inactiveAccounts }}</strong><small>Disabled or deactivated</small></div>
                    </article>
                    <article class="security-summary-card">
                        <span class="security-summary-icon"><i class="bi bi-laptop" aria-hidden="true"></i></span>
                        <div><span>Recent Sessions</span><strong>{{ $activeSessionCount }}</strong><small>Seen in the last {{ $sessionWindowMinutes }} minutes</small></div>
                    </article>
                </section>

                <div class="security-content-grid">
                    <div class="security-content-column">
                        <section class="security-panel" id="access-control" aria-labelledby="securityRolesHeading">
                            <header class="security-panel-heading">
                                <span class="security-panel-icon"><i class="bi bi-diagram-3" aria-hidden="true"></i></span>
                                <div><h2 id="securityRolesHeading">Role Access</h2><p>Application roles determine which areas each account can access.</p></div>
                                <a class="security-panel-action" href="{{ route('accounts.index') }}"><i class="bi bi-people" aria-hidden="true"></i>Manage Users</a>
                            </header>
                            <div class="security-table-wrap">
                                <table class="security-table security-role-table">
                                    <thead><tr><th>Role</th><th>Description</th><th>Users</th></tr></thead>
                                    <tbody>
                                        @foreach ($roleRows as $roleRow)
                                            <tr>
                                                <th scope="row">{{ $roleRow['label'] }}</th>
                                                <td>{{ $roleRow['description'] }}</td>
                                                <td>{{ $roleRow['count'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section class="security-panel" id="sign-in-activity" aria-labelledby="securityActivityHeading">
                            <header class="security-panel-heading">
                                <span class="security-panel-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                                <div><h2 id="securityActivityHeading">Recent Successful Sign-ins</h2><p>Latest sign-ins recorded by the application.</p></div>
                            </header>
                            <div class="security-table-wrap">
                                <table class="security-table security-signin-table">
                                    <thead><tr><th>User</th><th>Role</th><th>IP Address</th><th>Date and Time</th></tr></thead>
                                    <tbody>
                                        @forelse ($recentSignIns as $signIn)
                                            <tr>
                                                <td>{{ $signIn['user_name'] ?: 'Unknown user' }}</td>
                                                <td>{{ ucwords(str_replace(['-', '_'], ' ', $signIn['user_role'] ?? '')) }}</td>
                                                <td>{{ $signIn['ip_address'] ?: 'Unavailable' }}</td>
                                                <td>{{ !empty($signIn['created_at']) ? date('M d, Y h:i A', strtotime($signIn['created_at'])) : 'Unavailable' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="security-table-empty">No successful sign-ins have been recorded yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <div class="security-content-column">
                        <section class="security-panel" id="authentication" aria-labelledby="securityAuthHeading">
                            <header class="security-panel-heading">
                                <span class="security-panel-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                                <div><h2 id="securityAuthHeading">Authentication</h2><p>Sign-in methods currently configured for DARIS.</p></div>
                            </header>
                            @if ($settingsSuccess)
                                <div class="security-form-alert is-success" role="status">{{ $settingsSuccess }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="security-form-alert is-error" role="alert">
                                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                                </div>
                            @endif
                            <form method="POST" action="{{ route('security.update') }}" class="security-settings-form">
                                {!! \App\Helpers\Security::csrfField() !!}
                                <div class="security-auth-subcard">
                                    <div class="security-setting-row security-toggle-row">
                                        <span class="security-setting-icon google-mark">G</span>
                                        <div><strong>Google OAuth (Student Login)</strong><small>Allow students to log in using their CLSU Google account.</small></div>
                                        <label class="security-switch" aria-label="Enable Google sign-in">
                                            <input type="hidden" name="google_signin_enabled" value="0">
                                            <input type="checkbox" name="google_signin_enabled" value="1" data-security-toggle="google" {{ old('google_signin_enabled', $securitySettings['google_signin_enabled']) ? 'checked' : '' }} {{ $googleConfigured ? '' : 'disabled' }}>
                                            <span></span>
                                        </label>
                                        <span class="security-state {{ $googleConfigured && $securitySettings['google_signin_enabled'] ? 'is-on' : 'is-off' }}" data-security-state="google" aria-live="polite">{{ !$googleConfigured ? 'Unavailable' : ($securitySettings['google_signin_enabled'] ? 'Enabled' : 'Disabled') }}</span>
                                    </div>
                                    <label class="security-domain-field" for="google_authorized_domains">
                                        <span>Authorized Domain(s)</span>
                                        <input id="google_authorized_domains" type="text" name="google_authorized_domains" value="{{ old('google_authorized_domains', $securitySettings['google_authorized_domains']) }}" placeholder="clsu.edu.ph, clsu2.edu.ph" required>
                                        <small>Separate multiple domains with commas. Only these domains can use Google sign-in.</small>
                                    </label>
                                </div>
                                <div class="security-setting-row security-toggle-row security-lockout-row">
                                    <span class="security-setting-icon"><i class="bi bi-lock" aria-hidden="true"></i></span>
                                    <div><strong>Account Lockout</strong><small>Temporarily block sign-in after repeated failed attempts.</small></div>
                                    <label class="security-switch" aria-label="Enable account lockout">
                                        <input type="hidden" name="login_lockout_enabled" value="0">
                                        <input type="checkbox" name="login_lockout_enabled" value="1" data-security-toggle="lockout" {{ old('login_lockout_enabled', $securitySettings['login_lockout_enabled']) ? 'checked' : '' }}>
                                        <span></span>
                                    </label>
                                    <span class="security-state {{ $securitySettings['login_lockout_enabled'] ? 'is-on' : 'is-off' }}" data-security-state="lockout" aria-live="polite">{{ $securitySettings['login_lockout_enabled'] ? 'Enabled' : 'Disabled' }}</span>
                                    <div class="security-lockout-fields">
                                        <label for="login_max_attempts">Max Login Attempts
                                            <input id="login_max_attempts" type="number" name="login_max_attempts" min="1" max="20" value="{{ old('login_max_attempts', $securitySettings['login_max_attempts']) }}" required>
                                        </label>
                                        <label for="login_lockout_minutes">Lockout Duration
                                            <select id="login_lockout_minutes" name="login_lockout_minutes" required>
                                                @foreach ([1, 5, 10, 15, 30, 60, 120] as $minutes)
                                                    <option value="{{ $minutes }}" {{ (int) old('login_lockout_minutes', $securitySettings['login_lockout_minutes']) === $minutes ? 'selected' : '' }}>{{ $minutes < 60 ? $minutes . ' minute' . ($minutes === 1 ? '' : 's') : ($minutes / 60) . ' hour' . ($minutes === 60 ? '' : 's') }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    </div>
                                </div>
                                <div class="security-form-actions"><button type="submit" class="security-save-button"><i class="bi bi-floppy" aria-hidden="true"></i>Save Changes</button></div>
                            </form>
                        </section>

                    </div>
                </div>

                <section class="security-panel security-sessions-panel" id="sessions" aria-labelledby="securitySessionsHeading">
                    <header class="security-panel-heading">
                        <span class="security-panel-icon"><i class="bi bi-laptop" aria-hidden="true"></i></span>
                        <div><h2 id="securitySessionsHeading">Recent Sessions</h2><p>Devices active within the configured session window ({{ $sessionWindowMinutes }} minutes).</p></div>
                    </header>
                    <div class="security-table-wrap">
                        <table class="security-table">
                            <thead><tr><th>User</th><th>Device</th><th>IP Address</th><th>Last Activity</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse ($activeSessions as $activeSession)
                                    <tr>
                                        <td>{{ trim(($activeSession['first_name'] ?? '') . ' ' . ($activeSession['last_name'] ?? '')) ?: ($activeSession['email'] ?? 'Unknown account') }}</td>
                                        <td>{{ $activeSession['device_type'] ?: 'Unknown device' }}</td>
                                        <td>{{ $activeSession['ip_address'] ?: 'Unavailable' }}</td>
                                        <td>{{ !empty($activeSession['last_seen_at']) ? date('M d, Y h:i A', strtotime($activeSession['last_seen_at'])) : 'Unavailable' }}</td>
                                        <td><span class="security-role-status is-active">Active</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="security-table-empty">No recent sessions found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
<script>
document.querySelectorAll('[data-security-toggle]').forEach((toggle) => {
    toggle.addEventListener('change', () => {
        const state = document.querySelector(`[data-security-state="${toggle.dataset.securityToggle}"]`);
        if (!state || toggle.disabled) return;
        state.textContent = toggle.checked ? 'Enabled' : 'Disabled';
        state.classList.toggle('is-on', toggle.checked);
        state.classList.toggle('is-off', !toggle.checked);
    });
});
</script>
</body>
</html>
