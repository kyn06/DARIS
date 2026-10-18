<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verify Google Sign In | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261013a">
    <style>
        body{min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(135deg,#0b2f16,#167a22);font-family:Arial,sans-serif;color:#172017}
        .verify-card{width:min(100%,440px);padding:32px;background:#fff;border:1px solid #dbe7d8;border-radius:16px;box-shadow:0 18px 50px #001b1080}
        .verify-brand{font-weight:800;letter-spacing:.04em;color:#167a22;font-size:20px}
        h1{margin:20px 0 8px;font-size:24px}
        .verify-copy{color:#5f6f5c;line-height:1.55}
        .verify-email{font-weight:700;color:#123c1b;overflow-wrap:anywhere}
        .verify-error{margin:16px 0;padding:12px;border-radius:8px;background:#fff0ef;color:#9d2620}
        .verify-code{display:block;width:100%;margin:22px 0 14px;padding:14px;border:1px solid #cbd9c8;border-radius:8px;text-align:center;font-size:24px;letter-spacing:.35em}
        .verify-submit{width:100%;padding:13px;border:0;border-radius:8px;background:#167a22;color:#fff;font-weight:700;cursor:pointer}
        .verify-back{display:block;margin-top:18px;text-align:center;color:#167a22}
    </style>
</head>
<body>
    <main class="verify-card">
        <div class="verify-brand">DARIS</div>
        <h1>Verify your sign in</h1>
        <p class="verify-copy">We emailed a six-digit verification code to <span class="verify-email">{{ $maskedEmail }}</span>. Enter it below to finish signing in.</p>

        @if ($errorMessage)
            <div class="verify-error" role="alert">{{ $errorMessage }}</div>
        @endif

        <form method="POST" action="{{ route('auth.google_verify.submit') }}">
            @csrf
            <label for="code">Verification code</label>
            <input class="verify-code" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus aria-label="Six-digit verification code">
            <button class="verify-submit" type="submit">Verify and continue</button>
        </form>
        <a class="verify-back" href="{{ route('auth.google_signin') }}">Back to Google sign in</a>
    </main>
</body>
</html>
