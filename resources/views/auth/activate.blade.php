<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activate Your Respondent Account</title>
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

    @if ($successMessage)
        <div class="form-wrap">
            <div class="alert-success">
                {{ $successMessage }}
            </div>
            <a class="btn-login" href="{{ route('auth.login') }}">Proceed to Login</a>
        </div>
    @elseif ($invitation)
        <form class="form-wrap" action="{{ route('respondent.activate') }}" method="POST">
            @darisCsrf
            <input type="hidden" name="invitation_token" value="{{ $token }}">

            <h2 style="margin:0 0 4px;color:#123c1b">Activate Your Respondent Account</h2>
            <p class="muted" style="margin:0 0 18px">Case {{ $invitation['case_number'] }}<br>
                Hello, {{ trim(($invitation['first_name'] ?? '') . ' ' . ($invitation['last_name'] ?? '')) }} — set a password to activate your account.</p>

            @if ($errorMessage)
                <p class="error-msg">{{ $errorMessage }}</p>
            @endif

            <div class="password-wrapper">
                <input type="password" class="pill-input" id="password" name="password" placeholder="New password (12+ characters)" required>
                <button type="button" class="password-toggle" id="toggle1" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </div>

            <div class="password-wrapper">
                <input type="password" class="pill-input" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                <button type="button" class="password-toggle" id="toggle2" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </div>

            <button type="submit" class="btn-login">Activate Account</button>
        </form>
    @else
        <div class="form-wrap">
            @if ($errorMessage)
                <p class="error-msg">{{ $errorMessage }}</p>
            @else
                <p class="error-msg">This activation link is no longer valid. Please use the link in your most recent invitation email, or contact the SDRU office to have a new link sent.</p>
            @endif
            <a class="create-link" href="{{ route('auth.login') }}">Return to Login</a>
        </div>
    @endif

    <script>
        function wireToggle(inputId, toggleId) {
            var input = document.getElementById(inputId);
            var btn = document.getElementById(toggleId);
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
