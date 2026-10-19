<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Log In | DARIS</title>
    @if ($justLoggedOut)
    <script>
        // Marks this browser as signed out. A protected page restored from the
        // back/forward cache reads this before it is allowed to paint, and
        // sends the visitor back here instead of replaying cached case data.
        (function () {
            var key = {!! $logoutFlagValue !!};
            var stamp = String(Date.now());
            try { sessionStorage.setItem(key, stamp); } catch (e) {}
            try { localStorage.setItem(key, stamp); } catch (e) {}
            // Hide the marker from the address bar and from a later refresh.
            try {
                var url = new URL(window.location.href);
                url.searchParams.delete('logged_out');
                window.history.replaceState(null, '', url.pathname + url.search + url.hash);
            } catch (e) {}
        })();
    </script>
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261013a">
    <style>
:root {
    --sicms-green-950: #0b2f16;
    --sicms-green-900: #123c1b;
    --sicms-green-700: #167a22;
    --sicms-green-600: #1A9D00;
    --sicms-green-100: #eaf7e8;
    --sicms-page: #f4f7f2;
    --sicms-surface: #ffffff;
    --sicms-line: #dbe7d8;
    --sicms-text: #172017;
    --sicms-muted: #5f6f5c;
}

/* --login-bg is set inline by the login view with app_url('public/assets/...')
   because this stylesheet is served through the clean /layout/ URL, so a
   relative "../../../public/..." path would resolve outside the app root. */
body {
    background-image: linear-gradient(rgba(11, 47, 22, 0.58),
            rgba(11, 47, 22, 0.66)),
        var(--login-bg, none);
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;
}

/* Softens the photo backdrop. The blur lives on a fixed overlay rather than on
   the body itself so it never blurs the login form, chat panel, or banner. */
body::before {
    content: "";
    position: fixed;
    inset: -2%;
    z-index: -1;
    pointer-events: none;
    backdrop-filter: blur(var(--login-bg-blur, 6px)) saturate(1.05);
    -webkit-backdrop-filter: blur(var(--login-bg-blur, 6px)) saturate(1.05);
}

.seal {
    filter: drop-shadow(0 4px 12px rgba(0, 0, 0, .25));
}

.org-name,
.auth-brand {
    color: #fff;
    text-shadow: 0 1px 4px rgba(0, 0, 0, .35);
}

.auth-system-name {
    text-shadow: 0 2px 10px rgba(0, 0, 0, .35);
}

.form-wrap {
    background: rgba(244, 250, 243, .9);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, .45);
    border-radius: 16px;
    box-shadow:
        0 20px 50px rgba(0, 0, 0, .25),
        0 0 0 1px rgba(255, 255, 255, .12) inset;
    padding: 32px 28px;
    max-width: 400px;
}

.auth-footer {
    color: rgba(255, 255, 255, .8);
    text-align: center;
    margin-top: 1.2rem;
    font-size: 12px;
}

.auth-footer a {
    color: rgba(255, 255, 255, .9);
    text-decoration: none;
}

.auth-footer a:hover,
.auth-footer a:focus-visible {
    text-decoration: underline;
}

/* Secondary legal note under the sign-in actions. */
.auth-legal-note {
    width: 100%;
    margin: 18px 0 0;
    padding-top: 14px;
    border-top: 1px solid rgba(23, 32, 23, .1);
    font-size: 11px;
    line-height: 1.5;
    text-align: center;
    color: #5f6f5c;
}

.auth-legal-note a {
    color: #13741f;
    font-weight: 600;
    text-decoration: none;
}

.auth-legal-note a:hover {
    text-decoration: underline;
    text-underline-offset: 2px;
}

.auth-legal-note a:focus-visible {
    outline: 2px solid #1A9D00;
    outline-offset: 2px;
    border-radius: 2px;
}

.visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}

html[data-theme="dark"] .auth-legal-note {
    border-top-color: rgba(255, 255, 255, .1);
    color: #a8b7aa;
}

html[data-theme="dark"] .auth-legal-note a {
    color: #8ee09b;
}

.auth-footer a:focus-visible {
    outline: 2px solid rgba(255, 255, 255, .85);
    outline-offset: 2px;
    border-radius: 2px;
}

.sdruchat-launcher {
    position: fixed;
    right: 28px;
    bottom: 28px;
    z-index: 1000;
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 218px;
    padding: 11px 13px 11px 11px;
    border: 1px solid rgba(255, 255, 255, .22);
    border-radius: 18px;
    background: linear-gradient(135deg, var(--sicms-green-900), #1d6328);
    color: #fff;
    font-family: 'Poppins', sans-serif;
    text-align: left;
    cursor: pointer;
    box-shadow: 0 12px 30px rgba(18, 60, 27, .22);
    transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
    animation: sdruchatFloat 3.5s ease-in-out infinite;
}

.sdruchat-launcher:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 36px rgba(18, 60, 27, .28);
    filter: brightness(1.04);
    animation-play-state: paused;
}

.sdruchat-launcher:focus-visible {
    outline: 3px solid rgba(26, 157, 0, .22);
    outline-offset: 3px;
}

.sdruchat-launcher-icon {
    width: 42px;
    height: 42px;
    flex: 0 0 42px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    background: #ffffff;
    color: var(--sicms-green-900);
    font-size: 19px;
    font-weight: 800;
    box-shadow: 0 5px 14px rgba(0, 0, 0, .12);
}

.sdruchat-launcher-copy {
    min-width: 0;
    flex: 1;
}

.sdruchat-launcher-copy strong {
    display: block;
    font-size: 13px;
    line-height: 1.2;
    letter-spacing: .01em;
}

.sdruchat-launcher-copy small {
    display: block;
    margin-top: 3px;
    color: rgba(255, 255, 255, .78);
    font-size: 10px;
    line-height: 1.25;
}

.sdruchat-launcher-arrow {
    width: 28px;
    height: 28px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: rgba(255, 255, 255, .11);
    color: #fff;
    font-size: 14px;
    transition: transform .18s ease, background .18s ease;
}

.sdruchat-launcher:hover .sdruchat-launcher-arrow {
    transform: translate(2px, -2px);
    background: rgba(255, 255, 255, .18);
}

@keyframes sdruchatFloat {

    0%,
    100% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-2px);
    }
}

.sdruchat-panel {
    position: fixed;
    right: 28px;
    bottom: 98px;
    width: min(400px, calc(100vw - 32px));
    height: min(610px, calc(100vh - 130px));
    z-index: 999;
    display: none;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid var(--sicms-line);
    border-radius: 20px;
    background: var(--sicms-surface);
    box-shadow: 0 24px 70px rgba(11, 47, 22, .22);
    font-family: 'Poppins', sans-serif;
}

.sdruchat-panel.open {
    display: flex;
    animation: sdruchatOpen .18s ease-out;
}

@keyframes sdruchatOpen {
    from {
        opacity: 0;
        transform: translateY(8px) scale(.98);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.sdruchat-head {
    padding: 18px 18px 16px;
    background: linear-gradient(135deg, var(--sicms-green-900), #1d6328);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.sdruchat-title {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.sdruchat-title strong {
    display: block;
    font-size: 14px;
    line-height: 1.2;
}

.sdruchat-avatar {
    width: 42px;
    height: 42px;
    flex: 0 0 42px;
    border-radius: 14px;
    background: var(--sicms-green-100);
    color: var(--sicms-green-900);
    border: 1px solid rgba(255, 255, 255, .25);
    display: grid;
    place-items: center;
    font-size: 12px;
    font-weight: 800;
}

.sdruchat-head small {
    display: block;
    opacity: .82;
    margin-top: 3px;
    font-size: 10px;
    line-height: 1.25;
}

.sdruchat-close {
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 10px;
    background: rgba(255, 255, 255, .08);
    color: #fff;
    font-size: 23px;
    line-height: 1;
    cursor: pointer;
    transition: background .15s ease;
}

.sdruchat-close:hover {
    background: rgba(255, 255, 255, .16);
}

.sdruchat-notice {
    margin: 12px 12px 8px;
    padding: 11px 12px;
    border: 1px solid var(--sicms-line);
    border-radius: 12px;
    background: #f7faf6;
    color: var(--sicms-muted);
    font-size: 10.5px;
    line-height: 1.5;
}

.sdruchat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 6px 14px 14px;
    background: var(--sicms-page);
    scrollbar-width: thin;
}

.sdruchat-msg {
    max-width: 86%;
    margin: 10px 0;
    padding: 10px 12px;
    border: 1px solid transparent;
    border-radius: 13px;
    font-size: 12.5px;
    line-height: 1.55;
    white-space: pre-wrap;
}

.sdruchat-msg.bot {
    background: var(--sicms-green-100);
    color: var(--sicms-green-900);
    border-color: #d6e9d2;
    border-top-left-radius: 5px;
}

.sdruchat-msg.user {
    margin-left: auto;
    background: var(--sicms-green-900);
    color: #fff;
    border-top-right-radius: 5px;
}

.sdruchat-suggestions {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    padding: 0 14px 10px;
    background: var(--sicms-page);
}

.sdruchat-suggestion {
    border: 1px solid #cddcc9;
    background: #fff;
    color: var(--sicms-green-900);
    border-radius: 999px;
    padding: 7px 10px;
    font-family: 'Poppins', sans-serif;
    font-size: 10.5px;
    line-height: 1.3;
    cursor: pointer;
    transition: background .15s ease, border-color .15s ease, transform .15s ease;
}

.sdruchat-suggestion:hover {
    background: var(--sicms-green-100);
    border-color: #a9c7a4;
    transform: translateY(-1px);
}

.sdruchat-input {
    display: flex;
    gap: 8px;
    padding: 12px;
    border-top: 1px solid var(--sicms-line);
    background: #fff;
}

.sdruchat-input textarea {
    flex: 1;
    resize: none;
    min-height: 42px;
    max-height: 100px;
    border: 1px solid #b9cbb6;
    border-radius: 10px;
    padding: 10px 12px;
    outline: none;
    background: #fbfdfb;
    color: var(--sicms-text);
    font-family: 'Poppins', sans-serif;
    font-size: 12px;
}

.sdruchat-input textarea::placeholder {
    color: #7b8878;
}

.sdruchat-input textarea:focus {
    border-color: var(--sicms-green-600);
    box-shadow: 0 0 0 3px rgba(26, 157, 0, .10);
    background: #fff;
}

.sdruchat-send {
    width: 44px;
    flex: 0 0 44px;
    border: 0;
    border-radius: 10px;
    background: var(--sicms-green-600);
    color: #fff;
    font-size: 17px;
    cursor: pointer;
    box-shadow: 0 7px 16px rgba(26, 157, 0, .18);
    transition: background .15s ease, transform .1s ease;
}

.sdruchat-send:hover {
    background: var(--sicms-green-700);
}

.sdruchat-send:active {
    transform: scale(.96);
}

.sdruchat-typing {
    opacity: .6;
    font-style: italic;
}

@media (prefers-reduced-motion: reduce) {

    .sdruchat-launcher,
    .sdruchat-panel {
        animation: none;
    }
}

/* ===== Dark theme for the public auth pages ===== */
html[data-theme="dark"] body {
    background-image: linear-gradient(rgba(6, 14, 9, 0.82),
            rgba(4, 10, 7, 0.9)),
        var(--login-bg, none);
}

html[data-theme="dark"] .sdruchat-panel {
    background: var(--sicms-surface);
    border-color: var(--sicms-line);
    box-shadow: 0 24px 70px rgba(0, 0, 0, .6);
}

html[data-theme="dark"] .sdruchat-head {
    background: linear-gradient(135deg, #16402a, #10301e);
}

html[data-theme="dark"] .sdruchat-messages,
html[data-theme="dark"] .sdruchat-suggestions {
    background: #0f1714;
}

html[data-theme="dark"] .sdruchat-msg.bot {
    background: #1c2b23;
    border-color: #2f4238;
    color: #dceade;
}

html[data-theme="dark"] .sdruchat-msg.user {
    background: #1b5e2b;
    color: #f2fbf3;
}

html[data-theme="dark"] .sdruchat-notice {
    background: #16211c;
    border-color: var(--sicms-line);
    color: var(--sicms-muted);
}

html[data-theme="dark"] .sdruchat-suggestion {
    background: #1a2521;
    border-color: #33443a;
    color: #cfe0d0;
}

html[data-theme="dark"] .sdruchat-suggestion:hover {
    background: #23322b;
    border-color: #46594c;
}

html[data-theme="dark"] .sdruchat-input {
    background: #16211c;
    border-top-color: var(--sicms-line);
}

html[data-theme="dark"] .sdruchat-input textarea {
    background: #111b17;
    border-color: var(--sicms-line);
    color: var(--sicms-text);
}

html[data-theme="dark"] .sdruchat-input textarea:focus {
    background: #16211c;
    border-color: var(--sicms-green-600);
}

html[data-theme="dark"] .sdruchat-input textarea::placeholder {
    color: #8fa192;
}

html[data-theme="dark"] .sdruchat-avatar {
    background: rgba(255, 255, 255, 0.12);
    color: #d8f0dd;
}

@media (max-width: 600px) {
    .sdruchat-launcher {
        right: 16px;
        bottom: 16px;
        min-width: 205px;
    }

    .sdruchat-panel {
        right: 16px;
        bottom: 86px;
        height: min(620px, calc(100vh - 105px));
        border-radius: 16px;
    }
}

/* ===== Sign-in card: labelled fields (public/css/auth-forms.css) and one 46px action size ===== */
.form-wrap { gap: 0; }
.login-title { width: 100%; margin: 0 0 16px; color: #123c1b; font-size: 1.25rem; font-weight: 600; line-height: 1.3; text-align: center; }
.login-alert { display: flex; gap: 8px; align-items: flex-start; width: 100%; margin: 0 0 14px; padding: 10px 12px; border: 1px solid #e8b9b5; border-radius: 8px; background: #fff1f0; color: #8a1c13; font-size: 13.5px; line-height: 1.45; }
.login-alert .bi { margin-top: 1px; }
.login-field { width: 100%; margin-bottom: 14px; }
.form-wrap .btn-login { width: 100%; height: 46px; margin: 4px 0 16px; padding: 0 20px; font-size: 16px; font-weight: 500; }
.form-wrap .btn-login:focus-visible,
.form-wrap .btn-google:focus-visible,
.form-wrap .btn-create-account:focus-visible { outline: 3px solid rgba(26, 157, 0, .35); outline-offset: 2px; }
.form-wrap .btn-google { height: 46px; font-size: 15px; gap: 10px; }
.form-wrap .btn-google .google-icon { width: 20px; height: 20px; }
.google-verify-note { margin: 9px 0 0; color: #5f6f5c; font-size: 12px; text-align: center; line-height: 1.45; }
.login-create { width: 100%; margin: 18px 0 8px; color: #5f6f5c; font-size: 13px; text-align: center; }
/* Secondary action: outlined so "Log In" stays the primary button. */
.form-wrap .btn-create-account { height: 44px; min-height: 44px; margin: 0; line-height: 42px; background: transparent; border: 1px solid #1a9d00; color: #167a22; font-size: 15px; font-weight: 500; box-shadow: none; }
.form-wrap .btn-create-account:hover { opacity: 1; background: rgba(26, 157, 0, .07); }
html[data-theme="dark"] .login-title { color: #eaf7ee; }
html[data-theme="dark"] .login-alert { background: #3a1715; border-color: #6b2b26; color: #ffb4ad; }
html[data-theme="dark"] .login-create { color: #a8b7aa; }
html[data-theme="dark"] .form-wrap .btn-create-account { border-color: #2fb344; color: #7fd88b; }
html[data-theme="dark"] .form-wrap .btn-create-account:hover { background: rgba(127, 216, 139, .08); }
    </style>
    <link rel="stylesheet" href="{{ asset('css/auth-forms.css') }}?v=20261016a">
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20261006a">
</head>

<body style="--login-bg: url('{{ asset('assets/bg_login1.jpg') }}?v=20260930a')">

    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>

    <!-- Cookie Consent Banner -->
    <div id="cookieConsent" class="cookie-banner" style="display:none;">
        <div class="cookie-banner-inner">
            <div class="cookie-banner-text">
                <div class="cookie-banner-title"><i class="bi bi-cookie"></i> Cookie Consent</div>
                <p>DARIS uses cookies to ensure the system works properly. These include:</p>
                <ul>
                    <li><strong>Session cookies</strong> &mdash; Keep you logged in and maintain your session state.</li>
                    <li><strong>CSRF tokens</strong> &mdash; Protect forms from cross-site request forgery attacks.</li>
                </ul>
                <p>These are strictly necessary for the system to function and are always active. No tracking or analytics cookies are currently used.</p>
                <p class="cookie-banner-note">Your preference is saved for 12 months. You can change it anytime by clearing your browser cookies.</p>
            </div>
            <div class="cookie-banner-actions">
                <button type="button" class="cookie-btn cookie-deny" onclick="setCookieConsent('denied')">Deny</button>
                <button type="button" class="cookie-btn cookie-accept" onclick="setCookieConsent('accepted')">Accept All</button>
            </div>
        </div>
    </div>

    @include('auth.partials.brand')
    @if ($termsRequired)
        @include('auth.partials.terms-modal', ['user' => $termsUser, 'errorMessage' => $termsError])
    @else
    <form class="form-wrap" action="{{ request()->getBaseUrl() . request()->getPathInfo() }}" method="POST" data-inline-validate data-password-form>
        @csrf
        @darisCsrf

        @if ($successMessage)
            <div class="alert-success">
                {{ $successMessage }}
            </div>
        @endif

        @if ($invitationPending)
            <div class="alert-success">You opened a case invitation. Sign in with the invited Student email to verify it and link the case.</div>
        @endif

        <h1 class="login-title">Sign in to DARIS</h1>

        {{-- Sign-in errors (wrong credentials, lockout, deactivated account) concern the pair, so they sit above both fields. --}}
        @if ($errorMessage)
            <div class="login-alert" role="alert" id="loginError"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>{{ $errorMessage }}</span></div>
        @endif

        <div class="auth-field login-field" data-field>
            <label class="auth-label" for="email">Email address</label>
            <div class="auth-control">
                <i class="bi bi-envelope auth-icon" aria-hidden="true"></i>
                <input class="auth-input" type="email" id="email" name="email" value="{{ old('email', '') }}" maxlength="255"
                    autocomplete="username" inputmode="email" placeholder="name@clsu.edu.ph" required
                    data-error-required="Enter your email address." data-error-invalid="Enter a valid email address, e.g. name@clsu.edu.ph."
                    @if ($errorMessage) aria-invalid="true" aria-describedby="loginError" @endif>
            </div>
        </div>

        <div class="auth-field login-field" data-field>
            <label class="auth-label" for="password">Password</label>
            <div class="auth-control password-wrapper">
                <i class="bi bi-lock auth-icon" aria-hidden="true"></i>
                <input class="auth-input" type="password" id="password" name="password" autocomplete="current-password"
                    placeholder="Enter your password" required data-error-required="Enter your password."
                    @if ($errorMessage) aria-invalid="true" aria-describedby="loginError" @endif>
                <button type="button" class="password-toggle" id="passwordToggle" aria-controls="password" aria-pressed="false" aria-label="Show password">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
            <a class="create-link forgot-link" href="{{ route('auth.forgot_password') }}">Forgot password?</a>
        </div>

        <button type="submit" class="btn-login" id="loginButton">Log In</button>

        <div class="divider">
            <span class="divider-line"></span>
            <span class="divider-text">or continue with</span>
            <span class="divider-line"></span>
        </div>

        <a href="{{ route('auth.google_signin') }}" class="btn-google" id="googleSignIn">
            <svg class="google-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/>
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
            </svg>
            Sign in with Google
        </a>

        <p class="login-create">Employee or private individual without an account?</p>
        <a href="{{ route('auth.create_acc') }}" class="btn-create-account">Create Account</a>


        {{-- Informational only; the one-time acknowledgment is asked after sign-in (terms-modal). --}}
        <p class="auth-legal-note">
            By continuing, you acknowledge the
            <a href="{{ route('auth.terms') }}">Terms of Service</a> and
            <a href="{{ route('auth.privacy') }}?from=login">Privacy Notice</a>.
        </p>

    </form>
    @endif

    <!-- Public DARIS Procedural and Inquiry Chatbot -->
    <button type="button" id="sdruchatLauncher" class="sdruchat-launcher" aria-controls="sdruchatPanel" aria-expanded="false">
        <span class="sdruchat-launcher-icon">?</span>
        <span class="sdruchat-launcher-copy">
            <strong>Need help?</strong>
            <small>Ask the DARIS Assistant</small>
        </span>
        <span class="sdruchat-launcher-arrow">↗</span>
    </button>

    <section id="sdruchatPanel" class="sdruchat-panel" aria-label="SDRU Assistant chatbot">
        <div class="sdruchat-head">
            <div class="sdruchat-title">
                <div class="sdruchat-avatar">SD</div>
                <div>
                    <strong>DARIS Assistant</strong>
                    <small>Procedural &amp; Inquiry Assistant</small>
                </div>
            </div>
            <button type="button" id="sdruchatClose" class="sdruchat-close" aria-label="Close chatbot">&times;</button>
        </div>

        <div class="sdruchat-notice">
            Ask about complaint procedures, requirements, case workflow, hearings, evidence, notifications, messaging, and general SDRU services. Do not enter confidential case details here.
        </div>

        <div id="sdruchatMessages" class="sdruchat-messages" aria-live="polite">
            <div class="sdruchat-msg bot">Hello! I am the DARIS Assistant. How can I help you today?</div>
        </div>

        <div id="sdruchatSuggestions" class="sdruchat-suggestions">
            <button type="button" class="sdruchat-suggestion">How do I file a complaint?</button>
            <button type="button" class="sdruchat-suggestion">What are the requirements?</button>
            <button type="button" class="sdruchat-suggestion">How does the case process work?</button>
        </div>

        <div class="sdruchat-input">
            <textarea id="sdruchatInput" placeholder="Ask the DARIS Assistant..." aria-label="Chatbot question"></textarea>
            <button type="button" id="sdruchatSend" class="sdruchat-send" aria-label="Send question">&#10148;</button>
        </div>
    </section>

    <script>
        window.SDRU_CHAT_API = {!! json_encode(route('auth.login')) !!};
    </script>
    <script>
document.addEventListener('DOMContentLoaded', function () {
    const launcher = document.getElementById('sdruchatLauncher');
    const panel = document.getElementById('sdruchatPanel');
    const closeButton = document.getElementById('sdruchatClose');
    const form = document.getElementById('sdruchatForm');
    const input = document.getElementById('sdruchatInput');
    const sendButton = document.getElementById('sdruchatSend');
    const messages = document.getElementById('sdruchatMessages');
    const suggestions = document.getElementById('sdruchatSuggestions');

    if (!launcher || !panel || !input || !messages) {
        return;
    }

    let isSending = false;

    function openChat() {
        panel.classList.add('open');
        launcher.setAttribute('aria-expanded', 'true');

        setTimeout(function () {
            input.focus();
        }, 100);
    }

    function closeChat() {
        panel.classList.remove('open');
        launcher.setAttribute('aria-expanded', 'false');
    }

    launcher.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();

        if (panel.classList.contains('open')) {
            closeChat();
        } else {
            openChat();
        }
    });

    if (closeButton) {
        closeButton.addEventListener('click', function (event) {
            event.preventDefault();
            closeChat();
        });
    }

    function addMessage(text, sender) {
        const message = document.createElement('div');

        message.className =
            sender === 'user'
                ? 'sdruchat-msg user'
                : 'sdruchat-msg bot';

        message.textContent = text;

        messages.appendChild(message);
        messages.scrollTop = messages.scrollHeight;
    }

    function showTyping() {
        const typing = document.createElement('div');

        typing.id = 'sdruchatTyping';
        typing.className = 'sdruchat-msg bot sdruchat-typing';
        typing.textContent = 'Typing...';

        messages.appendChild(typing);
        messages.scrollTop = messages.scrollHeight;
    }

    function removeTyping() {
        const typing = document.getElementById('sdruchatTyping');

        if (typing) {
            typing.remove();
        }
    }

    async function sendMessage(textFromSuggestion = null) {
        const text = (
            textFromSuggestion !== null
                ? textFromSuggestion
                : input.value
        ).trim();

        if (!text || isSending) {
            return;
        }

        isSending = true;
        input.value = '';

        addMessage(text, 'user');
        showTyping();

        try {
            const apiUrl =
                window.SDRU_CHAT_API ||
                '{{ route('chatbot.chat') }}';

            const response = await fetch(apiUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    message: text
                })
            });

            const contentType = response.headers.get('content-type') || '';
            if (!response.ok || !contentType.includes('application/json')) {
                throw new Error('Unexpected chatbot response (' + response.status + ').');
            }

            const data = await response.json();

            removeTyping();

            if (data.success) {
                addMessage(data.answer, 'bot');

                if (suggestions && Array.isArray(data.suggestions)) {
                    suggestions.innerHTML = '';

                    data.suggestions.forEach(function (question) {
                        const button = document.createElement('button');

                        button.type = 'button';
                        button.className = 'sdruchat-suggestion';
                        button.textContent = question;

                        suggestions.appendChild(button);
                    });
                }
            } else {
                addMessage(
                    'Sorry, I could not process your question. Please try asking it another way.',
                    'bot'
                );
            }
        } catch (error) {
            console.error('Chatbot error:', error);

            removeTyping();

            addMessage(
                'Sorry, I am unable to answer at the moment. Please try again later.',
                'bot'
            );
        } finally {
            isSending = false;
        }
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            sendMessage();
        });
    }

    if (sendButton) {
        sendButton.addEventListener('click', function (event) {
            event.preventDefault();
            sendMessage();
        });
    }

    input.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            sendMessage();
        }
    });

    if (suggestions) {
        suggestions.addEventListener('click', function (event) {
            const button =
                event.target.closest('.sdruchat-suggestion');

            if (!button || isSending) {
                return;
            }

            event.preventDefault();

            const question = button.textContent.trim();

            if (question) {
                sendMessage(question);
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && panel.classList.contains('open')) {
            closeChat();
        }
    });
});

    </script>

    <script>
    (function() {
        var banner = document.getElementById('cookieConsent');
        if (!banner) return;

        function getCookie(name) {
            var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
            return match ? match[2] : null;
        }

        if (!getCookie('sicms_cookie_consent')) {
            banner.style.display = 'block';
        }

        window.setCookieConsent = function(choice) {
            var date = new Date();
            date.setTime(date.getTime() + (365 * 24 * 60 * 60 * 1000));
            document.cookie = 'sicms_cookie_consent=' + choice + ';expires=' + date.toUTCString() + ';path=/;SameSite=Lax';
            banner.style.display = 'none';
        };
    })();
    </script>
    <script src="{{ asset('js/inline-validation.js') }}?v=20261016a"></script>
    <script src="{{ asset('js/password-fields.js') }}?v=20261016a"></script>
</body>

</html>
