@extends('layouts.tenant')

@section('title', 'Student Attendance | ' . ($college->name ?? 'NEXUS'))
@section('crumb', 'Student attendance')

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
    .top h1{font-size:22px;font-weight:800;margin:0 0 4px}
    .muted{color:var(--muted);font-size:13px}
    .grid3{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;align-items:end}
    label{display:block;font-size:11.5px;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:5px}
    input,select{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13.5px;background:#fff;box-sizing:border-box}
    .badge{display:inline-block;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:700}
    .badge.open{background:#dcfce7;color:#166534}
    .badge.closed{background:#f1f5f9;color:#475569}
    .badge.uploaded{background:#eff6ff;color:#1d4ed8}
    .badge.pending{background:#fef3c7;color:#92400e}
    .sem-header{background:#f8fafc;border:1px solid var(--line);border-left:4px solid #2563eb;border-radius:8px;padding:10px 14px;margin:16px 0 10px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>Student Attendance (Semester-Wise · P/A Switch, QR &amp; Biometric)</h1>
            <div class="muted">Pick a subject, mark attendance, and save to upload directly into semester reports and low-attendance alerts.</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('tenant.admin.attendance.analytics.index') }}" class="btn sm" style="background:#2563eb;">📊 Semester &amp; Low Attendance List</a>
            <a href="{{ route('tenant.attendance.biometric') }}" class="btn sm" style="background:#0f172a;">📟 Student Biometric Setup</a>
        </div>
    </div>

    @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="notice err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <section class="card" style="border-left:4px solid #16a34a;">
        <h2 style="margin:0 0 12px;font-size:17px;">⚡ Start Attendance Now</h2>
        <form method="POST" action="{{ route('tenant.attendance.store') }}">
            @csrf
            <div class="grid3">
                <div>
                    <label>Subject / Course *</label>
                    <select name="course_offering_id" required>
                        <option value="">-- Select Subject --</option>
                        @foreach($offerings as $item)
                            <option value="{{ $item->id }}">
                                {{ $item->subject->name }} ({{ $item->term->program->code ?? $item->term->program->name }} · Sem {{ $item->term->semester_number }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Date *</label>
                    <input type="date" name="attendance_date" value="{{ date('Y-m-d') }}" required>
                </div>
                <div>
                    <label>Topic / Lecture (Optional)</label>
                    <input name="title" placeholder="e.g. Lecture 1 (auto if blank)">
                </div>
                <div>
                    <button type="submit" class="btn green" style="width:100%;padding:11px 16px;">Open Roll Call &amp; QR →</button>
                </div>
            </div>
        </form>
    </section>

    <section class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
            <h2 style="margin:0;font-size:17px;">📚 Attendance Sessions (Semester-Wise)</h2>
            <form method="GET" action="{{ route('tenant.attendance.index') }}" style="display:flex;gap:8px;align-items:center;">
                <select name="academic_term_id" onchange="this.form.submit()" style="width:auto;min-width:240px;padding:7px 10px;font-size:13px;">
                    <option value="">All Semesters</option>
                    @foreach($terms as $term)
                        <option value="{{ $term->id }}" @selected((int)($selectedTermId ?? 0) === (int)$term->id)>
                            {{ $term->program?->code ?? $term->program?->name ?? 'Program' }} · Semester {{ $term->semester_number }} ({{ $term->session?->name ?? '' }})
                        </option>
                    @endforeach
                </select>
                @if($selectedTermId)
                    <a href="{{ route('tenant.attendance.index') }}" class="btn sm gray">Reset</a>
                @endif
            </form>
        </div>

        @forelse($sessionsBySemester as $semesterLabel => $semSessions)
            <div class="sem-header">
                <strong style="font-size:14px;color:#0f172a;">{{ $semesterLabel }}</strong>
                <span style="font-size:12px;color:var(--muted);">{{ $semSessions->count() }} session(s)</span>
            </div>
            <div class="table-wrap" style="margin-bottom:14px;">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Subject</th>
                            <th>Title</th>
                            <th>Saved / Uploaded</th>
                            <th>Session Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($semSessions as $session)
                        <tr>
                            <td>{{ $session->attendance_date->format('d M Y') }}</td>
                            <td><strong>{{ $session->offering->subject->name }}</strong></td>
                            <td>{{ $session->title }}</td>
                            <td>
                                @if($session->records_count > 0)
                                    <span class="badge uploaded">✅ {{ $session->records_count }} uploaded</span>
                                @else
                                    <span class="badge pending">⏳ Not saved yet</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $session->status === 'open' ? 'open' : 'closed' }}">{{ ucfirst($session->status) }}</span></td>
                            <td><a class="btn sm" href="{{ route('tenant.attendance.show', $session->id) }}">{{ $session->status === 'open' ? 'Take & Upload Roll Call' : 'View Record' }}</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div style="color:var(--muted);padding:12px 0;">No attendance sessions yet — select a subject above to start!</div>
        @endforelse
    </section>
@endsection
