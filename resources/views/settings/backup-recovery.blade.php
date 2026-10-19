<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup &amp; Recovery | DARIS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="{{ asset('css/accounts.css') }}?v=restore-20260930f">
    <link rel="stylesheet" href="{{ asset('css/settings.css') }}?v=20261020a">
    <link rel="stylesheet" href="{{ asset('css/sysad-backup.css') }}?v=3">
</head>
<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')

        <div class="app-content">
            @include('layouts.topbar', [
                'pageTitle' => 'Backup & Recovery',
                'pageBreadcrumb' => 'System / Backup & Recovery',
                'pageDescription' => 'Create encrypted backups and restore the system from a stored backup.',
            ])

            <main class="backup-recovery-page">
                <section class="backup-summary-grid" aria-label="Backup system overview">
                    <article class="backup-summary-card">
                        <span class="backup-summary-icon"><i class="bi bi-database" aria-hidden="true"></i></span>
                        <div>
                            <span class="backup-summary-label">Last Backup</span>
                            <strong class="backup-summary-value backup-summary-date">{{ $latestBackup ? date('M d, Y h:i A', strtotime($latestBackup['created_at'])) : 'No backups yet' }}</strong>
                            <span class="backup-summary-status {{ $latestBackup ? 'is-good' : 'is-muted' }}"><i class="bi bi-circle-fill" aria-hidden="true"></i>{{ $latestBackup ? 'Available' : 'Waiting for first backup' }}</span>
                        </div>
                    </article>

                    <article class="backup-summary-card">
                        <span class="backup-summary-icon"><i class="bi bi-files" aria-hidden="true"></i></span>
                        <div>
                            <span class="backup-summary-label">Total Backups</span>
                            <strong class="backup-summary-value">{{ $totalBackups }}</strong>
                            <span class="backup-summary-detail">Encrypted local archives</span>
                        </div>
                    </article>

                    <article class="backup-summary-card">
                        <span class="backup-summary-icon"><i class="bi bi-device-hdd" aria-hidden="true"></i></span>
                        <div>
                            <span class="backup-summary-label">Storage Used</span>
                            <strong class="backup-summary-value">{{ $storageUsedLabel }}</strong>
                            <span class="backup-summary-detail">Across local backup files</span>
                        </div>
                    </article>

                    <article class="backup-summary-card">
                        <span class="backup-summary-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                        <div>
                            <span class="backup-summary-label">System Status</span>
                            <strong class="backup-summary-value">{{ $systemHealthy ? 'Ready' : 'Needs Attention' }}</strong>
                            <span class="backup-summary-detail">Database {{ $databaseConnected ? 'connected' : 'unavailable' }} · Storage {{ $backupStorageReady ? 'writable' : 'unavailable' }}</span>
                        </div>
                    </article>
                </section>

                @include('settings.partials.backup-recovery')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
