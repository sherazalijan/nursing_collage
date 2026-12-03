<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set Your New Password | {{ $college->name }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 100%);color:#1e293b;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px}
        .panel{background:#ffffff;width:100%;max-width:470px;padding:34px;border-radius:16px;box-shadow:0 20px 50px rgba(15,23,42,.35)}
        .badge{display:inline-block;background:#fef3c7;color:#92400e;border:1px solid #fde68a;font-size:11px;font-weight:800;padding:4px 10px;border-radius:999px;margin-bottom:12px}
        h2{font-size:21px;font-weight:800;margin:0 0 6px;color:#0f172a}
        .muted{color:#64748b;font-size:13px;margin:0 0 18px;line-height:1.5}
        .acct-box{background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:10px 14px;font-size:12.5px;margin-bottom:18px;color:#1e3a8a}
        label{display:block;font-size:12.5px;font-weight:700;margin:13px 0 5px;color:#334155}
        input{width:100%;padding:11px 13px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;outline:none}
        input:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
        button{width:100%;padding:13px;border:0;border-radius:8px;background:#16a34a;color:#ffffff;font-size:14.5px;font-weight:700;margin-top:20px;cursor:pointer}
        button:hover{background:#15803d}
        .err-box{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:10px 13px;border-radius:8px;font-size:12.5px;margin-bottom:14px}
    </style>
</head>
<body>
<main class="panel">
    <span class="badge">🔐 FIRST-LOGIN PASSWORD REQUIRED</span>
    <h2>Change Your Password</h2>
    <p class="muted">{{ $college->name }} — replace your temporary starter password before entering your portal.</p>

    @if(isset($user) && $user)
        <div class="acct-box">
            Logged in as <strong>{{ $user->name }}</strong><br>
            Login Email / ID: <code>{{ $user->email ?: $user->username }}</code>
        </div>
    @endif

    @if ($errors->any())
        <div class="err-box">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('tenant.password.update') }}">
        @csrf
        <label for="current_password">Current / Starter Password (e.g. <code>12345678</code>)</label>
        <input id="current_password" type="password" name="current_password" required autofocus>

        <label for="password">New Personal Password (minimum 8 characters)</label>
        <input id="password" type="password" name="password" minlength="8" required>

        <label for="password_confirmation">Confirm New Password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required>

        <button type="submit">Save New Password &amp; Open Portal →</button>
    </form>
</main>
</body>
</html>
