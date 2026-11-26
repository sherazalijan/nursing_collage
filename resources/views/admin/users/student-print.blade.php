<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Student Record | {{ $student->user?->name }}</title>
<style>
    *{box-sizing:border-box}
    body{margin:0;padding:28px;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#1c2a3d;background:#fff}
    .wrap{max-width:900px;margin:0 auto}
    .bar{display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #14243d;padding-bottom:14px;margin-bottom:20px}
    .bar h1{margin:0;font-size:21px;color:#14243d}.muted{color:#657489;font-size:12px}
    .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px}
    .box{border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px}
    .box small{display:block;font-size:10px;text-transform:uppercase;color:#657489;margin-bottom:4px}
    h2{font-size:15px;margin:20px 0 10px;border-bottom:1px solid #e2e8f0;padding-bottom:6px}
    table{width:100%;border-collapse:collapse;font-size:12px;margin-bottom:16px}
    th,td{text-align:left;padding:8px;border-bottom:1px solid #edf2f7}
    th{background:#f8fafc;color:#4a5568}
    .btn{padding:8px 14px;border-radius:6px;background:#2875df;color:#fff;text-decoration:none;border:0;font-size:12px;cursor:pointer}
    .btn.gray{background:#64748b}
    @media print{.no-print{display:none!important}body{padding:10px}}
</style>
</head>
<body>
<div class="wrap">
    <div class="no-print" style="display:flex;gap:10px;margin-bottom:16px">
        <a class="btn gray" href="{{ route('tenant.admin.students.show', $student->id) }}">← Back</a>
        <a class="btn" href="{{ route('tenant.admin.students.print', [$student->id, 'pdf' => 1]) }}">Download PDF</a>
        <button class="btn" onclick="window.print()">Print Student Record</button>
    </div>

    <div class="bar">
        <div>
            <h1>{{ $college?->name ?? 'NEXUS College' }} — Official Student Record</h1>
            <div class="muted">Generated {{ now()->format('d M Y H:i') }}</div>
        </div>
        @if($photoDocument)
            <img src="{{ route('tenant.admin.students.photo', $student->id) }}" alt="Photo" style="width:68px;height:78px;object-fit:cover;border-radius:6px;border:1px solid #cbd5e1">
        @endif
    </div>

    <div class="grid">
        <div class="box"><small>Full Name</small><strong>{{ $student->user?->name ?? '—' }}</strong></div>
        <div class="box"><small>Roll / Username</small><strong>{{ $student->user?->username ?? '—' }}</strong></div>
        <div class="box"><small>Academic Status</small><strong>{{ ucfirst($student->academic_status ?? 'active') }}</strong></div>
        <div class="box"><small>Program</small><strong>{{ $student->program?->name ?? $student->program_name ?? '—' }}</strong></div>
        <div class="box"><small>Cohort / Batch</small><strong>{{ $student->cohort?->name ?? $student->cohort_name ?? '—' }}</strong></div>
        <div class="box"><small>Admission #</small><strong>{{ $student->admission_number ?? '—' }}</strong></div>
        <div class="box"><small>Father / Guardian</small><strong>{{ $student->father_name ?? '—' }} ({{ $student->father_phone ?? '—' }})</strong></div>
        <div class="box"><small>Emergency Contact</small><strong>{{ $student->emergency_contact_name ?? '—' }} ({{ $student->emergency_contact_phone ?? '—' }})</strong></div>
        <div class="box"><small>Previous Qualification</small><strong>{{ $student->previous_qualification ?? '—' }} {{ $student->previous_marks_percentage ? '('.$student->previous_marks_percentage.'%)' : '' }}</strong></div>
    </div>

    <h2>Semester Enrollments</h2>
    <table>
        <thead><tr><th>Program</th><th>Semester</th><th>Enrolled On</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($student->enrollments as $enr)
            <tr><td>{{ $enr->term?->program?->name ?? '—' }}</td><td>Semester {{ $enr->term?->semester_number ?? '—' }}</td><td>{{ $enr->enrolled_at?->format('d M Y') ?? '—' }}</td><td>{{ ucfirst($enr->status) }}</td></tr>
        @empty
            <tr><td colspan="4">No semester enrollments recorded.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Status History</h2>
    <table>
        <thead><tr><th>Date</th><th>From</th><th>To</th><th>Reason</th><th>Changed By</th></tr></thead>
        <tbody>
        @forelse($student->statusHistories as $hist)
            <tr><td>{{ $hist->changed_at?->format('d M Y H:i') }}</td><td>{{ $hist->from_status ?? '—' }}</td><td>{{ $hist->to_status }}</td><td>{{ $hist->reason ?? '—' }}</td><td>{{ $hist->changer?->name ?? 'System' }}</td></tr>
        @empty
            <tr><td colspan="5">No status changes recorded.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
</body>
</html>
