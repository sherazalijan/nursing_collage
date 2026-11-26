<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Promotion Preview | NEXUS</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f4f6fa;color:#202b3c;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
main{max-width:1300px;margin:auto;padding:30px}
.card{background:#fff;border:1px solid #e7ebf1;border-radius:13px;padding:22px;margin-bottom:20px}
h1{font-size:25px;margin:0 0 7px}
.muted{color:#788599;font-size:13px}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin:20px 0}
.stat{background:#f8fafc;border:1px solid #e8edf3;border-radius:10px;padding:17px}
.stat strong{display:block;font-size:27px;margin-bottom:4px}
.green{color:#12845b}.red{color:#c24135}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;background:#f8f9fb;color:#728096;font-size:11px;text-transform:uppercase}
th,td{padding:13px 10px;border-bottom:1px solid #edf0f4;vertical-align:middle}
.wrap{overflow-x:auto}
.pill{padding:5px 9px;border-radius:20px;font-size:11px;font-weight:700}
.ok{background:#e8f7ef;color:#12643e}.bad{background:#fff0ed;color:#a83225}
.btn{display:inline-block;padding:11px 16px;border-radius:7px;background:#2563eb;color:#fff;text-decoration:none;border:0;font-weight:650;cursor:pointer}
.btn.secondary{background:#64748b}
.actions{display:flex;gap:10px;flex-wrap:wrap}
@media(max-width:700px){main{padding:14px}.stats{grid-template-columns:1fr}}
@media print{.no-print{display:none!important}body{background:#fff}main{max-width:none;padding:0}.card{box-shadow:none}}
</style>
</head>
<body>
<main>
    <section class="card">
        <h1>Semester Promotion Preview</h1>
        <p class="muted">
            Target: {{ $target?->program_id ? 'Program #'.$target->program_id : '—' }}
            · Semester {{ $target?->semester_number ?? '—' }}
        </p>

        @php
            $eligibleCount = collect($report)->where('eligible', true)->count();
            $blockedCount = count($report) - $eligibleCount;
        @endphp

        <div class="stats">
            <div class="stat"><strong>{{ count($report) }}</strong><span class="muted">Selected students</span></div>
            <div class="stat"><strong class="green">{{ $eligibleCount }}</strong><span class="muted">Eligible for promotion</span></div>
            <div class="stat"><strong class="red">{{ $blockedCount }}</strong><span class="muted">Blocked / ineligible</span></div>
        </div>
    </section>

    <section class="card">
        <div class="wrap">
        <table>
            <thead>
                <tr>
                    <th>Student</th><th>Current</th><th>Target</th>
                    <th>Passing courses</th><th>Attendance</th><th>Decision</th><th>Reason</th>
                </tr>
            </thead>
            <tbody>
            @foreach($report as $item)
                <tr>
                    <td><strong>{{ $item['student_name'] }}</strong><div class="muted">#{{ $item['student_id'] }}</div></td>
                    <td>Semester {{ $item['current_semester'] }}</td>
                    <td>Semester {{ $item['target_semester'] }}</td>
                    <td>{{ $item['passing_results'] }} / {{ $item['courses'] }}</td>
                    <td>{{ $item['attendance'] === null ? 'No sessions' : $item['attendance'].'%' }}</td>
                    <td>
                        <span class="pill {{ $item['eligible'] ? 'ok' : 'bad' }}">
                            {{ $item['eligible'] ? 'Eligible' : 'Blocked' }}
                        </span>
                    </td>
                    <td>{{ $item['reason'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </section>

    <section class="card no-print">
        <div class="actions">
            <a class="btn secondary" href="{{ route('tenant.admin.academics.lifecycle') }}">Back to lifecycle</a>
            <button class="btn secondary" onclick="window.print()">Print preview</button>
            @if($eligibleCount > 0)
                <form method="POST" action="{{ route('tenant.admin.academics.lifecycle.promote') }}">
                    @csrf
                    <input type="hidden" name="target_term_id" value="{{ $target->id }}">
                    @if($targetCohortId)
                        <input type="hidden" name="target_cohort_id" value="{{ $targetCohortId }}">
                    @endif
                    <input type="hidden" name="effective_on" value="{{ date('Y-m-d') }}">
                    <input type="hidden" name="reason" value="Approved through promotion eligibility preview">
                    @foreach($report as $item)
                        @if($item['eligible'])
                            <input type="hidden" name="student_ids[]" value="{{ $item['student_id'] }}">
                        @endif
                    @endforeach
                    <button class="btn" type="submit" onclick="return confirm('Promote all eligible students? Ineligible students will be excluded.')">
                        Promote {{ $eligibleCount }} eligible student(s)
                    </button>
                </form>
            @endif
        </div>
        <p class="muted" style="margin-top:14px">Only eligible students are included in the promotion confirmation. This preview itself does not change student records.</p>
    </section>
</main>
</body>
</html>
