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
    <link rel="stylesheet" href="{{ asset('css/auth-forms.css') }}?v=20261016a">
    <link rel="stylesheet" href="{{ asset('css/searchable-select.css') }}?v=20261016a">
    <style>
        /* Card over the login photo (auth-background.css, deep variant as on the login page):
           solid, softly shadowed so the form stays easy to read; heading and labels in the DARIS greens.
           Field styles: public/css/auth-forms.css. */
        .register-wrap{width:min(680px,calc(100% - 32px));margin:8px auto 32px;padding:28px 32px;background:rgba(244,250,243,.97);border:1px solid rgba(255,255,255,.6);border-radius:16px;box-shadow:0 20px 50px rgba(11,47,22,.22),0 0 0 1px rgba(26,122,34,.06)}
        .register-wrap h1{margin:0 0 6px;color:#123c1b;font-size:1.6rem;line-height:1.25;text-align:center}
        .register-wrap .lead{margin:0 auto 18px;max-width:520px;color:#5f6f5c;font-size:14px;line-height:1.5;text-align:center}
        .register-wrap .alert-success{margin:0 0 16px}
        .register-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px 14px}
        .register-field{grid-column:span 3}
        .register-grid .full{grid-column:1/-1}
        .register-grid .name-field{grid-column:span 3}
        .register-grid .contact-field{grid-column:span 2}
        /* Compact rows: short fields share a row (6-column grid). */
        .register-grid .third{grid-column:span 2}
        .register-grid .two-thirds{grid-column:span 4}
        .register-grid .half{grid-column:span 3}
        .register-grid textarea.auth-input.single-line{min-height:46px;height:46px;line-height:1.4;resize:vertical}
        .register-section{grid-column:1/-1;display:flex;align-items:center;gap:10px;margin:6px 0 -4px;color:#167a22;font-size:12px;font-weight:700;letter-spacing:.05em;text-transform:uppercase}
        .register-section::after{content:"";flex:1;height:1px;background:rgba(23,32,23,.12)}
        .register-actions{display:flex;gap:16px;align-items:center;margin-top:24px}
        .register-actions .btn-login{height:46px;margin:0;padding:0 32px}
        .register-actions .btn-login:focus-visible{outline:3px solid rgba(26,157,0,.35);outline-offset:2px}
        .register-errors{display:flex;gap:10px;margin:0 0 18px;padding:12px 16px;color:#7b1717;background:#fff1f0;border:1px solid #e8b9b5;border-radius:8px;font-size:14px;line-height:1.45}
        .register-errors .bi{flex:0 0 auto;margin-top:1px}
        .register-errors ul{margin:4px 0 0;padding-left:18px}
        [data-role-fields][hidden]{display:none}
        .register-back{color:#167a22;font-weight:600;font-size:14px;text-decoration:none}
        .register-back:hover,.register-back:focus-visible{text-decoration:underline;text-underline-offset:3px}
        .register-field .password-meter{margin-top:2px}
        /* Same treatment as the legal note on the login page. */
        .register-wrap .auth-legal-note{margin:20px 0 0;padding-top:14px;border-top:1px solid rgba(23,32,23,.1);color:#5f6f5c;font-size:11.5px;line-height:1.5;text-align:center}
        .register-wrap .auth-legal-note a{color:#13741f;font-weight:600;text-decoration:none}
        .register-wrap .auth-legal-note a:hover{text-decoration:underline;text-underline-offset:2px}
        .register-wrap .auth-legal-note a:focus-visible{outline:2px solid #1a9d00;outline-offset:2px;border-radius:2px}
        /* Dark mode: same palette as the login card. */
        html[data-theme="dark"] .register-wrap{background:rgba(21,30,25,.95);border-color:rgba(255,255,255,.1);box-shadow:0 20px 50px rgba(0,0,0,.5)}
        html[data-theme="dark"] .register-wrap h1{color:#eaf7ee}
        html[data-theme="dark"] .register-wrap .lead{color:#a8b7aa}
        html[data-theme="dark"] .register-section{color:#7fd88b}
        html[data-theme="dark"] .register-section::after{background:rgba(255,255,255,.1)}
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
            .register-grid{grid-template-columns:1fr;gap:12px}
            .register-grid .full{grid-column:auto}
            .register-field,.register-grid .name-field,.register-grid .contact-field,
            .register-grid .third,.register-grid .two-thirds,.register-grid .half{grid-column:auto}
            .register-grid textarea.auth-input.single-line{height:auto;min-height:70px}
            .register-actions{align-items:stretch;flex-direction:column;gap:12px}
            .register-actions .btn-login{width:100%}
            .register-back{text-align:center}
        }
    </style>
</head>
@php
    $fieldErrors = $fieldErrors ?? [];
    $role = $old['role'] ?? '';
    // aria-invalid / aria-describedby for a field rendered with a server error (inline-validation.js keeps them in sync).
    $invalid = fn (string $field) => !empty($fieldErrors[$field]) ? 'aria-invalid=true' : '';
@endphp
<body class="register-page auth-photo-bg auth-photo-bg--deep" style="--auth-bg: url('{{ asset('assets/bg_login1.jpg') }}?v=20260930a')">
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    @include('auth.partials.brand')
    <main class="register-wrap">
        <h1>Create Account</h1>
        <p class="lead">Choose <strong>Employee</strong> if you are CLSU faculty or staff, or <strong>Private Individual</strong> if you are not a CLSU student or employee. Students use the student registration process.</p>
        <p class="auth-required-note">Fields marked <span class="req" aria-hidden="true">*</span> are required.</p>
        @if ($invitationPending)<p class="alert-success">You opened a case invitation. Register with the invited email address to verify it.</p>@endif
        @if (session('register_errors'))
            <div class="register-errors" role="alert">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <div><strong>Please correct the highlighted fields.</strong><ul>@foreach (session('register_errors') as $message)<li>{{ $message }}</li>@endforeach</ul></div>
            </div>
        @endif
        <form method="POST" action="{{ route('auth.register') }}" data-inline-validate data-password-form>
            @darisCsrf
            <div class="register-grid">
                <div class="register-section">Account and personal information</div>
                <div class="auth-field register-field third" data-field>
                    <label class="auth-label" for="role">Account type <span class="req" aria-hidden="true">*</span></label>
                    <select class="auth-input" id="role" name="role" required data-error-required="Select Employee or Private Individual." {{ $invalid('role') }}>
                        <option value="">Select your account type</option>
                        <option value="employee" @selected($role === 'employee')>Employee</option>
                        <option value="private-individual" @selected($role === 'private-individual')>Private Individual</option>
                    </select>
                    @include('auth.partials.field-error', ['field' => 'role'])
                </div>
                <div class="auth-field register-field third" data-field>
                    <label class="auth-label" for="first_name">First name <span class="req" aria-hidden="true">*</span></label>
                    <input class="auth-input" id="first_name" name="first_name" value="{{ $old['first_name'] ?? '' }}" maxlength="100" autocomplete="given-name" placeholder="e.g. Juan" required data-error-required="Enter your first name." {{ $invalid('first_name') }}>
                    @include('auth.partials.field-error', ['field' => 'first_name'])
                </div>
                <div class="auth-field register-field third" data-field>
                    <label class="auth-label" for="last_name">Last name <span class="req" aria-hidden="true">*</span></label>
                    <input class="auth-input" id="last_name" name="last_name" value="{{ $old['last_name'] ?? '' }}" maxlength="100" autocomplete="family-name" placeholder="e.g. Dela Cruz" required data-error-required="Enter your last name." {{ $invalid('last_name') }}>
                    @include('auth.partials.field-error', ['field' => 'last_name'])
                </div>
                <div class="auth-field register-field contact-field" data-field>
                    <label class="auth-label" for="email">CLSU email address <span class="req" aria-hidden="true">*</span></label>
                    <div class="auth-control">
                        <i class="bi bi-envelope auth-icon" aria-hidden="true"></i>
                        <input class="auth-input" type="email" id="email" name="email" value="{{ $old['email'] ?? '' }}" maxlength="255" autocomplete="email" placeholder="name@clsu.edu.ph"
                            pattern="[^@\s]+@(clsu\.edu\.ph|clsu2\.edu\.ph)" aria-describedby="emailHint" required
                            data-error-required="Enter your CLSU email address." data-error-invalid="Use a @clsu.edu.ph or @clsu2.edu.ph email address." {{ $invalid('email') }}>
                    </div>
                    <small class="auth-hint" id="emailHint">Use your @clsu.edu.ph or @clsu2.edu.ph address.</small>
                    @include('auth.partials.field-error', ['field' => 'email'])
                </div>
                <div class="auth-field register-field contact-field" data-field>
                    <label class="auth-label" for="phone_number">Mobile number <span class="req" aria-hidden="true">*</span></label>
                    <div class="auth-control">
                        <i class="bi bi-phone auth-icon" aria-hidden="true"></i>
                        <input class="auth-input" type="tel" id="phone_number" name="phone_number" value="{{ $old['phone_number'] ?? '' }}" maxlength="20" autocomplete="tel" inputmode="tel" placeholder="0917 123 4567"
                            pattern="(\+63|0)[0-9 \-]+" required data-error-required="Enter your mobile number." data-error-invalid="{{ \App\Helpers\PhoneNumber::ERROR_MESSAGE }}" {{ $invalid('phone_number') }}>
                    </div>
                    @include('auth.partials.field-error', ['field' => 'phone_number'])
                </div>
                <div class="auth-field register-field contact-field" data-field>
                    <label class="auth-label" for="gender">Sex <span class="req" aria-hidden="true">*</span></label>
                    <x-forms.sex-select class="auth-input" id="gender" name="gender" :value="$old['gender'] ?? ''" :required="true" data-error-required="Select Male or Female." />
                    @include('auth.partials.field-error', ['field' => 'gender'])
                </div>
                <div class="auth-field register-field third" data-field>
                    <label class="auth-label" for="birthday">Date of birth <span class="req" aria-hidden="true">*</span></label>
                    <input class="auth-input" type="date" id="birthday" name="birthday" value="{{ $old['birthday'] ?? '' }}" max="{{ date('Y-m-d') }}" autocomplete="bday" required data-error-required="Enter your date of birth." {{ $invalid('birthday') }}>
                    @include('auth.partials.field-error', ['field' => 'birthday'])
                </div>
                <div class="auth-field register-field two-thirds" data-field>
                    <label class="auth-label" for="address">Home address <span class="req" aria-hidden="true">*</span></label>
                    <textarea class="auth-input single-line" id="address" name="address" rows="1" maxlength="1000" autocomplete="street-address" placeholder="Street, barangay, city/municipality, province" required data-error-required="Enter your address." {{ $invalid('address') }}>{{ $old['address'] ?? '' }}</textarea>
                    @include('auth.partials.field-error', ['field' => 'address'])
                </div>

                <div class="register-section" data-role-fields="employee" hidden>Employee information</div>
                <div class="auth-field register-field" data-role-fields="employee" data-field hidden>
                    <label class="auth-label" for="employee_number">Employee number <span class="req" aria-hidden="true">*</span></label>
                    <div class="auth-control">
                        <i class="bi bi-person-badge auth-icon" aria-hidden="true"></i>
                        <input class="auth-input" id="employee_number" name="employee_number" value="{{ $old['employee_number'] ?? '' }}" {!! \App\Helpers\EmployeeNumber::inputAttributes() !!} placeholder="e.g. 2019-0123 (as on your CLSU ID)" data-error-required="Enter your employee number." {{ $invalid('employee_number') }}>
                    </div>
                    @include('auth.partials.field-error', ['field' => 'employee_number'])
                </div>
                <div class="auth-field register-field" data-role-fields="employee" data-field hidden>
                    <label class="auth-label" for="position">Position / designation <span class="req" aria-hidden="true">*</span></label>
                    <input class="auth-input" id="position" name="position" value="{{ $old['position'] ?? '' }}" maxlength="255" autocomplete="organization-title" placeholder="e.g. Instructor I, Administrative Aide" data-error-required="Enter your position." {{ $invalid('position') }}>
                    @include('auth.partials.field-error', ['field' => 'position'])
                </div>
                <div class="auth-field register-field full" data-role-fields="employee" data-field hidden>
                    <label class="auth-label" for="department">College, office, or department <span class="req" aria-hidden="true">*</span></label>
                    <x-forms.affiliation-select class="auth-input" id="department" name="department" :value="$old['department'] ?? ''" :allow-legacy="false" :require-department="true" aria-describedby="departmentHint"
                        data-error-required="Select your college and department, or your office." :aria-invalid="!empty($fieldErrors['department']) ? 'true' : null" />
                    <small class="auth-hint" id="departmentHint">Type to search. Choose your college and department, or your office.</small>
                    @include('auth.partials.field-error', ['field' => 'department'])
                </div>

                <div class="register-section" data-role-fields="private-individual" hidden>Connection to CLSU</div>
                <div class="auth-field register-field full" data-role-fields="private-individual" data-field hidden>
                    <label class="auth-label" for="relationship_to_clsu">Relationship to CLSU <span class="req" aria-hidden="true">*</span></label>
                    <input class="auth-input" id="relationship_to_clsu" name="relationship_to_clsu" value="{{ $old['relationship_to_clsu'] ?? '' }}" maxlength="255" placeholder="e.g. Parent of a student, visitor, contractor" data-error-required="Describe your relationship to CLSU." {{ $invalid('relationship_to_clsu') }}>
                    @include('auth.partials.field-error', ['field' => 'relationship_to_clsu'])
                </div>

                <div class="register-section">Password</div>
                <div class="auth-field register-field half" data-field>
                    <label class="auth-label" for="password">Password <span class="req" aria-hidden="true">*</span></label>
                    <div class="auth-control password-wrapper">
                        <i class="bi bi-lock auth-icon" aria-hidden="true"></i>
                        <input class="auth-input" type="password" id="password" name="password" autocomplete="new-password" placeholder="Create a strong password" required data-error-required="Create a password." aria-describedby="passwordHint passwordStatus" {{ $invalid('password') }}>
                        <button type="button" class="password-toggle" aria-controls="password" aria-pressed="false" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    <div class="password-meter" id="passwordMeter" data-password-meter aria-hidden="true">
                        <span data-rule="length"></span><span data-rule="upper"></span><span data-rule="lower"></span><span data-rule="number"></span><span data-rule="special"></span>
                    </div>
                    <small class="password-hint" id="passwordHint" data-password-hint>Minimum 12 characters, 1 uppercase letter, 1 lowercase letter, 1 number, and 1 special character.</small>
                    <span class="sr-only" id="passwordStatus" data-password-status aria-live="polite"></span>
                    @include('auth.partials.field-error', ['field' => 'password'])
                </div>
                <div class="auth-field register-field half" data-field>
                    <label class="auth-label" for="confirm_password">Confirm password <span class="req" aria-hidden="true">*</span></label>
                    <div class="auth-control password-wrapper">
                        <i class="bi bi-lock auth-icon" aria-hidden="true"></i>
                        <input class="auth-input" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" placeholder="Re-enter your password" required data-error-required="Re-enter your password." aria-describedby="confirmPasswordError">
                        <button type="button" class="password-toggle" aria-controls="confirm_password" aria-pressed="false" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    <small class="password-match-error" id="confirmPasswordError" data-password-mismatch role="alert" hidden>Passwords do not match.</small>
                    @include('auth.partials.field-error', ['field' => 'confirm_password'])
                </div>
            </div>
            <div class="register-actions"><button class="btn-login" type="submit" data-submit-button data-loading-label="Creating account…">Create Account</button><a class="register-back" href="{{ route('auth.login') }}">Back to sign in</a></div>
            <p class="auth-legal-note">By creating an account, you acknowledge the <a href="{{ route('auth.terms') }}">Terms of Service</a> and <a href="{{ route('auth.privacy') }}">Privacy Notice</a>.</p>
        </form>
    </main>
    <script>
        // Show only the selected account type's fields; hidden ones are disabled so they are neither required nor posted.
        // Only named (posted) fields: the College/Department dropdowns follow their own hidden field.
        (function () {
            const roleSelect = document.getElementById('role');
            const syncRoleFields = () => {
                document.querySelectorAll('[data-role-fields]').forEach((group) => {
                    const shown = group.dataset.roleFields === roleSelect.value;
                    group.hidden = !shown;
                    group.querySelectorAll('input[name], select[name], textarea[name]').forEach((control) => {
                        control.disabled = !shown;
                        control.required = shown;
                    });
                });
            };
            roleSelect.addEventListener('change', syncRoleFields);
            syncRoleFields();
        })();
    </script>
    <script src="{{ asset('js/inline-validation.js') }}?v=20261016a"></script>
    <script src="{{ asset('js/searchable-select.js') }}?v=20261016a"></script>
    <script src="{{ asset('js/password-fields.js') }}?v=20261016a"></script>
</body>
</html>
