<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy | DARIS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20261006a">
</head>

<body>
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    @include('auth.partials.brand')

    {{-- Reached from the login page it goes back there; a direct visit has no account yet. --}}
    <a class="legal-back" href="{{ route(request('from') === 'login' ? 'auth.login' : 'auth.create_acc') }}" onclick="if (window.history.length > 1) { window.history.back(); return false; }">&#8592; Back</a>

    <div class="legal-page">
        <h1>Privacy Policy</h1>
        @include('auth.partials.privacy-content')
    </div>

    <div class="legal-footer">
        <a href="{{ route('auth.terms') }}">Terms of Service</a>
    </div>
</body>

</html>
