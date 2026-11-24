<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Secure your NEXUS account</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:#f3f5f9;color:#17243b;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;display:grid;place-items:center;padding:24px}
        .card{width:100%;max-width:560px;background:#fff;border:1px solid #e4e9f1;border-radius:18px;padding:34px;box-shadow:0 15px 45px rgba(25,43,70,.08)}
        h1{font-size:25px;margin:0 0 10px}.muted{color:#64748b;line-height:1.6}.step{margin-top:24px;padding:18px;background:#f7f9fc;border:1px solid #e7ebf2;border-radius:12px}
        .secret{font-family:ui-monospace,monospace;font-size:19px;letter-spacing:2px;word-break:break-all;background:#eef3fa;padding:15px;border-radius:9px;margin:12px 0}
        label{display:block;font-weight:600;margin:22px 0 8px}input{width:100%;padding:14px;border:1px solid #cbd5e1;border-radius:9px;font-size:20px;letter-spacing:5px}
        button{margin-top:16px;width:100%;padding:14px;border:0;border-radius:9px;background:#1757bb;color:white;font-size:16px;font-weight:700;cursor:pointer}
        .error{color:#b42318;margin-top:8px}.warning{background:#fff8e7;border:1px solid #f3dda7;padding:13px;border-radius:9px;color:#79530b;margin-top:18px;font-size:14px}
    </style>
</head>
<body>
<div class="card">
    <h1>Secure your NEXUS platform account</h1>
    <p class="muted">Multi-factor authentication is required for every Super Admin account. Set it up before entering the platform.</p>
    <p class="muted">Account: <strong>{{ $admin->email }}</strong></p>

    <div class="step">
        <strong>1. Open an authenticator app</strong>
        <p class="muted">Use Google Authenticator, Microsoft Authenticator, 1Password, or another TOTP-compatible app. Choose the option to enter a setup key manually.</p>
        <strong>2. Enter this account key</strong>
        <div class="secret">{{ $secret }}</div>
        <p class="muted">Account label: NEXUS Platform<br>Key type: Time-based (TOTP)</p>
    </div>

    <div class="warning">Keep this setup key private. Anyone who obtains it could generate your login codes.</div>

    <form method="POST" action="{{ route('platform.mfa.setup.verify') }}">
        @csrf
        <label for="code">3. Enter the six-digit code from your authenticator</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
        @error('code')<p class="error">{{ $message }}</p>@enderror
        <button type="submit">Verify and enable MFA</button>
    </form>
</div>
</body>
</html>
