<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>NEXUS MFA verification</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:#f3f5f9;color:#17243b;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;display:grid;place-items:center;padding:24px}
        .card{width:100%;max-width:460px;background:#fff;border:1px solid #e4e9f1;border-radius:18px;padding:34px;box-shadow:0 15px 45px rgba(25,43,70,.08)}
        h1{font-size:25px;margin:0 0 10px}.muted{color:#64748b;line-height:1.6}
        label{display:block;font-weight:600;margin:24px 0 8px}input{width:100%;padding:14px;border:1px solid #cbd5e1;border-radius:9px;font-size:19px;letter-spacing:3px}
        button{margin-top:16px;width:100%;padding:14px;border:0;border-radius:9px;background:#1757bb;color:white;font-size:16px;font-weight:700;cursor:pointer}
        .error{color:#b42318;margin-top:8px}
    </style>
</head>
<body>
<div class="card">
    <h1>Verify your identity</h1>
    <p class="muted">Enter the six-digit code from your authenticator app, or use one of your unused recovery codes.</p>
    <p class="muted">Account: <strong>{{ $admin->email }}</strong></p>
    <form method="POST" action="{{ route('platform.mfa.challenge.verify') }}">
        @csrf
        <label for="code">Authenticator or recovery code</label>
        <input id="code" name="code" autocomplete="one-time-code" maxlength="20" required autofocus>
        @error('code')<p class="error">{{ $message }}</p>@enderror
        <button type="submit">Verify and continue</button>
    </form>
</div>
</body>
</html>
