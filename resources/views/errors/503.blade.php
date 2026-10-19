<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>503 | Service Unavailable</title>
    @include('layouts.theme-init')
    <style>
        :root {
            color-scheme: light;
            --page: #f2f6f0;
            --surface: #fff;
            --text: #17251a;
            --muted: #5f6f61;
            --line: #dce8d9;
            --green: #176d25;
            --green-dark: #123c1b;
            --amber: #a66a00;
            --amber-soft: #fff4d8;
        }
        html[data-theme="dark"] {
            color-scheme: dark;
            --page: #101912;
            --surface: #17251a;
            --text: #eef7ef;
            --muted: #bdcdbf;
            --line: #304435;
            --green: #83e69a;
            --green-dark: #d9f4de;
            --amber: #ffd36f;
            --amber-soft: #372d16;
        }
        * { box-sizing: border-box; }
        body {
            align-items: center;
            background: radial-gradient(ellipse at 50% 0, rgba(26, 157, 0, .10), transparent 52%), var(--page);
            color: var(--text);
            display: flex;
            font: 16px/1.55 system-ui, -apple-system, "Segoe UI", sans-serif;
            justify-content: center;
            margin: 0;
            min-height: 100vh;
            padding: 24px;
        }
        .error-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 22px;
            box-shadow: 0 20px 60px rgba(18, 60, 27, .10);
            max-width: 560px;
            padding: clamp(28px, 6vw, 52px);
            text-align: center;
            width: 100%;
        }
        .brand {
            color: var(--green-dark);
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .16em;
            margin-bottom: 38px;
        }
        .brand span {
            color: var(--muted);
            display: block;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .08em;
            margin-top: 3px;
        }
        .status {
            align-items: center;
            background: var(--amber-soft);
            border: 1px solid color-mix(in srgb, var(--amber) 24%, transparent);
            border-radius: 999px;
            color: var(--amber);
            display: inline-flex;
            font-size: 12px;
            font-weight: 700;
            gap: 8px;
            margin-bottom: 18px;
            padding: 6px 11px;
        }
        .status-dot { background: currentColor; border-radius: 50%; height: 7px; width: 7px; }
        .code { color: var(--green); font-size: clamp(64px, 16vw, 96px); font-weight: 800; letter-spacing: -.07em; line-height: .95; }
        h1 { font-size: clamp(23px, 5vw, 30px); letter-spacing: -.03em; line-height: 1.2; margin: 16px 0 10px; }
        .message { color: var(--muted); margin: 0 auto; max-width: 390px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 28px; }
        .button {
            align-items: center;
            border: 1px solid transparent;
            border-radius: 9px;
            cursor: pointer;
            display: inline-flex;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            justify-content: center;
            min-height: 44px;
            padding: 0 18px;
            text-decoration: none;
            transition: background-color .15s ease, border-color .15s ease, transform .15s ease;
        }
        .button:hover { transform: translateY(-1px); }
        .button:focus-visible { outline: 3px solid color-mix(in srgb, var(--green) 45%, transparent); outline-offset: 3px; }
        .button-primary { background: #176d25; color: #fff; }
        .button-primary:hover { background: #12591e; }
        html[data-theme="dark"] .button-primary { background: #21883a; color: #fff; }
        .button-secondary { background: var(--surface); border-color: var(--line); color: var(--text); }
        .button-secondary:hover { background: var(--page); }
        @media (max-width: 480px) {
            body { padding: 16px; }
            .error-card { border-radius: 16px; }
            .brand { margin-bottom: 30px; }
            .actions { flex-direction: column; }
            .button { width: 100%; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body>
    <main class="error-card" aria-labelledby="error-title">
        <div class="brand">DARIS<span>Discipline and Reformation Information System</span></div>
        <div class="status"><span class="status-dot" aria-hidden="true"></span>Temporary service interruption</div>
        <div class="code" aria-hidden="true">503</div>
        <h1 id="error-title">Service Unavailable</h1>
        <p class="message">DARIS is temporarily unavailable. Please try again in a few minutes.</p>
        <div class="actions">
            <button class="button button-primary" type="button" onclick="window.location.reload()">Try again</button>
            <a class="button button-secondary" href="{{ url('/login') }}">Go to sign in</a>
        </div>
    </main>
</body>
</html>
