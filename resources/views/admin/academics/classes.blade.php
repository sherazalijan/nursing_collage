@extends('layouts.tenant')

@section('title', 'Classes & Sections | NEXUS')
@section('crumb', 'Academics / Classes & sections')

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px}
    .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-bottom:20px}
    .card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.02)}
    .card h2{font-size:16px;font-weight:750;margin:0 0 14px}
    .field{margin-bottom:12px}.field label{display:block;font-size:11.5px;font-weight:700;margin-bottom:5px;color:#475569;text-transform:uppercase}
    .field input,.field select,.field textarea{width:100%;border:1px solid #cbd5e1;border-radius:7px;padding:9px 11px;font-size:13px;background:#fff}
    .muted{color:var(--muted);font-size:12.5px}
    .pill{display:inline-block;padding:3px 9px;border-radius:20px;background:#eef4ff;color:#1d4ed8;font-size:11px;font-weight:700}
    .toolbar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.toolbar input{max-width:280px;padding:9px 11px;border:1px solid #cbd5e1;border-radius:7px;font-size:13px}
    .actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
    @media(max-width:850px){.grid{grid-template-columns:1fr}}
    @media print{.no-print,.top,.grid{display:none!important}.print-title{display:block!important}.card{border:0;box-shadow:none;padding:0}}
</style>
@endpush

@section('content')
<div class="top no-print">
    <div>
        <h1 style="font-size:22px;font-weight:800;margin:0 0 4px;">Class &amp; Section Management</h1>
        <div class="muted">Create different classes and sections (e.g. Section A, Section B), assign teachers, and bulk-import students straight into them.</div>
    </div>
    <div class="actions">
        <a class="btn sm" href="{{ route('tenant.admin.users.import') }}">⚡ Bulk Import Students to Class</a>
        <a class="btn gray sm" href="{{ route('tenant.admin.academics.index') }}">Academic Setup</a>
        <a class="btn gray sm" href="{{ route('tenant.admin.academics.reports') }}">Reports</a>
    </div>
</div>

@if(session('success'))<div class="notice">{{ session('success') }}</div>@endif
@if($errors->any())
    <div class="notice err">
        <strong>Please correct the following:</strong>
        <ul style="margin:6px 0 0 18px;">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="grid no-print">
<section class="card">
    <h2>Create a New Class / Section</h2>
    <form method="POST" action="{{ route('tenant.admin.academics.classes.store') }}">
        @csrf
        <div class="field"><label>Class code (unique)</label><input name="class_code" required placeholder="BSN-S1-A-2026"></div>
        <div class="field"><label>Class name</label><input name="name" required placeholder="BS Nursing — Semester 1"></div>
        <div class="field"><label>Program</label><select name="program_id" required><option value="">Select program</option>@foreach($programs as $program)<option value="{{ $program->id }}">{{ $program->name }}</option>@endforeach</select></div>
        <div class="field"><label>Academic semester / term</label><select name="academic_term_id" required><option value="">Select term</option>@foreach($terms as $term)<option value="{{ $term->id }}">{{ $term->program_name }} — {{ $term->session_name }} — Semester {{ $term->semester_number }}</option>@endforeach</select></div>
        <div class="field"><label>Student cohort (optional)</label><select name="cohort_id"><option value="">No cohort linked</option>@foreach($cohorts as $cohort)<option value="{{ $cohort->id }}">{{ $cohort->name }}</option>@endforeach</select></div>
        <div class="grid" style="gap:10px;margin:0">
            <div class="field"><label>Section</label><input name="section" value="A" placeholder="A, B, C..." required></div>
            <div class="field"><label>Capacity</label><input name="capacity" type="number" min="1" placeholder="e.g. 50"></div>
        </div>
        <div class="field"><label>Room label (optional)</label><input name="room_label" placeholder="Classroom 01"></div>
        <div class="field"><label>Assigned Class Teacher / In-charge</label>
            <select name="class_teacher_user_id">
                <option value="">-- No Class Teacher Assigned --</option>
                @foreach($teachers as $teacher)
                    <option value="{{ $teacher->id }}">{{ $teacher->name }} (@ {{ $teacher->username }})</option>
                @endforeach
            </select>
        </div>
        <button class="btn sm" type="submit">Create Class &amp; Section</button>
    </form>
</section>

<section class="card">
    <h2>Class &amp; Section Operations</h2>
    <p class="muted">Create multiple sections (Section A, Section B, Morning, Evening) for each semester. Click <strong>All-in-One Roster</strong> on any class below to see Attendance, Fees, Parent Links, and Results together.</p>
    <form method="GET" class="toolbar">
        <input name="search" value="{{ request('search') }}" placeholder="Search class, code or program">
        <select name="academic_term_id" onchange="this.form.submit()">
            <option value="">All Semesters</option>
            @foreach($terms as $term)
                <option value="{{ $term->id }}" @selected((int) ($selectedTermId ?? 0) === (int) $term->id)>
                    {{ $term->program_name }} · Semester {{ $term->semester_number }}
                </option>
            @endforeach
        </select>
        <button class="btn sm" type="submit">Filter</button>
    </form>
    <div class="muted">Active Classes &amp; Sections: <strong>{{ $classes->total() }}</strong> across <strong>{{ $classesBySemester->count() }}</strong> semester folder(s)</div>
    <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn green sm" href="#class-list">Manage Rosters ↓</a>
        <a class="btn sm" style="background:#0f766e;" href="{{ route('tenant.admin.academics.lifecycle') }}">🔄 Change Semester (Move Whole Semester) →</a>
        <a class="btn sm" href="{{ route('tenant.admin.users.index', ['role' => 'student']) }}">👥 All-in-One Student Directory →</a>
    </div>
</section>
</div>

<section class="card" id="class-list" style="margin-bottom:20px">
    <h2>All Academic Classes &amp; Sections (Semester Folders)</h2>
    <p class="muted" style="margin-top:0;">Open any semester folder to inspect its classes &amp; sections, student enrollment counts, or jump straight into roster management.</p>

    @forelse($classesBySemester as $semesterGroup)
        <details open style="margin-bottom:16px; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; background:#fff;">
            <summary style="cursor:pointer; padding:12px 16px; background:#f8fafc; font-weight:700; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <span>📁 {{ $semesterGroup['label'] }}</span>
                <span class="pill" style="background:#e0f2fe; color:#0369a1;">
                    {{ $semesterGroup['classes']->count() }} class(es) &bull; {{ $semesterGroup['total_students'] }} student(s)
                </span>
            </summary>
            <div class="table-wrap" style="padding:10px 14px;"><table>
                <thead><tr><th>Class</th><th>Program</th><th>Semester</th><th>Section</th><th>Cohort</th><th>Students</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                @foreach($semesterGroup['classes'] as $class)
                    <tr>
                        <td><strong>{{ $class->name }}</strong><div class="muted"><code>{{ $class->class_code }}</code></div></td>
                        <td>{{ $class->program_name }}</td>
                        <td>Semester {{ $class->semester_number }}</td>
                        <td><span class="pill">Section {{ $class->section }}</span></td>
                        <td>{{ $class->cohort_name ?? '—' }}</td>
                        <td>
                            <strong>{{ $class->student_count }}</strong>{{ $class->capacity ? ' / '.$class->capacity : '' }}
                            @if(($class->completed_count ?? 0) > 0)
                                <div class="muted" style="font-size:11px;">{{ $class->completed_count }} old record(s)</div>
                            @endif
                        </td>
                        <td>{{ ucfirst($class->status) }}</td>
                        <td style="white-space:nowrap;">
                            <a class="btn sm" href="{{ route('tenant.admin.academics.classes', ['class_id'=>$class->id, 'academic_term_id' => $selectedTermId]) }}">Manage</a>
                            <a class="btn gray sm" href="{{ route('tenant.admin.users.index', ['role' => 'student', 'academic_class_id' => $class->id]) }}">All-in-One →</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </details>
    @empty
        <div class="notice">No classes created yet.</div>
    @endforelse
    <div style="margin-top:15px">{{ $classes->links() }}</div>
</section>

@if($selectedClass)
<section class="card" style="margin-bottom:20px">
    <div class="top">
        <div><h2>{{ $selectedClass->name }} (Section {{ $selectedClass->section }})</h2><div class="muted">{{ $selectedClass->class_code }} · Student roster</div></div>
        <button class="btn gray sm no-print" onclick="window.print()">🖨️ Print Class Register</button>
    </div>
    <div class="print-title" style="display:none;text-align:center;margin-bottom:20px">
        <h2>{{ config('app.name') }}</h2><h3>{{ $selectedClass->name }} (Section {{ $selectedClass->section }}) — Student Register</h3>
        <p>Class Code: {{ $selectedClass->class_code }} | Date: {{ now()->format('d M Y') }}</p>
    </div>
    <div class="grid no-print">
        <form method="POST" action="{{ route('tenant.admin.academics.classes.students.add', $selectedClass->id) }}">
            @csrf
            <h2>Add Student</h2>
            <div class="field"><label>Student</label><select name="student_id" required><option value="">Choose student</option>@foreach($availableStudents as $student)<option value="{{ $student->id }}">{{ $student->name ?? 'Student #'.$student->id }} — {{ $student->admission_number ?? 'No ID' }}</option>@endforeach</select></div>
            <div class="field"><label>Remarks (optional)</label><input name="remarks" placeholder="Enrollment note"></div>
            <button class="btn green sm">Add to Class</button>
        </form>
        <form method="POST" action="{{ route('tenant.admin.academics.classes.update', $selectedClass->id) }}">
            @csrf @method('PUT')
            <h2>Edit Class</h2>
            <div class="field"><label>Class name</label><input name="name" value="{{ $selectedClass->name }}" required></div>
            <div class="grid" style="gap:10px;margin:0">
                <div class="field"><label>Section</label><input name="section" value="{{ $selectedClass->section }}" required></div>
                <div class="field"><label>Capacity</label><input name="capacity" type="number" min="1" value="{{ $selectedClass->capacity }}"></div>
            </div>
            <div class="field"><label>Room label</label><input name="room_label" value="{{ $selectedClass->room_label }}"></div>
            <div class="field"><label>Assigned Class Teacher / In-charge</label>
                <select name="class_teacher_user_id">
                    <option value="">-- No Class Teacher Assigned --</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected(($selectedClass->class_teacher_user_id ?? null) == $teacher->id)>{{ $teacher->name }} (@ {{ $teacher->username }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label>Status</label><select name="status">@foreach(['active','inactive','completed'] as $status)<option value="{{ $status }}" @selected($selectedClass->status===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <button class="btn sm">Save Class Changes</button>
                <a class="btn green sm" href="{{ route('tenant.admin.academics.classes.subjects.index', $selectedClass->id) }}">📚 Manage Subjects &amp; Syllabus</a>
            </div>
        </form>
    </div>
    <div class="muted" style="margin:10px 0">Current students: {{ $roster->count() }}</div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Student</th><th>Student / Admission ID</th><th>Email</th><th>Phone</th><th class="no-print">Action</th></tr></thead>
        <tbody>
        @forelse($roster as $i=>$student)
            <tr>
                <td>{{ $i+1 }}</td><td>{{ $student->name ?? 'Student #'.$student->student_id }}</td>
                <td>{{ $student->admission_number ?? '—' }}</td>
                <td>{{ $student->email ?? '—' }}</td><td>{{ $student->phone ?? '—' }}</td>
                <td class="no-print"><form method="POST" action="{{ route('tenant.admin.academics.classes.students.remove', [$selectedClass->id,$student->student_id]) }}" onsubmit="return confirm('Remove this student from the active roster? History will be preserved.')">@csrf @method('DELETE')<button class="btn red sm">Remove</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6">No students assigned to this class.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
@endif
@endsection
