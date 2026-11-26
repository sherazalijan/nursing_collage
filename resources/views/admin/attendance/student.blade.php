<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Student Attendance | NEXUS</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#1e293b;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
header{background:#17243b;color:white;padding:22px 30px}header h1{font-size:21px;margin:0}header p{color:#cbd5e1;font-size:13px;margin:6px 0 0}
main{max-width:1250px;margin:auto;padding:24px}.panel,.stat{background:white;border:1px solid #e5eaf1;border-radius:12px;padding:18px;margin-bottom:16px}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:13px}.stat small{color:#64748b}.stat strong{display:block;font-size:26px;margin-top:8px}
.filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px}.filters label{display:block;color:#64748b;font-size:12px;margin-bottom:6px}.filters input{padding:10px;border:1px solid #dce3ed;border-radius:7px}
button,a.btn{background:#2563eb;color:white;border:0;border-radius:7px;padding:10px 14px;text-decoration:none;cursor:pointer;font-size:13px}
table{width:100%;border-collapse:collapse;font-size:13px;white-space:nowrap}th,td{text-align:left;padding:12px 10px;border-bottom:1px solid #e5eaf1}th{color:#64748b;background:#f8fafc;font-size:11px}
.pill{border-radius:20px;padding:4px 9px;font-size:11px;font-weight:700}.good{background:#dcfce7;color:#166534}.bad{background:#fee2e2;color:#991b1b}.warn{background:#fef3c7;color:#92400e}
.scroll{overflow-x:auto}.muted{color:#64748b;font-size:12px}.panel h2{font-size:15px;margin:0 0 6px}
@media(max-width:700px){main{padding:13px}.stats{grid-template-columns:repeat(2,1fr)}header{padding:18px}}
@media print{header{background:white;color:#111;padding:10px 0}header p{color:#444}body{background:white}main{padding:0}.filters,.no-print{display:none}.panel,.stat{box-shadow:none;break-inside:avoid}}
</style>
</head>
<body>
<header>
    <h1>Student Attendance Profile</h1>
    <p>{{ $student->student_name ?? 'Student' }} · {{ $student->admission_number }}</p>
</header>
<main>
    <div class="panel filters no-print">
        <form method="GET" class="filters">
            <div><label>From</label><input type="date" name="from" value="{{ $from }}"></div>
            <div><label>To</label><input type="date" name="to" value="{{ $to }}"></div>
            <div><label>Alert threshold (%)</label><input type="number" name="threshold" min="1" max="100" value="{{ $threshold }}"></div>
            <button type="submit">Apply</button>
            <button type="button" onclick="window.print()">Print Profile</button>
        </form>
    </div>

    <section class="stats">
        <div class="stat"><small>Attendance rate</small><strong>{{ $summary->rate }}%</strong></div>
        <div class="stat"><small>Recorded sessions</small><strong>{{ $summary->total }}</strong></div>
        <div class="stat"><small>Attended</small><strong style="color:#059669">{{ $summary->attended }}</strong></div>
        <div class="stat"><small>Absent</small><strong style="color:#dc2626">{{ $summary->absent }}</strong></div>
    </section>

    <section class="panel">
        <h2>Subject and Semester Performance</h2>
        <p class="muted">Attendance rate is calculated separately for each subject offering and semester.</p>
        <div class="scroll"><table>
            <thead><tr><th>Semester</th><th>Subject</th><th>Sessions</th><th>Attended</th><th>Absent</th><th>Rate</th><th>Standing</th></tr></thead>
            <tbody>
            @forelse($subjects as $subject)
                <tr>
                    <td>{{ $subject->semester_number ? 'Semester '.$subject->semester_number : 'Not assigned' }}</td>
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

    <section class="panel">
        <h2>Attendance History</h2>
        <p class="muted">Individual session-by-session attendance history.</p>
        <div class="scroll"><table>
            <thead><tr><th>Date</th><th>Session</th><th>Subject</th><th>Class</th><th>Type</th><th>Status</th><th>Check-in</th><th>Remarks</th></tr></thead>
            <tbody>
            @forelse($history as $record)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($record->attendance_date)->format('d M Y') }}</td>
                    <td>{{ $record->title }}</td><td>{{ $record->subject_name ?? '—' }}</td>
                    <td>{{ $record->class_name ?? '—' }}</td><td>{{ ucfirst($record->session_type) }}</td>
                    <td><span class="pill {{ $record->status === 'absent' ? 'bad' : ($record->status === 'late' ? 'warn' : 'good') }}">{{ ucfirst($record->status) }}</span></td>
                    <td>{{ $record->check_in_at ?? '—' }}</td><td>{{ $record->remarks ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No attendance history found for this period.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>

    <p class="muted no-print"><a href="{{ route('tenant.admin.attendance.analytics.index', request()->query()) }}">← Back to Attendance Analytics</a></p>
</main>
</body>
</html>
