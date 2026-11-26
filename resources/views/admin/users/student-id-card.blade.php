<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Student ID Card | {{ $student->user?->name }}</title>
<style>
    *{box-sizing:border-box}
    body{margin:0;background:#f4f6fa;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;padding:30px;color:#1c2a3d}
    .actions{max-width:420px;margin:0 auto 18px;display:flex;gap:10px;justify-content:space-between}
    .btn{padding:9px 14px;border-radius:7px;background:#2875df;color:#fff;text-decoration:none;border:0;font-size:13px;font-weight:650;cursor:pointer}
    .btn.gray{background:#64748b}
    .id-card{width:380px;margin:0 auto;background:#fff;border:1px solid #d5deea;border-radius:14px;overflow:hidden;box-shadow:0 8px 25px rgba(20,36,61,.1)}
    .id-head{background:#14243d;color:#fff;padding:16px 18px;display:flex;justify-content:space-between;align-items:center}
    .id-head strong{font-size:14px;letter-spacing:.4px}
    .id-head small{display:block;font-size:10px;color:#9eb5d4;margin-top:2px}
    .id-body{padding:18px;display:flex;gap:16px;align-items:center}
    .photo{width:88px;height:104px;border-radius:8px;border:1px solid #d5deea;background:#eef3f9;display:grid;place-items:center;overflow:hidden;flex:0 0 auto;font-weight:800;color:#4a607a;font-size:24px}
    .photo img{width:100%;height:100%;object-fit:cover}
    .meta h1{font-size:17px;margin:0 0 6px;color:#14243d}
    .meta p{margin:4px 0;font-size:12px;color:#4e5e73}
    .id-foot{background:#f8fafc;border-top:1px solid #e6edf5;padding:10px 18px;display:flex;justify-content:space-between;font-size:11px;color:#627388}
    @media print{.no-print{display:none!important}body{background:#fff;padding:0}.id-card{box-shadow:none;margin:20px auto}}
</style>
</head>
<body>
<div class="actions no-print">
    <a class="btn gray" href="{{ route('tenant.admin.students.show', $student->id) }}">← Back to Profile</a>
    <div style="display:flex;gap:8px">
        <a class="btn" href="{{ route('tenant.admin.students.id-card', [$student->id, 'pdf' => 1]) }}">Download PDF</a>
        <button class="btn" onclick="window.print()">Print ID Card</button>
    </div>
</div>
<div class="id-card">
    <div class="id-head">
        <div>
            <strong>{{ $college?->name ?? 'NEXUS College' }}</strong>
            <small>STUDENT IDENTITY CARD</small>
        </div>
        <span style="font-size:11px;background:#2875df;padding:4px 8px;border-radius:20px">{{ strtoupper($student->academic_status ?? 'active') }}</span>
    </div>
    <div class="id-body">
        <div class="photo">
            @if($photoDocument)
                <img src="{{ route('tenant.admin.students.photo', $student->id) }}" alt="Student photo">
            @else
                {{ mb_strtoupper(mb_substr($student->user?->name ?? 'S', 0, 1)) }}
            @endif
        </div>
        <div class="meta">
            <h1>{{ $student->user?->name ?? 'Student' }}</h1>
            <p><strong>ID / Roll:</strong> {{ $student->identifiers->firstWhere('is_primary', true)?->value ?? $student->user?->username ?? '—' }}</p>
            <p><strong>Program:</strong> {{ $student->program?->name ?? $student->program_name ?? '—' }}</p>
            <p><strong>Batch:</strong> {{ $student->cohort?->name ?? $student->cohort_name ?? '—' }}</p>
            <p><strong>Emergency:</strong> {{ $student->emergency_contact_phone ?? $student->father_phone ?? '—' }}</p>
        </div>
    </div>
    <div class="id-foot">
        <span>Admission #: {{ $student->admission_number ?? '—' }}</span>
        <span>Issued: {{ now()->format('d M Y') }}</span>
    </div>
</div>
</body>
</html>
