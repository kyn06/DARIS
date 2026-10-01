<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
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

    <div class="form-wrap">
        <h2 style="margin:0 0 4px;color:#123c1b">Forgot Your Password?</h2>
        <p class="muted" style="margin:0 0 18px">Enter the email address on your DARIS account and we will send you a link to set a new password.</p>

        @if ($successMessage)
            <div class="alert-success">{{ $successMessage }}</div>
            <p class="muted" style="margin:0 0 14px">Nothing after a few minutes? Check your spam folder, or ask the SDRU office to reset it for you.</p>
            <a class="btn-login" href="{{ route('auth.login') }}" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none">Back to Login</a>
        @else
            @if ($errorMessage)
                <p class="error-msg">{{ $errorMessage }}</p>
            @endif

            <form action="{{ route('auth.forgot_password') }}" method="POST">
                @darisCsrf

                <input
                    type="email"
                    class="pill-input"
                    id="email"
                    name="email"
                    placeholder="Email"
                    autocomplete="email"
                    value="{{ $submittedEmail }}"
                    required
                >

                <button type="submit" class="btn-login">Send Reset Link</button>
            </form>

            <a class="create-link" href="{{ route('auth.login') }}">Back to Login</a>
        @endif
    </div>
</body>

</html>
