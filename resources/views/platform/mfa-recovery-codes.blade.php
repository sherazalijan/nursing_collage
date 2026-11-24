<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>NEXUS recovery codes</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:#f3f5f9;color:#17243b;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;display:grid;place-items:center;padding:24px}
        .card{width:100%;max-width:560px;background:#fff;border:1px solid #e4e9f1;border-radius:18px;padding:34px;box-shadow:0 15px 45px rgba(25,43,70,.08)}
        h1{font-size:25px;margin:0 0 10px}.muted{color:#64748b;line-height:1.6}
        .codes{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:22px 0}
        .code{padding:13px;text-align:center;background:#f1f5fb;border:1px solid #e1e8f2;border-radius:8px;font-family:ui-monospace,monospace;font-size:17px;font-weight:700;letter-spacing:1px}
        .warning{background:#fff8e7;border:1px solid #f3dda7;padding:14px;border-radius:9px;color:#79530b}
        a{display:block;text-align:center;margin-top:22px;padding:14px;border-radius:9px;background:#1757bb;color:white;text-decoration:none;font-weight:700}
    </style>
</head>
<body>
<div class="card">
    <h1>Your recovery codes</h1>
    <p class="muted">MFA is now enabled. Save these eight codes somewhere safe, preferably in a password manager.</p>
    <div class="codes">
        @foreach($codes as $code)
            <div class="code">{{ $code }}</div>
        @endforeach
    </div>
    <div class="warning">Each recovery code can be used once. These codes will not be shown again. Do not share them.</div>
    <a href="{{ route('platform.dashboard') }}">Continue to NEXUS platform</a>
</div>
</body>
</html>
