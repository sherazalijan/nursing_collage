@extends('layouts.tenant')

@section('title', 'Academic Setup & Management | ' . ($college->name ?? 'NEXUS'))
@section('crumb', 'Academic setup wizard')

@push('styles')
<style>
    .head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:18px}
    .head h1{margin:0 0 4px;font-size:22px;font-weight:800;color:var(--ink)}
    .head p{margin:0;color:var(--muted);font-size:13px}
    .checklist{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin-bottom:18px}
    .step-pill{background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px;text-decoration:none;color:inherit;transition:.15s;display:block}
    .step-pill:hover{border-color:#93c5fd;transform:translateY(-1px)}
    .step-pill.done{border-left:4px solid #16a34a}
    .step-pill.todo{border-left:4px solid #2563eb}
    .step-num{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:var(--muted)}
    .step-name{font-size:13.5px;font-weight:800;color:var(--ink);margin:3px 0}
    .step-stat{font-size:11.5px;font-weight:700}
    .step-stat.ok{color:#15803d}.step-stat.pending{color:#1d4ed8}

    .tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;border-bottom:1px solid var(--line);padding-bottom:12px}
    .tab-btn{background:#fff;border:1px solid var(--line);color:#475569;padding:9px 15px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer}
    .tab-btn.active{background:var(--blue);border-color:var(--blue);color:#fff}
    .tab-pane{display:none}
    .tab-pane.active{display:block}

    .wizard-hero{background:linear-gradient(135deg,#eff6ff 0%,#f0fdf4 100%);border:1.5px solid #93c5fd;border-radius:12px;padding:22px;margin-bottom:18px}
    .grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px}
    .grid3{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px}
    .fg label{display:block;font-size:11.5px;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:5px}
    .fg input,.fg select,.fg textarea{width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:7px;font-size:13px;background:#fff;box-sizing:border-box}
    .tag{display:inline-flex;align-items:center;gap:5px;background:#eff6ff;color:#1d4ed8;padding:4px 9px;border-radius:999px;font-size:11.5px;font-weight:700;margin:2px}
    .tag.green{background:#dcfce7;color:#166534}
    .sem-checks{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
    .sem-check{display:inline-flex;align-items:center;gap:6px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:7px 11px;font-size:12.5px;font-weight:600;cursor:pointer;user-select:none}
    .sem-check input{width:auto;margin:0}
    .sem-check:has(input:checked){background:#eff6ff;border-color:#2563eb;color:#1e40af}
    .inline-assign{display:flex;gap:6px;align-items:center;flex-wrap:nowrap}
    .inline-assign select{padding:6px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:12px;min-width:150px;background:#fff}
    .next-strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-top:16px}
    .next-card{background:#fff;border:1px solid var(--line);border-radius:10px;padding:14px;display:flex;justify-content:space-between;align-items:center;gap:10px}
</style>
@endpush

@section('content')
    <div class="head">
        <div>
            <h1>Academic Setup &amp; Structure Wizard</h1>
            <p>{{ $college->name }} — Fast, simple setup: create semesters, add subjects to one or multiple semesters, and assign teachers in one click.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="{{ route('tenant.admin.academics.classes') }}" class="btn gray sm">🏫 Classes &amp; Sections</a>
            <a href="{{ route('tenant.admin.users.import') }}" class="btn sm">⚡ Bulk Import Students</a>
            <a href="{{ route('tenant.guide') }}" class="btn green sm">📖 Step-by-Step Guide</a>
        </div>
    </div>

    @if(session('status'))
        <div class="notice">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="notice err">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <!-- Live Progress Strip -->
    <div class="checklist">
        <a href="javascript:void(0)" onclick="openTab('tab-quick')" class="step-pill {{ $classes->count() > 0 && $terms->count() > 0 ? 'done' : 'todo' }}">
            <div class="step-num">Step 1</div>
            <div class="step-name">Classes &amp; Semesters</div>
            <div class="step-stat {{ $classes->count() > 0 ? 'ok' : 'pending' }}">{{ $classes->count() }} Class(es) · {{ $terms->count() }} Sem(s)</div>
        </a>
        <a href="javascript:void(0)" onclick="openTab('tab-subjects')" class="step-pill {{ $offerings->count() > 0 ? 'done' : 'todo' }}">
            <div class="step-num">Step 2</div>
            <div class="step-name">Subjects &amp; Teachers</div>
            <div class="step-stat {{ $offerings->count() > 0 ? 'ok' : 'pending' }}">{{ $subjects->count() }} Subject(s) · {{ $offerings->count() }} Sem Link(s)</div>
        </a>
        <a href="javascript:void(0)" onclick="openTab('tab-students')" class="step-pill {{ $students->count() > 0 ? 'done' : 'todo' }}">
            <div class="step-num">Step 3</div>
            <div class="step-name">Classes &amp; Students</div>
            <div class="step-stat {{ $students->count() > 0 ? 'ok' : 'pending' }}">{{ $students->count() }} Student(s)</div>
        </a>
    </div>

    <!-- Clean 3-Tab Navigation -->
    <div class="tabs">
        <button type="button" class="tab-btn active" data-target="tab-quick" onclick="openTab('tab-quick')">⚡ 1. Classes &amp; Semesters</button>
        <button type="button" class="tab-btn" data-target="tab-subjects" onclick="openTab('tab-subjects')">📚 2. Subjects &amp; Assign Teacher</button>
        <button type="button" class="tab-btn" data-target="tab-students" onclick="openTab('tab-students')">👥 3. Active Classes &amp; Students</button>
    </div>

    <!-- TAB 1: EXPRESS SETUP + QUICK ADD SEMESTER -->
    <div class="tab-pane active" id="tab-quick">
        <section class="wizard-hero">
            <h2 style="margin:0 0 6px;font-size:18px;color:#1e3a8a">⚡ Express 1-Click Academic Setup</h2>
            <p style="margin:0 0 16px;font-size:13px;color:#334155">
                Enter your Program, Batch Year, Semester, and Sections (<code>A, B</code>). NEXUS creates everything automatically in one step.
            </p>

            <form method="POST" action="{{ route('tenant.admin.academics.quick-setup') }}">
                @csrf
                <div class="grid3">
                    <div class="fg">
                        <label>Program Code *</label>
                        <input name="program_code" value="{{ old('program_code', 'BSN') }}" placeholder="e.g. BSN, LHV, POST-RN" required>
                    </div>
                    <div class="fg">
                        <label>Program Title *</label>
                        <input name="program_name" value="{{ old('program_name', 'Bachelor of Science in Nursing') }}" required>
                    </div>
                    <div class="fg">
                        <label>Total Semesters *</label>
                        <input type="number" name="duration_semesters" value="{{ old('duration_semesters', 8) }}" min="1" max="20" required>
                    </div>
                    <div class="fg">
                        <label>Academic Session *</label>
                        <input name="session_name" value="{{ old('session_name', date('Y') . '-' . (date('Y') + 1)) }}" placeholder="e.g. 2026-2027" required>
                    </div>
                    <div class="fg">
                        <label>Batch Starting Year *</label>
                        <input type="number" name="starting_year" value="{{ old('starting_year', date('Y')) }}" min="2000" max="2100" required>
                    </div>
                    <div class="fg">
                        <label>Semester # *</label>
                        <input type="number" name="semester_number" value="{{ old('semester_number', 1) }}" min="1" max="20" required>
                    </div>
                    <div class="fg">
                        <label>Sections (Comma-separated) *</label>
                        <input name="sections" value="{{ old('sections', 'A, B') }}" placeholder="e.g. A, B" required>
                    </div>
                    <div class="fg">
                        <label>Capacity per Section</label>
                        <input type="number" name="class_capacity" value="{{ old('class_capacity', 60) }}" min="1" max="500">
                    </div>
                </div>
                <div style="margin-top:16px">
                    <button type="submit" class="btn green" style="font-size:14px;padding:11px 22px">🚀 Create Program, Batch, Semester &amp; Sections</button>
                </div>
            </form>

            <div class="next-strip">
                <div class="next-card">
                    <div>
                        <div style="font-size:11px;font-weight:800;color:var(--muted)">NEXT STEP A</div>
                        <strong style="font-size:13px">Add Subjects &amp; Teachers</strong>
                        <div style="font-size:11.5px;color:var(--muted)">Pick 1 or multiple semesters + assign teacher</div>
                    </div>
                    <button type="button" class="btn sm" onclick="openTab('tab-subjects')">Subjects →</button>
                </div>
                <div class="next-card">
                    <div>
                        <div style="font-size:11px;font-weight:800;color:var(--muted)">NEXT STEP B</div>
                        <strong style="font-size:13px">Bulk Import Students</strong>
                        <div style="font-size:11.5px;color:var(--muted)">Copy-paste from Excel or upload CSV</div>
                    </div>
                    <a href="{{ route('tenant.admin.users.import') }}" class="btn sm">Import →</a>
                </div>
            </div>
        </section>

        @if($programs->isNotEmpty() && $sessions->isNotEmpty())
        <section class="card" style="margin-bottom:18px;">
            <h2 style="margin:0 0 8px;">Add Another Semester (Sem 2, Sem 3, etc.)</h2>
            <form method="POST" action="{{ route('tenant.admin.academics.terms.store') }}">
                @csrf
                <div class="grid3" style="align-items:end;">
                    <div class="fg">
                        <label>Program *</label>
                        <select name="program_id" required>
                            @foreach($programs as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="fg">
                        <label>Session *</label>
                        <select name="academic_session_id" required>
                            @foreach($sessions as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="fg">
                        <label>Semester Number *</label>
                        <input type="number" name="semester_number" min="1" max="20" value="2" required>
                    </div>
                    <div>
                        <button type="submit" class="btn sm">+ Add Semester</button>
                    </div>
                </div>
            </form>
        </section>
        @endif

        <section class="card">
            <details>
                <summary style="cursor:pointer;font-weight:750;font-size:13.5px;color:#334155;">
                    Advanced / Manual Setup (Departments, Programs, Sessions &amp; Batches)
                </summary>
                <div style="margin-top:16px;display:grid;gap:18px;">
                    <div>
                        <h3 style="margin:0 0 8px;">Departments</h3>
                        <form method="POST" action="{{ route('tenant.admin.academics.departments.store') }}">
                            @csrf
                            <div class="grid3" style="align-items:end;">
                                <div class="fg"><label>Code *</label><input name="code" placeholder="NURSING" required></div>
                                <div class="fg"><label>Name *</label><input name="name" placeholder="Department of Nursing" required></div>
                                <div><button type="submit" class="btn gray sm">Add Department</button></div>
                            </div>
                        </form>
                    </div>
                    <div>
                        <h3 style="margin:0 0 8px;">Programs</h3>
                        <form method="POST" action="{{ route('tenant.admin.academics.programs.store') }}">
                            @csrf
                            <div class="grid3" style="align-items:end;">
                                <div class="fg"><label>Code *</label><input name="code" placeholder="LHV" required></div>
                                <div class="fg"><label>Name *</label><input name="name" placeholder="Lady Health Visitor" required></div>
                                <div class="fg"><label>Semesters *</label><input type="number" name="duration_semesters" value="4" min="1" max="20" required></div>
                                <div><button type="submit" class="btn gray sm">Add Program</button></div>
                            </div>
                        </form>
                    </div>
                    <div>
                        <h3 style="margin:0 0 8px;">Academic Sessions</h3>
                        <form method="POST" action="{{ route('tenant.admin.academics.sessions.store') }}">
                            @csrf
                            <div class="grid3" style="align-items:end;">
                                <div class="fg"><label>Session *</label><input name="name" placeholder="2027-2028" required></div>
                                <div class="fg"><label>Start *</label><input type="date" name="starts_on" required></div>
                                <div class="fg"><label>End *</label><input type="date" name="ends_on" required></div>
                                <div><button type="submit" class="btn gray sm">Add Session</button></div>
                            </div>
                        </form>
                    </div>
                    <div>
                        <h3 style="margin:0 0 8px;">Batches / Cohorts</h3>
                        <form method="POST" action="{{ route('tenant.admin.academics.cohorts.store') }}">
                            @csrf
                            <div class="grid3" style="align-items:end;">
                                <div class="fg">
                                    <label>Program *</label>
                                    <select name="program_id" required>@foreach($programs as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select>
                                </div>
                                <div class="fg"><label>Batch Code *</label><input name="code" placeholder="BSN-2026" required></div>
                                <div class="fg"><label>Batch Name *</label><input name="name" placeholder="BSN Batch 2026" required></div>
                                <div class="fg"><label>Year *</label><input name="starting_year" type="number" value="{{ date('Y') }}" required></div>
                                <div><button type="submit" class="btn gray sm">Add Batch</button></div>
                            </div>
                        </form>
                    </div>
                </div>
            </details>
        </section>
    </div>

    <!-- TAB 2: SIMPLE & FAST SUBJECTS, MULTI-SEMESTERS & INLINE TEACHER ASSIGNMENT -->
    <div class="tab-pane" id="tab-subjects">
        <section class="card" style="margin-bottom:18px;border-left:4px solid #16a34a;">
            <h2 style="margin:0 0 6px;">Create Subject &amp; Add to 1 or Multiple Semesters</h2>
            <p style="margin:0 0 14px;color:var(--muted);font-size:12.5px;">
                Type a subject name, check the semester(s) where it is taught, and optionally pick the teacher — done in one step!
            </p>

            @if($terms->isEmpty())
                <div class="notice err">
                    No semesters exist yet. First click <strong>⚡ 1. Classes &amp; Semesters</strong> and run Express Setup.
                </div>
            @else
                <form method="POST" action="{{ route('tenant.admin.academics.quick-subject') }}">
                    @csrf
                    <div class="grid3">
                        <div class="fg">
                            <label>Subject Name *</label>
                            <input name="name" placeholder="e.g. Anatomy &amp; Physiology" required>
                        </div>
                        <div class="fg">
                            <label>Subject Code (Optional — Auto if blank)</label>
                            <input name="code" placeholder="e.g. ANAT-101">
                        </div>
                        <div class="fg">
                            <label>Credit Hours</label>
                            <input type="number" step="0.5" name="credit_hours" value="3" min="0" max="30">
                        </div>
                        <div class="fg">
                            <label>Assign Teacher (Optional)</label>
                            <select name="teacher_user_id">
                                <option value="">-- Assign later --</option>
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="fg" style="margin-top:12px;">
                        <label>
                            Select Semester(s) for This Subject *
                            <a href="javascript:void(0)" onclick="toggleAllTerms(this)" style="margin-left:8px;font-weight:700;text-transform:none;">(Select all)</a>
                        </label>
                        <div class="sem-checks">
                            @foreach($terms as $term)
                                <label class="sem-check">
                                    <input type="checkbox" name="academic_term_ids[]" value="{{ $term->id }}" class="quick-term-cb" @checked($loop->first)>
                                    <span>{{ $term->program->code ?? $term->program->name }} · {{ $term->session->name ?? '' }} · <strong>Sem {{ $term->semester_number }}</strong></span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div style="margin-top:14px;">
                        <button type="submit" class="btn green" style="font-size:13.5px;padding:10px 18px;">+ Save Subject &amp; Add to Checked Semesters</button>
                    </div>
                </form>
            @endif
        </section>

        <!-- FAST ASSIGN TEACHER TABLE -->
        <section class="card" style="margin-bottom:18px;">
            <h2 style="margin:0 0 6px;">Subjects by Semester — Quick Assign Teacher</h2>
            <p style="margin:0 0 12px;color:var(--muted);font-size:12.5px;">Pick a teacher right on any row and click <strong>Assign</strong>.</p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Semester</th>
                            <th>Assigned Teacher</th>
                            <th>Quick Assign Teacher</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($offerings as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->subject->name }}</strong>
                                    <div style="font-size:11.5px;color:var(--muted);"><code>{{ $item->subject->code }}</code> · {{ $item->subject->credit_hours }} cr</div>
                                </td>
                                <td>
                                    <span class="tag">{{ $item->term->program->code ?? $item->term->program->name }} · Sem {{ $item->term->semester_number }}</span>
                                </td>
                                <td>
                                    @forelse($item->teachers as $teacher)
                                        <span class="tag green">
                                            {{ $teacher->name }}
                                            <form method="POST" action="{{ route('tenant.admin.academics.offerings.remove-teacher', [$item->id, $teacher->id]) }}" style="display:inline;margin:0;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Remove teacher" style="background:none;border:none;color:#b91c1c;font-weight:800;cursor:pointer;padding:0 2px;line-height:1;">×</button>
                                            </form>
                                        </span>
                                    @empty
                                        <span style="color:var(--muted);font-size:12px;">Not assigned yet</span>
                                    @endforelse
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('tenant.admin.academics.offerings.quick-teacher', $item->id) }}" class="inline-assign">
                                        @csrf
                                        <select name="teacher_user_id" required>
                                            <option value="">-- Select Teacher --</option>
                                            @foreach($teachers as $teacher)
                                                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn sm">Assign</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="color:var(--muted);">No subjects assigned to semesters yet. Create one using the form above!</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ADD EXISTING SUBJECT TO MORE SEMESTERS -->
        @if($subjects->isNotEmpty() && $terms->isNotEmpty())
        <section class="card">
            <h2 style="margin:0 0 6px;">Add Existing Subject to Additional Semesters</h2>
            <p style="margin:0 0 12px;color:var(--muted);font-size:12.5px;">Already created a subject? Check extra semesters below to teach the same subject in multiple semesters.</p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Already In</th>
                            <th>Add to Other Semester(s)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($subjects as $subj)
                            <tr>
                                <td>
                                    <strong>{{ $subj->name }}</strong>
                                    <div style="font-size:11.5px;color:var(--muted);"><code>{{ $subj->code }}</code></div>
                                </td>
                                <td>
                                    @forelse($subj->offerings as $off)
                                        <span class="tag">{{ $off->term?->program?->code ?? 'PRG' }} · Sem {{ $off->term?->semester_number }}</span>
                                    @empty
                                        <span style="color:var(--muted);font-size:12px;">None yet</span>
                                    @endforelse
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('tenant.admin.academics.subjects.add-semesters', $subj->id) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                        @csrf
                                        @foreach($terms as $term)
                                            <label class="sem-check" style="padding:4px 8px;font-size:11.5px;">
                                                <input type="checkbox" name="academic_term_ids[]" value="{{ $term->id }}">
                                                <span>{{ $term->program->code ?? '' }} S{{ $term->semester_number }}</span>
                                            </label>
                                        @endforeach
                                        <button type="submit" class="btn gray sm">+ Add</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        @endif
    </div>

    <!-- TAB 3: CLASSES & STUDENTS -->
    <div class="tab-pane" id="tab-students">
        <section class="card" style="margin-bottom:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
                <h2 style="margin:0">Active Classes &amp; Sections ({{ $classes->count() }})</h2>
                <a href="{{ route('tenant.admin.academics.classes') }}" class="btn sm">Manage All Classes →</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Class &amp; Section</th><th>Program / Batch</th><th>Students</th><th>Quick Actions</th></tr></thead>
                    <tbody>
                        @forelse($classes as $cls)
                            <tr>
                                <td>
                                    <strong>{{ $cls->name }}</strong> · Sec {{ $cls->section }}
                                    <div style="font-size:11.5px;color:var(--muted);"><code>{{ $cls->class_code }}</code></div>
                                </td>
                                <td>{{ $cls->program?->code }} · {{ $cls->cohort?->name ?? '—' }}</td>
                                <td><strong>{{ $cls->memberships_count }}</strong> / {{ $cls->capacity }}</td>
                                <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a href="{{ route('tenant.admin.academics.classes.subjects.index', $cls->id) }}" class="btn gray sm">Subjects</a>
                                    <a href="{{ route('tenant.admin.academics.classes.attendance.index', $cls->id) }}" class="btn gray sm">Attendance</a>
                                    <a href="{{ route('tenant.admin.users.index', ['role' => 'student', 'academic_class_id' => $cls->id]) }}" class="btn gray sm">Students</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="color:var(--muted)">No classes yet — use <strong>Express 1-Click Setup</strong> first.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
                <div>
                    <h2 style="margin:0">Enroll Individual Student in Semester</h2>
                    <p style="margin:4px 0 0;color:var(--muted);font-size:12.5px">Need to add many students at once? Use <a href="{{ route('tenant.admin.users.import') }}" style="color:var(--blue);font-weight:700">Easy Bulk Student Upload →</a></p>
                </div>
            </div>
            <form method="POST" action="{{ route('tenant.admin.academics.enrollments.store') }}">
                @csrf
                <div class="grid3">
                    <div class="fg"><label>Student *</label><select name="student_id" required>@foreach($students as $item)<option value="{{ $item->id }}">{{ $item->user->name }} — {{ $item->user->email ?: $item->user->username }}</option>@endforeach</select></div>
                    <div class="fg"><label>Academic Semester *</label><select name="academic_term_id" required>@foreach($terms as $item)<option value="{{ $item->id }}">{{ $item->program->name }} — {{ $item->session->name }} — Sem {{ $item->semester_number }}</option>@endforeach</select></div>
                    <div class="fg"><label>Student Batch *</label><select name="cohort_id" required>@foreach($cohorts as $item)<option value="{{ $item->id }}">{{ $item->name }} — {{ $item->program->name }}</option>@endforeach</select></div>
                </div>
                <div style="margin-top:12px"><button type="submit" class="btn sm">Enroll Student</button></div>
            </form>
        </section>
    </div>

    <script>
        function openTab(target) {
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.target === target);
            });
            document.querySelectorAll('.tab-pane').forEach(pane => {
                pane.classList.toggle('active', pane.id === target);
            });
            try { sessionStorage.setItem('nexus_academics_tab', target); } catch (e) {}
        }

        function toggleAllTerms(link) {
            const boxes = document.querySelectorAll('.quick-term-cb');
            const allChecked = Array.from(boxes).every(cb => cb.checked);
            boxes.forEach(cb => { cb.checked = !allChecked; });
            link.textContent = allChecked ? '(Select all)' : '(Clear all)';
        }

        document.addEventListener('DOMContentLoaded', function () {
            try {
                const saved = sessionStorage.getItem('nexus_academics_tab');
                if (saved && document.getElementById(saved)) {
                    openTab(saved);
                }
            } catch (e) {}
        });
    </script>
@endsection
