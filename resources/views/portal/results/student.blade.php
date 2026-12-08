@extends('layouts.tenant')

@section('title', 'My Academic Results | NEXUS')

@section('crumb')
    <span>Student Portal</span>
    <span>›</span>
    <strong>My Academic Results (Semester-Wise)</strong>
@endsection

@section('content')
<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
        <h1 style="font-size:22px;font-weight:800;color:#0f172a;margin:0 0 4px 0;">Published Academic Results &amp; Transcript</h1>
        <p class="muted" style="margin:0;">
            {{ $student->user->name }} ({{ $student->user->username }})
            @if($student->program)
                &bull; {{ $student->program->name }}
            @endif
            @if($student->cohort)
                ({{ $student->cohort->name }})
            @endif
        </p>
    </div>
</div>

<!-- Cumulative Multi-Semester KPI Summary -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:20px;">
    <div class="card" style="margin:0;border-left:4px solid #2563eb;">
        <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:#64748b;">Cumulative Percentage</div>
        <div style="font-size:24px;font-weight:800;color:#0f172a;margin-top:4px;">{{ number_format($cumulative['percentage'], 2) }}%</div>
        <div style="font-size:11px;color:#64748b;margin-top:4px;">Across {{ $cumulative['semesters_count'] }} semester(s) combined</div>
    </div>
    <div class="card" style="margin:0;border-left:4px solid #7c3aed;">
        <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:#64748b;">Cumulative GPA</div>
        <div style="font-size:24px;font-weight:800;color:#5b21b6;margin-top:4px;">{{ number_format($cumulative['cgpa'], 2) }}</div>
        <div style="font-size:11px;color:#64748b;margin-top:4px;">All published subjects</div>
    </div>
    <div class="card" style="margin:0;border-left:4px solid #0284c7;">
        <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:#64748b;">Total Cumulative Marks</div>
        <div style="font-size:22px;font-weight:800;color:#0f172a;margin-top:4px;">{{ number_format($cumulative['total_marks'], 2) }} / {{ number_format($cumulative['total_possible'], 2) }}</div>
        <div style="font-size:11px;color:#64748b;margin-top:4px;">Sum of all semesters</div>
    </div>
    <div class="card" style="margin:0;border-left:4px solid #16a34a;">
        <div style="font-size:11px;text-transform:uppercase;font-weight:700;color:#64748b;">Subjects Passed</div>
        <div style="font-size:24px;font-weight:800;color:#15803d;margin-top:4px;">{{ $cumulative['passed_count'] }} / {{ $cumulative['subjects_count'] }}</div>
        <div style="font-size:11px;color:#64748b;margin-top:4px;">
            {{ $cumulative['failed_count'] > 0 ? $cumulative['failed_count'].' re-appear subject(s)' : 'All published cleared' }}
        </div>
    </div>
</div>

<!-- Semester-Wise Result Folders -->
<section class="card">
    <h2 style="margin-top:0;">Semester-Wise Result Folders</h2>
    <p class="muted" style="margin-top:0;">Click any semester folder below to inspect subject-wise marks, grades, and pass/fail status.</p>

    @forelse($resultsBySemester as $semesterGroup)
        <details open style="margin-bottom:16px;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#fff;">
            <summary style="cursor:pointer;padding:12px 16px;background:#f8fafc;font-weight:700;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <span>📁 {{ $semesterGroup['label'] }}</span>
                <span style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:12px;">
                    <span class="pill" style="background:#e0f2fe;color:#0369a1;">
                        {{ number_format($semesterGroup['total_marks'], 2) }} / {{ number_format($semesterGroup['total_possible'], 2) }} ({{ number_format($semesterGroup['percentage'], 2) }}%)
                    </span>
                    <span class="pill" style="background:#dcfce7;color:#15803d;">
                        GPA: {{ number_format($semesterGroup['gpa'], 2) }} &bull; {{ $semesterGroup['passed_count'] }}/{{ $semesterGroup['subject_count'] }} Passed
                    </span>
                </span>
            </summary>
            <div class="table-wrap" style="padding:10px 14px;">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Session</th>
                            <th>Marks</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                            <th>GPA</th>
                            <th>Outcome</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($semesterGroup['results'] as $result)
                        <tr>
                            <td>
                                <strong>{{ $result->offering->subject->name }}</strong>
                                <div class="muted"><code>{{ $result->offering->subject->code }}</code></div>
                            </td>
                            <td>{{ $result->offering->term->session?->name ?? '—' }}</td>
                            <td>{{ number_format((float)$result->total_marks, 2) }} / {{ number_format((float)$result->total_possible, 2) }}</td>
                            <td><strong>{{ number_format((float)$result->percentage, 2) }}%</strong></td>
                            <td><span class="pill">{{ $result->grade }}</span></td>
                            <td>{{ number_format((float)$result->grade_points, 2) }}</td>
                            <td>
                                @if($result->is_pass)
                                    <span class="pill" style="background:#dcfce7;color:#15803d;">Pass</span>
                                @else
                                    <span class="pill" style="background:#fee2e2;color:#b91c1c;">Fail</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @empty
        <div class="notice">No published results are available yet.</div>
    @endforelse
</section>
@endsection
