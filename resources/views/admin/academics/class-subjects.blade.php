@extends('layouts.tenant')

@section('title', 'Class Subjects, Teachers & Syllabus | NEXUS')
@section('crumb', 'Academics / Class Subjects & Syllabus')

@push('styles')
<style>
    .top { display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap; margin-bottom: 20px; }
    h1 { font-size: 23px; margin: 0 0 5px; }
    h2 { font-size: 16px; margin: 0 0 14px; }
    .muted { color: var(--muted); font-size: 13px; }
    .row { display: grid; grid-template-columns: 2fr 1fr auto; gap: 12px; align-items: end; }
    label { display: block; font-size: 12px; font-weight: 650; margin-bottom: 6px; color: #58677d; }
    input, select, textarea { width: 100%; border: 1px solid #dce3ed; border-radius: 7px; padding: 10px 11px; font: inherit; font-size: 13px; background: #fff; box-sizing: border-box; }
    .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .subject-card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px 18px; margin-bottom: 16px; background: #fff; }
    .subject-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 12px; flex-wrap: wrap; }
    .teacher-badge { display: inline-flex; align-items: center; gap: 6px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; margin-right: 6px; margin-bottom: 4px; }
    .syllabus-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-top: 10px; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    @media(max-width: 800px) { .row, .grid-2 { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>{{ $class->name }} — Subjects & Teachers</h1>
            <div class="muted">
                {{ $class->class_code }} · Section {{ $class->section }} · {{ $class->program_name }} · {{ $class->term_name }}
                @if($class->class_teacher_name)
                    · <span style="color:#1e40af;font-weight:600">Class In-charge: {{ $class->class_teacher_name }}</span>
                @endif
            </div>
        </div>
        <div class="actions">
            <a href="{{ route('tenant.admin.academics.classes.attendance.index', $class->id) }}" class="btn">📋 Class Attendance</a>
            <a href="{{ route('tenant.admin.academics.classes', ['class_id' => $class->id]) }}" class="btn gray">← Back to Class</a>
        </div>
    </div>

    @if(session('success'))
        <div class="notice">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="notice err">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Add Subject Offering with Assigned Teacher -->
    <section class="card" style="margin-bottom: 20px;">
        <h2>Add Subject & Assign Teacher to Class</h2>
        <form method="POST" action="{{ route('tenant.admin.academics.classes.subjects.store', $class->id) }}" class="row">
            @csrf
            <div>
                <label>Select Subject Offering *</label>
                <select name="course_offering_id" required>
                    <option value="">-- Choose Subject --</option>
                    @foreach($availableOfferings as $offering)
                        <option value="{{ $offering->id }}">
                            {{ $offering->subject_name }}
                            @if(!empty($offering->subject_code)) ({{ $offering->subject_code }}) @endif
                        </option>
                    @endforeach
                </select>
                @if($availableOfferings->isEmpty())
                    <p class="muted" style="margin:6px 0 0">All subjects for this semester are already assigned to this class.</p>
                @endif
            </div>
            <div>
                <label>Assign Lead Teacher (Editable)</label>
                <select name="teacher_user_id">
                    <option value="">-- Assign Teacher Later --</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->name }} (@ {{ $teacher->username }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button class="btn" type="submit" {{ $availableOfferings->isEmpty() ? 'disabled' : '' }}>+ Add Subject to Class</button>
            </div>
        </form>
    </section>

    <!-- Subjects Assigned to This Class -->
    <section class="card">
        <h2>Subjects Assigned to this Class ({{ $assigned->count() }})</h2>
        @forelse($assigned as $subject)
            <div class="subject-card">
                <div class="subject-header">
                    <div>
                        <strong style="font-size: 16px;">{{ $subject->subject_name }}</strong>
                        @if(!empty($subject->subject_code))
                            <span class="pill" style="margin-left: 6px;">{{ $subject->subject_code }}</span>
                        @endif
                        <div class="muted" style="margin-top: 4px;">Offering Code: <code>{{ $subject->offering_code ?? '#'.$subject->offering_id }}</code></div>
                    </div>
                    <form method="POST"
                          action="{{ route('tenant.admin.academics.classes.subjects.destroy', [$class->id, $subject->link_id]) }}"
                          onsubmit="return confirm('Remove {{ $subject->subject_name }} from this class?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn red sm" type="submit">Remove Subject</button>
                    </form>
                </div>

                <div class="grid-2">
                    <!-- Teacher Assignment Section -->
                    <div style="border-right: 1px solid #f1f5f9; padding-right: 14px;">
                        <h3 style="font-size: 13px; margin: 0 0 8px; color: #475569;">👨‍🏫 Assigned Teachers:</h3>
                        <div style="margin-bottom: 10px;">
                            @forelse($subject->teachers as $t)
                                <div class="teacher-badge">
                                    <span>{{ $t->name }} ({{ ucfirst(str_replace('_', ' ', $t->assignment_role)) }})</span>
                                    <form method="POST" action="{{ route('tenant.admin.academics.classes.subjects.remove-teacher', [$class->id, $subject->offering_id, $t->id]) }}" style="display:inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" style="background:none;border:none;color:#dc2626;cursor:pointer;font-weight:bold;padding:0 2px" title="Remove teacher">×</button>
                                    </form>
                                </div>
                            @empty
                                <span class="muted" style="color: #ea580c; font-size: 12px;">⚠️ No teacher currently assigned to this class subject.</span>
                            @endforelse
                        </div>

                        <!-- Add/Change Teacher form -->
                        <form method="POST" action="{{ route('tenant.admin.academics.classes.subjects.assign-teacher', [$class->id, $subject->offering_id]) }}" style="display:flex; gap:8px; align-items:center;">
                            @csrf
                            <select name="teacher_user_id" required style="font-size:12px; padding:6px 8px;">
                                <option value="">+ Assign Teacher</option>
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                            <select name="assignment_role" style="font-size:12px; padding:6px 8px; width:130px;">
                                <option value="lead">Lead Teacher</option>
                                <option value="co_teacher">Co-Teacher</option>
                                <option value="practical_instructor">Practical / Lab</option>
                            </select>
                            <button class="btn sm green" type="submit">Save</button>
                        </form>
                    </div>

                    <!-- Syllabus & Study Material Section -->
                    <div>
                        <h3 style="font-size: 13px; margin: 0 0 8px; color: #475569;">📄 Syllabus & Study Material:</h3>
                        @if($subject->syllabus_summary)
                            <p style="font-size: 12px; margin: 0 0 8px; color: #334155; line-height: 1.4;">{{ $subject->syllabus_summary }}</p>
                        @endif

                        @if($subject->syllabus_file_path)
                            <div style="margin-bottom: 10px;">
                                <a class="btn sm" href="{{ route('tenant.admin.academics.classes.subjects.syllabus.download', [$class->id, $subject->offering_id]) }}">
                                    📥 Download Syllabus ({{ $subject->syllabus_file_name ?? 'PDF' }})
                                </a>
                            </div>
                        @else
                            <div class="muted" style="font-size: 12px; margin-bottom: 8px;">No syllabus PDF uploaded yet.</div>
                        @endif

                        <!-- Upload/Edit Syllabus form -->
                        <form method="POST" action="{{ route('tenant.admin.academics.classes.subjects.syllabus.update', [$class->id, $subject->offering_id]) }}" enctype="multipart/form-data">
                            @csrf
                            <input name="syllabus_summary" placeholder="Course outline / topics summary..." value="{{ $subject->syllabus_summary }}" style="font-size:12px; padding:6px 8px; margin-bottom: 6px;">
                            <div style="display:flex; gap:8px; align-items:center;">
                                <input type="file" name="syllabus_pdf" accept="application/pdf" style="font-size:11px; padding:4px;">
                                <button class="btn sm" type="submit">Upload PDF</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <p class="muted">No subjects have been assigned to this class yet. Add your first subject above.</p>
        @endforelse
    </section>
@endsection
