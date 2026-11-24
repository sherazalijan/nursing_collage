<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Clinical Attendance | NEXUS</title></head>
<body style="font-family:Arial;background:#f4f5f7;padding:25px">
<main style="max-width:900px;margin:auto;background:white;padding:25px;border-radius:12px">
<h1>Clinical shift attendance</h1>
<p>{{ $session->rotation->code }} — {{ $session->rotation->ward->name ?? 'Clinical ward' }}</p>
<p>{{ $session->session_date->format('d M Y') }} · {{ $session->starts_at }}–{{ $session->ends_at }}</p>
@if(session('status'))<p>{{ session('status') }}</p>@endif
<form method="POST" action="{{ route('tenant.clinical.attendance.save',$session->id) }}">
@csrf
<table style="width:100%;border-collapse:collapse">
<tr><th>Student</th><th>Roll number</th><th>Attendance</th></tr>
@foreach($session->rotation->students as $student)
<tr>
<td>{{ $student->user->name }}</td><td>{{ $student->user->username }}</td>
<td><select name="records[{{ $student->id }}]">
<option value="present">Present</option><option value="late">Late</option><option value="absent">Absent</option><option value="excused">Excused</option>
</select></td>
</tr>
@endforeach
</table>
<p><button type="submit">Save clinical attendance</button></p>
</form>
</main>
</body>
</html>
