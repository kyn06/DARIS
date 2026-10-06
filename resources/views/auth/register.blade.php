<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Create Account | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        .register-wrap{width:min(680px,calc(100% - 32px));margin:32px auto;padding:28px;background:var(--surface,#fff);border:1px solid var(--border,#dbe7d8);border-radius:16px;box-shadow:0 12px 36px rgba(18,60,27,.12)}
        .register-wrap h1{margin:0 0 6px}.register-wrap .lead{margin:0 0 22px;color:var(--text-muted,#5f6f5c)}
        .register-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.register-field{display:flex;flex-direction:column;gap:6px}.register-field.full{grid-column:1/-1}
        .register-field input,.register-field select,.register-field textarea{width:100%;min-height:44px;padding:10px 12px;border:1px solid #b8c9b5;border-radius:8px;background:#fff;color:#172017;font:inherit}
        .register-actions{display:flex;gap:12px;align-items:center;margin-top:22px}.register-errors{padding:12px 16px;color:#7b1717;background:#fff1f0;border:1px solid #e8b9b5;border-radius:8px}
        [data-role-fields]{display:none}.register-back{color:#176827}@media(max-width:600px){.register-wrap{padding:20px}.register-grid{grid-template-columns:1fr}.register-field.full{grid-column:auto}.register-actions{align-items:stretch;flex-direction:column}}
    </style>
</head>
<body>
    @include('auth.partials.brand')
    <main class="register-wrap">
        <h1>Create Account</h1>
        <p class="lead">Select your account type. Student accounts continue to use the existing student registration process.</p>
        @if ($invitationPending)<p class="alert-success">You opened a case invitation. Register with the invited email address to verify it.</p>@endif
        @if (session('register_errors'))<div class="register-errors" role="alert"><ul>@foreach (session('register_errors') as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('auth.register') }}" data-sicms-validate>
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
                <div class="register-field full"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ $old['email'] ?? '' }}" autocomplete="email" required><small>Use your @gmail.com or @clsu.edu.ph address.</small></div>
                <div class="register-field"><label for="phone_number">Phone Number</label><input id="phone_number" name="phone_number" value="{{ $old['phone_number'] ?? '' }}" maxlength="20" required data-sicms-phone></div>
                <div class="register-field"><label for="gender">Sex</label><x-forms.sex-select id="gender" name="gender" :value="$old['gender'] ?? ''" :required="true" /></div>
                <div class="register-field full"><label for="address">Address</label><textarea id="address" name="address" rows="2" maxlength="1000" required>{{ $old['address'] ?? '' }}</textarea></div>
                <div class="register-field full"><label for="birthday">Birthday / Date of Birth</label><input type="date" id="birthday" name="birthday" value="{{ $old['birthday'] ?? '' }}" max="{{ date('Y-m-d') }}" required></div>
                <div data-role-fields="employee" class="register-field"><label for="employee_number">Employee Number</label><input id="employee_number" name="employee_number" value="{{ $old['employee_number'] ?? '' }}" maxlength="50"></div>
                <div data-role-fields="employee" class="register-field"><label for="position">Position</label><input id="position" name="position" value="{{ $old['position'] ?? '' }}" maxlength="255"></div>
                <div data-role-fields="employee" class="register-field full"><label for="department">College/Office/Department</label><input id="department" name="department" value="{{ $old['department'] ?? '' }}" maxlength="255"></div>
                <div data-role-fields="private-individual" class="register-field full"><label for="relationship_to_clsu">Relationship to CLSU</label><input id="relationship_to_clsu" name="relationship_to_clsu" value="{{ $old['relationship_to_clsu'] ?? '' }}" maxlength="255"></div>
                <div class="register-field"><label for="password">Password</label><input type="password" id="password" name="password" minlength="12" autocomplete="new-password" required></div>
                <div class="register-field"><label for="confirm_password">Confirm Password</label><input type="password" id="confirm_password" name="confirm_password" minlength="12" autocomplete="new-password" required></div>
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
</body>
</html>
