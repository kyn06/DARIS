<div class="backup-action-grid" id="system-backup">
    <section class="backup-work-card backup-create-card" aria-labelledby="createBackupHeading">
        <header class="backup-card-heading">
            <span class="backup-card-icon"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i></span>
            <div>
                <h2 id="createBackupHeading">Create Backup</h2>
                <p>Generate a new encrypted backup of the database and system files.</p>
            </div>
        </header>

        <div class="backup-info-note"><i class="bi bi-info-circle" aria-hidden="true"></i><span>These items are included automatically in each encrypted backup; they are not selectable options.</span></div>

        @if ($backupSuccess)
            <div class="alert alert-success" role="status">{{ $backupSuccess }}</div>
        @endif
        @if ($backupError)
            <div class="alert alert-error" role="alert">{{ $backupError }}</div>
        @endif

        <ul class="backup-includes-list" aria-label="Items included automatically in backup">
            <li><i class="bi bi-database" aria-hidden="true"></i><span><strong>Database</strong><small>All database tables and data</small></span></li>
            <li><i class="bi bi-folder2-open" aria-hidden="true"></i><span><strong>Uploaded files</strong><small>Evidence, profile images, and outbound email files</small></span></li>
            <li><i class="bi bi-globe2" aria-hidden="true"></i><span><strong>GeoIP database</strong><small>Included when the local database file is available</small></span></li>
        </ul>

        <form method="POST" action="{{ route('settings.backup_recovery') }}" class="settings-form system-backup-form" data-confirm-title="Create encrypted backup?" data-confirm="The backup includes the database and important case files. It will be saved to the server's backups folder." data-confirm-button="Create Backup" data-confirm-icon="warning">
            {!! \App\Helpers\Security::csrfField() !!}
            <input type="hidden" name="action" value="create_backup">
            <div class="settings-field backup-password-field">
                <label for="backup_password">Backup password</label>
                <div class="password-wrapper">
                    <input id="backup_password" type="password" name="backup_password" minlength="12" required autocomplete="new-password" placeholder="At least 12 characters">
                    <button type="button" class="password-toggle" aria-label="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <div class="settings-actions">
                <button type="submit" class="btn btn-primary" data-sicms-processing-label="Creating Backup..." data-sicms-processing-modal="true"><i class="bi bi-play-fill"></i> Start Backup</button>
            </div>
        </form>
    </section>

                                    <form method="POST" action="{{ route('settings.backup_recovery') }}" class="backup-work-card settings-form settings-group-form system-restore-card restore-workflow" data-confirm-title="Restore the whole system?" data-confirm="The current database and case files will be REPLACED by the contents of this backup. Everyone should be logged out first. A rollback snapshot of the current state is taken automatically first." data-confirm-button="Restore Now" data-confirm-icon="warning">
                                        {!! \App\Helpers\Security::csrfField() !!}
                                        <input type="hidden" name="action" value="restore_backup">

                                        <header class="restore-workflow__header">
                                            <h2>Restore from Backup</h2>
                                            <p>Restore from an encrypted backup already stored on this server.</p>
                                        </header>

                                        @if ($restoreSuccess)
                                            <div class="alert alert-success" role="status">{!! $restoreSuccess !!}</div>
                                        @endif

                                        @if ($restoreError)
                                            <div class="alert alert-error" role="alert">{{ $restoreError }}</div>
                                        @endif

                                        <div class="restore-workflow__steps">
                                            <section class="restore-step" aria-labelledby="restore-step-select">
                                                <div class="restore-step__heading">
                                                    <span class="restore-step__number">1</span>
                                                    <div><h3 id="restore-step-select">Select backup</h3></div>
                                                </div>

                                                <div class="restore-step__body">
                                                    <div class="restore-field">
                                                        <label for="restore_stored">Local backup</label>
                                                        <select id="restore_stored" name="restore_stored" required {{ empty($localBackups) ? 'disabled' : '' }}>
                                                            @forelse ($localBackups as $storedBackup)
                                                                <option value="{{ $storedBackup['filename'] }}">{{ $storedBackup['is_rollback'] ? 'Rollback snapshot' : 'Backup' }} &mdash; {{ $storedBackup['created_at'] }} ({{ $storedBackup['size_label'] }})</option>
                                                            @empty
                                                                <option value="">No local backups are available</option>
                                                            @endforelse
                                                        </select>
                                                    </div>
                                                </div>
                                            </section>

                                            <section class="restore-step" aria-labelledby="restore-step-verify">
                                                <div class="restore-step__heading">
                                                    <span class="restore-step__number">2</span>
                                                    <div><h3 id="restore-step-verify">Verify backup</h3></div>
                                                </div>

                                                <div class="restore-step__body">
                                                    <div class="restore-field">
                                                        <label for="restore_password">Backup password</label>
                                                        <div class="restore-password-wrap">
                                                            <input id="restore_password" type="password" name="restore_password" required autocomplete="off" placeholder="Enter the backup password">
                                                            <button id="restore_password_toggle" class="restore-password-toggle" type="button" aria-label="Show backup password" aria-pressed="false">Show</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </section>

                                            <section class="restore-step" aria-labelledby="restore-step-confirm">
                                                <div class="restore-step__heading">
                                                    <span class="restore-step__number">3</span>
                                                    <div><h3 id="restore-step-confirm">Confirm restore</h3></div>
                                                </div>

                                                <div class="restore-step__body">
                                                    <div class="restore-field">
                                                        <label for="restore_confirm">Type RESTORE to continue</label>
                                                        <input id="restore_confirm" type="text" name="restore_confirm" required autocomplete="off" placeholder="RESTORE" spellcheck="false">
                                                    </div>
                                                </div>
                                            </section>
                                        </div>

                                        <div class="restore-workflow__actions">
                                            <a class="restore-cancel" href="{{ route('settings.backup_recovery') }}">Cancel</a>
                                            <button id="restore_submit" type="submit" class="btn btn-danger" disabled data-idle-label="Restore from Backup" data-sicms-processing-label="Restoring Backup..." data-sicms-processing-modal="true">
                                                <span class="restore-submit__spinner" aria-hidden="true"></span><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span class="restore-submit__label">Restore from Backup</span>
                                            </button>
                                        </div>
                                    </form>

    </div>

                                    <script>
                                        (function () {
                                            var form = document.querySelector('.restore-workflow');
                                            if (!form) return;
                                            var stored = form.querySelector('#restore_stored');
                                            var password = form.querySelector('#restore_password');
                                            var passwordToggle = form.querySelector('#restore_password_toggle');
                                            var confirmInput = form.querySelector('#restore_confirm');
                                            var submit = form.querySelector('#restore_submit');

                                            function updateState() {
                                                submit.disabled = !(stored && stored.value && password.value.length > 0 && confirmInput.value === 'RESTORE');
                                            }

                                            passwordToggle.addEventListener('click', function () {
                                                var show = password.type === 'password';
                                                password.type = show ? 'text' : 'password';
                                                passwordToggle.textContent = show ? 'Hide' : 'Show';
                                                passwordToggle.setAttribute('aria-label', show ? 'Hide backup password' : 'Show backup password');
                                                passwordToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                                            });
                                            if (stored) stored.addEventListener('change', updateState);
                                            password.addEventListener('input', updateState);
                                            confirmInput.addEventListener('input', updateState);
                                            updateState();
                                        }());
                                    </script>

<section class="backup-history-card" aria-labelledby="backupHistoryHeading">
    <header class="backup-history-heading">
        <span class="backup-card-icon"><i class="bi bi-database" aria-hidden="true"></i></span>
        <div class="backup-history-title">
            <h2 id="backupHistoryHeading">Backup History</h2>
            <p>View and download encrypted backup files stored on this server.</p>
        </div>
        <div class="backup-history-tools">
            <label class="backup-search" for="backupHistorySearch">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input id="backupHistorySearch" type="search" placeholder="Search backups..." autocomplete="off">
            </label>
            <a class="backup-refresh" href="{{ route('settings.backup_recovery') }}" aria-label="Refresh backup history" title="Refresh backup history"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i></a>
        </div>
    </header>

    <div class="backup-table-wrap">
        <table class="backup-history-table">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Date and Time</th>
                    <th scope="col">Type</th>
                    <th scope="col">Size</th>
                    <th scope="col">Status</th>
                    <th scope="col">Included</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody id="backupHistoryRows">
                @forelse ($localBackups as $storedBackup)
                    <tr data-backup-row data-search="{{ strtolower($storedBackup['filename'] . ' ' . $storedBackup['created_at'] . ' ' . $storedBackup['size_label']) }}">
                        <td>{{ $loop->iteration }}</td>
                        <td><time datetime="{{ date(DATE_ATOM, strtotime($storedBackup['created_at'])) }}">{{ date('M d, Y h:i A', strtotime($storedBackup['created_at'])) }}</time><small class="backup-filename">{{ $storedBackup['filename'] }}</small></td>
                        <td><span class="backup-type-pill">Encrypted</span></td>
                        <td>{{ $storedBackup['size_label'] }}</td>
                        <td><span class="backup-status-pill"><i class="bi bi-circle-fill" aria-hidden="true"></i> Available</span></td>
                        <td><span class="backup-included-icons"><i class="bi bi-database" title="Database" aria-label="Database included"></i><i class="bi bi-folder2-open" title="Uploaded files" aria-label="Uploaded files included"></i></span></td>
                        <td><a class="backup-download-button" href="{{ route('settings.backup_download') . '?file=' . rawurlencode($storedBackup['filename']) }}"><i class="bi bi-download" aria-hidden="true"></i> Download</a></td>
                    </tr>
                @empty
                    <tr><td class="backup-empty-state" colspan="7"><i class="bi bi-archive" aria-hidden="true"></i><strong>No backups yet</strong><span>Create a backup to see it listed here.</span></td></tr>
                @endforelse
            </tbody>
        </table>
        <p id="backupHistoryNoMatches" class="backup-no-matches" hidden>No backups match your search.</p>
    </div>
</section>

<script>
    (function () {
        var search = document.getElementById('backupHistorySearch');
        var rows = Array.from(document.querySelectorAll('[data-backup-row]'));
        var noMatches = document.getElementById('backupHistoryNoMatches');
        if (!search) return;
        search.addEventListener('input', function () {
            var query = search.value.trim().toLowerCase();
            var visibleCount = 0;
            rows.forEach(function (row) {
                var visible = !query || row.dataset.search.indexOf(query) !== -1;
                row.hidden = !visible;
                if (visible) visibleCount++;
            });
            if (noMatches) noMatches.hidden = visibleCount > 0 || rows.length === 0;
        });
    }());

    document.querySelectorAll('.backup-password-field .password-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = button.parentElement.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });
</script>
