<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Case Invitation | DARIS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/password-fields.css') }}?v=20261016a">
    <link rel="stylesheet" href="{{ asset('css/searchable-select.css') }}?v=20261016a">
    <link rel="stylesheet" href="{{ asset('css/auth-background.css') }}?v=20261016a">
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20261006a">
    <style>
        /* The card is sized to hold the 620px form; the form fills the card instead of
           measuring itself against the viewport (100vw ignored the card's own padding). */
        .activation-wrap{max-width:672px}
        .activation-title{margin:0 0 8px;color:#123c1b;font-size:1.5em;line-height:1.25;text-align:center}
        html[data-theme="dark"] .activation-title{color:#eaf7ee}
        .activation-intro{width:100%;line-height:1.5;overflow-wrap:anywhere;text-align:center;margin:0 0 18px}
        .activation-wrap .error-msg{max-width:100%;overflow-wrap:anywhere;margin:0 0 12px;padding-left:0}

        /* Account setup form: labelled fields in one column (names side by side on
           wider screens), matching the Create Account page. */
        .activation-form{width:100%;max-width:620px;min-width:0;display:flex;flex-direction:column;gap:14px}
        .activation-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .activation-field{display:flex;flex-direction:column;gap:6px;min-width:0}
        .activation-form label{display:block;margin:0;color:#123c1b;font-size:13.5px;font-weight:600}
        html[data-theme="dark"] .activation-form label{color:#d7e9d9}
        .activation-form .pill-input{display:block;width:100%;max-width:100%;min-width:0;height:46px;margin:0;padding:0 14px;font-size:15px}
        .activation-form .pill-input[readonly]{background:#eef3ed;color:#4a5a48;cursor:default}
        html[data-theme="dark"] .activation-form .pill-input[readonly]{background:#1a2620;color:#c6d8c8}
        .activation-note{color:#5f6f5c;font-size:12px;line-height:1.35}
        html[data-theme="dark"] .activation-note{color:#a8b7aa}
        .activation-fields{display:none}
        .activation-fields label{margin:10px 0 4px}
        .activation-fields label:first-child{margin-top:0}
        .activation-fields textarea,.activation-fields input,.activation-fields select{display:block;width:100%;max-width:100%;min-width:0;min-height:44px;padding:10px;border:1px solid #b8c9b5;border-radius:8px;font:inherit}
        .activation-submit{align-self:flex-start;margin:4px 0 0;padding:0 28px;height:46px;transition:opacity .15s,transform .1s,box-shadow .15s}
        .activation-submit:not(:disabled):hover{box-shadow:0 12px 26px rgba(26,157,0,.28)}
        .activation-login{display:inline-flex;align-items:center;justify-content:center;max-width:100%;text-align:center;text-decoration:none}
        .activation-alt{width:100%;margin-top:18px;text-align:center}
        .activation-alt p{margin:0 0 10px}

        @media screen and (max-width:575.98px){
            body.activation-page{justify-content:flex-start;min-height:100vh;min-height:100dvh;
                padding:max(16px,env(safe-area-inset-top)) max(12px,env(safe-area-inset-right)) max(24px,calc(env(safe-area-inset-bottom) + 16px)) max(12px,env(safe-area-inset-left))}
            .activation-page .auth-theme-toggle{top:max(12px,env(safe-area-inset-top));right:max(12px,env(safe-area-inset-right))}
            .activation-page .seal{width:76px;height:76px;margin-bottom:8px}
            .activation-page .auth-brand{margin:0 0 14px;padding:0 8px}
            .activation-page .auth-system-name{font-size:38px}
            .activation-page .auth-system-full-name{font-size:12px}
            .activation-wrap{padding:18px 14px}
            .activation-title{font-size:1.25rem}
            .activation-intro{font-size:13.5px;margin-bottom:12px}
            .activation-form{gap:12px}
            .activation-row{grid-template-columns:1fr;gap:12px}
            .activation-form .pill-input,.activation-fields input,.activation-fields select{height:46px;min-height:46px;padding:0 14px;font-size:16px}
            .activation-fields textarea{min-height:88px;padding:10px 14px;font-size:16px;resize:vertical}
            .activation-fields input[type="date"]{-webkit-appearance:none;appearance:none;line-height:46px}
            .activation-form label{font-size:13px}
            .activation-submit,.activation-login{display:flex;align-self:stretch;width:100%;height:auto;min-height:46px;padding:10px 16px;font-size:16px;line-height:1.25;white-space:normal;justify-content:center;align-items:center}
            .activation-alt{margin-top:16px;padding-top:14px;border-top:1px solid var(--line)}
            .activation-alt p{font-size:13.5px;margin-bottom:8px}
            .activation-alt .btn-login{margin-bottom:0}
        }
        @media screen and (max-width:399.98px){
            .activation-page .seal{width:68px;height:68px}
            .activation-page .auth-system-name{font-size:34px}
            .activation-wrap{padding:16px 12px}
            .activation-title{font-size:1.15rem}
        }
    </style>
</head>
<body class="activation-page auth-photo-bg" style="--auth-bg: url('{{ asset('assets/bg_login1.jpg') }}?v=20260930a')">
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    @include('auth.partials.brand')
    <div class="form-wrap activation-wrap">
        @php($showSetup = $invitation && !$isAuthenticated)
        @php($lockedRole = $invitation['locked_role'] ?? null)
        <h2 class="activation-title">{{ $showSetup ? 'Set Up Your DARIS Account' : 'DARIS Case Invitation' }}</h2>
        @if ($showSetup)
            <p class="muted activation-intro">Your invitation has been verified. Create a secure password to activate your account and access your assigned complaint case.</p>
        @endif
        @if ($errorMessage)<p class="error-msg" role="alert">{{ $errorMessage }}</p>@endif
        @if ($invitation)
            @if ($isAuthenticated)
                <p class="muted">You are signed in with a different DARIS account. Sign out, then reopen the invitation and sign in with the invited email.</p>
                <a class="btn-login" href="{{ route('auth.logout') }}">Sign Out</a>
            @else
            <form class="activation-form" action="{{ route('respondent.activate') }}" method="POST" data-password-form>
                @darisCsrf
                <input type="hidden" name="invitation_token" value="{{ $token }}">
                <div class="activation-field">
                    <label for="activation_email">Invited Email</label>
                    <input type="email" class="pill-input" id="activation_email" name="email" value="{{ $invitation['email'] }}" readonly required aria-describedby="activationEmailNote">
                    <small class="activation-note" id="activationEmailNote">Your account must use this email. No case details are shown until the invitation is verified.</small>
                </div>
                <div class="activation-row">
                    <div class="activation-field">
                        <label for="activation_first_name">First Name</label>
                        <input type="text" class="pill-input" id="activation_first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required>
                    </div>
                    <div class="activation-field">
                        <label for="activation_last_name">Last Name</label>
                        <input type="text" class="pill-input" id="activation_last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required>
                    </div>
                </div>
                <div class="activation-field">
                    @if ($lockedRole)
                        <label for="invitation_role_display">Account Type</label>
                        <input type="text" class="pill-input" id="invitation_role_display" value="{{ $roleLabels[$lockedRole] }}" readonly aria-describedby="invitationRoleNote">
                        <input type="hidden" id="invitation_role" name="role" value="{{ $lockedRole }}">
                        <small class="activation-note" id="invitationRoleNote">Set by your case invitation.</small>
                    @else
                        <label for="invitation_role">Account Type</label>
                        <select class="pill-input" id="invitation_role" name="role" required>
                            <option value="student" {{ old('role', 'student') === 'student' ? 'selected' : '' }}>Student</option>
                            <option value="employee" {{ old('role') === 'employee' ? 'selected' : '' }}>Employee</option>
                            <option value="private-individual" {{ old('role') === 'private-individual' ? 'selected' : '' }}>Private Individual</option>
                        </select>
                    @endif
                </div>
                <div class="activation-fields" data-activation-role="employee">
                    <label for="activation_phone">Phone Number</label><input id="activation_phone" name="phone_number" value="{{ old('phone_number') }}" data-required-for-role>
                    <label for="activation_gender">Sex</label><x-forms.sex-select id="activation_gender" name="gender" :value="old('gender', '')" data-required-for-role />
                    <label for="activation_address">Address</label><textarea id="activation_address" name="address" data-required-for-role>{{ old('address') }}</textarea>
                    <label for="activation_birthday">Birthday / Date of Birth</label><input id="activation_birthday" type="date" name="birthday" max="{{ date('Y-m-d') }}" value="{{ old('birthday') }}" data-required-for-role>
                    <label for="activation_employee_number">Employee Number</label><input id="activation_employee_number" name="employee_number" value="{{ old('employee_number') }}" {!! \App\Helpers\EmployeeNumber::inputAttributes() !!} data-required-for-role>
                    <label for="activation_department">College/Office/Department</label><x-forms.affiliation-select id="activation_department" name="department" :value="old('department', '')" :allow-legacy="false" data-required-for-role />
                    <label for="activation_position">Position</label><input id="activation_position" name="position" value="{{ old('position') }}" data-required-for-role>
                </div>
                <div class="activation-fields" data-activation-role="private-individual">
                    <label for="activation_private_phone">Phone Number</label><input id="activation_private_phone" name="phone_number" value="{{ old('phone_number') }}" data-required-for-role>
                    <label for="activation_private_gender">Sex</label><x-forms.sex-select id="activation_private_gender" name="gender" :value="old('gender', '')" data-required-for-role />
                    <label for="activation_private_address">Address</label><textarea id="activation_private_address" name="address" data-required-for-role>{{ old('address') }}</textarea>
                    <label for="activation_private_birthday">Birthday / Date of Birth</label><input id="activation_private_birthday" type="date" name="birthday" max="{{ date('Y-m-d') }}" value="{{ old('birthday') }}" data-required-for-role>
                    <label for="activation_relationship">Relationship to CLSU</label><input id="activation_relationship" name="relationship_to_clsu" value="{{ old('relationship_to_clsu') }}" data-required-for-role>
                </div>
                <div class="activation-field">
                    <label for="password">Create Password</label>
                    <div class="password-wrapper">
                        <input type="password" class="pill-input" id="password" name="password" autocomplete="new-password" required aria-describedby="passwordHint passwordStatus">
                        <button type="button" class="password-toggle" aria-controls="password" aria-pressed="false" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    <div class="password-meter" data-password-meter aria-hidden="true">
                        <span data-rule="length"></span><span data-rule="upper"></span><span data-rule="lower"></span><span data-rule="number"></span><span data-rule="special"></span>
                    </div>
                    <small class="password-hint" id="passwordHint" data-password-hint>Minimum 12 characters, 1 uppercase letter, 1 lowercase letter, 1 number, and 1 special character.</small>
                    <span class="sr-only" id="passwordStatus" data-password-status aria-live="polite"></span>
                </div>
                <div class="activation-field">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" class="pill-input" id="confirm_password" name="confirm_password" autocomplete="new-password" required aria-describedby="confirmPasswordError">
                        <button type="button" class="password-toggle" aria-controls="confirm_password" aria-pressed="false" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    <small class="password-match-error" id="confirmPasswordError" data-password-mismatch role="alert" hidden>Passwords do not match.</small>
                </div>
                <button type="submit" class="btn-login activation-submit" data-submit-button data-loading-label="Creating account...">Create Account &amp; Verify</button>
            </form>
            <div class="activation-alt">
                <p class="muted">Already have an account?</p>
                <a class="btn-login activation-login" href="{{ route('auth.login') }}?invitation={{ urlencode($token) }}">Log In to Verify Invitation</a>
            </div>
            @endif
        @else
            <p class="muted">Use the original invitation link or ask the SDRU office to send a new one.</p>
            <a class="create-link" href="{{ route('auth.login') }}">Return to Log In</a>
        @endif
    </div>
    <script>
        const invitationRole = document.getElementById('invitation_role');
        const syncInvitationFields = () => document.querySelectorAll('[data-activation-role]').forEach((section) => {
            const show = section.dataset.activationRole === invitationRole.value;
            section.style.display = show ? 'block' : 'none';
            section.querySelectorAll('[data-required-for-role]').forEach((field) => { field.required = show; field.disabled = !show; });
        });
        if (invitationRole) {
            invitationRole.addEventListener('change', syncInvitationFields);
            syncInvitationFields();
        }
    </script>
    <script src="{{ asset('js/searchable-select.js') }}?v=20261016a"></script>
    <script src="{{ asset('js/password-fields.js') }}?v=20261016a"></script>
</body>
</html>
