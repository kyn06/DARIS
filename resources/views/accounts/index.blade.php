<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/accounts.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261115a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="{{ asset('css/users.css') }}?v=9">
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="app-content">
            @include('layouts.topbar', ['pageTitle' => 'User Management'])

    <main class="wrap users-page">
        @if ($message)
            <div class="alert alert-success">{{ $message }}</div>
        @endif

        @if (!empty($errors))
            <div class="alert alert-error">
                @foreach ($errors as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <section class="users-summary" aria-label="Account summary">
            @foreach ([
                ['label' => 'Visible Accounts', 'value' => $visibleTotal, 'icon' => 'bi-people'],
                ['label' => 'Active Accounts', 'value' => $visibleActive, 'icon' => 'bi-person-check'],
                ['label' => 'Inactive Accounts', 'value' => $visibleInactive, 'icon' => 'bi-person-dash'],
            ] as $item)
                <article class="user-summary-card">
                    <div><span>{{ $item['label'] }}</span><strong data-user-summary="{{ strtolower(strtok($item['label'], ' ')) }}">{{ (int) $item['value'] }}</strong></div>
                    <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                </article>
            @endforeach
        </section>

        @if ($isSysAd)<section class="panel user-directory-panel">
            <div class="panel-heading directory-heading">
                <div class="panel-heading-icon"><i class="bi bi-people" aria-hidden="true"></i></div>
                <div><h2>Staff Directory</h2><p><span id="staffCount">{{ (int) count($accounts) }}</span> matching account{{ count($accounts) === 1 ? '' : 's' }}</p></div>
                <div class="heading-tools">
                    <div class="sicms-search sicms-search-compact">
                        <i class="bi bi-search sicms-search-icon" aria-hidden="true"></i>
                        <input id="accountSearch" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Search name or email">
                    </div>
                    @if ($isSysAd)<button class="btn btn-primary" id="openCreateAccount" type="button"><i class="bi bi-person-plus"></i> New Account</button>@endif
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Active</th>
                            <th>Password</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                        @if (empty($accounts))
                            <tr><td colspan="7">No accounts found.</td></tr>
                        @endif
                        @foreach ($accounts as $account)
                            @php
$isOwnAccount = (int) $account['account_id'] === (int) $user['account_id'];
@endphp
                            <tr>
                                <td>
                                    <div class="user-identity">
                                        <strong title="{{ trim($account['first_name'] . ' ' . $account['last_name']) }}">{{ trim($account['first_name'] . ' ' . $account['last_name']) }}</strong>
                                    </div>
                                </td>
                                <td>{{ $account['email'] }}</td>
                                <td><span class="role-badge">{{ account_role_label($account['role']) }}</span></td>
                                <td><span class="status">{{ $account['status'] }}</span></td>
                                <td>{{ date('M d, Y', strtotime($account['created_at'])) }}</td>
                                <td>
                                    <label class="account-toggle" title="{!! $isOwnAccount ? 'You cannot change your own account' : '' !!}">
                                        <input type="checkbox" class="sicms-status-toggle"
                                            data-account="{{ (int) $account['account_id'] }}"
                                            data-name="{{ trim($account['first_name'] . ' ' . $account['last_name']) }}"
                                            {{ strtolower($account['status']) === 'active' ? 'checked' : '' }}
                                            {!! $isOwnAccount ? 'disabled' : '' !!}>
                                        <span class="slider"></span>
                                    </label>
                                </td>
                                <td><button class="btn btn-primary btn-send-reset" type="button" data-account="{{ (int) $account['account_id'] }}" data-name="{{ trim($account['first_name'] . ' ' . $account['last_name']) }}" data-email="{{ $account['email'] }}"><i class="bi bi-envelope-arrow-up" aria-hidden="true"></i> Send reset link</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>@endif

        @if ($isSysAd)<section class="panel user-directory-panel">
            <div class="panel-heading directory-heading">
                <div class="panel-heading-icon"><i class="bi bi-mortarboard" aria-hidden="true"></i></div>
                <div><h2>Complainants</h2><p><span id="complainantCount">{{ (int) count($complainants) }}</span> matching account{{ count($complainants) === 1 ? '' : 's' }}</p></div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Active</th>
                            <th>Password</th>
                        </tr>
                    </thead>
                    <tbody id="complainantTableBody">
                        @if (empty($complainants))
                            <tr><td colspan="7">No complainants found.</td></tr>
                        @endif
                        @foreach ($complainants as $account)
                            @php $isOwnAccount = (int) $account['account_id'] === (int) $user['account_id']; @endphp
                            <tr>
                                <td>
                                    <div class="user-identity">
                                        <strong title="{{ trim($account['first_name'] . ' ' . $account['last_name']) }}">{{ trim($account['first_name'] . ' ' . $account['last_name']) }}</strong>
                                    </div>
                                </td>
                                <td>{{ $account['email'] }}</td>
                                <td><span class="role-badge">{{ account_role_label($account['role']) }}</span></td>
                                <td><span class="status">{{ $account['status'] }}</span></td>
                                <td>{{ date('M d, Y', strtotime($account['created_at'])) }}</td>
                                <td>
                                    <label class="account-toggle" title="{!! $isOwnAccount ? 'You cannot change your own account' : '' !!}">
                                        <input type="checkbox" class="sicms-status-toggle"
                                            data-account="{{ (int) $account['account_id'] }}"
                                            data-name="{{ trim($account['first_name'] . ' ' . $account['last_name']) }}"
                                            {{ strtolower($account['status']) === 'active' ? 'checked' : '' }}
                                            {!! $isOwnAccount ? 'disabled' : '' !!}>
                                        <span class="slider"></span>
                                    </label>
                                </td>
                                <td><button class="btn btn-primary btn-send-reset" type="button" data-account="{{ (int) $account['account_id'] }}" data-name="{{ trim($account['first_name'] . ' ' . $account['last_name']) }}" data-email="{{ $account['email'] }}"><i class="bi bi-envelope-arrow-up" aria-hidden="true"></i> Send reset link</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>@endif
    </main>
        </div>
    </div>

    @if ($isSysAd)<div class="account-modal-overlay" id="createAccountOverlay">
        <div class="account-modal" role="dialog" aria-modal="true" aria-labelledby="createAccountTitle">
            <div class="account-modal-header">
                <div>
                    <h3 id="createAccountTitle">New Account</h3>
                    <p>SDRU staff, discipline coordinator, and reformation coordinator access</p>
                </div>
                <button class="account-modal-close" id="closeCreateAccount" type="button" aria-label="Close">&times;</button>
            </div>
            <form method="POST" action="{{ route('accounts.index') }}" id="createAccountForm" data-sicms-validate>
                {!! \App\Helpers\Security::csrfField() !!}
                <div class="user-form-grid">
                    <div class="field">
                        <label for="first_name">First Name <span class="required">*</span></label>
                        <input id="first_name" name="first_name" autocomplete="given-name" value="{{ $old['first_name'] ?? '' }}" required>
                        {!! field_error_html($fieldErrors, 'first_name') !!}
                    </div>
                    <div class="field">
                        <label for="last_name">Last Name <span class="required">*</span></label>
                        <input id="last_name" name="last_name" autocomplete="family-name" value="{{ $old['last_name'] ?? '' }}" required>
                        {!! field_error_html($fieldErrors, 'last_name') !!}
                    </div>
                    <div class="field">
                        <label for="email">Email <span class="required">*</span></label>
                        <input id="email" name="email" type="email" autocomplete="email" value="{{ $old['email'] ?? '' }}" required>
                        {!! field_error_html($fieldErrors, 'email') !!}
                    </div>
                    <div class="field">
                        <label for="role">Role <span class="required">*</span></label>
                        <select id="role" name="role" required>
                            <option value="">Select role</option>
                            @foreach ($roles as $role => $label)
                                <option value="{{ $role }}" {!! selected($old['role'] ?? '', $role) !!}>{{ $label }}</option>
                            @endforeach
                        </select>
                        {!! field_error_html($fieldErrors, 'role') !!}
                    </div>
                    <div class="field">
                        <label for="password">Temporary Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <input id="password" name="password" type="password" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" aria-label="Show password" onclick="const p=this.previousElementSibling;p.type=p.type==='password'?'text':'password';this.innerHTML=p.type==='password'?'<i class=\'bi bi-eye\'></i>':'<i class=\'bi bi-eye-slash\'></i>';this.setAttribute('aria-label',p.type==='password'?'Show password':'Hide password')"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="password-hint" id="passwordStrengthHint"></div>
                        {!! field_error_html($fieldErrors, 'password') !!}
                    </div>
                    <div class="field">
                        <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required data-sicms-match="#password">
                            <button type="button" class="password-toggle" aria-label="Show password" onclick="const p=this.previousElementSibling;p.type=p.type==='password'?'text':'password';this.innerHTML=p.type==='password'?'<i class=\'bi bi-eye\'></i>':'<i class=\'bi bi-eye-slash\'></i>';this.setAttribute('aria-label',p.type==='password'?'Show password':'Hide password')"><i class="bi bi-eye"></i></button>
                        </div>
                        {!! field_error_html($fieldErrors, 'confirm_password') !!}
                    </div>
                </div>
                <div class="actions">
                    <button class="btn btn-secondary" type="button" id="cancelCreateAccount">Cancel</button>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-person-plus"></i> Create Account</button>
                </div>
            </form>
        </div>
    </div>@endif

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @if (!empty($message))
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            window.DARISAlert?.toast('success', 'Account Saved', {!! json_encode((string) $message) !!});
        });
    </script>
    @elseif (!empty($errors))
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            window.DARISAlert?.toast('error', 'Please Review the Details', {!! json_encode(implode(' ', array_map('strval', $errors))) !!}, { timer: 7000 });
        });
    </script>
    @endif
    <script>
    (() => {
        const overlay = document.getElementById('createAccountOverlay');
        const openBtn = document.getElementById('openCreateAccount');
        const modalForm = document.getElementById('createAccountForm');
        if (overlay && openBtn && modalForm) {
            const setOpen = open => overlay.classList.toggle('open', open);
            openBtn.addEventListener('click', () => {
                setOpen(true);
                modalForm.querySelector('input')?.focus();
            });
            document.getElementById('closeCreateAccount')?.addEventListener('click', () => setOpen(false));
            document.getElementById('cancelCreateAccount')?.addEventListener('click', () => setOpen(false));
            overlay.addEventListener('mousedown', e => { if (e.target === overlay) setOpen(false); });
            document.addEventListener('keydown', e => { if (e.key === 'Escape') setOpen(false); });

            // Reopen the modal when the server rejected the submission so the
            // field errors below each input stay visible.
            <?php if (!empty($fieldErrors) || !empty($old)): ?>setOpen(true);@endif

            const emailField = modalForm.querySelector('#email');
            const allowedDomains = {!! json_encode(\App\Helpers\GoogleAuth::accountDomains()) !!};
            const allowedDomainsMessage = {!! json_encode(\App\Helpers\GoogleAuth::domainMessage(\App\Helpers\GoogleAuth::accountDomains())) !!};
            const clearEmailError = () => {
                const field = emailField?.closest('.field');
                field?.querySelector('.field-error')?.remove();
                field?.classList.remove('is-invalid');
                emailField?.classList.remove('is-invalid');
                emailField?.removeAttribute('aria-invalid');
            };
            const showEmailError = message => {
                clearEmailError();
                const field = emailField.closest('.field');
                const error = document.createElement('div');
                error.className = 'field-error';
                error.setAttribute('role', 'alert');
                error.textContent = message;
                field.insertBefore(error, emailField.nextSibling);
                field.classList.add('is-invalid');
                emailField.classList.add('is-invalid');
                emailField.setAttribute('aria-invalid', 'true');
            };
            emailField?.addEventListener('input', clearEmailError);

            modalForm.addEventListener('submit', e => {
                e.preventDefault();
                const invalid = (window.SICMSValidation && !SICMSValidation.run(modalForm)) || !modalForm.checkValidity();
                if (invalid) {
                    const firstInvalid = modalForm.querySelector(':invalid');
                    window.DARISAlert?.toast('warning', 'Required Information Missing', 'Please complete the highlighted account information before continuing.');
                    firstInvalid?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    window.setTimeout(() => firstInvalid?.focus(), 180);
                    return;
                }
                // Block restricted domains here so the confirmation dialog never opens.
                const emailDomain = String(emailField?.value || '').trim().split('@')[1]?.toLowerCase() || '';
                if (emailDomain && !allowedDomains.includes(emailDomain)) {
                    showEmailError(allowedDomainsMessage);
                    window.DARISAlert?.toast('warning', 'Email Address Not Allowed', allowedDomainsMessage, { timer: 7000 });
                    emailField.focus();
                    return;
                }
                clearEmailError();
                const name = `${modalForm.first_name.value} ${modalForm.last_name.value}`.trim();
                const role = modalForm.role.options[modalForm.role.selectedIndex]?.textContent || '';
                (window.DARISAlert?.fire({
                    icon: 'question',
                    title: 'Create this account?',
                    html: `<strong>${String(name).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]))}</strong><br>${String(modalForm.email.value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]))}<br><em>${String(role).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]))}</em>`,
                    showCancelButton: true,
                    confirmButtonText: 'Yes, create it',
                    cancelButtonText: 'Go back',
                    confirmButtonColor: '#1a8c2b',
                    reverseButtons: true
                }) || Swal.fire({ icon: 'question', title: 'Create this account?', showCancelButton: true })).then(result => {
                    if (!result.isConfirmed) return;
                    const submitButton = modalForm.querySelector('button[type="submit"]');
                    if (submitButton) {
                        submitButton.disabled = true;
                        submitButton.innerHTML = '<span class="sicms-processing-spinner" aria-hidden="true"></span> Creating account...';
                    }
                    window.DARISAlert?.processing('Creating Account...');
                    modalForm.submit();
                });
            });

            const passwordInput = modalForm.querySelector('#password');
            const strengthHint = document.getElementById('passwordStrengthHint');
            if (passwordInput && strengthHint) {
                const checkStrength = () => {
                    const value = passwordInput.value;
                    const missing = [];
                    if (value.length < 12) missing.push('at least 12 characters');
                    if (!/[A-Z]/.test(value)) missing.push('an uppercase letter');
                    if (!/[a-z]/.test(value)) missing.push('a lowercase letter');
                    if (!/\d/.test(value)) missing.push('a number');
                    if (!/[^A-Za-z0-9]/.test(value)) missing.push('a symbol');
                    if (missing.length === 0) { strengthHint.textContent = ''; strengthHint.className = 'password-hint ok'; return; }
                    strengthHint.textContent = 'Password needs ' + missing.join(', ') + '.';
                    strengthHint.className = 'password-hint';
                };
                passwordInput.addEventListener('input', checkStrength);
            }
        }
    })();

    window.SICMS_ACCOUNTS = {
        csrf: {!! json_encode(csrf_token()) !!},
        viewerId: {{ (int) $user['account_id'] }}
    };
    </script>
    <script>
    (() => {
        const input = document.getElementById('accountSearch');
        if (!input) return;
        const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
        const staffRowHtml = a => {
            const self = Number(a.account_id) === Number(window.SICMS_ACCOUNTS.viewerId);
            const active = String(a.status).toLowerCase() === 'active';
            return `<tr><td><div class="user-identity"><strong title="${esc(a.first_name+' '+a.last_name)}">${esc(a.first_name+' '+a.last_name)}</strong></div></td><td>${esc(a.email)}</td><td><span class="role-badge">${esc(a.role.replace(/[-_]/g,' '))}</span></td><td><span class="status">${esc(a.status)}</span></td><td>${esc(new Date(a.created_at.replace(' ','T')).toLocaleDateString('en-US',{month:'short',day:'2-digit',year:'numeric'}))}</td><td><label class="account-toggle" ${self?'title="You cannot change your own account"':''}><input type="checkbox" class="sicms-status-toggle" data-account="${a.account_id}" data-name="${esc(a.first_name+' '+a.last_name)}" ${active?'checked':''} ${self?'disabled':''}><span class="slider"></span></label></td><td><button class="btn btn-secondary btn-send-reset" type="button" data-account="${a.account_id}" data-name="${esc(a.first_name+' '+a.last_name)}" data-email="${esc(a.email)}"><i class="bi bi-envelope-arrow-up" aria-hidden="true"></i> Send reset link</button></td></tr>`;
        };
        const complainantRowHtml = a => {
            const self = Number(a.account_id) === Number(window.SICMS_ACCOUNTS.viewerId);
            const active = String(a.status).toLowerCase() === 'active';
            return `<tr><td><div class="user-identity"><strong title="${esc(a.first_name+' '+a.last_name)}">${esc(a.first_name+' '+a.last_name)}</strong></div></td><td>${esc(a.email)}</td><td><span class="role-badge">${esc(a.role.replace(/[-_]/g,' '))}</span></td><td><span class="status">${esc(a.status)}</span></td><td>${esc(new Date(a.created_at.replace(' ','T')).toLocaleDateString('en-US',{month:'short',day:'2-digit',year:'numeric'}))}</td><td><label class="account-toggle" ${self?'title="You cannot change your own account"':''}><input type="checkbox" class="sicms-status-toggle" data-account="${a.account_id}" data-name="${esc(a.first_name+' '+a.last_name)}" ${active?'checked':''} ${self?'disabled':''}><span class="slider"></span></label></td><td><button class="btn btn-secondary btn-send-reset" type="button" data-account="${a.account_id}" data-name="${esc(a.first_name+' '+a.last_name)}" data-email="${esc(a.email)}"><i class="bi bi-envelope-arrow-up" aria-hidden="true"></i> Send reset link</button></td></tr>`;
        };
        const fillTable = (node, rows, template, emptyText) => { if (node) node.innerHTML = (rows && rows.length) ? rows.map(template).join('') : `<tr><td colspan="7">${emptyText}</td></tr>`; };
        let timer, request;
        async function load() {
            if (request) request.abort(); request = new AbortController();
            const params = new URLSearchParams({ search: input.value.trim() }); params.set('ajax', '1');
            const response = await fetch(`{{ route('accounts.index') }}?${params}`, {headers:{'X-Requested-With':'XMLHttpRequest'}, signal:request.signal});
            const data = await response.json(); if (!data.success) throw new Error(data.message);
            fillTable(document.getElementById('userTableBody'), data.accounts, staffRowHtml, 'No accounts found.');
            fillTable(document.getElementById('complainantTableBody'), data.complainants, complainantRowHtml, 'No complainants found.');
            const staffCount = document.getElementById('staffCount'), complainantCount = document.getElementById('complainantCount');
            if (staffCount) staffCount.textContent = (data.accounts || []).length;
            if (complainantCount) complainantCount.textContent = (data.complainants || []).length;
            Object.entries(data.summary).forEach(([key,value]) => { const node=document.querySelector(`[data-user-summary="${key}"]`); if(node) node.textContent=value; });
            history.replaceState(null, '', '{{ route('accounts.index') }}');
        }
        input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 400); });
        input.value = '';
        history.replaceState(null, '', '{{ route('accounts.index') }}');
        load().catch(() => {});
    })();
    </script>
    <script>
    (() => {
        document.addEventListener('click', async e => {
            const button = e.target.closest('.btn-send-reset');
            if (!button || button.disabled) return;
            const name = button.dataset.name || 'this user';
            const email = button.dataset.email || 'the account email';
            const confirmOptions = {
                icon: 'question',
                title: 'Send password reset link?',
                text: `A secure, one-time reset link will be emailed to ${email}.`,
                showCancelButton: true,
                confirmButtonText: 'Send link',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#1a8c2b',
                reverseButtons: true
            };
            const ask = await (window.DARISAlert?.fire(confirmOptions) || Swal.fire(confirmOptions));
            if (!ask.isConfirmed) return;
            try {
                button.disabled = true;
                window.DARISAlert?.processing('Sending Reset Link...');
                const fd = new FormData();
                fd.set('action', 'send_password_reset');
                fd.set('ajax', '1');
                fd.set('csrf_token', window.SICMS_ACCOUNTS.csrf);
                fd.set('account_id', button.dataset.account);
                const res = await fetch('{{ route('accounts.index') }}', { method: 'POST', body: fd });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Unable to send reset link.');
                window.DARISAlert?.toast('success', 'Reset Link Sent', data.message || `A reset link was sent to ${email}.`);
            } catch (err) {
                window.DARISAlert?.toast('error', 'Reset Link Not Sent', err.message || `Could not send a reset link to ${email}.`, { timer: 7000 });
            } finally {
                button.disabled = false;
            }
        });
    })();
    </script>
    <script>
    (() => {
        document.addEventListener('change', async e => {
            const box = e.target.closest('.sicms-status-toggle');
            if (!box || box.disabled) return;
            const enable = box.checked;
            const name = box.dataset.name || 'this account';
            const confirmOptions = {
                icon: 'warning',
                title: enable ? `Reactivate ${name}?` : `Deactivate ${name}?`,
                text: enable ? `${name} will regain access to DARIS.` : `${name} will no longer be able to access DARIS until the account is reactivated.`,
                showCancelButton: true,
                confirmButtonText: enable ? 'Reactivate User' : 'Deactivate User',
                cancelButtonText: 'Cancel',
                confirmButtonColor: enable ? '#1a8c2b' : '#c0392b',
                reverseButtons: true
            };
            const ask = await (window.DARISAlert?.fire(confirmOptions) || Swal.fire(confirmOptions));
            if (!ask.isConfirmed) { box.checked = !enable; return; }
            try {
                box.disabled = true;
                window.DARISAlert?.processing(enable ? 'Reactivating User...' : 'Deactivating User...');
                const fd = new FormData();
                fd.set('action', 'toggle_status');
                fd.set('ajax', '1');
                fd.set('csrf_token', window.SICMS_ACCOUNTS.csrf);
                fd.set('account_id', box.dataset.account);
                fd.set('status', enable ? 'active' : 'inactive');
                const res = await fetch('{{ route('accounts.index') }}', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.success) throw new Error(data.message || 'Unable to update account.');
                const pill = box.closest('tr')?.querySelector('.status');
                if (pill) { pill.textContent = data.status; pill.dataset.status = String(data.status).toLowerCase(); }
                Object.entries(data.summary || {}).forEach(([key,value]) => { const node=document.querySelector(`[data-user-summary="${key}"]`); if(node) node.textContent=value; });
                window.DARISAlert?.toast('success', enable ? 'Account Reactivated' : 'Account Deactivated', enable ? `${name} can now access DARIS.` : `${name}'s account has been deactivated.`);
            } catch (err) {
                box.checked = !enable;
                window.DARISAlert?.toast('error', 'Unable to Update User', 'The account status was not changed. Please try again.', { timer: 7000 });
            } finally {
                box.disabled = false;
            }
        });
    })();
    </script>
</body>

</html>
