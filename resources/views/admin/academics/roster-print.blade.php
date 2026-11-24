<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Class Register — {{ $class->name }}</title>
<style>
body{font-family:Arial,sans-serif;color:#111;margin:24px}
header{text-align:center;margin-bottom:24px}h1{margin:0 0 8px;font-size:22px}
.meta{display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap;margin:20px 0}
table{width:100%;border-collapse:collapse}th,td{border:1px solid #777;padding:9px;text-align:left;font-size:12px}
th{background:#f1f1f1}.sign{margin-top:35px;display:flex;justify-content:space-between}
@media print{body{margin:10mm}.no-print{display:none}thead{display:table-header-group}tr{break-inside:avoid}}
</style>
</head>
<body>
<div class="no-print" style="text-align:right;margin-bottom:15px">
    <button onclick="window.print()">Print</button>
</div>
<header>
    <h1>{{ $class->name }} — Class Register</h1>
    <div>{{ $class->program_name }} | Semester {{ $class->semester_number }} | Section {{ $class->section }}</div>
</header>
<div class="meta">
    <div>Academic year/term: ____________________</div>
    <div>Class teacher: ____________________</div>
    <div>Date: ____________________</div>
</div>
<table>
    <thead>
        <tr><th style="width:45px">No.</th><th>Student name</th><th>Admission number</th><th>Signature</th></tr>
    </thead>
    <tbody>
        @forelse($students as $i => $student)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $student->name ?? '' }}</td>
                <td>{{ $student->admission_number ?? '' }}</td>
                <td style="height:28px"></td>
            </tr>
        @empty
            <tr><td colspan="4">No active students in this class.</td></tr>
        @endforelse
    </tbody>
</table>
<div class="sign">
    <div>Class teacher signature: ____________________</div>
    <div>Principal / coordinator: ____________________</div>
</div>
</body>
</html>
