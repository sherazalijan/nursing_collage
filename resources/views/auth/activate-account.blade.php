<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Activate Account</title>
</head>
<body style="font-family:Arial;background:#f4f5f7;padding:25px">
<main style="max-width:440px;margin:50px auto;background:white;padding:32px;border-radius:14px">
    <div style="font-size:12px;letter-spacing:2px;color:#697386">NEXUS COLLEGE PORTAL</div>
    <h2>Activate your account</h2>
    <p>{{ $college->name }}</p>
    <p>Choose a password to activate your account.</p>
    @if ($errors->any())
        <div style="color:#b42318">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    <form method="POST" action="{{ route('tenant.activation.submit', $token) }}">
        @csrf
        <p>
            <label>New password<br>
                <input type="password" name="password" required style="width:100%;padding:12px">
            </label>
        </p>
        <p>
            <label>Confirm password<br>
                <input type="password" name="password_confirmation" required style="width:100%;padding:12px">
            </label>
        </p>
        <button type="submit" style="padding:13px 20px;background:#20242b;color:white;border:0;border-radius:8px">
            Activate account
        </button>
    </form>
</main>
</body>
</html>
