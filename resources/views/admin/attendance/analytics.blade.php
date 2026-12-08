@extends('layouts.tenant')

@section('title', 'Semester Attendance & Low Attendance Alerts | NEXUS')
@section('crumb')
    <a href="{{ route('tenant.attendance.index') }}" style="color:var(--muted);">Attendance</a>
    <span>›</span>
    <strong>Semester Reports &amp; Low Attendance List</strong>
@endsection

@push('styles')
<style>
    .top { display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:18px }
    .top h1 { margin:0 0 4px; font-size:22px; font-weight:800 }
    .muted { color:var(--muted); font-size:13px }
    .filters { display:flex; flex-wrap:wrap; align-items:end; gap:12px }
    .field { display:flex; flex-direction:column; gap:5px }
    .field label { font-size:11.5px; font-weight:700; color:#475569; text-transform:uppercase }
    .field input, .field select { border:1px solid #cbd5e1; padding:9px 11px; border-radius:8px; color:var(--ink); background:#fff; min-width:150px; font-size:13px }
    .kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(175px,1fr)); gap:13px; margin-bottom:18px }
    .kpi { background:#fff; border:1px solid var(--line); border-radius:11px; padding:16px }
    .kpi .label { color:var(--muted); font-size:11.5px; font-weight:700; text-transform:uppercase }
    .kpi .value { font-size:25px; font-weight:800; margin-top:7px }
    .kpi .hint { color:var(--muted); font-size:11px; margin-top:4px }
    .grid2 { display:grid; grid-template-columns:1.15fr .85fr; gap:16px; margin-bottom:18px }
    .bar-row { display:grid; grid-template-columns:95px 1fr 55px; gap:10px; align-items:center; margin:11px 0; font-size:12px }
    .track { background:#edf1f7; height:10px; border-radius:20px; overflow:hidden }
    .fill { height:100%; background:var(--blue); border-radius:20px }
    .fill.green { background:var(--green) }
    .fill.red { background:var(--red) }
    .fill.amber { background:var(--orange) }
    .pill { display:inline-block; border-radius:20px; padding:4px 9px; font-size:11px; font-weight:700 }
    .good { background:#dcfce7; color:#166534 }
    .warn { background:#fef3c7; color:#92400e }
    .bad { background:#fee2e2; color:#991b1b }
    .section-head { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:12px }
    .section-head h2 { margin:0; font-size:16px; font-weight:800 }
    @media(max-width:900px) { .grid2 { grid-template-columns:1fr } }
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>📊 Semester Attendance &amp; Low Attendance List</h1>
            <div class="muted">View attendance semester-by-semester and print/export the full list of low-attendance students with contact &amp; academic details.</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('tenant.attendance.index') }}" class="btn gray sm">← Take Attendance</a>
        </div>
    </div>

    <section class="card">
        <form class="filters" method="GET" action="{{ route('tenant.admin.attendance.analytics.index') }}">
            <div class="field">
                <label for="academic_term_id">Semester</label>
                <select id="academic_term_id" name="academic_term_id">
                    <option value="">All Semesters</option>
                    @foreach($terms as $term)
                        <option value="{{ $term->id }}" @selected((int) ($termId ?? 0) === (int) $term->id)>
                            {{ $term->program?->code ?? $term->program?->name ?? 'Program' }} · Semester {{ $term->semester_number }} ({{ $term->session?->name ?? '' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="from">From date</label>
                <input id="from" type="date" name="from" value="{{ $from }}">
            </div>
            <div class="field">
                <label for="to">To date</label>
                <input id="to" type="date" name="to" value="{{ $to }}">
            </div>
            <div class="field">
                <label for="threshold">Low threshold (%)</label>
                <input id="threshold" type="number" name="threshold" min="1" max="100" value="{{ $threshold }}">
            </div>
            <button type="submit" class="btn">Apply Filters</button>
            <a class="btn sm" style="background:#b91c1c;" target="_blank"
               href="{{ route('tenant.admin.attendance.analytics.print', array_merge(request()->query(), ['low_only' => 1])) }}">
                🖨️ Print Low List
            </a>
            <a class="btn sm" style="background:#0f172a;"
               href="{{ route('tenant.admin.attendance.analytics.export', array_merge(request()->query(), ['low_only' => 1])) }}">
                📥 Export Low CSV
            </a>
            <a class="btn gray sm"
               href="{{ route('tenant.admin.attendance.analytics.export', request()->query()) }}">
                📥 Full CSV
            </a>
            <a class="btn gray sm" target="_blank"
               href="{{ route('tenant.admin.attendance.analytics.print', request()->query()) }}">
                🖨️ Print Full Register
            </a>
        </form>
    </section>

    <section class="kpis">
        <div class="kpi" style="border-left:4px solid #2563eb;">
            <div class="label">Overall Attendance</div>
            <div class="value">{{ $summary->attendance_rate }}%</div>
            <div class="hint">Present + Late / Recorded</div>
        </div>
        <div class="kpi">
            <div class="label">Attendance Sessions</div>
            <div class="value">{{ number_format($summary->total_sessions) }}</div>
            <div class="hint">Sessions saved</div>
        </div>
        <div class="kpi" style="border-left:4px solid #16a34a;">
            <div class="label">Present / Attended</div>
            <div class="value" style="color:var(--green)">{{ number_format($summary->attended) }}</div>
            <div class="hint">Includes late arrivals</div>
        </div>
        <div class="kpi" style="border-left:4px solid #dc2626;">
            <div class="label">Absent Records</div>
            <div class="value" style="color:var(--red)">{{ number_format($summary->absent) }}</div>
            <div class="hint">Recorded absences</div>
        </div>
        <div class="kpi" style="border-left:4px solid #dc2626;">
            <div class="label">Low Attendance (&lt;{{ $threshold }}%)</div>
            <div class="value" style="color:var(--red)">{{ $lowAttendance->count() }}</div>
            <div class="hint">Students needing alert</div>
        </div>
    </section>

    <!-- SEMESTER-WISE ATTENDANCE BREAKDOWN -->
    <section class="card" style="border-left:4px solid #2563eb;">
        <div class="section-head">
            <div>
                <h2>📚 Semester-Wise Attendance</h2>
                <div class="muted">Attendance breakdown grouped by Program &amp; Semester</div>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Program &amp; Semester</th>
                        <th>Academic Session</th>
                        <th>Sessions Held</th>
                        <th>Students Recorded</th>
                        <th>Present / Attended</th>
                        <th>Absent</th>
                        <th>Late</th>
                        <th>Semester Rate</th>
                        <th>Filter</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($semesterBreakdown as $sem)
                        <tr>
                            <td>
                                <strong>{{ $sem->program_name ?? $sem->program_code ?? 'Program' }} · Semester {{ $sem->semester_number ?? '—' }}</strong>
                            </td>
                            <td>{{ $sem->session_name ?? '—' }}</td>
                            <td>{{ number_format($sem->total_sessions) }}</td>
                            <td>{{ number_format($sem->total_students) }}</td>
                            <td style="color:#15803d;font-weight:700;">{{ number_format($sem->attended) }}</td>
                            <td style="color:#b91c1c;font-weight:700;">{{ number_format($sem->absent) }}</td>
                            <td>{{ number_format($sem->late) }}</td>
                            <td>
                                <span class="pill {{ $sem->attendance_rate >= $threshold ? 'good' : 'bad' }}">{{ $sem->attendance_rate }}%</span>
                            </td>
                            <td>
                                @if($sem->term_id)
                                    <a class="btn sm gray" href="{{ route('tenant.admin.attendance.analytics.index', array_merge(request()->except('academic_term_id'), ['academic_term_id' => $sem->term_id])) }}">
                                        View Semester →
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="muted">No semester-linked attendance records found in this date range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- FULL LIST OF LOW ATTENDANCE STUDENTS WITH FULL DETAILS -->
    <section class="card" id="low-attendance" style="border-left:4px solid #dc2626;">
        <div class="section-head">
            <div>
                <h2>⚠️ Full List of Students With Low Attendance (Below {{ $threshold }}%)</h2>
                <div class="muted">Complete student details (Roll No, Admission No, Semester, Batch, Father Name &amp; Contact) ready to show or print.</div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <span class="pill {{ $lowAttendance->count() ? 'bad' : 'good' }}">
                    {{ $lowAttendance->count() }} flagged student(s)
                </span>
                @if($lowAttendance->isNotEmpty())
                    <a class="btn sm" style="background:#b91c1c;" target="_blank"
                       href="{{ route('tenant.admin.attendance.analytics.print', array_merge(request()->query(), ['low_only' => 1])) }}">
                        🖨️ Print Full Low List
                    </a>
                @endif
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Roll No / Adm No</th>
                        <th>Student Details</th>
                        <th>Program · Semester · Batch</th>
                        <th>Father / Guardian &amp; Phone</th>
                        <th>Classes (Attended / Held)</th>
                        <th>Absent / Late</th>
                        <th>Attendance % &amp; Shortage</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lowAttendance as $idx => $student)
                        @php
                            $waPhone = \App\Support\WhatsAppHelper::cleanPhone($student->father_phone ?: $student->student_phone);
                            $collegeTitle = $layoutCollege->name ?? 'Demo Nursing College';
                            $waText = rawurlencode("Assalam-o-Alaikum,\nOfficial Attendance Alert from *{$collegeTitle}* for *{$student->student_name}* (Roll: {$student->roll_number}).\n\n⚠️ *Current Attendance: {$student->attendance_rate}%*\nSessions Held: {$student->total_sessions} | Attended: {$student->attended} | Absences: {$student->absent}\n\n*Notice:* Minimum {$threshold}% attendance is compulsory under PNC regulations.\nPlease ensure regular class attendance.");
                        @endphp
                        <tr>
                            <td style="color:var(--muted);">{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $student->roll_number }}</strong>
                                @if($student->admission_number)
                                    <div class="muted" style="font-size:11px;">Adm: {{ $student->admission_number }}</div>
                                @endif
                            </td>
                            <td>
                                <strong>
                                    <a style="color:#1d4ed8;text-decoration:underline" href="{{ route('tenant.admin.attendance.analytics.student', ['studentId' => $student->id] + request()->query()) }}">
                                        {{ $student->student_name ?? 'Unnamed student' }}
                                    </a>
                                </strong>
                                @if($student->student_email)
                                    <div class="muted" style="font-size:11px;">{{ $student->student_email }}</div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $student->program_code ?? $student->program_name ?? 'Program' }} · {{ $student->semester_label }}</strong>
                                <div class="muted" style="font-size:11px;">{{ $student->cohort_name ?? 'Batch N/A' }}</div>
                            </td>
                            <td>
                                <div>{{ $student->father_name ?: 'Father/Guardian N/A' }}</div>
                                <div class="muted" style="font-size:11px;">
                                    Father: {{ $student->father_phone ?: '—' }} &bull; Student: {{ $student->student_phone ?: '—' }}
                                </div>
                            </td>
                            <td><strong>{{ $student->attended }}</strong> / {{ $student->total_sessions }}</td>
                            <td>
                                <span style="color:#b91c1c;font-weight:700;">{{ $student->absent }} Abs</span>
                                · {{ $student->late }} Late
                            </td>
                            <td>
                                <span class="pill bad">{{ $student->attendance_rate }}%</span>
                                <div class="muted" style="font-size:11px;color:#b91c1c;">-{{ $student->shortfall }}% short</div>
                            </td>
                            <td>
                                <div style="display:flex;gap:5px;flex-wrap:wrap;">
                                    <a href="{{ route('tenant.admin.attendance.analytics.student', ['studentId' => $student->id] + request()->query()) }}" class="btn sm gray" style="padding:4px 8px;font-size:11px;">Profile</a>
                                    @if($waPhone)
                                        <a href="https://wa.me/{{ $waPhone }}?text={{ $waText }}" target="_blank" class="btn sm green" style="padding:4px 8px;font-size:11px;">📲 Alert</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="muted">No students are below {{ $threshold }}% in this period/semester.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="grid2">
        <div class="card" style="margin-bottom:0;">
            <h2 style="margin:0 0 4px;font-size:16px;">Monthly Attendance Trend</h2>
            <div class="muted" style="margin-bottom:12px;">Attendance records grouped by calendar month</div>
            @forelse($monthly as $month)
                @php $rate = $month->total > 0 ? round(($month->attended / $month->total) * 100, 1) : 0; @endphp
                <div class="bar-row">
                    <strong>{{ \Illuminate\Support\Carbon::parse($month->month . '-01')->format('M Y') }}</strong>
                    <div class="track"><div class="fill {{ $rate >= $threshold ? 'green' : 'amber' }}" style="width:{{ min(100, $rate) }}%"></div></div>
                    <strong>{{ $rate }}%</strong>
                </div>
            @empty
                <div class="muted">No attendance records in this date range.</div>
            @endforelse
        </div>

        <div class="card" style="margin-bottom:0;">
            <h2 style="margin:0 0 4px;font-size:16px;">Attendance Status Breakdown</h2>
            <div class="muted" style="margin-bottom:12px;">All statuses recorded in the selected period</div>
            @forelse($statusBreakdown as $status)
                <div class="bar-row">
                    <strong>{{ ucfirst($status->status) }}</strong>
                    <div class="track">
                        <div class="fill {{ $status->status === 'absent' ? 'red' : ($status->status === 'late' ? 'amber' : 'green') }}"
                             style="width:{{ $summary->total_records > 0 ? min(100, ($status->total / $summary->total_records) * 100) : 0 }}%"></div>
                    </div>
                    <strong>{{ number_format($status->total) }}</strong>
                </div>
            @empty
                <div class="muted">No attendance statuses to display.</div>
            @endforelse
        </div>
    </section>

    <section class="card" style="margin-top:18px;">
        <div class="section-head">
            <div>
                <h2>Complete Student Attendance Register</h2>
                <div class="muted">All {{ $students->count() }} student(s) with recorded attendance in this period/semester</div>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Program · Semester · Batch</th>
                        <th>Father Name &amp; Phone</th>
                        <th>Sessions</th>
                        <th>Attended</th>
                        <th>Absent</th>
                        <th>Late</th>
                        <th>Rate</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($students as $student)
                    <tr>
                        <td><code>{{ $student->roll_number }}</code></td>
                        <td>
                            <strong>
                                <a style="color:#1d4ed8;text-decoration:underline" href="{{ route('tenant.admin.attendance.analytics.student', ['studentId' => $student->id] + request()->query()) }}">
                                    {{ $student->student_name ?? 'Unnamed student' }}
                                </a>
                            </strong>
                        </td>
                        <td>{{ $student->program_code ?? '—' }} · {{ $student->semester_label }} · {{ $student->cohort_name ?? '—' }}</td>
                        <td>{{ $student->father_name ?: '—' }} ({{ $student->father_phone ?: ($student->student_phone ?: '—') }})</td>
                        <td>{{ $student->total_sessions }}</td>
                        <td>{{ $student->attended }}</td>
                        <td>{{ $student->absent }}</td>
                        <td>{{ $student->late }}</td>
                        <td><strong>{{ $student->attendance_rate }}%</strong></td>
                        <td>
                            <span class="pill {{ $student->attendance_rate >= $threshold ? 'good' : 'bad' }}">
                                {{ $student->attendance_rate >= $threshold ? 'On Track' : 'Low' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="muted">No student attendance records found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
