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
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>Student Attendance (P/A Switch &amp; QR Code)</h1>
            <div class="muted">Pick a subject to start roll call right away — mark students with P / A switches or display a live QR code.</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('tenant.attendance.biometric') }}" class="btn sm" style="background:#0f172a;">📟 Student Biometric Setup</a>
            @if(auth('tenant')->user()?->hasRole('college_admin'))
                <a href="{{ route('tenant.admin.attendance.analytics.index') }}" class="btn gray sm">📈 Attendance Analytics</a>
            @endif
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
        <h2 style="margin:0 0 12px;font-size:17px;">Recent Attendance Sessions</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Subject</th>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($sessions as $session)
                    <tr>
                        <td>{{ $session->attendance_date->format('d M Y') }}</td>
                        <td><strong>{{ $session->offering->subject->name }}</strong></td>
                        <td>{{ $session->title }}</td>
                        <td><span class="badge {{ $session->status === 'open' ? 'open' : 'closed' }}">{{ ucfirst($session->status) }}</span></td>
                        <td><a class="btn sm" href="{{ route('tenant.attendance.show', $session->id) }}">Open P/A &amp; QR</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color:var(--muted);">No attendance sessions yet — select a subject above to start!</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
