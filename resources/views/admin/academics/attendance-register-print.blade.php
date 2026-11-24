<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Attendance Register</title>
<style>
body{font-family:Arial,sans-serif;color:#111;margin:24px}
h2,h3{text-align:center}
.meta{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:22px 0}
.meta div{border-bottom:1px solid #aaa;padding:7px}
table{width:100%;border-collapse:collapse;margin-top:16px}
th,td{border:1px solid #555;padding:9px;text-align:left;font-size:13px}
th{background:#eee}.center{text-align:center}.signature{height:35px}
.actions{text-align:right;margin-bottom:15px}
@media print{body{margin:10mm}.actions{display:none}thead{display:table-header-group}}
</style>
</head>
<body>
<div class="actions"><button onclick="window.print()">Print Register</button></div>
<h2>ATTENDANCE REGISTER</h2>
<h3>{{ config('app.name', 'NEXUS') }}</h3>
<div class="meta">
    <div><b>Class:</b> {{ $class->name }} — Section {{ $class->section }}</div>
    <div><b>Program:</b> {{ $class->program_name }}</div>
    <div><b>Subject:</b> {{ $session->offering->subject->name ?? '—' }}</div>
    <div><b>Date:</b> {{ $session->attendance_date->format('d F Y') }}</div>
    <div><b>Session:</b> {{ $session->title }}</div>
    <div><b>Time:</b> {{ substr($session->starts_at,0,5) }} – {{ substr($session->ends_at,0,5) }}</div>
</div>
<table>
<thead><tr><th class="center">#</th><th>Admission No.</th><th>Student Name</th><th class="center">Status</th><th>Student Signature</th><th>Remarks</th></tr></thead>
<tbody>
@forelse($students as $index => $student)
    @php($record = $records->get($student->id))
    <tr>
        <td class="center">{{ $index + 1 }}</td>
        <td>{{ $student->admission_number ?: '—' }}</td>
        <td>{{ $student->name ?: '—' }}</td>
        <td class="center">{{ $record ? ucfirst($record->status) : '________' }}</td>
        <td class="signature"></td>
        <td>{{ $record->remarks ?? '' }}</td>
    </tr>
@empty
    <tr><td colspan="6" class="center">No active students in this class.</td></tr>
@endforelse
</tbody>
</table>
<p style="margin-top:35px">Teacher / Instructor: ________________________ &nbsp; Verified by: ________________________</p>
</body>
</html>
