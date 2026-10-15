<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Create Account | DARIS</title>
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/auth-background.css') }}?v=20261018a">
    <link rel="stylesheet" href="{{ asset('css/password-fields.css') }}?v=20261016a">
    <style>
        /* Card over the login photo (auth-background.css, deep variant as on the login page):
           solid, softly shadowed so the form stays easy to read; heading and labels in the DARIS greens. */
        .register-wrap{width:min(680px,calc(100% - 32px));margin:8px auto 32px;padding:30px 32px;background:rgba(244,250,243,.97);border:1px solid rgba(255,255,255,.6);border-radius:16px;box-shadow:0 20px 50px rgba(11,47,22,.22),0 0 0 1px rgba(26,122,34,.06)}
        .register-wrap h1{margin:0 0 6px;color:#123c1b;font-size:1.6rem;line-height:1.25;text-align:center}
        .register-wrap .lead{margin:0 auto 22px;max-width:520px;color:#5f6f5c;font-size:14px;line-height:1.5;text-align:center}
        .register-wrap .alert-success{margin:0 0 16px}
        .register-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.register-field{display:flex;flex-direction:column;gap:6px;min-width:0}.register-field.full{grid-column:1/-1}
        .register-field label{color:#123c1b;font-size:13.5px;font-weight:600}
        .register-field input,.register-field select,.register-field textarea{width:100%;min-height:46px;padding:10px 14px;border:1px solid #b8c9b5;border-radius:8px;background:#fff;color:#172017;font:inherit;font-size:15px;outline:none;transition:border-color .15s,box-shadow .15s}
        .register-field textarea{resize:vertical}
        .register-field input:focus,.register-field select:focus,.register-field textarea:focus{border-color:#1a9d00;box-shadow:0 0 0 3px rgba(26,157,0,.12)}
        .register-field small:not(.password-hint):not(.password-match-error){color:#5f6f5c;font-size:12px;line-height:1.35}
        .register-actions{display:flex;gap:16px;align-items:center;margin-top:24px}
        .register-actions .btn-login{height:46px;margin:0;padding:0 32px}
        .register-actions .btn-login:focus-visible{outline:3px solid rgba(26,157,0,.35);outline-offset:2px}
        .register-errors{margin:0 0 16px;padding:12px 16px;color:#7b1717;background:#fff1f0;border:1px solid #e8b9b5;border-radius:8px}
        .register-errors ul{margin:0;padding-left:18px}
        [data-role-fields]{display:none}
        .register-back{color:#167a22;font-weight:600;font-size:14px;text-decoration:none}
        .register-back:hover,.register-back:focus-visible{text-decoration:underline;text-underline-offset:3px}
        /* Same treatment as the legal note on the login page. */
        .register-wrap .auth-legal-note{margin:20px 0 0;padding-top:14px;border-top:1px solid rgba(23,32,23,.1);color:#5f6f5c;font-size:11.5px;line-height:1.5;text-align:center}
        .register-wrap .auth-legal-note a{color:#13741f;font-weight:600;text-decoration:none}
        .register-wrap .auth-legal-note a:hover{text-decoration:underline;text-underline-offset:2px}
        .register-wrap .auth-legal-note a:focus-visible{outline:2px solid #1a9d00;outline-offset:2px;border-radius:2px}
        /* Dark mode: same palette as the login card. */
        html[data-theme="dark"] .register-wrap{background:rgba(21,30,25,.95);border-color:rgba(255,255,255,.1);box-shadow:0 20px 50px rgba(0,0,0,.5)}
        html[data-theme="dark"] .register-wrap h1{color:#eaf7ee}
        html[data-theme="dark"] .register-wrap .lead,
        html[data-theme="dark"] .register-field small:not(.password-hint):not(.password-match-error){color:#a8b7aa}
        html[data-theme="dark"] .register-field label{color:#d7e9d9}
        html[data-theme="dark"] .register-field input,
        html[data-theme="dark"] .register-field select,
        html[data-theme="dark"] .register-field textarea{background:#111b17;border-color:#33443a;color:#edf6ee}
        html[data-theme="dark"] .register-field input::placeholder,
        html[data-theme="dark"] .register-field textarea::placeholder{color:#8b9c8d}
        html[data-theme="dark"] .register-field input:focus,
        html[data-theme="dark"] .register-field select:focus,
        html[data-theme="dark"] .register-field textarea:focus{background:#16211c;border-color:#2fb344;box-shadow:0 0 0 3px rgba(47,179,68,.18)}
        html[data-theme="dark"] .register-field select option{background:#111b17;color:#edf6ee}
        html[data-theme="dark"] .register-field input[aria-invalid="true"]{border-color:#c0574f}
        html[data-theme="dark"] .register-errors{color:#ffb4ad;background:#3a1715;border-color:#6b2b26}
        html[data-theme="dark"] .register-wrap .alert-success{background:#16301f;border-color:#2f6b3d;color:#9fe0aa}
        html[data-theme="dark"] .register-back{color:#7fd88b}
        html[data-theme="dark"] .register-wrap .auth-legal-note{border-top-color:rgba(255,255,255,.1);color:#a8b7aa}
        html[data-theme="dark"] .register-wrap .auth-legal-note a{color:#7fd88b}
        @media(max-width:600px){
            body.register-page{justify-content:flex-start;padding:20px 12px 28px}
            .register-page .seal{width:76px;height:76px;margin-bottom:8px}
            .register-page .auth-brand{margin:0 0 14px}
            .register-page .auth-system-name{font-size:38px}
            .register-page .auth-system-full-name{font-size:12px}
            .register-wrap{width:100%;margin:0 0 8px;padding:20px 16px}
            .register-wrap h1{font-size:1.3rem}
            .register-grid{grid-template-columns:1fr;gap:14px}.register-field.full{grid-column:auto}
            .register-field input,.register-field select,.register-field textarea{font-size:16px}
            .register-actions{align-items:stretch;flex-direction:column;gap:12px}
            .register-actions .btn-login{width:100%}
            .register-back{text-align:center}
        }
    </style>
</head>
<body class="register-page auth-photo-bg auth-photo-bg--deep" style="--auth-bg: url('{{ asset('assets/bg_login1.jpg') }}?v=20260930a')">
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    @include('auth.partials.brand')
    <main class="register-wrap">
        <h1>Create Account</h1>
        <p class="lead">Select your account type. Student accounts continue to use the existing student registration process.</p>
        @if ($invitationPending)<p class="alert-success">You opened a case invitation. Register with the invited email address to verify it.</p>@endif
        @if (session('register_errors'))<div class="register-errors" role="alert"><ul>@foreach (session('register_errors') as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('auth.register') }}" data-sicms-validate data-password-form>
            @darisCsrf
            <div class="register-grid">
                <div class="register-field full">
                    <label for="role">Select your account type</label>
                    <select id="role" name="role" required>
                        <option value="">Choose account type</option>
                        <option value="employee" {{ ($old['role'] ?? '') === 'employee' ? 'selected' : '' }}>Employee</option>
                        <option value="private-individual" {{ ($old['role'] ?? '') === 'private-individual' ? 'selected' : '' }}>Private Individual</option>
                    </select>
                </div>
                <div class="register-field"><label for="first_name">First Name</label><input id="first_name" name="first_name" value="{{ $old['first_name'] ?? '' }}" maxlength="100" required></div>
                <div class="register-field"><label for="last_name">Last Name</label><input id="last_name" name="last_name" value="{{ $old['last_name'] ?? '' }}" maxlength="100" required></div>
                <div class="register-field full"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ $old['email'] ?? '' }}" autocomplete="email" required><small>Use your @clsu.edu.ph or @clsu2.edu.ph address.</small></div>
                <div class="register-field"><label for="phone_number">Phone Number</label><input id="phone_number" name="phone_number" value="{{ $old['phone_number'] ?? '' }}" maxlength="20" required data-sicms-phone></div>
                <div class="register-field"><label for="gender">Sex</label><x-forms.sex-select id="gender" name="gender" :value="$old['gender'] ?? ''" :required="true" /></div>
                <div class="register-field full"><label for="address">Address</label><textarea id="address" name="address" rows="2" maxlength="1000" required>{{ $old['address'] ?? '' }}</textarea></div>
                <div class="register-field full"><label for="birthday">Birthday / Date of Birth</label><input type="date" id="birthday" name="birthday" value="{{ $old['birthday'] ?? '' }}" max="{{ date('Y-m-d') }}" required></div>
                <div data-role-fields="employee" class="register-field"><label for="employee_number">Employee Number</label><input id="employee_number" name="employee_number" value="{{ $old['employee_number'] ?? '' }}" maxlength="50"></div>
                <div data-role-fields="employee" class="register-field"><label for="position">Position</label><input id="position" name="position" value="{{ $old['position'] ?? '' }}" maxlength="255"></div>
                <div data-role-fields="employee" class="register-field full"><label for="department">College/Office/Department</label><input id="department" name="department" value="{{ $old['department'] ?? '' }}" maxlength="255"></div>
                <div data-role-fields="private-individual" class="register-field full"><label for="relationship_to_clsu">Relationship to CLSU</label><input id="relationship_to_clsu" name="relationship_to_clsu" value="{{ $old['relationship_to_clsu'] ?? '' }}" maxlength="255"></div>
                <div class="register-field full">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" autocomplete="new-password" required aria-describedby="passwordHint passwordStatus">
                        <button type="button" class="password-toggle" aria-controls="password" aria-pressed="false" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    <div class="password-meter" id="passwordMeter" data-password-meter aria-hidden="true">
                        <span data-rule="length"></span><span data-rule="upper"></span><span data-rule="lower"></span><span data-rule="number"></span><span data-rule="special"></span>
                    </div>
                    <small class="password-hint" id="passwordHint" data-password-hint>Minimum 12 characters, 1 uppercase letter, 1 lowercase letter, 1 number, and 1 special character.</small>
                    <span class="sr-only" id="passwordStatus" data-password-status aria-live="polite"></span>
                </div>
                <div class="register-field full">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required aria-describedby="confirmPasswordError">
                        <button type="button" class="password-toggle" aria-controls="confirm_password" aria-pressed="false" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    <small class="password-match-error" id="confirmPasswordError" data-password-mismatch role="alert" hidden>Passwords do not match.</small>
                </div>
            </div>
            <div class="register-actions"><button class="btn-login" type="submit">Create Account</button><a class="register-back" href="{{ route('auth.login') }}">Back to sign in</a></div>
            <p class="auth-legal-note">By creating an account, you acknowledge the <a href="{{ route('auth.terms') }}">Terms of Service</a> and <a href="{{ route('auth.privacy') }}">Privacy Notice</a>.</p>
        </form>
    </main>
    <script>
        const roleSelect = document.getElementById('role');
        const employeeFields = document.querySelectorAll('[data-role-fields="employee"]');
        const individualFields = document.querySelectorAll('[data-role-fields="private-individual"]');
        const syncRoleFields = () => {
            const role = roleSelect.value;
            employeeFields.forEach((field) => { field.style.display = role === 'employee' ? 'flex' : 'none'; field.querySelector('input').required = role === 'employee'; });
            individualFields.forEach((field) => { field.style.display = role === 'private-individual' ? 'flex' : 'none'; field.querySelector('input').required = role === 'private-individual'; });
        };
        roleSelect.addEventListener('change', syncRoleFields);
        syncRoleFields();

    </script>
    <script src="{{ asset('js/password-fields.js') }}?v=20261016a"></script>
</body>
</html>
