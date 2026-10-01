<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set a New Password</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20260928a">
</head>

<body>
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    <img class="seal" src="{{ asset('assets/clsulogo.png') }}" alt="clsu logo">
    <p class="org-name">Office of Student Affairs - Student<br>Discipline and Reformation Unit</p>

    @if ($renderForm)
        <form class="form-wrap" action="{{ route('auth.reset_password') }}" method="POST">
            @darisCsrf
            <input type="hidden" name="reset_token" value="{{ $token }}">

            <h2 style="margin:0 0 4px;color:#123c1b">Set a New Password</h2>
            <p class="muted" style="margin:0 0 18px">
                @if ($account)
                    Hello, {{ trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? '')) }} &mdash; choose a new password for {{ (string) $account['email'] }}.
                @else
                    Choose a new password for your DARIS account.
                @endif
                @if ($validityNote !== '')<br>{{ $validityNote }}@endif
            </p>

            @if ($errorMessage)
                <p class="error-msg">{{ $errorMessage }}</p>
            @endif

            <div class="password-wrapper">
                <input type="password" class="pill-input" id="password" name="password" placeholder="New password (12+ characters)" autocomplete="new-password" minlength="12" required>
                <button type="button" class="password-toggle" id="toggle1" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </div>

            <div class="password-wrapper">
                <input type="password" class="pill-input" id="confirm_password" name="confirm_password" placeholder="Confirm new password" autocomplete="new-password" minlength="12" required>
                <button type="button" class="password-toggle" id="toggle2" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </div>

            <button type="submit" class="btn-login">Save New Password</button>
        </form>
    @else
        <div class="form-wrap">
            <p class="error-msg">{{ $errorMessage ?: 'This reset link is invalid or has expired. Please ask for a new one.' }}</p>
            <a class="create-link" href="{{ route('auth.forgot_password') }}">Ask for a new link</a>
            <a class="create-link" href="{{ route('auth.login') }}">Return to Login</a>
        </div>
    @endif

    <script>
        function wireToggle(inputId, toggleId) {
            var input = document.getElementById(inputId);
            var btn = document.getElementById(toggleId);
            if (!input || !btn) return;
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
            });
        }
        wireToggle('password', 'toggle1');
        wireToggle('confirm_password', 'toggle2');
    </script>
</body>

</html>
