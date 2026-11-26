<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>NEXUS Attendance Register</title>
<style>
body{font-family:Arial,sans-serif;color:#111;margin:25px}
h1{font-size:21px;margin-bottom:5px}.meta{font-size:12px;color:#444;margin-bottom:20px}
.actions{margin-bottom:18px}.actions button{padding:9px 15px;cursor:pointer}
table{width:100%;border-collapse:collapse;font-size:11px}
th,td{border:1px solid #bbb;padding:8px;text-align:left}
th{background:#f1f3f5}.flag{font-weight:bold;color:#a11}
.signature{display:flex;justify-content:space-between;margin-top:55px;font-size:12px}
@media print{body{margin:10mm}.actions{display:none}tr{break-inside:avoid}}
</style>
</head>
<body>
<div class="actions"><button onclick="window.print()">Print Register</button></div>
<h1>NEXUS · Student Attendance Register</h1>
<div class="meta">
    Reporting period: {{ $from }} to {{ $to }}<br>
    Low attendance threshold: {{ $threshold }}%<br>
    Generated: {{ now()->format('d M Y, h:i A') }}
</div>
<table>
<thead><tr><th>#</th><th>Admission No.</th><th>Student Name</th><th>Sessions</th><th>Attended</th><th>Absent</th><th>Late</th><th>Attendance</th><th>Remarks</th></tr></thead>
<tbody>
@forelse($students as $i => $student)
<tr>
    <td>{{ $i + 1 }}</td>
    <td>{{ $student->admission_number }}</td>
    <td>{{ $student->student_name ?? 'Unnamed student' }}</td>
    <td>{{ $student->total_sessions }}</td>
    <td>{{ $student->attended }}</td>
    <td>{{ $student->absent }}</td>
    <td>{{ $student->late }}</td>
    <td class="{{ $student->flagged ? 'flag' : '' }}">{{ $student->attendance_rate }}%</td>
    <td>{{ $student->flagged ? 'Below threshold' : '' }}</td>
</tr>
@empty
<tr><td colspan="9">No attendance records in this period.</td></tr>
@endforelse
</tbody>
</table>
<div class="signature">
    <span>Prepared by: ____________________</span>
    <span>Principal / Authorized Signatory: ____________________</span>
</div>
</body>
</html>
