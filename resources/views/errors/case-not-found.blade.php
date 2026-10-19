{{-- Shown when a requested case does not exist. Optional: $missingCaseId. --}}
@php
    $caseId = (int) ($missingCaseId ?? 0);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Case Not Found | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { align-items: center; background: #f4f7f2; color: #172017; display: flex; justify-content: center; min-height: 100vh; padding: 24px; }
        .error-shell { max-width: 560px; width: 100%; }
        .error-card { background: #fff; border: 1px solid #dce7d9; border-radius: 12px; box-shadow: 0 14px 40px rgba(18,60,27,.10); padding: 34px; text-align: center; }
        .error-icon { align-items: center; background: #fff4d6; border-radius: 50%; color: #9a6b00; display: inline-flex; font-size: 34px; height: 76px; justify-content: center; margin-bottom: 18px; width: 76px; }
        h1 { color: #263225; font-size: 24px; margin: 0 0 8px; }
        p { color: #637162; line-height: 1.6; margin: 0 auto; max-width: 430px; }
        .case-reference { background: #f7faf6; border: 1px solid #e1eae0; border-radius: 7px; color: #435241; display: inline-block; font-size: 13px; margin: 18px 0 24px; padding: 8px 12px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .actions a { border-radius: 7px; display: inline-flex; gap: 7px; justify-content: center; padding: 11px 15px; text-decoration: none; }
        .primary { background: #177124; color: #fff; }
        .secondary { background: #eef3ec; color: #365136; }
        .secondary:hover { background: #e2ebdf; }
        @media (max-width: 480px) { .error-card { padding: 26px 20px; } .actions a { width: 100%; } }

        html[data-theme="dark"] { color-scheme: dark; }
        html[data-theme="dark"] body { background: #0d1411; color: #edf6ee; }
        html[data-theme="dark"] .error-card { background: #1a1f1c; border-color: #333b36; box-shadow: 0 14px 40px rgba(0,0,0,.5); }
        html[data-theme="dark"] .error-icon { background: #3a3020; color: #f2c866; }
        html[data-theme="dark"] h1 { color: #e9f0ea; }
        html[data-theme="dark"] p { color: #b9c6bd; }
        html[data-theme="dark"] .case-reference { background: #222725; border-color: #3a403c; color: #c8d2ca; }
        html[data-theme="dark"] .secondary { background: #2a322d; color: #d3e0d5; }
        html[data-theme="dark"] .secondary:hover { background: #333d36; }
    </style>
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20261006a">
</head>
<body>
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    <main class="error-shell" role="main">
        <section class="error-card" aria-labelledby="error-title">
            <div class="error-icon" aria-hidden="true"><i class="bi bi-folder-x"></i></div>
            <h1 id="error-title">Case not found</h1>
            <p>This case may have been removed, archived, or the link you opened may be outdated. Return to Case Management and open the case again.</p>
            @if ($caseId > 0)<div class="case-reference">Requested case ID: {{ $caseId }}</div>@endif
            <div class="actions">
                <a class="primary" href="{{ route('cases.index') }}"><i class="bi bi-folder2-open"></i> Case Management</a>
                <a class="secondary" href="{{ route('notifications.index') }}"><i class="bi bi-bell"></i> Notifications</a>
            </div>
        </section>
    </main>
</body>
</html>
