<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Case Invitation | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20261006a">
</head>
<body>
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    @include('auth.partials.brand')
    <div class="form-wrap">
        <h2 style="margin:0 0 8px;color:#123c1b">DARIS Case Invitation</h2>
        @if ($errorMessage)<p class="error-msg">{{ $errorMessage }}</p>@endif
        @if ($invitation)
            @if ($isAuthenticated)
                <p class="muted">You are signed in with a different DARIS account. Sign out, then open the invitation again and sign in with the invited Student email.</p>
                <a class="btn-login" href="{{ route('auth.logout') }}">Sign Out</a>
            @else
            <p class="muted">This secure invitation is for <strong>{{ $invitation['email'] }}</strong>. No case details are shown until you verify this invitation with a Student account using that email.</p>
            <form action="{{ route('respondent.activate') }}" method="POST">
                @darisCsrf
                <input type="hidden" name="invitation_token" value="{{ $token }}">
                <input type="email" class="pill-input" name="email" value="{{ $invitation['email'] }}" readonly required>
                <input type="text" class="pill-input" name="first_name" placeholder="First name" value="{{ old('first_name') }}" autocomplete="given-name" required>
                <input type="text" class="pill-input" name="last_name" placeholder="Last name" value="{{ old('last_name') }}" autocomplete="family-name" required>
                <input type="password" class="pill-input" name="password" placeholder="Create password (12+ characters)" autocomplete="new-password" required>
                <input type="password" class="pill-input" name="confirm_password" placeholder="Confirm password" autocomplete="new-password" required>
                <button type="submit" class="btn-login">Create Student Account &amp; Verify</button>
            </form>
            <p class="muted" style="text-align:center;margin-top:18px">Already have a Student account?</p>
            <a class="btn-login" href="{{ route('auth.login') }}?invitation={{ urlencode($token) }}">Log In to Verify Invitation</a>
            @endif
        @else
            <p class="muted">Use the original invitation link or ask the SDRU office to send a new one.</p>
            <a class="create-link" href="{{ route('auth.login') }}">Return to Log In</a>
        @endif
    </div>
</body>
</html>
