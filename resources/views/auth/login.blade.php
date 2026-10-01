<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Sign in | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="{{ asset('js/theme.js') }}" defer></script>
</head>
<body class="auth-page" style="--login-bg: url('{{ asset('assets/bg_login1.jpg') }}')">
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    <div id="cookieConsent" class="cookie-banner" style="display:none"><div class="cookie-banner-inner"><div class="cookie-banner-text"><strong class="cookie-banner-title">Cookie Consent</strong><p>DARIS uses necessary session and security cookies. No tracking or analytics cookies are used. Your preference is saved for 12 months.</p></div><div class="cookie-banner-actions"><button type="button" class="cookie-btn cookie-deny" onclick="setCookieConsent('denied')">Deny</button><button type="button" class="cookie-btn cookie-accept" onclick="setCookieConsent('accepted')">Accept All</button></div></div></div>
    @if ($justLoggedOut)
        <script>
            (() => {
                const key = @json(\App\Helpers\Security::LOGOUT_FLAG);
                const stamp = String(Date.now());
                try { sessionStorage.setItem(key, stamp); } catch (_) {}
                try { localStorage.setItem(key, stamp); } catch (_) {}
                try {
                    const url = new URL(location.href);
                    url.searchParams.delete('logged_out');
                    history.replaceState(null, '', url.pathname + url.search + url.hash);
                } catch (_) {}
            })();
        </script>
    @endif

    <img class="seal" src="{{ asset('assets/clsulogo.png') }}" alt="Central Luzon State University seal">
    <p class="org-name">Office of Student Affairs & Student<br>Discipline and Reformation Unit</p>

    <form class="form-wrap" action="{{ route('login.submit') }}" method="post" autocomplete="on">
        @if (session('success'))<div class="auth-alert auth-alert-success" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="auth-alert auth-alert-error" role="alert">{{ session('error') }}</div>@endif
        @csrf
        <label class="auth-label" for="email">Email</label>
        <input
            class="pill-input @error('email') is-invalid @enderror"
            id="email"
            name="email"
            type="email"
            value="{{ old('email', $email) }}"
            autocomplete="username"
            inputmode="email"
            required
            autofocus
        >
        @error('email')
            <p class="error-msg" role="alert">{{ $message }}</p>
        @enderror

        <label class="auth-label" for="password">Password</label>
        <div class="password-wrapper">
            <input class="pill-input" id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="password-toggle" type="button" aria-label="Show password" aria-controls="password">Show</button>
        </div>
        @error('password')
            <p class="error-msg" role="alert">{{ $message }}</p>
        @enderror

        <a class="create-link forgot-link" href="{{ route('password.request') }}">Forgot password?</a>
        <button class="btn-login" type="submit">Sign in</button>
        <div class="divider"><span class="divider-line"></span><span class="divider-text">or continue with</span><span class="divider-line"></span></div>
        <a href="{{ route('google.signin') }}" class="btn-google">Sign in with Google</a>
    </form>

    <button type="button" id="sdruchatLauncher" class="sdruchat-launcher" aria-controls="sdruchatPanel" aria-expanded="false"><span class="sdruchat-launcher-icon">?</span><span class="sdruchat-launcher-copy"><strong>Need help?</strong><small>Ask the SDRU Assistant</small></span></button>
    <section id="sdruchatPanel" class="sdruchat-panel" aria-label="SDRU Assistant chatbot"><div class="sdruchat-head"><div class="sdruchat-title"><div class="sdruchat-avatar">SD</div><div><strong>SDRU Assistant</strong><small>Procedural &amp; Inquiry Assistant</small></div></div><button type="button" id="sdruchatClose" class="sdruchat-close">&times;</button></div><div class="sdruchat-notice">Ask about complaint procedures and general SDRU services. Do not enter confidential case details.</div><div id="sdruchatMessages" class="sdruchat-messages" aria-live="polite"><div class="sdruchat-msg bot">Hello! How can I help you today?</div></div><div id="sdruchatSuggestions" class="sdruchat-suggestions"><button type="button" class="sdruchat-suggestion">How do I file a complaint?</button><button type="button" class="sdruchat-suggestion">What are the requirements?</button></div><div class="sdruchat-input"><textarea id="sdruchatInput" placeholder="Ask the SDRU Assistant..."></textarea><button type="button" id="sdruchatSend" class="sdruchat-send">&#10148;</button></div></section>
    <footer class="auth-footer"><a href="#" onclick="event.preventDefault();openModal('termsModal')">Terms of Service</a> &middot; <a href="#" onclick="event.preventDefault();openModal('privacyModal')">Privacy Policy</a><br>Discipline and Reformation Information System</footer>
    <div id="termsModal" class="legal-modal" onclick="if(event.target===this)closeModal('termsModal')"><div class="legal-modal-content"><h2>Terms of Service</h2><button onclick="closeModal('termsModal')">&times;</button><p>Use DARIS responsibly, provide truthful information, protect your account, respect confidentiality, and follow applicable CLSU policies. Complaints are reviewed by authorized SDRU personnel.</p></div></div>
    <div id="privacyModal" class="legal-modal" onclick="if(event.target===this)closeModal('privacyModal')"><div class="legal-modal-content"><h2>Privacy Policy</h2><button onclick="closeModal('privacyModal')">&times;</button><p>DARIS uses account and complaint data to authenticate users and manage cases. Access is controlled by role. Necessary cookies maintain sessions and protect forms; no tracking cookies are used.</p></div></div>

    <script>
        window.SDRU_CHAT_API = @json(route('login'));
        function openModal(id) { document.getElementById(id).classList.add('active'); document.body.style.overflow = 'hidden'; }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); document.body.style.overflow = ''; }
        function setCookieConsent(choice) {
            const expiry = new Date(Date.now() + 365 * 864e5).toUTCString();
            document.cookie = `sicms_cookie_consent=${choice}; expires=${expiry}; path=/; SameSite=Lax`;
            document.getElementById('cookieConsent').style.display = 'none';
        }
        if (!document.cookie.split('; ').some(cookie => cookie.startsWith('sicms_cookie_consent='))) {
            document.getElementById('cookieConsent').style.display = 'block';
        }
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') document.querySelectorAll('.legal-modal.active').forEach(modal => closeModal(modal.id));
        });
        document.querySelector('.password-toggle')?.addEventListener('click', function () {
            const input = document.getElementById('password');
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            this.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            this.textContent = visible ? 'Hide' : 'Show';
        });
    </script>
    <script src="{{ asset('js/login-chatbot.js') }}" defer></script>
</body>
</html>



