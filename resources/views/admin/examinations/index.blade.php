<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Examinations | NEXUS</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif}
        header{background:#20242b;color:white;padding:20px 5%}
        main{max-width:1150px;margin:30px auto;padding:0 20px}
        .card{background:white;border:1px solid #e5e7eb;border-radius:12px;padding:23px;margin-bottom:22px}
        .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
        label{display:block;font-size:13px;font-weight:600;margin-bottom:6px}
        input,select{width:100%;padding:11px;border:1px solid #d1d5db;border-radius:7px}
        button,a.btn{background:#20242b;color:white;padding:10px 15px;border:0;border-radius:7px;cursor:pointer;text-decoration:none;display:inline-block}
        a.btn.gray{background:#64748b}
        .pill{display:inline-block;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;background:#eef4ff;color:#2456a6}
        .pill.warn{background:#fff8eb;color:#8a5200}
        .pill.bad{background:#fff0ed;color:#a83225}
        table{width:100%;border-collapse:collapse;font-size:13px}
        th,td{text-align:left;padding:11px;border-bottom:1px solid #eee;vertical-align:top}
        .muted{color:#697386;font-size:13px;line-height:1.5}
        .notice{padding:13px;border-radius:8px;background:#eef8f0;margin-bottom:18px}
        .error{color:#b42318}
        .tag{background:#eef0f3;border-radius:15px;padding:4px 8px;display:inline-block;margin:2px}
        .scroll{overflow-x:auto}
        form.inline{display:inline}
        @media(max-width:700px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header>
    <strong>NEXUS — Examination Management</strong> &nbsp;
    <a href="{{ route('tenant.dashboard') }}" style="color:white">Dashboard</a>
    @if($canViewAnalytics ?? $canManageExams)
        &nbsp; | &nbsp; <a href="{{ route('tenant.exams.analytics') }}" style="color:white">Examination Analytics</a>
    @endif
</header>
<main>
    <h1>Examination and Results Management</h1>
    <p class="muted">Configure college grading rules, set course assessment modes, manage components and review result approvals.</p>

    @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="notice error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif

    @if($canManageExams)
    <section class="card">
        <h2>1. College-wide grading scale</h2>
        <p class="muted">These grading boundaries apply across the college. Configure the ranges according to the college's approved academic policy. Ranges cannot overlap.</p>
        <form method="POST" action="{{ route('tenant.exams.grades.store') }}">
            @csrf
            <div class="grid">
                <div><label>Grade</label><input name="grade" placeholder="A+" required></div>
                <div><label>Minimum percentage</label><input type="number" name="min_percentage" min="0" max="100" step="0.01" required></div>
                <div><label>Maximum percentage</label><input type="number" name="max_percentage" min="0" max="100" step="0.01" required></div>
                <div><label>Grade points (optional)</label><input type="number" name="grade_points" min="0" max="10" step="0.01"></div>
                <div><label>Sort order</label><input type="number" name="sort_order" min="0" value="0"></div>
                <div><label>Passing grade?</label><select name="is_pass"><option value="1">Pass</option><option value="0">Fail</option></select></div>
            </div>
            <p><button type="submit">Add grading rule</button></p>
        </form>

        <div class="scroll"><table>
            <tr><th>Grade</th><th>Percentage range</th><th>Points</th><th>Outcome</th></tr>
            @forelse($grades as $grade)
                <tr><td>{{ $grade->grade }}</td><td>{{ $grade->min_percentage }}% – {{ $grade->max_percentage }}%</td><td>{{ $grade->grade_points ?? '—' }}</td><td>{{ $grade->is_pass ? 'Pass' : 'Fail' }}</td></tr>
            @empty
                <tr><td colspan="4">No grading rules configured yet.</td></tr>
            @endforelse
        </table></div>
    </section>

    <section class="card">
        <h2>2. Create an assessment component</h2>
        <form method="POST" action="{{ route('tenant.exams.components.store') }}">
            @csrf
            <div class="grid">
                <div><label>Course offering</label><select name="course_offering_id" required>
                    <option value="">Select course</option>
                    @foreach($offerings as $offering)
                        <option value="{{ $offering->id }}">{{ $offering->offering_code }} — {{ $offering->subject->name }} — {{ $offering->term->program->name }}</option>
                    @endforeach
                </select></div>
                <div><label>Calculation mode</label><select name="assessment_mode" required><option value="weighted">Weighted percentage</option><option value="raw">Raw total marks</option></select></div>
                <div><label>Component name</label><input name="name" placeholder="Midterm examination" required></div>
                <div><label>Component type</label><select name="component_type">
                    <option value="quiz">Quiz</option><option value="assignment">Assignment</option>
                    <option value="midterm">Midterm</option><option value="final">Final examination</option>
                    <option value="practical">Practical</option><option value="clinical">Clinical</option>
                    <option value="viva">Viva</option><option value="other">Other</option>
                </select></div>
                <div><label>Maximum marks</label><input type="number" name="max_marks" min="0.01" step="0.01" required></div>
                <div><label>Weight percentage (weighted mode only)</label><input type="number" name="weight_percentage" min="0.01" max="100" step="0.01"></div>
                <div><label>Assessment date</label><input type="date" name="assessment_date"></div>
            </div>
            <p class="muted">For weighted mode, component weights must total exactly 100% before results can be submitted. Raw mode adds the marks earned across components and calculates the percentage against total possible marks.</p>
            <button type="submit">Create assessment component</button>
        </form>
    </section>
    @endif

    <section class="card">
        <h2>{{ $canManageExams ? '3. ' : '' }}Courses, marks and result workflow</h2>
        <div class="scroll"><table>
            <thead><tr><th>Course</th><th>Mode</th><th>Components</th><th>Submitted</th><th>Approved</th><th>Published</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($offerings as $offering)
                <tr>
                    <td>
                        <strong>{{ $offering->subject->name }}</strong><br>
                        {{ $offering->offering_code }}<br>
                        <span class="muted">{{ $offering->term->program->name }} — Semester {{ $offering->term->semester_number }}</span>
                    </td>
                    <td>{{ $offering->assessment_mode === 'weighted' ? 'Weighted' : 'Raw marks' }}</td>
                    <td>
                        @forelse($offering->assessmentComponents as $component)
                            <div class="tag">{{ $component->name }} ({{ $component->max_marks }} marks)</div>
                        @empty
                            —
                        @endforelse
                    </td>
                    <td>{{ $offering->results->where('status','submitted')->count() }}</td>
                    <td>{{ $offering->results->where('status','approved')->count() }}</td>
                    <td>{{ $offering->results->where('status','published')->count() }}</td>
                    <td>
                        @foreach($offering->assessmentComponents as $component)
                            <p><a class="btn" href="{{ route('tenant.exams.marks', $component) }}">Enter {{ $component->name }} marks</a></p>
                        @endforeach

                        @if((auth('tenant')->user()->hasRole('college_admin') || auth('tenant')->user()->hasRole('teacher') || auth('tenant')->user()->hasRole('clinical_instructor')) && $offering->assessmentComponents->isNotEmpty())
                            <form class="inline" method="POST" action="{{ route('tenant.exams.results.submit', $offering) }}">
                                @csrf
                                <button type="submit">Calculate and submit results</button>
                            </form>
                        @endif

                        @if(auth('tenant')->user()->hasRole('examination_controller'))
                            @if($offering->results->where('status','submitted')->count())
                                <form class="inline" method="POST" action="{{ route('tenant.exams.approve', $offering) }}">
                                    @csrf<button type="submit">Approve results</button>
                                </form>
                            @endif
                            @if($offering->results->where('status','approved')->count())
                                <form class="inline" method="POST" action="{{ route('tenant.exams.publish', $offering) }}">
                                    @csrf<button type="submit">Publish results</button>
                                </form>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">{{ $canManageExams ? 'No course offerings exist yet. Create courses in Academic Management first.' : 'No assigned course offerings found.' }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>

    @if($canViewAnalytics ?? $canManageExams)
        @include('admin.examinations._analytics')
    @endif
</main>
</body>
</html>
