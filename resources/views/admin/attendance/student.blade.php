@extends('layouts.tenant')

@section('title', 'Student Attendance Profile | NEXUS')
@section('crumb')
    <a href="{{ route('tenant.admin.attendance.analytics.index') }}" style="color:var(--muted);">Semester Analytics</a>
    <span>›</span>
    <strong>{{ $student->student_name ?? 'Student' }}</strong>
@endsection

@push('styles')
<style>
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:13px;margin-bottom:16px}
    .stat{background:#fff;border:1px solid var(--line);border-radius:11px;padding:16px}
    .stat small{color:var(--muted);font-size:11px;font-weight:700;text-transform:uppercase}
    .stat strong{display:block;font-size:25px;margin-top:6px}
    .filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px}
    .filters label{display:block;color:var(--muted);font-size:11.5px;font-weight:700;margin-bottom:5px;text-transform:uppercase}
    .filters input{padding:8px 10px;border:1px solid #cbd5e1;border-radius:7px}
    .pill{border-radius:20px;padding:4px 9px;font-size:11px;font-weight:700}
    .good{background:#dcfce7;color:#166534}.bad{background:#fee2e2;color:#991b1b}.warn{background:#fef3c7;color:#92400e}
</style>
@endpush

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
        <div>
            <h1 style="margin:0 0 4px;font-size:22px;font-weight:800;">{{ $student->student_name ?? 'Student Attendance Profile' }}</h1>
            <div style="color:var(--muted);font-size:13px;">
                Roll / User: <strong>{{ $student->username ?? $student->admission_number }}</strong>
                @if($student->admission_number) · Adm: {{ $student->admission_number }} @endif
                · {{ $student->program_name ?? 'Program' }} ({{ $student->cohort_name ?? 'Batch' }})
                <br>
                Father: {{ $student->father_name ?: '—' }} · Father Phone: {{ $student->father_phone ?: '—' }} · Student Phone: {{ $student->student_phone ?: '—' }}
            </div>
        </div>
        <div class="no-print" style="display:flex;gap:8px;">
            <button type="button" class="btn sm" onclick="window.print()">🖨️ Print Profile</button>
            <a class="btn gray sm" href="{{ route('tenant.admin.attendance.analytics.index', request()->query()) }}">← Back to Analytics</a>
        </div>
    </div>

    <div class="card no-print">
        <form method="GET" class="filters">
            <div><label>From</label><input type="date" name="from" value="{{ $from }}"></div>
            <div><label>To</label><input type="date" name="to" value="{{ $to }}"></div>
            <div><label>Threshold (%)</label><input type="number" name="threshold" min="1" max="100" value="{{ $threshold }}"></div>
            <button type="submit" class="btn sm">Apply</button>
        </form>
    </div>

    <section class="stats">
        <div class="stat"><small>Attendance rate</small><strong>{{ $summary->rate }}%</strong></div>
        <div class="stat"><small>Recorded sessions</small><strong>{{ $summary->total }}</strong></div>
        <div class="stat"><small>Attended</small><strong style="color:#059669">{{ $summary->attended }}</strong></div>
        <div class="stat"><small>Absent</small><strong style="color:#dc2626">{{ $summary->absent }}</strong></div>
    </section>

    <section class="card">
        <h2 style="margin:0 0 4px;font-size:16px;">Semester &amp; Subject Performance</h2>
        <p style="color:var(--muted);font-size:12px;margin:0 0 12px;">Attendance rate grouped separately per semester and subject offering.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>Semester</th><th>Subject</th><th>Sessions</th><th>Attended</th><th>Absent</th><th>Rate</th><th>Standing</th></tr></thead>
            <tbody>
            @forelse($subjects as $subject)
                <tr>
                    <td><strong>{{ $subject->semester_number ? 'Semester '.$subject->semester_number : 'Not assigned' }}</strong></td>
                    <td>{{ $subject->subject_name ?? 'Unassigned subject' }}</td>
                    <td>{{ $subject->total }}</td><td>{{ $subject->attended }}</td><td>{{ $subject->absent }}</td>
                    <td>{{ $subject->rate }}%</td>
                    <td><span class="pill {{ $subject->rate >= $threshold ? 'good' : 'bad' }}">{{ $subject->rate >= $threshold ? 'Satisfactory' : 'Low' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7">No subject attendance records for this period.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>

    <section class="card">
        <h2 style="margin:0 0 4px;font-size:16px;">Session-by-Session History</h2>
        <p style="color:var(--muted);font-size:12px;margin:0 0 12px;">Individual lecture, lab, and clinical attendance records.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>Date</th><th>Semester</th><th>Session</th><th>Subject</th><th>Status</th><th>Method</th><th>Remarks</th></tr></thead>
            <tbody>
            @forelse($history as $record)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($record->attendance_date)->format('d M Y') }}</td>
                    <td>{{ $record->semester_number ? 'Sem '.$record->semester_number : '—' }}</td>
                    <td>{{ $record->title }}</td><td>{{ $record->subject_name ?? '—' }}</td>
                    <td><span class="pill {{ $record->status === 'absent' ? 'bad' : ($record->status === 'late' ? 'warn' : 'good') }}">{{ ucfirst($record->status) }}</span></td>
                    <td>{{ strtoupper($record->method ?? 'manual') }}</td>
                    <td>{{ $record->remarks ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No attendance history found for this period.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
@endsection
