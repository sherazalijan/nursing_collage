<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>College Login</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px}
        .panel{background:white;width:100%;max-width:420px;padding:36px;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 12px 40px #1111}
        h1{font-size:24px;margin:0 0 8px}.muted{color:#697386;font-size:14px;margin-bottom:28px}
        label{display:block;font-size:14px;font-weight:600;margin:16px 0 7px}
        input{width:100%;padding:13px;border:1px solid #d7dce2;border-radius:8px;font-size:15px}
        button{width:100%;padding:14px;border:0;border-radius:8px;background:#20242b;color:white;font-weight:700;margin-top:22px;cursor:pointer}
        .error{color:#b42318;font-size:13px;margin-top:8px}.brand{font-size:12px;letter-spacing:2px;color:#697386;margin-bottom:20px}
    </style>
</head>
<body>
<div class="panel">
    <div class="brand">NEXUS COLLEGE PORTAL</div>
    <h1>{{ $college->name }}</h1>
    <p class="muted">Sign in to your college account.</p>
    <form method="POST" action="{{ route('tenant.login.submit') }}">
        @csrf
        <label for="identifier">Username, roll number or file number</label>
        <input id="identifier" name="identifier" value="{{ old('identifier') }}" required autofocus>
        @error('identifier')<div class="error">{{ $message }}</div>@enderror
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>
        @error('password')<div class="error">{{ $message }}</div>@enderror
        <button type="submit">Sign in</button>
    </form>
</div>
</body>
</html>
