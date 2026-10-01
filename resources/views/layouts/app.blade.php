<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | DARIS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <script src="{{ asset('js/theme.js') }}" defer></script>
    <script src="{{ asset('js/responsive.js') }}" defer></script>
    @stack('head')
</head>
<body>
<div class="dashboard-shell">
    <aside class="sidebar" id="app-sidebar">
        <div class="brand"><img src="{{ asset('assets/clsulogo.png') }}" alt="CLSU"><div><div class="brand-title">Student Discipline and Reformation Unit</div></div></div>
        <div class="sidebar-profile"><div class="avatar">{{ $initials }}</div><div><div class="profile-name">{{ $displayName }}</div><div class="profile-role">{{ $roleLabel }}</div><div class="profile-email">{{ $user->email }}</div></div></div>
        @include('layouts.sidebar')
        <div class="sidebar-spacer"></div>
        <form method="post" action="{{ route('logout') }}" class="dashboard-logout">@csrf<button class="logout-fixed" type="submit"><i class="bi bi-box-arrow-right"></i> Logout</button></form>
        <div class="sidebar-footer">DARIS · CLSU</div>
    </aside>
    <main class="main-panel">
        <header class="topbar">
            <button class="sidebar-toggle" type="button" data-responsive-toggle aria-label="Toggle navigation" aria-controls="app-sidebar"><i class="bi bi-list"></i></button>
            <div><div class="welcome-label">Welcome back, {{ $displayName }}</div><h1 class="page-title">@yield('page-title', 'DARIS Dashboard')</h1></div>
            <div class="topbar-actions"><button class="theme-toggle topbar-icon" type="button" aria-label="Toggle dark mode"><i class="bi bi-moon-stars"></i></button><div class="datetime-pill" id="currentDateTime"></div></div>
        </header>
        @if (session('success'))<div class="dashboard-flash success">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="dashboard-flash error">{{ session('error') }}</div>@endif
        @yield('content')
    </main>
</div>
<div id="cookieConsent" class="cookie-banner" style="display:none"><div class="cookie-banner-inner"><div class="cookie-banner-text"><strong class="cookie-banner-title">Cookie Consent</strong><p>DARIS uses necessary session and security cookies. No tracking or analytics cookies are used.</p></div><div class="cookie-banner-actions"><button type="button" class="cookie-btn cookie-deny" onclick="setCookieConsent('denied')">Deny</button><button type="button" class="cookie-btn cookie-accept" onclick="setCookieConsent('accepted')">Accept All</button></div></div></div>
<script>document.getElementById('currentDateTime').textContent = new Intl.DateTimeFormat('en', {dateStyle:'medium',timeStyle:'short'}).format(new Date());</script>
<script>
(function(){const banner=document.getElementById('cookieConsent');if(!banner)return;const key='sicms_cookie_consent=';if(!document.cookie.split('; ').some(c=>c.startsWith(key)))banner.style.display='block';window.setCookieConsent=function(choice){document.cookie=key+choice+'; max-age=31536000; path=/; SameSite=Lax';banner.style.display='none';};})();
</script>
@stack('scripts')
</body>
</html>
