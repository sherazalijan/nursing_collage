<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Attendance Check-in</title></head>
<body style="font-family:Arial;background:#f4f5f7;color:#20242b;padding:20px">
<main style="max-width:500px;margin:50px auto;background:white;padding:30px;border-radius:14px">
<h1>Attendance check-in</h1>
<p>{{ $student->user->name }} — {{ $student->user->username }}</p>
<h3>{{ $session->title }}</h3>
<p>{{ $session->offering->subject->name }}</p>
<p>{{ $session->attendance_date->format('d M Y') }}</p>
@if($existing)
<p style="color:green">Your attendance has already been recorded.</p>
@else
<p>Confirm attendance using your logged-in college account.</p>
<form method="POST" action="{{ route('tenant.attendance.scan.confirm',$session->id) }}">
@csrf
<button style="background:#20242b;color:white;padding:14px 20px;border:0;border-radius:8px">Confirm my attendance</button>
</form>
@endif
</main>
</body>
</html>
