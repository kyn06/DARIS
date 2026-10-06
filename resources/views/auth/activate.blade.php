<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Case Invitation | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20261006a">
    <style>.activation-form{width:min(620px,calc(100vw - 32px));max-width:620px}.activation-form .pill-input{margin:6px 0}.activation-fields{display:none}.activation-fields label{display:block;margin:8px 0 3px}.activation-fields textarea,.activation-fields input,.activation-fields select{width:100%;min-height:44px;padding:10px;border:1px solid #b8c9b5;border-radius:8px}</style>
</head>
<body>
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    @include('auth.partials.brand')
    <div class="form-wrap">
        <h2 style="margin:0 0 8px;color:#123c1b">DARIS Case Invitation</h2>
        @if ($errorMessage)<p class="error-msg">{{ $errorMessage }}</p>@endif
        @if ($invitation)
            @if ($isAuthenticated)
                <p class="muted">You are signed in with a different DARIS account. Sign out, then reopen the invitation and sign in with the invited email.</p>
                <a class="btn-login" href="{{ route('auth.logout') }}">Sign Out</a>
            @else
            <p class="muted">This secure invitation is for <strong>{{ $invitation['email'] }}</strong>. No case details are shown until you verify this invitation with an account using that email.</p>
            <form class="activation-form" action="{{ route('respondent.activate') }}" method="POST">
                @darisCsrf
                <input type="hidden" name="invitation_token" value="{{ $token }}">
                <input type="email" class="pill-input" name="email" value="{{ $invitation['email'] }}" readonly required>
                <input type="text" class="pill-input" name="first_name" placeholder="First name" value="{{ old('first_name') }}" autocomplete="given-name" required>
                <input type="text" class="pill-input" name="last_name" placeholder="Last name" value="{{ old('last_name') }}" autocomplete="family-name" required>
                <label for="invitation_role">Account type</label>
                <select class="pill-input" id="invitation_role" name="role" required>
                    <option value="student" {{ old('role', 'student') === 'student' ? 'selected' : '' }}>Student</option>
                    <option value="employee" {{ old('role') === 'employee' ? 'selected' : '' }}>Employee</option>
                    <option value="private-individual" {{ old('role') === 'private-individual' ? 'selected' : '' }}>Private Individual</option>
                </select>
                <div class="activation-fields" data-activation-role="employee">
                    <label for="activation_phone">Phone Number</label><input id="activation_phone" name="phone_number" value="{{ old('phone_number') }}" data-required-for-role>
                    <label for="activation_gender">Sex</label><x-forms.sex-select id="activation_gender" name="gender" :value="old('gender', '')" data-required-for-role />
                    <label for="activation_address">Address</label><textarea id="activation_address" name="address" data-required-for-role>{{ old('address') }}</textarea>
                    <label for="activation_birthday">Birthday / Date of Birth</label><input id="activation_birthday" type="date" name="birthday" max="{{ date('Y-m-d') }}" value="{{ old('birthday') }}" data-required-for-role>
                    <label for="activation_employee_number">Employee Number</label><input id="activation_employee_number" name="employee_number" value="{{ old('employee_number') }}" data-required-for-role>
                    <label for="activation_department">College/Office/Department</label><input id="activation_department" name="department" value="{{ old('department') }}" data-required-for-role>
                    <label for="activation_position">Position</label><input id="activation_position" name="position" value="{{ old('position') }}" data-required-for-role>
                </div>
                <div class="activation-fields" data-activation-role="private-individual">
                    <label for="activation_private_phone">Phone Number</label><input id="activation_private_phone" name="phone_number" value="{{ old('phone_number') }}" data-required-for-role>
                    <label for="activation_private_gender">Sex</label><x-forms.sex-select id="activation_private_gender" name="gender" :value="old('gender', '')" data-required-for-role />
                    <label for="activation_private_address">Address</label><textarea id="activation_private_address" name="address" data-required-for-role>{{ old('address') }}</textarea>
                    <label for="activation_private_birthday">Birthday / Date of Birth</label><input id="activation_private_birthday" type="date" name="birthday" max="{{ date('Y-m-d') }}" value="{{ old('birthday') }}" data-required-for-role>
                    <label for="activation_relationship">Relationship to CLSU</label><input id="activation_relationship" name="relationship_to_clsu" value="{{ old('relationship_to_clsu') }}" data-required-for-role>
                </div>
                <input type="password" class="pill-input" name="password" placeholder="Create password (12+ characters)" autocomplete="new-password" required>
                <input type="password" class="pill-input" name="confirm_password" placeholder="Confirm password" autocomplete="new-password" required>
                <button type="submit" class="btn-login">Create Account &amp; Verify</button>
            </form>
            <p class="muted" style="text-align:center;margin-top:18px">Already have an account?</p>
            <a class="btn-login" href="{{ route('auth.login') }}?invitation={{ urlencode($token) }}">Log In to Verify Invitation</a>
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
        invitationRole.addEventListener('change', syncInvitationFields);
        syncInvitationFields();
    </script>
</body>
</html>
