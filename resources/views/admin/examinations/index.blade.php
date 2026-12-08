@extends('layouts.tenant')

@section('title', 'Examinations & Results | ' . ($college->name ?? 'NEXUS'))
@section('crumb', 'Examinations & results')

@push('styles')
<style>
    .card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:20px;margin-bottom:20px;box-shadow:0 1px 3px rgba(0,0,0,.02)}
    .card h2{font-size:16px;font-weight:750;margin:0 0 8px;color:#172a46}
    .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px;margin-bottom:12px}
    .card label{display:block;font-size:11.5px;font-weight:700;color:#475569;margin-bottom:5px;text-transform:uppercase}
    .card input,.card select{width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:7px;font-size:13px;background:#fff}
    .muted{color:var(--muted);font-size:12.5px;line-height:1.5;margin:0 0 12px}
    .tag{background:#eef4ff;color:#1d4ed8;border-radius:15px;padding:3px 9px;display:inline-block;margin:2px;font-size:11px;font-weight:700}
    .scroll{overflow-x:auto}
    .workflow-strip{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
    .wf-step{background:#fff;border:1px solid var(--line);border-radius:8px;padding:8px 12px;font-size:11.5px;font-weight:700;color:#334155}
    form.inline{display:inline-block;margin:2px}
    @media(max-width:750px){.grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
        <div>
            <h1 style="font-size:22px;font-weight:800;color:#172a46;margin:0 0 4px;">Examination and Results Management</h1>
            <p class="muted" style="margin:0;">Configure grading rules, create assessment components, enter marks, and publish official student results.</p>
        </div>
        @if($canViewAnalytics ?? $canManageExams)
            <a href="{{ route('tenant.exams.analytics') }}" class="btn sm">📊 Full Examination Analytics</a>
        @endif
    </div>

    <div class="workflow-strip">
        <div class="wf-step">1️⃣ Create Component</div>
        <div class="wf-step">2️⃣ Enter Student Marks</div>
        <div class="wf-step">3️⃣ Submit Results</div>
        <div class="wf-step">4️⃣ Approve (Controller)</div>
        <div class="wf-step">5️⃣ Publish to Student & Parent Portals</div>
    </div>

    @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="notice err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    @if($canManageExams)
        <details class="card" style="background:#f8fafc;">
            <summary style="font-size:15px;font-weight:750;cursor:pointer;color:#172a46;">
                1. College-wide grading scale ({{ $grades->count() }} rule(s) active — click to edit/add)
            </summary>
            <div style="margin-top:14px;">
                <p class="muted">These grading boundaries apply across the college. Ranges cannot overlap.</p>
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
                    <p><button type="submit" class="btn sm">Add grading rule</button></p>
                </form>

                <div class="scroll"><table>
                    <thead><tr><th>Grade</th><th>Percentage range</th><th>Points</th><th>Outcome</th></tr></thead>
                    <tbody>
                    @forelse($grades as $grade)
                        <tr><td><strong>{{ $grade->grade }}</strong></td><td>{{ $grade->min_percentage }}% – {{ $grade->max_percentage }}%</td><td>{{ $grade->grade_points ?? '—' }}</td><td>{{ $grade->is_pass ? 'Pass' : 'Fail' }}</td></tr>
                    @empty
                        <tr><td colspan="4">No grading rules configured yet.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </details>
    @endif

    @if($canCreateAssessments ?? $canManageExams)
        <section class="card" style="border-left:4px solid #2563eb;">
            <h2>{{ $canManageExams ? '2. Create an Assessment Component (Quiz, Assignment, Midterm, Final)' : 'Create Quiz, Assignment or Assessment' }}</h2>
            <form method="POST" action="{{ route('tenant.exams.components.store') }}">
                @csrf
                <div class="grid">
                    <div>
                        <label>Subject / Course *</label>
                        <select name="course_offering_id" required>
                            <option value="">-- Select Subject --</option>
                            @foreach($offerings as $offering)
                                <option value="{{ $offering->id }}">{{ $offering->subject->name }} ({{ $offering->term->program->code ?? $offering->term->program->name }} · Sem {{ $offering->term->semester_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label>Type *</label>
                        <select name="component_type" required>
                            <option value="quiz">Quiz</option>
                            <option value="assignment">Assignment</option>
                            <option value="viva">Presentation / Viva</option>
                            <option value="practical">Practical / Lab</option>
                            <option value="clinical">Clinical Evaluation</option>
                            <option value="midterm">Midterm</option>
                            <option value="final">Final Examination</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label>Title *</label>
                        <input name="name" placeholder="e.g. Quiz 1 or Assignment 1" required>
                    </div>
                    <div>
                        <label>Total Marks *</label>
                        <input type="number" name="max_marks" min="0.01" step="0.01" value="10" required>
                    </div>
                    <div>
                        <label>Date (Optional)</label>
                        <input type="date" name="assessment_date">
                    </div>
                    @if($canManageExams)
                        <div>
                            <label>Calculation Mode</label>
                            <select name="assessment_mode" id="assessmentModeSelect" onchange="toggleWeightBox()">
                                <option value="raw">Simple Marks (Raw total)</option>
                                <option value="weighted">Weighted percentage (%)</option>
                            </select>
                        </div>
                        <div id="weightPercentageBox" style="display:none;">
                            <label>Weight Percentage (%)</label>
                            <input type="number" name="weight_percentage" id="weightPercentageInput" min="0.01" max="100" step="0.01" placeholder="e.g. 20">
                        </div>
                    @else
                        <input type="hidden" name="assessment_mode" value="raw">
                    @endif
                </div>
                <button type="submit" class="btn sm">+ Create &amp; Ready for Marks</button>
            </form>
        </section>
    @endif

    <section class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <div>
                <h2 style="margin:0;">{{ $canManageExams ? '3. ' : '' }}Subjects, Quizzes, Assignments &amp; Marks (Semester Folders)</h2>
                <p class="muted" style="margin:4px 0 0 0;">Open any semester folder to manage assessments, enter marks, submit, approve, and publish results.</p>
            </div>
            <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search subject or code..." style="min-width:190px;padding:8px 10px;">
                <select name="academic_term_id" onchange="this.form.submit()" style="padding:8px 10px;">
                    <option value="">All Semesters</option>
                    @foreach($academicTerms ?? [] as $term)
                        <option value="{{ $term->id }}" @selected((int) ($filters['academic_term_id'] ?? 0) === (int) $term->id)>
                            {{ $term->program?->code ?? $term->program?->name ?? 'Program' }} · Semester {{ $term->semester_number }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn sm">Filter</button>
                @if(!empty($filters['academic_term_id']) || !empty($filters['search']))
                    <a class="btn gray sm" href="{{ route('tenant.exams.index') }}">Reset</a>
                @endif
            </form>
        </div>

        @forelse($offeringsBySemester as $semesterGroup)
            <details open style="margin-bottom:16px;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#fff;">
                <summary style="cursor:pointer;padding:12px 16px;background:#f8fafc;font-weight:700;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <span>📁 {{ $semesterGroup['label'] }}</span>
                    <span class="pill" style="background:#e0f2fe;color:#0369a1;">
                        {{ $semesterGroup['offerings']->count() }} subject(s)
                    </span>
                </summary>
                <div class="scroll" style="padding:10px 14px;"><table>
                    <thead><tr><th>Subject</th><th>Mode</th><th>Quizzes / Assignments / Exams</th><th>Submitted</th><th>Approved</th><th>Published</th><th>Actions</th></tr></thead>
                    <tbody>
                    @foreach($semesterGroup['offerings'] as $offering)
                        @php
                            $isLocked = $offering->results->whereIn('status', ['approved', 'published'])->isNotEmpty();
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $offering->subject->name }}</strong><br>
                                <span class="muted">{{ $offering->term->program->name }} — Semester {{ $offering->term->semester_number }}</span>
                            </td>
                            <td>{{ $offering->assessment_mode === 'weighted' ? 'Weighted' : 'Raw marks' }}</td>
                            <td>
                                @forelse($offering->assessmentComponents as $component)
                                    <div class="tag">
                                        {{ ucfirst($component->component_type) }}: {{ $component->name }} ({{ $component->max_marks }})
                                        @if(! $isLocked && ($canCreateAssessments ?? $canManageExams))
                                            <form method="POST" action="{{ route('tenant.exams.components.destroy', $component) }}" style="display:inline;margin:0;" onsubmit="return confirm('Delete {{ $component->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete" style="background:none;border:none;color:#b91c1c;font-weight:800;cursor:pointer;padding:0 2px;line-height:1;">×</button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <span class="muted">No quiz or assignment yet</span>
                                @endforelse
                            </td>
                            <td><strong>{{ $offering->results->where('status','submitted')->count() }}</strong></td>
                            <td><strong>{{ $offering->results->where('status','approved')->count() }}</strong></td>
                            <td><strong style="color:var(--green)">{{ $offering->results->where('status','published')->count() }}</strong></td>
                            <td>
                                @foreach($offering->assessmentComponents as $component)
                                    <div style="margin-bottom:4px;">
                                        <a class="btn sm" href="{{ route('tenant.exams.marks', $component) }}">✏️ Enter {{ $component->name }} Marks</a>
                                    </div>
                                @endforeach

                                @if((auth('tenant')->user()->hasRole('college_admin') || auth('tenant')->user()->hasRole('teacher') || auth('tenant')->user()->hasRole('clinical_instructor')) && $offering->assessmentComponents->isNotEmpty())
                                    <form class="inline" method="POST" action="{{ route('tenant.exams.results.submit', $offering) }}">
                                        @csrf
                                        <button type="submit" class="btn gray sm">Calculate & submit</button>
                                    </form>
                                @endif

                                @if(auth('tenant')->user()->hasRole('examination_controller'))
                                    @if($offering->results->where('status','submitted')->count())
                                        <form class="inline" method="POST" action="{{ route('tenant.exams.approve', $offering) }}">
                                            @csrf<button type="submit" class="btn sm" style="background:#0284c7;">✓ Approve results</button>
                                        </form>
                                    @endif
                                    @if($offering->results->where('status','approved')->count())
                                        <form class="inline" method="POST" action="{{ route('tenant.exams.publish', $offering) }}">
                                            @csrf<button type="submit" class="btn green sm">🚀 Publish results</button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            </details>
        @empty
            <div class="notice">{{ $canManageExams ? 'No course offerings exist yet. Create subjects in Academics first.' : 'No assigned subjects found yet.' }}</div>
        @endforelse
    </section>

    <script>
        function toggleWeightBox() {
            const mode = document.getElementById('assessmentModeSelect');
            const box = document.getElementById('weightPercentageBox');
            const input = document.getElementById('weightPercentageInput');
            if (!mode || !box || !input) return;
            const isWeighted = mode.value === 'weighted';
            box.style.display = isWeighted ? 'block' : 'none';
            input.required = isWeighted;
        }
        document.addEventListener('DOMContentLoaded', toggleWeightBox);
    </script>

    @if($canViewAnalytics ?? $canManageExams)
        @include('admin.examinations._analytics')
    @endif
@endsection
