<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NEXUS Platform Login</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f5f8;font-family:Arial,sans-serif;color:#172033;min-height:100vh;display:grid;place-items:center}.panel{background:white;width:min(420px,92%);padding:35px;border-radius:16px;box-shadow:0 12px 40px #18243a12}h1{margin:0 0 8px;font-size:27px}.muted{color:#718096;font-size:14px;margin-bottom:25px}label{display:block;font-size:13px;font-weight:600;margin:16px 0 7px}input{width:100%;padding:13px;border:1px solid #d9e0e9;border-radius:8px;font-size:15px}button{width:100%;padding:13px;border:0;border-radius:8px;background:#172033;color:white;font-weight:bold;margin-top:22px;cursor:pointer}.error{color:#b42318;font-size:13px;margin-top:6px}.brand{font-weight:800;letter-spacing:2px;color:#2563eb;margin-bottom:24px}
</style>
</head>
<body>
<div class="panel">
    <div class="brand">NEXUS PLATFORM</div>
    <h1>Super Admin</h1>
    <p class="muted">Sign in to manage the NEXUS college network.</p>
    <form method="POST" action="{{ route('platform.login.submit') }}">
        @csrf
        <label>Email address</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email')<div class="error">{{ $message }}</div>@enderror
        <label>Password</label>
        <input type="password" name="password" required>
        @error('password')<div class="error">{{ $message }}</div>@enderror
        <label><input type="checkbox" name="remember" value="1" style="width:auto"> Remember me</label>
        <button type="submit">Sign in securely</button>
    </form>
</div>
</body>
</html>
