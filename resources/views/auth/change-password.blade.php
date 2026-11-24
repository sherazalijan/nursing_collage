<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change Password</title>
</head>
<body style="font-family:Arial;background:#f4f5f7;padding:30px">
<main style="max-width:440px;margin:50px auto;background:white;padding:30px;border-radius:14px">
    <h2>Change your password</h2>
    <p>{{ $college->name }} — choose a new password to continue.</p>
    @if ($errors->any())
        <div style="color:#b42318">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    <form method="POST" action="{{ route('tenant.password.update') }}">
        @csrf
        <p><label>Current password<br><input style="width:100%;padding:12px" type="password" name="current_password" required></label></p>
        <p><label>New password<br><input style="width:100%;padding:12px" type="password" name="password" required></label></p>
        <p><label>Confirm new password<br><input style="width:100%;padding:12px" type="password" name="password_confirmation" required></label></p>
        <button style="padding:12px 20px" type="submit">Update password</button>
    </form>
</main>
</body>
</html>
