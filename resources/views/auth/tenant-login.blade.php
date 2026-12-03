<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>College Login | {{ $college->name }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 100%);color:#1e293b;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px}
        .panel{background:#ffffff;width:100%;max-width:440px;padding:34px;border-radius:16px;box-shadow:0 20px 50px rgba(15,23,42,.35)}
        .brand{display:flex;align-items:center;gap:10px;font-size:12px;font-weight:800;letter-spacing:1.8px;color:#2563eb;margin-bottom:14px}
        .mark{width:30px;height:30px;border-radius:8px;background:#2563eb;color:#fff;display:grid;place-items:center;font-weight:900;font-size:15px}
        h1{font-size:22px;font-weight:800;margin:0 0 6px;color:#0f172a}
        .muted{color:#64748b;font-size:13.5px;margin:0 0 22px}
        label{display:block;font-size:12.5px;font-weight:700;margin:14px 0 6px;color:#334155}
        input{width:100%;padding:12px 14px;border:1px solid #cbd5e1;border-radius:8px;font-size:14.5px;outline:none}
        input:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
        button{width:100%;padding:13px;border:0;border-radius:8px;background:#2563eb;color:#ffffff;font-size:14.5px;font-weight:700;margin-top:20px;cursor:pointer}
        button:hover{background:#1d4ed8}
        .error{color:#dc2626;font-size:12.5px;margin-top:6px;font-weight:600}
        .hint{margin-top:18px;padding:11px 13px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:12px;color:#475569;line-height:1.5}
        .hint code{background:#eff6ff;color:#1d4ed8;padding:1px 5px;border-radius:4px;font-weight:700}
    </style>
</head>
<body>
<div class="panel">
    <div class="brand"><span class="mark">N</span> NEXUS COLLEGE PORTAL</div>
    <h1>{{ $college->name }}</h1>
    <p class="muted">Sign in with your college email address (or student roll number).</p>
    <form method="POST" action="{{ route('tenant.login.submit') }}">
        @csrf
        <label for="identifier">Email Address (or Roll No / Username)</label>
        <input id="identifier" name="identifier" value="{{ old('identifier') }}" placeholder="name@college.edu or BSN-2025-001" required autofocus>
        @error('identifier')<div class="error">{{ $message }}</div>@enderror

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>
        @error('password')<div class="error">{{ $message }}</div>@enderror

        <button type="submit">Sign In →</button>
    </form>
    <div class="hint">
        <strong>First time logging in?</strong> Enter your registered email address and your easy starter password <code>12345678</code>. You will immediately set your own personal password.
    </div>
</div>
</body>
</html>
