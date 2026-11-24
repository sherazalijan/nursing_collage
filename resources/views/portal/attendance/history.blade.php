<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>My Attendance | NEXUS</title></head>
<body style="font-family:Arial;background:#f4f5f7;color:#20242b;padding:20px">
<main style="max-width:950px;margin:30px auto;background:white;padding:25px;border-radius:12px">
<h1>My attendance history</h1>
<p>{{ $student->user->name }} — {{ $student->user->username }}</p>
@if(session('status'))<p style="background:#eef8f0;padding:12px">{{ session('status') }}</p>@endif
<table style="width:100%;border-collapse:collapse">
<tr><th>Session</th><th>Subject</th><th>Date</th><th>Status</th><th>Method</th></tr>
@forelse($records as $record)
<tr>
<td>{{ $record->session->title }}</td>
<td>{{ $record->session->offering->subject->name }}</td>
<td>{{ $record->session->attendance_date->format('d M Y') }}</td>
<td>{{ ucfirst($record->status) }}</td>
<td>{{ strtoupper($record->method) }}</td>
</tr>
@empty
<tr><td colspan="5">No attendance records found.</td></tr>
@endforelse
</table>
<div>{{ $records->links() }}</div>
<p><a href="{{ route('tenant.dashboard') }}">Back to dashboard</a></p>
</main>
</body>
</html>
