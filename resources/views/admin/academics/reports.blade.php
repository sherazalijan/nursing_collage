<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Academic Reports | NEXUS</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f4f6fa;color:#202b3c;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
main{max-width:1450px;margin:auto;padding:30px}
.heading{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:25px}
h1{font-size:25px;margin:0 0 6px}h2{font-size:16px;margin:0 0 18px}
.muted{color:#7a8799;font-size:13px}
.cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:22px}
.card{background:#fff;border:1px solid #e7ebf1;border-radius:12px;padding:21px;box-shadow:0 3px 12px #172b4d08}
.metric{font-size:29px;font-weight:750;margin:9px 0 4px;letter-spacing:-1px}
.metric-label{font-size:12px;color:#7a8799}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin-bottom:20px}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;color:#788599;background:#f8f9fb;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
th,td{padding:12px 10px;border-bottom:1px solid #edf0f4}
td{vertical-align:middle}
.pill{display:inline-block;background:#eef4ff;color:#2456a6;border-radius:20px;padding:4px 9px;font-size:11px}
.btn{display:inline-block;padding:11px 15px;border-radius:7px;background:#2563eb;color:white;text-decoration:none;font-size:13px;font-weight:650}
.btn.secondary{background:#64748b}
.bar{height:7px;background:#edf1f6;border-radius:20px;overflow:hidden;margin-top:7px}
.bar span{display:block;height:100%;background:#3677e8;border-radius:20px}
.stat-line{margin-bottom:15px}
.stat-head{display:flex;justify-content:space-between;font-size:12px;gap:10px}
.empty{color:#8792a2;text-align:center;padding:22px}
@media(max-width:950px){.cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:650px){main{padding:16px}.grid{grid-template-columns:1fr}.cards{gap:10px}.card{padding:15px}.metric{font-size:24px}}
</style>
</head>
<body>
<main>
    <div class="heading">
        <div>
            <h1>Academic Reports & Analytics</h1>
            <div class="muted">College-wide academic enrollment, student distribution and lifecycle reporting</div>
        </div>
        <div style="display:flex;gap:9px;flex-wrap:wrap">
            <a class="btn secondary" href="{{ route('tenant.admin.academics.index') }}">Academic Management</a>
            <a class="btn secondary" href="{{ route('tenant.admin.academics.lifecycle') }}">Student Lifecycle</a>
            <a class="btn" href="{{ route('tenant.admin.academics.reports.export') }}">Export Student CSV</a>
        </div>
    </div>

    <section class="cards">
        <div class="card">
            <div class="metric-label">Total Students</div>
            <div class="metric">{{ number_format($totalStudents) }}</div>
            <div class="metric-label">All registered students</div>
        </div>
        <div class="card">
            <div class="metric-label">Active Students</div>
            <div class="metric">{{ number_format($activeStudents) }}</div>
            <div class="metric-label">Currently active academic status</div>
        </div>
        <div class="card">
            <div class="metric-label">Graduated Students</div>
            <div class="metric">{{ number_format($graduatedStudents) }}</div>
            <div class="metric-label">Recorded graduates</div>
        </div>
        <div class="card">
            <div class="metric-label">Active/Completed Enrollments</div>
            <div class="metric">{{ number_format($totalEnrollments) }}</div>
            <div class="metric-label">Across academic terms</div>
        </div>
    </section>

    <div class="grid">
        <section class="card">
            <h2>Students by Program</h2>
            @forelse($programStats as $program)
                <div class="stat-line">
                    <div class="stat-head">
                        <span>{{ $program->name }} <span class="muted">{{ $program->code }}</span></span>
                        <strong>{{ number_format($program->student_count) }}</strong>
                    </div>
                    <div class="bar"><span style="width:{{ $totalStudents ? min(100, $program->student_count / $totalStudents * 100) : 0 }}%"></span></div>
                </div>
            @empty
                <div class="empty">No academic programs available.</div>
            @endforelse
        </section>

        <section class="card">
            <h2>Academic Status Distribution</h2>
            @forelse($statusStats as $status)
                <div class="stat-line">
                    <div class="stat-head">
                        <span>{{ ucfirst($status->academic_status) }}</span>
                        <strong>{{ number_format($status->student_count) }}</strong>
                    </div>
                    <div class="bar"><span style="width:{{ $totalStudents ? min(100, $status->student_count / $totalStudents * 100) : 0 }}%"></span></div>
                </div>
            @empty
                <div class="empty">No student status records available.</div>
            @endforelse
        </section>
    </div>

    <section class="card" style="margin-bottom:20px">
        <h2>Enrollment by Academic Term</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Program</th><th>Session</th><th>Semester</th><th>Term Status</th><th>Students Enrolled</th></tr></thead>
                <tbody>
                @forelse($termStats as $term)
                    <tr>
                        <td>{{ $term->program_name }}</td>
                        <td>{{ $term->session_name ?? '—' }}</td>
                        <td>Semester {{ $term->semester_number }}</td>
                        <td><span class="pill">{{ ucfirst($term->status) }}</span></td>
                        <td><strong>{{ number_format($term->enrollment_count) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No academic terms available.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid">
        <section class="card">
            <h2>Students by Cohort</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Cohort</th><th>Program</th><th>Students</th></tr></thead>
                    <tbody>
                    @forelse($cohortStats as $cohort)
                        <tr>
                            <td>{{ $cohort->name }} <div class="muted">{{ $cohort->code }}</div></td>
                            <td>{{ $cohort->program_name ?? '—' }}</td>
                            <td><strong>{{ number_format($cohort->student_count) }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">No cohorts available.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2>Academic Transitions</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Transition Type</th><th>Recorded Operations</th></tr></thead>
                    <tbody>
                    @forelse($transitionStats as $transition)
                        <tr>
                            <td>{{ ucfirst(str_replace('_', ' ', $transition->transition_type)) }}</td>
                            <td><strong>{{ number_format($transition->transition_count) }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="empty">No transitions recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="card">
        <h2>Recent Student Academic Transitions</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Student</th><th>Type</th><th>Previous Cohort</th><th>New Cohort</th><th>Previous Semester</th><th>New Semester</th><th>Approved By</th></tr></thead>
                <tbody>
                @forelse($recentTransitions as $transition)
                    <tr>
                        <td>{{ $transition->effective_on?->format('d M Y') }}</td>
                        <td>{{ $transition->student?->user?->name ?? 'Student #'.$transition->student_id }}</td>
                        <td><span class="pill">{{ ucfirst(str_replace('_', ' ', $transition->transition_type)) }}</span></td>
                        <td>{{ $transition->fromCohort?->name ?? '—' }}</td>
                        <td>{{ $transition->toCohort?->name ?? '—' }}</td>
                        <td>{{ $transition->fromTerm?->semester_number ?? '—' }}</td>
                        <td>{{ $transition->toTerm?->semester_number ?? '—' }}</td>
                        <td>{{ $transition->approver?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No transition history available.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
