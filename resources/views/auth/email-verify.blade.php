<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verify Email | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261013a">
    <style>
        body{min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(135deg,#0b2f16,#167a22);font-family:Arial,sans-serif;color:#172017}
        .verify-card{width:min(100%,440px);padding:32px;background:#fff;border:1px solid #dbe7d8;border-radius:16px;box-shadow:0 18px 50px #001b1080}
        .verify-brand{font-weight:800;letter-spacing:.04em;color:#167a22;font-size:20px}
        h1{margin:20px 0 8px;font-size:24px}
        .verify-copy{color:#5f6f5c;line-height:1.55}
        .verify-email{font-weight:700;color:#123c1b;overflow-wrap:anywhere}
        .verify-error,.verify-success,.verify-notice{margin:16px 0;padding:12px;border-radius:8px}
        .verify-error{background:#fff0ef;color:#9d2620}
        .verify-success,.verify-notice{background:#eaf7e8;color:#175d20}
        .verify-code{display:block;width:100%;margin:22px 0 14px;padding:14px;border:1px solid #cbd9c8;border-radius:8px;text-align:center;font-size:24px;letter-spacing:.35em}
        .verify-submit{width:100%;padding:13px;border:0;border-radius:8px;background:#167a22;color:#fff;font-weight:700;cursor:pointer}
        .verify-resend{display:block;width:100%;margin-top:12px;padding:10px;border:1px solid #167a22;border-radius:8px;background:#fff;color:#167a22;font-weight:700;cursor:pointer}
        .verify-back{display:block;margin-top:18px;text-align:center;color:#167a22}
    </style>
</head>
<body>
    <main class="verify-card">
        <div class="verify-brand">DARIS</div>
        <h1>Verify your email</h1>
        <p class="verify-copy">We emailed a six-digit verification code to <span class="verify-email">{{ $maskedEmail }}</span>. Enter it below to finish creating your account. The code expires in 10 minutes.</p>

        @if ($noticeMessage)
            <div class="verify-notice" role="status">{{ $noticeMessage }}</div>
        @endif
        @if ($successMessage)
            <div class="verify-success" role="status">{{ $successMessage }}</div>
        @endif
        @if ($errorMessage)
            <div class="verify-error" role="alert">{{ $errorMessage }}</div>
        @endif

        <form method="POST" action="{{ route('auth.email_verify.submit') }}">
            @csrf
            <label for="code">Verification code</label>
            <input class="verify-code" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus aria-label="Six-digit verification code">
            <button class="verify-submit" type="submit">Verify email</button>
        </form>

        <form method="POST" action="{{ route('auth.resend_verification') }}">
            @csrf
            <button class="verify-resend" type="submit">Send a new code</button>
        </form>
        <a class="verify-back" href="{{ route('auth.login') }}">Back to sign in</a>
    </main>
</body>
</html>
