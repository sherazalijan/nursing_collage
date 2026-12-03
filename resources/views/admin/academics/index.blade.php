@extends('layouts.tenant')

@section('title', 'Academic Setup & Management | ' . ($college->name ?? 'NEXUS'))
@section('crumb', 'Academic setup wizard')

@push('styles')
<style>
    .head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:18px}
    .head h1{margin:0 0 4px;font-size:22px;font-weight:800;color:var(--ink)}
    .head p{margin:0;color:var(--muted);font-size:13px}
    .checklist{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:18px}
    .step-pill{background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px;text-decoration:none;color:inherit;transition:.15s;display:block}
    .step-pill:hover{border-color:#93c5fd;transform:translateY(-1px)}
    .step-pill.done{border-left:4px solid #16a34a}
    .step-pill.todo{border-left:4px solid #2563eb}
    .step-num{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:var(--muted)}
    .step-name{font-size:13px;font-weight:800;color:var(--ink);margin:3px 0}
    .step-stat{font-size:11.5px;font-weight:700}
    .step-stat.ok{color:#15803d}.step-stat.pending{color:#1d4ed8}

    .tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;border-bottom:1px solid var(--line);padding-bottom:12px}
    .tab-btn{background:#fff;border:1px solid var(--line);color:#475569;padding:8px 14px;border-radius:8px;font-size:12.5px;font-weight:700;cursor:pointer}
    .tab-btn.active{background:var(--blue);border-color:var(--blue);color:#fff}
    .tab-pane{display:none}
    .tab-pane.active{display:block}

    .wizard-hero{background:linear-gradient(135deg,#eff6ff 0%,#f0fdf4 100%);border:1.5px solid #93c5fd;border-radius:12px;padding:22px;margin-bottom:18px}
    .grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px}
    .grid3{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px}
    .fg label{display:block;font-size:11.5px;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:5px}
    .fg input,.fg select,.fg textarea{width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:7px;font-size:13px;background:#fff}
    .tag{display:inline-block;background:#eff6ff;color:#1d4ed8;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:700;margin:2px}
    .next-strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-top:16px}
    .next-card{background:#fff;border:1px solid var(--line);border-radius:10px;padding:14px;display:flex;justify-content:space-between;align-items:center;gap:10px}
</style>
@endpush

@section('content')
    <div class="head">
        <div>
            <h1>Academic Setup &amp; Structure Wizard</h1>
            <p>{{ $college->name }} — Follow the simple steps below to configure programs, classes/sections, subjects, faculty assignments, and enrollments.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="{{ route('tenant.admin.academics.classes') }}" class="btn gray sm">🏫 Classes &amp; Sections</a>
            <a href="{{ route('tenant.admin.users.import') }}" class="btn sm">⚡ Bulk Import Students</a>
            <a href="{{ route('tenant.guide') }}" class="btn green sm">📖 Open Step-by-Step Guide</a>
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

    <!-- Live Progress Checklist -->
    <div class="checklist">
        <a href="javascript:void(0)" onclick="openTab('tab-quick')" class="step-pill {{ $programs->count() > 0 && $cohorts->count() > 0 && $classes->count() > 0 ? 'done' : 'todo' }}">
            <div class="step-num">⚡ Express Start</div>
            <div class="step-name">1-Click Batch &amp; Classes</div>
            <div class="step-stat {{ $classes->count() > 0 ? 'ok' : 'pending' }}">{{ $classes->count() }} Classes Ready</div>
        </a>
        <a href="javascript:void(0)" onclick="openTab('tab-programs')" class="step-pill {{ $programs->count() > 0 ? 'done' : 'todo' }}">
            <div class="step-num">Step 1</div>
            <div class="step-name">Depts &amp; Programs</div>
            <div class="step-stat {{ $programs->count() > 0 ? 'ok' : 'pending' }}">{{ $programs->count() }} Program(s)</div>
        </a>
        <a href="javascript:void(0)" onclick="openTab('tab-batches')" class="step-pill {{ $sessions->count() > 0 && $cohorts->count() > 0 ? 'done' : 'todo' }}">
            <div class="step-num">Step 2</div>
            <div class="step-name">Sessions &amp; Batches</div>
            <div class="step-stat {{ $cohorts->count() > 0 ? 'ok' : 'pending' }}">{{ $cohorts->count() }} Batch(es)</div>
        </a>
        <a href="javascript:void(0)" onclick="openTab('tab-subjects')" class="step-pill {{ $subjects->count() > 0 && $terms->count() > 0 ? 'done' : 'todo' }}">
            <div class="step-num">Step 3</div>
            <div class="step-name">Subjects &amp; Semesters</div>
            <div class="step-stat {{ $subjects->count() > 0 ? 'ok' : 'pending' }}">{{ $subjects->count() }} Subjects · {{ $terms->count() }} Sem(s)</div>
        </a>
        <a href="javascript:void(0)" onclick="openTab('tab-offerings')" class="step-pill {{ $offerings->count() > 0 ? 'done' : 'todo' }}">
            <div class="step-num">Step 4</div>
            <div class="step-name">Courses &amp; Faculty</div>
            <div class="step-stat {{ $offerings->count() > 0 ? 'ok' : 'pending' }}">{{ $offerings->count() }} Course Offering(s)</div>
        </a>
        <a href="javascript:void(0)" onclick="openTab('tab-enroll')" class="step-pill {{ $students->count() > 0 ? 'done' : 'todo' }}">
            <div class="step-num">Step 5</div>
            <div class="step-name">Student Enrollment</div>
            <div class="step-stat {{ $students->count() > 0 ? 'ok' : 'pending' }}">{{ $students->count() }} Student(s)</div>
        </a>
    </div>

    <!-- Step Tabs -->
    <div class="tabs">
        <button type="button" class="tab-btn active" data-target="tab-quick" onclick="openTab('tab-quick')">⚡ Quick 1-Click Setup</button>
        <button type="button" class="tab-btn" data-target="tab-programs" onclick="openTab('tab-programs')">1. Depts &amp; Programs</button>
        <button type="button" class="tab-btn" data-target="tab-batches" onclick="openTab('tab-batches')">2. Sessions &amp; Batches</button>
        <button type="button" class="tab-btn" data-target="tab-subjects" onclick="openTab('tab-subjects')">3. Subjects &amp; Semesters</button>
        <button type="button" class="tab-btn" data-target="tab-offerings" onclick="openTab('tab-offerings')">4. Classes, Courses &amp; Faculty</button>
        <button type="button" class="tab-btn" data-target="tab-enroll" onclick="openTab('tab-enroll')">5. Enroll Students</button>
        <button type="button" class="tab-btn" data-target="ALL" onclick="openTab('ALL')">📋 View All Steps Together</button>
    </div>

    <!-- TAB 0: EXPRESS 1-CLICK WIZARD -->
    <section class="wizard-hero tab-pane active" id="tab-quick">
        <h2 style="margin:0 0 6px;font-size:18px;color:#1e3a8a">⚡ Express 1-Click Academic Setup (Recommended for Fast Start)</h2>
        <p style="margin:0 0 16px;font-size:13px;color:#334155">
            Instead of filling 5 separate forms, enter your Nursing Program, Batch Year, Semester, and Sections (<code>A, B</code>). NEXUS will automatically create the Department, Program, Active Session, Batch, Semester, and all Class Sections at once.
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
                    <label>Active Semester # *</label>
                    <input type="number" name="semester_number" value="{{ old('semester_number', 1) }}" min="1" max="20" required>
                </div>
                <div class="fg">
                    <label>Class Sections (Comma-separated) *</label>
                    <input name="sections" value="{{ old('sections', 'A, B') }}" placeholder="e.g. A, B, C" required>
                </div>
                <div class="fg">
                    <label>Capacity per Section</label>
                    <input type="number" name="class_capacity" value="{{ old('class_capacity', 60) }}" min="1" max="500">
                </div>
            </div>
            <div style="margin-top:16px">
                <button type="submit" class="btn green" style="font-size:14px;padding:11px 22px">🚀 Create Program, Batch, Semester &amp; Sections Now</button>
            </div>
        </form>

        <div class="next-strip">
            <div class="next-card">
                <div>
                    <div style="font-size:11px;font-weight:800;color:var(--muted)">NEXT STEP A</div>
                    <strong style="font-size:13px">Add Teachers, HR &amp; Staff</strong>
                    <div style="font-size:11.5px;color:var(--muted)">Use email as username + starter password <code>12345678</code></div>
                </div>
                <a href="{{ route('tenant.admin.users.index', ['role' => 'teacher']) }}" class="btn sm">Open →</a>
            </div>
            <div class="next-card">
                <div>
                    <div style="font-size:11px;font-weight:800;color:var(--muted)">NEXT STEP B</div>
                    <strong style="font-size:13px">Bulk Import Students</strong>
                    <div style="font-size:11.5px;color:var(--muted)">Upload CSV directly into Section A or Section B</div>
                </div>
                <a href="{{ route('tenant.admin.users.import') }}" class="btn sm">Import →</a>
            </div>
            <div class="next-card">
                <div>
                    <div style="font-size:11px;font-weight:800;color:var(--muted)">NEXT STEP C</div>
                    <strong style="font-size:13px">Manage Class Rosters</strong>
                    <div style="font-size:11.5px;color:var(--muted)">Assign class teachers &amp; print section lists</div>
                </div>
                <a href="{{ route('tenant.admin.academics.classes') }}" class="btn gray sm">Classes →</a>
            </div>
        </div>
    </section>

    <!-- STEP 1: DEPARTMENTS & PROGRAMS -->
    <div class="tab-pane" id="tab-programs">
        <section class="card">
            <h2 style="margin-top:0">1A. Departments</h2>
            <form method="POST" action="{{ route('tenant.admin.academics.departments.store') }}">
                @csrf
                <div class="grid2">
                    <div class="fg"><label>Department Code *</label><input name="code" placeholder="NURSING" required></div>
                    <div class="fg"><label>Department Name *</label><input name="name" placeholder="Department of Nursing" required></div>
                </div>
                <div class="fg" style="margin-top:10px"><label>Description</label><textarea name="description" rows="2"></textarea></div>
                <div style="margin-top:12px"><button type="submit" class="btn sm">Create Department</button></div>
            </form>
            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead><tr><th>Code</th><th>Department Name</th></tr></thead>
                    <tbody>
                        @forelse($departments as $item)
                            <tr><td><code>{{ $item->code }}</code></td><td>{{ $item->name }}</td></tr>
                        @empty
                            <tr><td colspan="2" style="color:var(--muted)">No departments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2 style="margin-top:0">1B. Nursing Degree / Diploma Programs</h2>
            <form method="POST" action="{{ route('tenant.admin.academics.programs.store') }}">
                @csrf
                <div class="grid3">
                    <div class="fg"><label>Program Code *</label><input name="code" placeholder="BSN" required></div>
                    <div class="fg"><label>Program Name *</label><input name="name" placeholder="BS Nursing" required></div>
                    <div class="fg"><label>Award / Degree Title</label><input name="award_title" placeholder="Bachelor of Science in Nursing"></div>
                    <div class="fg">
                        <label>Department</label>
                        <select name="department_id">
                            <option value="">No department</option>
                            @foreach($departments as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="fg"><label>Duration (Semesters) *</label><input type="number" name="duration_semesters" value="8" min="1" max="20" required></div>
                </div>
                <div style="margin-top:12px"><button type="submit" class="btn sm">Create Program</button></div>
            </form>
            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead><tr><th>Code</th><th>Program</th><th>Department</th><th>Duration</th></tr></thead>
                    <tbody>
                        @forelse($programs as $item)
                            <tr><td><code>{{ $item->code }}</code></td><td><strong>{{ $item->name }}</strong></td><td>{{ $item->department?->name ?? '—' }}</td><td>{{ $item->duration_semesters }} semesters</td></tr>
                        @empty
                            <tr><td colspan="4" style="color:var(--muted)">No programs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- STEP 2: SESSIONS & BATCHES -->
    <div class="tab-pane" id="tab-batches">
        <section class="card">
            <h2 style="margin-top:0">2A. Academic Sessions (Years)</h2>
            <form method="POST" action="{{ route('tenant.admin.academics.sessions.store') }}">
                @csrf
                <div class="grid3">
                    <div class="fg"><label>Session Name *</label><input name="name" placeholder="2026-2027" required></div>
                    <div class="fg"><label>Start Date *</label><input type="date" name="starts_on" required></div>
                    <div class="fg"><label>End Date *</label><input type="date" name="ends_on" required></div>
                </div>
                <p><label style="font-size:13px"><input type="checkbox" name="is_current" value="1" checked style="width:auto"> Set as current academic session</label></p>
                <button type="submit" class="btn sm">Create Session</button>
            </form>
            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead><tr><th>Session</th><th>Dates</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($sessions as $item)
                            <tr><td><strong>{{ $item->name }}</strong></td><td>{{ $item->starts_on->format('d M Y') }} – {{ $item->ends_on->format('d M Y') }}</td><td><span class="tag">{{ $item->is_current ? 'Current' : ucfirst($item->status) }}</span></td></tr>
                        @empty
                            <tr><td colspan="3" style="color:var(--muted)">No sessions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2 style="margin-top:0">2B. Student Batches / Cohorts</h2>
            <form method="POST" action="{{ route('tenant.admin.academics.cohorts.store') }}">
                @csrf
                <div class="grid3">
                    <div class="fg">
                        <label>Program *</label>
                        <select name="program_id" required>
                            <option value="">Select program</option>
                            @foreach($programs as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="fg"><label>Batch Code *</label><input name="code" placeholder="BSN-2026" required></div>
                    <div class="fg"><label>Batch Name *</label><input name="name" placeholder="BSN Batch 2026" required></div>
                    <div class="fg"><label>Starting Year *</label><input name="starting_year" type="number" value="{{ date('Y') }}" required></div>
                    <div class="fg"><label>Expected Graduation Year</label><input name="expected_graduation_year" type="number" placeholder="{{ date('Y') + 4 }}"></div>
                </div>
                <div style="margin-top:12px"><button type="submit" class="btn sm">Create Batch</button></div>
            </form>
            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead><tr><th>Code</th><th>Batch</th><th>Program</th><th>Years</th></tr></thead>
                    <tbody>
                        @forelse($cohorts as $item)
                            <tr><td><code>{{ $item->code }}</code></td><td><strong>{{ $item->name }}</strong></td><td>{{ $item->program->name }}</td><td>{{ $item->starting_year }} – {{ $item->expected_graduation_year ?? '—' }}</td></tr>
                        @empty
                            <tr><td colspan="4" style="color:var(--muted)">No batches yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- STEP 3: SUBJECTS & SEMESTERS -->
    <div class="tab-pane" id="tab-subjects">
        <section class="card">
            <h2 style="margin-top:0">3A. Subject Catalogue &amp; Curriculum Mapping</h2>
            <form method="POST" action="{{ route('tenant.admin.academics.subjects.store') }}">
                @csrf
                <div class="grid3">
                    <div class="fg"><label>Subject Code *</label><input name="code" placeholder="ANAT-101" required></div>
                    <div class="fg"><label>Subject Name *</label><input name="name" placeholder="Anatomy and Physiology" required></div>
                    <div class="fg"><label>Credit Hours *</label><input type="number" step="0.01" name="credit_hours" value="3" required></div>
                    <div class="fg"><label>Theory Hours</label><input type="number" step="0.5" name="theory_hours" value="3"></div>
                    <div class="fg"><label>Practical Hours</label><input type="number" step="0.5" name="practical_hours" value="0"></div>
                    <div class="fg"><label>Clinical Hours</label><input type="number" step="0.5" name="clinical_hours" value="0"></div>
                    <div class="fg">
                        <label>Delivery Type</label>
                        <select name="delivery_type">
                            <option value="theory">Theory</option><option value="practical">Practical</option><option value="clinical">Clinical</option><option value="mixed">Mixed</option>
                        </select>
                    </div>
                </div>
                <div class="fg" style="margin-top:10px"><label>Description</label><textarea name="description" rows="2"></textarea></div>
                <div style="margin-top:12px"><button type="submit" class="btn sm">Create Subject</button></div>
            </form>

            <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
            <h3 style="margin-top:0">Map Subject to Program Semester</h3>
            <form method="POST" action="{{ route('tenant.admin.academics.subjects.map') }}">
                @csrf
                <div class="grid3">
                    <div class="fg">
                        <label>Program *</label>
                        <select name="program_id" required>
                            @foreach($programs as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="fg">
                        <label>Subject *</label>
                        <select name="subject_id" required>
                            @foreach($subjects as $item)<option value="{{ $item->id }}">{{ $item->code }} — {{ $item->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="fg"><label>Semester Number *</label><input type="number" name="semester_number" min="1" value="1" required></div>
                </div>
                <p><label style="font-size:13px"><input type="checkbox" name="is_required" value="1" checked style="width:auto"> Required subject</label></p>
                <button type="submit" class="btn gray sm">Assign Subject to Program</button>
            </form>

            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead><tr><th>Code</th><th>Subject</th><th>Credit Hours</th><th>Delivery</th></tr></thead>
                    <tbody>
                        @forelse($subjects as $item)
                            <tr><td><code>{{ $item->code }}</code></td><td>{{ $item->name }}</td><td>{{ $item->credit_hours }}</td><td>{{ ucfirst($item->delivery_type) }}</td></tr>
                        @empty
                            <tr><td colspan="4" style="color:var(--muted)">No subjects created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2 style="margin-top:0">3B. Academic Semesters</h2>
            <form method="POST" action="{{ route('tenant.admin.academics.terms.store') }}">
                @csrf
                <div class="grid3">
                    <div class="fg"><label>Program *</label><select name="program_id" required>@foreach($programs as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
                    <div class="fg"><label>Session *</label><select name="academic_session_id" required>@foreach($sessions as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
                    <div class="fg"><label>Semester Number *</label><input type="number" name="semester_number" min="1" value="1" required></div>
                    <div class="fg"><label>Start Date</label><input type="date" name="starts_on"></div>
                    <div class="fg"><label>End Date</label><input type="date" name="ends_on"></div>
                </div>
                <div style="margin-top:12px"><button type="submit" class="btn sm">Create Semester</button></div>
            </form>
            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead><tr><th>Program</th><th>Session</th><th>Semester</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($terms as $item)
                            <tr><td>{{ $item->program->name }}</td><td>{{ $item->session->name }}</td><td>Semester {{ $item->semester_number }}</td><td><span class="tag">{{ ucfirst($item->status) }}</span></td></tr>
                        @empty
                            <tr><td colspan="4" style="color:var(--muted)">No semesters created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- STEP 4: CLASSES, COURSES & FACULTY -->
    <div class="tab-pane" id="tab-offerings">
        <section class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
                <h2 style="margin:0">4A. Active Classes &amp; Sections ({{ $classes->count() }})</h2>
                <a href="{{ route('tenant.admin.academics.classes') }}" class="btn sm">Manage All Classes &amp; Class Teachers →</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Code</th><th>Class &amp; Section</th><th>Program / Batch</th><th>Students</th><th>Quick Links</th></tr></thead>
                    <tbody>
                        @forelse($classes as $cls)
                            <tr>
                                <td><code>{{ $cls->class_code }}</code></td>
                                <td><strong>{{ $cls->name }}</strong> · Sec {{ $cls->section }}</td>
                                <td>{{ $cls->program?->code }} · {{ $cls->cohort?->name ?? '—' }}</td>
                                <td><strong>{{ $cls->memberships_count }}</strong> / {{ $cls->capacity }}</td>
                                <td>
                                    <a href="{{ route('tenant.admin.users.index', ['role' => 'student', 'academic_class_id' => $cls->id]) }}" class="btn gray sm">View Students</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="color:var(--muted)">No classes yet — use <strong>Express 1-Click Setup</strong> to create classes &amp; sections automatically.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2 style="margin-top:0">4B. Course Offerings &amp; Teacher Assignment</h2>
            <form method="POST" action="{{ route('tenant.admin.academics.offerings.store') }}">
                @csrf
                <div class="grid3">
                    <div class="fg"><label>Offering Code *</label><input name="offering_code" placeholder="BSN-2026-S1-ANAT" required></div>
                    <div class="fg"><label>Academic Semester *</label><select name="academic_term_id" required>@foreach($terms as $item)<option value="{{ $item->id }}">{{ $item->program->name }} — {{ $item->session->name }} — Sem {{ $item->semester_number }}</option>@endforeach</select></div>
                    <div class="fg"><label>Subject *</label><select name="subject_id" required>@foreach($subjects as $item)<option value="{{ $item->id }}">{{ $item->code }} — {{ $item->name }}</option>@endforeach</select></div>
                    <div class="fg"><label>Cohort / Batch</label><select name="cohort_id"><option value="">All eligible cohorts</option>@foreach($cohorts as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
                    <div class="fg"><label>Section *</label><input name="section" value="A" required></div>
                    <div class="fg"><label>Capacity</label><input type="number" name="capacity" min="1"></div>
                </div>
                <div style="margin-top:12px"><button type="submit" class="btn sm">Create Course Offering</button></div>
            </form>

            <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
            <h3 style="margin-top:0">Assign Teacher / Clinical Instructor to Course</h3>
            <form method="POST" action="{{ route('tenant.admin.academics.teachers.assign') }}">
                @csrf
                <div class="grid3">
                    <div class="fg"><label>Course Offering *</label><select name="course_offering_id" required>@foreach($offerings as $item)<option value="{{ $item->id }}">{{ $item->offering_code }} — {{ $item->subject->name }}</option>@endforeach</select></div>
                    <div class="fg"><label>Teacher *</label><select name="teacher_user_id" required>@foreach($teachers as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->email ?: $item->username }})</option>@endforeach</select></div>
                    <div class="fg"><label>Role</label><select name="assignment_role"><option value="lead">Lead Teacher</option><option value="assistant">Assistant</option><option value="clinical">Clinical Instructor</option></select></div>
                </div>
                <div style="margin-top:12px"><button type="submit" class="btn green sm">Assign Teacher</button></div>
            </form>

            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead><tr><th>Offering</th><th>Subject</th><th>Semester</th><th>Assigned Teachers</th></tr></thead>
                    <tbody>
                        @forelse($offerings as $item)
                            <tr>
                                <td><code>{{ $item->offering_code }}</code></td>
                                <td><strong>{{ $item->subject->name }}</strong></td>
                                <td>{{ $item->term->program->name }} — Sem {{ $item->term->semester_number }}</td>
                                <td>@forelse($item->teachers as $teacher)<span class="tag">{{ $teacher->name }} ({{ $teacher->pivot->assignment_role }})</span>@empty<span style="color:var(--muted)">Unassigned</span>@endforelse</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="color:var(--muted)">No course offerings yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- STEP 5: STUDENT ENROLLMENT -->
    <div class="tab-pane" id="tab-enroll">
        <section class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
                <div>
                    <h2 style="margin:0">5. Enroll Individual Student in Semester</h2>
                    <p style="margin:4px 0 0;color:var(--muted);font-size:12.5px">Need to enroll a whole class at once? Use <a href="{{ route('tenant.admin.users.import') }}" style="color:var(--blue);font-weight:700">Bulk CSV Import</a> or assign inside <a href="{{ route('tenant.admin.academics.classes') }}" style="color:var(--blue);font-weight:700">Classes &amp; Sections</a>.</p>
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
                pane.classList.toggle('active', target === 'ALL' || pane.id === target);
            });
        }
    </script>
@endsection
