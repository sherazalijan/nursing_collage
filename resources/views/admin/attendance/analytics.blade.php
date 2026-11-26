<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attendance Analytics | NEXUS</title>
    <style>
        :root {
            --navy:#17243b; --blue:#2563eb; --bg:#f4f6fa;
            --text:#1e293b; --muted:#64748b; --border:#e5eaf1;
            --green:#059669; --red:#dc2626; --amber:#d97706;
        }
        * { box-sizing:border-box }
        body { margin:0; background:var(--bg); color:var(--text);
            font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif }
        .top { background:var(--navy); color:white; padding:22px 30px;
            display:flex; justify-content:space-between; align-items:center; gap:16px }
        .top h1 { margin:0; font-size:21px }
        .top p { margin:5px 0 0; color:#cbd5e1; font-size:13px }
        .top a { color:white; text-decoration:none; font-size:13px }
        main { max-width:1450px; margin:auto; padding:25px }
        .filters,.panel,.kpi { background:white; border:1px solid var(--border);
            border-radius:13px; box-shadow:0 2px 8px #17243b08 }
        .filters { padding:17px; display:flex; flex-wrap:wrap; align-items:end;
            gap:13px; margin-bottom:20px }
        .field { display:flex; flex-direction:column; gap:6px }
        label { font-size:12px; font-weight:650; color:var(--muted) }
        input { border:1px solid var(--border); padding:10px 11px; border-radius:8px;
            color:var(--text); background:white; min-width:150px }
        button,.btn { border:0; background:var(--blue); color:white; padding:10px 15px;
            border-radius:8px; font-weight:650; text-decoration:none; cursor:pointer;
            display:inline-block; font-size:13px }
        .btn.secondary { background:#eaf0ff; color:#1d4ed8 }
        .kpis { display:grid; grid-template-columns:repeat(5,minmax(0,1fr));
            gap:14px; margin-bottom:20px }
        .kpi { padding:18px }
        .kpi .label { color:var(--muted); font-size:12px; font-weight:600 }
        .kpi .value { font-size:27px; font-weight:750; margin-top:9px }
        .kpi .hint { color:var(--muted); font-size:11px; margin-top:5px }
        .grid { display:grid; grid-template-columns:1.15fr .85fr; gap:17px;
            margin-bottom:17px }
        .panel { padding:19px; min-width:0 }
        .panel h2 { font-size:15px; margin:0 0 5px }
        .sub { color:var(--muted); font-size:12px; margin-bottom:17px }
        .bar-row { display:grid; grid-template-columns:95px 1fr 55px; gap:10px;
            align-items:center; margin:13px 0; font-size:12px }
        .track { background:#edf1f7; height:10px; border-radius:20px; overflow:hidden }
        .fill { height:100%; background:var(--blue); border-radius:20px }
        .fill.green { background:var(--green) }
        .fill.red { background:var(--red) }
        .fill.amber { background:var(--amber) }
        .table-wrap { overflow-x:auto }
        table { width:100%; border-collapse:collapse; font-size:12px; white-space:nowrap }
        th { text-align:left; color:var(--muted); background:#f8fafc;
            font-size:11px; font-weight:700 }
        th,td { padding:12px 10px; border-bottom:1px solid var(--border) }
        td strong { font-weight:650 }
        .pill { display:inline-block; border-radius:20px; padding:4px 8px;
            font-size:11px; font-weight:700 }
        .good { background:#dcfce7; color:#166534 }
        .warn { background:#fef3c7; color:#92400e }
        .bad { background:#fee2e2; color:#991b1b }
        .empty { color:var(--muted); padding:20px 0; font-size:13px }
        .section-head { display:flex; justify-content:space-between;
            align-items:center; gap:12px; margin-bottom:14px }
        .section-head h2 { margin:0 }
        .footer-note { color:var(--muted); font-size:11px; margin-top:16px }
        @media(max-width:1050px) { .kpis { grid-template-columns:repeat(3,1fr) } }
        @media(max-width:760px) {
            main { padding:14px }
            .top { padding:18px; align-items:flex-start }
            .grid { grid-template-columns:1fr }
            .kpis { grid-template-columns:repeat(2,1fr) }
            .kpi .value { font-size:23px }
        }
        @media(max-width:420px) { .kpis { grid-template-columns:1fr 1fr; gap:8px }
            .kpi { padding:13px } }
    </style>
</head>
<body>
<header class="top">
    <div>
        <h1>NEXUS · Attendance Analytics</h1>
        <p>College-wide attendance performance and student monitoring</p>
    </div>
    <a href="{{ url('/attendance') }}">← Attendance Management</a>
</header>

<main>
    <form class="filters" method="GET" action="{{ route('tenant.admin.attendance.analytics.index') }}">
        <div class="field">
            <label for="from">From date</label>
            <input id="from" type="date" name="from" value="{{ $from }}">
        </div>
        <div class="field">
            <label for="to">To date</label>
            <input id="to" type="date" name="to" value="{{ $to }}">
        </div>
        <div class="field">
            <label for="threshold">Low attendance threshold (%)</label>
            <input id="threshold" type="number" name="threshold" min="1" max="100"
                   value="{{ $threshold }}">
        </div>
        <button type="submit">Apply Filters</button>
        <a class="btn secondary"
           href="{{ route('tenant.admin.attendance.analytics.export', request()->query()) }}">
            Export Student CSV
        </a>
        <a class="btn secondary" target="_blank"
           href="{{ route('tenant.admin.attendance.analytics.print', request()->query()) }}">Print Monthly Register</a>
    </form>

    <section class="kpis">
        <div class="kpi">
            <div class="label">Overall Attendance</div>
            <div class="value">{{ $summary->attendance_rate }}%</div>
            <div class="hint">Present + late / recorded attendance</div>
        </div>
        <div class="kpi">
            <div class="label">Attendance Sessions</div>
            <div class="value">{{ number_format($summary->total_sessions) }}</div>
            <div class="hint">Sessions with recorded attendance</div>
        </div>
        <div class="kpi">
            <div class="label">Present / Attended</div>
            <div class="value" style="color:var(--green)">{{ number_format($summary->attended) }}</div>
            <div class="hint">Includes late arrivals</div>
        </div>
        <div class="kpi">
            <div class="label">Absent Records</div>
            <div class="value" style="color:var(--red)">{{ number_format($summary->absent) }}</div>
            <div class="hint">Recorded absences</div>
        </div>
        <div class="kpi">
            <div class="label">Late Arrivals</div>
            <div class="value" style="color:var(--amber)">{{ number_format($summary->late) }}</div>
            <div class="hint">Recorded late attendance</div>
        </div>
    </section>

    <section class="grid">
        <div class="panel">
            <h2>Monthly Attendance Trend</h2>
            <div class="sub">Attendance records grouped by calendar month</div>
            @forelse($monthly as $month)
                @php $rate = $month->total > 0 ? round(($month->attended / $month->total) * 100, 1) : 0; @endphp
                <div class="bar-row">
                    <strong>{{ \Illuminate\Support\Carbon::parse($month->month . '-01')->format('M Y') }}</strong>
                    <div class="track"><div class="fill {{ $rate >= $threshold ? 'green' : 'amber' }}"
                         style="width:{{ min(100, $rate) }}%"></div></div>
                    <strong>{{ $rate }}%</strong>
                </div>
            @empty
                <div class="empty">No attendance records in this date range.</div>
            @endforelse
        </div>

        <div class="panel">
            <h2>Attendance Status Breakdown</h2>
            <div class="sub">All statuses recorded in the selected period</div>
            @forelse($statusBreakdown as $status)
                <div class="bar-row">
                    <strong>{{ ucfirst($status->status) }}</strong>
                    <div class="track"><div class="fill
                        {{ $status->status === 'absent' ? 'red' : ($status->status === 'late' ? 'amber' : 'green') }}"
                        style="width:{{ $summary->total_records > 0 ? min(100, ($status->total / $summary->total_records) * 100) : 0 }}%"></div></div>
                    <strong>{{ number_format($status->total) }}</strong>
                </div>
            @empty
                <div class="empty">No attendance statuses to display.</div>
            @endforelse
            <div class="footer-note">Attendance percentage counts present and late records as attended.</div>
        </div>
    </section>

    <section class="panel" style="margin-bottom:17px">
        <h2>Class Performance</h2>
        <div class="sub">Attendance performance for class-linked sessions</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Class</th><th>Section</th><th>Recorded Entries</th><th>Attendance Rate</th><th>Performance</th></tr></thead>
                <tbody>
                @forelse($classes as $class)
                    <tr>
                        <td><strong>{{ $class->class_name }}</strong></td>
                        <td>{{ $class->section }}</td>
                        <td>{{ number_format($class->total) }}</td>
                        <td>{{ $class->attendance_rate }}%</td>
                        <td><span class="pill {{ $class->attendance_rate >= $threshold ? 'good' : 'warn' }}">
                            {{ $class->attendance_rate >= $threshold ? 'On track' : 'Needs attention' }}
                        </span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No class-linked attendance records in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" style="margin-bottom:17px">
        <div class="section-head">
            <div>
                <h2>Low Attendance Alerts</h2>
                <div class="sub" style="margin:5px 0 0">Students below {{ $threshold }}% attendance</div>
            </div>
            <span class="pill {{ $lowAttendance->count() ? 'bad' : 'good' }}">
                {{ $lowAttendance->count() }} flagged
            </span>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Admission No.</th><th>Student</th><th>Recorded Sessions</th><th>Attended</th><th>Absent</th><th>Late</th><th>Attendance</th><th>PNC Alert Action</th></tr></thead>
                <tbody>
                @forelse($lowAttendance as $student)
                @php
                    $waPhone = \App\Support\WhatsAppHelper::cleanPhone($student->father_phone ?: $student->student_phone);
                    $waText = rawurlencode("Assalam-o-Alaikum,\nOfficial Attendance Alert from *Demo Nursing College* for *{$student->student_name}* (Admission: {$student->admission_number}).\n\n⚠️ *Current Attendance: {$student->attendance_rate}%*\nSessions Held: {$student->total_sessions} | Absences: {$student->absent}\n\n*Notice:* Minimum 75% attendance is compulsory under Pakistan Nursing & Midwifery Council (PNC) regulations to qualify for final board examinations.\nPlease ensure regular class attendance.");
                @endphp
                    <tr>
                        <td>{{ $student->admission_number }}</td>
                        <td><strong><a style="color:#1d4ed8;text-decoration:none" href="{{ route('tenant.admin.attendance.analytics.student', ['studentId' => $student->id] + request()->query()) }}">{{ $student->student_name ?? 'Unnamed student' }}</a></strong></td>
                        <td>{{ $student->total_sessions }}</td>
                        <td>{{ $student->attended }}</td>
                        <td>{{ $student->absent }}</td>
                        <td>{{ $student->late }}</td>
                        <td><span class="pill bad">{{ $student->attendance_rate }}%</span></td>
                        <td>
                            <a href="https://wa.me/{{ $waPhone }}?text={{ $waText }}" target="_blank" class="btn sm" style="background:#16a34a; padding:4px 8px; font-size:11px; text-decoration:none; color:#fff;" title="Send 1-Click WhatsApp PNC 75% Attendance Warning">
                                📲 WhatsApp Alert
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No students are below the selected threshold.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="section-head">
            <div>
                <h2>Student Attendance Register</h2>
                <div class="sub" style="margin:5px 0 0">All students with attendance records in this period</div>
            </div>
            <strong>{{ $students->count() }} students</strong>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Admission No.</th><th>Student</th><th>Sessions</th><th>Attended</th><th>Absent</th><th>Late</th><th>Attendance</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($students as $student)
                    <tr>
                        <td>{{ $student->admission_number }}</td>
                        <td><strong><a style="color:#1d4ed8;text-decoration:none" href="{{ route('tenant.admin.attendance.analytics.student', ['studentId' => $student->id] + request()->query()) }}">{{ $student->student_name ?? 'Unnamed student' }}</a></strong></td>
                        <td>{{ $student->total_sessions }}</td>
                        <td>{{ $student->attended }}</td>
                        <td>{{ $student->absent }}</td>
                        <td>{{ $student->late }}</td>
                        <td>{{ $student->attendance_rate }}%</td>
                        <td><span class="pill {{ $student->attendance_rate >= $threshold ? 'good' : 'bad' }}">
                            {{ $student->attendance_rate >= $threshold ? 'Satisfactory' : 'Low' }}
                        </span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No student attendance records found for these dates.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="footer-note">
            Reports are calculated from actual attendance records. Students without recorded entries are not assigned an assumed absence.
        </div>
    </section>
</main>
</body>
</html>
