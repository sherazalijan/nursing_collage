@extends('layouts.tenant')

@section('title', 'My Attendance History | NEXUS')

@section('crumb')
    <span>Student Portal</span>
    <span>›</span>
    <strong>My Attendance (Semester-Wise)</strong>
@endsection

@section('content')
<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
    <div>
        <h1 style="margin:0 0 4px;font-size:22px;font-weight:800;">My Attendance (Semester-Wise)</h1>
        <p style="margin:0;color:var(--muted);font-size:13px;">{{ $student->user->name }} &bull; {{ $student->user->username }}</p>
    </div>
</div>

@if(session('status'))<div class="notice">{{ session('status') }}</div>@endif

<!-- Semester Summary Cards -->
<section class="card" style="border-left:4px solid #2563eb;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
        <h2 style="margin:0;font-size:16px;">📚 Semester-Wise Attendance Standing</h2>
        <span style="font-size:12px;color:var(--muted);">75% minimum required for PNC examinations</span>
    </div>

    @if($semesterSummary->isEmpty())
        <div class="notice warn" style="margin:0;">No semester attendance records yet.</div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
            @foreach($semesterSummary as $sem)
                <a href="{{ route('tenant.student.attendance', ['academic_term_id' => $sem->term_id]) }}"
                   style="display:block;background:{{ (int)($selectedTermId ?? 0) === (int)$sem->term_id ? '#eff6ff' : '#f8fafc' }};border:1px solid {{ $sem->rate >= 75 ? '#cbd5e1' : '#fca5a5' }};border-left:4px solid {{ $sem->rate >= 75 ? '#16a34a' : '#dc2626' }};border-radius:9px;padding:13px;text-decoration:none;color:inherit;">
                    <div style="font-size:11px;font-weight:800;color:#475569;text-transform:uppercase;">
                        {{ $sem->program_code ?? $sem->program_name ?? 'Program' }} · Semester {{ $sem->semester_number }}
                    </div>
                    <div style="font-size:24px;font-weight:800;margin:5px 0;color:{{ $sem->rate >= 75 ? '#15803d' : '#b91c1c' }};">
                        {{ $sem->rate }}%
                    </div>
                    <div style="font-size:12px;color:#475569;">
                        {{ $sem->attended }} / {{ $sem->total }} Attended &bull; {{ $sem->absent }} Absent
                    </div>
                </a>
            @endforeach
        </div>
        @if($selectedTermId)
            <div style="margin-top:10px;">
                <a href="{{ route('tenant.student.attendance') }}" class="btn sm gray">Show All Semesters</a>
            </div>
        @endif
    @endif
</section>

<!-- Detailed Attendance Records -->
<section class="card">
    <h2 style="margin:0 0 12px;font-size:16px;">Session Attendance History</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Semester</th>
                    <th>Subject</th>
                    <th>Session / Topic</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Method</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                    <tr>
                        <td>
                            @if($record->session?->offering?->term)
                                <strong>Sem {{ $record->session->offering->term->semester_number }}</strong>
                            @else
                                —
                            @endif
                        </td>
                        <td><strong>{{ $record->session->offering->subject->name ?? '—' }}</strong></td>
                        <td>{{ $record->session->title }}</td>
                        <td>{{ $record->session->attendance_date->format('d M Y') }}</td>
                        <td>
                            @if($record->status === 'present')
                                <span style="background:#dcfce7;color:#15803d;font-size:11px;font-weight:700;padding:3px 8px;border-radius:10px;">Present</span>
                            @elseif($record->status === 'late')
                                <span style="background:#fef3c7;color:#b45309;font-size:11px;font-weight:700;padding:3px 8px;border-radius:10px;">Late</span>
                            @else
                                <span style="background:#fee2e2;color:#b91c1c;font-size:11px;font-weight:700;padding:3px 8px;border-radius:10px;">{{ ucfirst($record->status) }}</span>
                            @endif
                        </td>
                        <td><code>{{ strtoupper($record->method) }}</code></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:var(--muted);">No attendance records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px;">{{ $records->links() }}</div>
</section>
@endsection
