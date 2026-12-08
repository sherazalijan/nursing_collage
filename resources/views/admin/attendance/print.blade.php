<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ !empty($lowOnly) ? 'Low Attendance Students Report' : 'NEXUS Attendance Register' }}</title>
<style>
body{font-family:Arial,sans-serif;color:#111;margin:25px}
h1{font-size:21px;margin-bottom:5px}.meta{font-size:12px;color:#444;margin-bottom:18px;line-height:1.6}
.actions{margin-bottom:18px}.actions button{padding:9px 15px;cursor:pointer}
table{width:100%;border-collapse:collapse;font-size:11px}
th,td{border:1px solid #bbb;padding:7px;text-align:left;vertical-align:top}
th{background:#f1f3f5}.flag{font-weight:bold;color:#a11}
.signature{display:flex;justify-content:space-between;margin-top:50px;font-size:12px}
@media print{body{margin:10mm}.actions{display:none}tr{break-inside:avoid}}
</style>
</head>
<body>
<div class="actions"><button onclick="window.print()">🖨️ Print Report</button></div>
<h1>NEXUS · {{ !empty($lowOnly) ? "Low Attendance Students List (< {$threshold}%)" : 'Student Attendance Register' }}</h1>
<div class="meta">
    @if(!empty($selectedTerm))
        Semester: <strong>{{ $selectedTerm->program?->name ?? 'Program' }} · Semester {{ $selectedTerm->semester_number }}</strong><br>
    @else
        Scope: <strong>All Semesters</strong><br>
    @endif
    Reporting period: {{ $from }} to {{ $to }} &bull; Threshold: {{ $threshold }}%<br>
    Generated: {{ now()->format('d M Y, h:i A') }} &bull; Total Listed: {{ $students->count() }}
</div>
<table>
<thead>
    <tr>
        <th>#</th>
        <th>Roll / Adm No</th>
        <th>Student Name</th>
        <th>Program · Semester · Batch</th>
        <th>Father Name &amp; Contact</th>
        <th>Sessions</th>
        <th>Attended</th>
        <th>Absent</th>
        <th>Late</th>
        <th>Attendance %</th>
        <th>Standing</th>
    </tr>
</thead>
<tbody>
@forelse($students as $i => $student)
<tr>
    <td>{{ $i + 1 }}</td>
    <td>
        <strong>{{ $student->roll_number }}</strong>
        @if($student->admission_number)<br><small>Adm: {{ $student->admission_number }}</small>@endif
    </td>
    <td>
        <strong>{{ $student->student_name ?? 'Unnamed student' }}</strong>
        @if($student->student_email)<br><small>{{ $student->student_email }}</small>@endif
    </td>
    <td>{{ $student->program_code ?? $student->program_name ?? 'Program' }} · {{ $student->semester_label }}<br><small>{{ $student->cohort_name ?? '' }}</small></td>
    <td>
        {{ $student->father_name ?: '—' }}<br>
        <small>F: {{ $student->father_phone ?: '—' }} | S: {{ $student->student_phone ?: '—' }}</small>
    </td>
    <td>{{ $student->total_sessions }}</td>
    <td>{{ $student->attended }}</td>
    <td>{{ $student->absent }}</td>
    <td>{{ $student->late }}</td>
    <td class="{{ $student->flagged ? 'flag' : '' }}">{{ $student->attendance_rate }}%</td>
    <td>{{ $student->flagged ? "Low (-{$student->shortfall}% short)" : 'On Track' }}</td>
</tr>
@empty
<tr><td colspan="11">No matching students in this period.</td></tr>
@endforelse
</tbody>
</table>
<div class="signature">
    <span>Prepared by: ____________________</span>
    <span>Principal / HOD / Exam Controller: ____________________</span>
</div>
</body>
</html>
