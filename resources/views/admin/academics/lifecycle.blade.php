@extends('layouts.tenant')

@section('title', 'Change Semester | ' . ($college->name ?? 'NEXUS'))

@section('crumb')
    <a href="{{ route('tenant.admin.academics.index') }}">Academics</a>
    <span>›</span>
    <strong>🔄 Change Semester (Move Whole Semester)</strong>
@endsection

@section('content')
<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
        <h1 style="font-size:22px;font-weight:800;color:var(--ink);margin:0 0 4px 0;">🔄 Change Semester (Simple 1-Step Rollover)</h1>
        <p class="muted" style="margin:0;">
            Select a whole semester (for example <strong>Semester 3</strong>) and move it to the next semester (<strong>Semester 4</strong>). All old attendance, exam results, clinical logs, and fee records remain safe and untouched.
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('tenant.admin.academics.classes') }}" class="btn gray sm">🏫 Classes &amp; Sections</a>
        <a href="{{ route('tenant.admin.users.index', ['role' => 'student']) }}" class="btn gray sm">👥 Students Directory</a>
        <a href="{{ route('tenant.admin.academics.index') }}" class="btn sm">📚 Academic Setup</a>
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

@if(session('failures'))
    <div class="notice err">
        <strong>Some operations could not be completed:</strong>
        <ul style="margin:6px 0 0 18px;">
            @foreach(session('failures') as $failure)
                <li>{{ $failure }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Primary Simple 1-Step Semester Switch Card -->
<section class="card" style="border-top:4px solid #16a34a;background:linear-gradient(180deg,#f0fdf4 0%,#ffffff 110px);margin-bottom:20px;">
    <h2 style="font-size:17px;font-weight:800;color:#14532d;margin:0 0 6px 0;">⚡ Change Current Semester to Next Semester</h2>
    <p class="muted" style="margin:0 0 16px 0;">
        No need to select students one by one or manually recreate sections. Choose the current semester below and click <strong>Change Whole Semester Now</strong>.
    </p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;align-items:start;">
        <form method="POST" action="{{ route('tenant.admin.academics.lifecycle.shift-semester') }}"
              onsubmit="return confirm('Move all active students and class sections from the selected semester into the new semester? All old records remain safely preserved.')">
            @csrf
            <div style="margin-bottom:12px;">
                <label style="display:block;font-size:12px;font-weight:700;margin-bottom:5px;color:#334155;">1. Select Current Semester to Move <span style="color:#dc2626;">*</span></label>
                <select name="source_term_id" id="sourceTermSelect" required onchange="syncSuggestedNextSemester()">
                    <option value="">-- Choose current semester (e.g. Semester 3) --</option>
                    @foreach($terms as $term)
                        @php $stat = $termStats[$term->id] ?? ['classes' => 0, 'active_students' => 0, 'completed_students' => 0]; @endphp
                        <option value="{{ $term->id }}"
                                data-sem="{{ $term->semester_number }}"
                                @selected(old('source_term_id') == $term->id)>
                            {{ $term->program?->code ?? $term->program?->name ?? 'Program' }} · Semester {{ $term->semester_number }}
                            {{ $term->session ? '('.$term->session->name.')' : '' }}
                            — {{ $stat['active_students'] }} active student(s), {{ $stat['classes'] }} class(es)
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:700;margin-bottom:5px;color:#334155;">2. New Semester Number <span style="color:#dc2626;">*</span></label>
                    <input type="number" name="next_semester_number" id="nextSemesterInput" min="1" max="20"
                           value="{{ old('next_semester_number', 2) }}" required
                           placeholder="e.g. 4">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:700;margin-bottom:5px;color:#334155;">Or Pick Existing Term (Optional)</label>
                    <select name="target_term_id" id="targetTermSelect">
                        <option value="">Auto-create / match next semester</option>
                        @foreach($terms as $term)
                            <option value="{{ $term->id }}" @selected(old('target_term_id') == $term->id)>
                                {{ $term->program?->code ?? $term->program?->name ?? 'Program' }} · Semester {{ $term->semester_number }}
                                {{ $term->session ? '('.$term->session->name.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1.5fr;gap:12px;margin-bottom:14px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:700;margin-bottom:5px;color:#334155;">Effective Date</label>
                    <input type="date" name="effective_on" value="{{ old('effective_on', now()->toDateString()) }}" required>
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:700;margin-bottom:5px;color:#334155;">Note / Reason (Optional)</label>
                    <input name="reason" value="{{ old('reason') }}" placeholder="e.g. Moving Semester 3 batch into Semester 4">
                </div>
            </div>

            <button type="submit" class="btn green">🔄 Change Whole Semester Now</button>
        </form>

        <div style="background:#ffffff;border:1px solid #bbf7d0;border-radius:10px;padding:16px;">
            <div style="font-size:13px;font-weight:800;color:#14532d;margin-bottom:10px;">How This Protects Old Records &amp; Starts the New Semester:</div>
            <ul style="margin:0;padding-left:18px;font-size:12.5px;color:#334155;line-height:1.65;">
                <li><strong>Old data remains identical:</strong> All past attendance, exam results, clinical logs, and fee invoices stay safely inside the old semester folder (e.g. Semester 3).</li>
                <li><strong>New semester starts ready:</strong> Automatically creates the new semester &amp; matching Section A / Section B classes if needed and moves every active student cleanly.</li>
                <li><strong>Cumulative totals keep adding:</strong> Unpaid fees from earlier semesters carry forward automatically, and published grades continue adding into cumulative CGPA.</li>
            </ul>
        </div>
    </div>
</section>

<!-- Live Semester Overview Folders -->
<section class="card" style="margin-bottom:20px;">
    <h2 style="font-size:16px;font-weight:800;margin:0 0 10px 0;">📁 Current &amp; Past Semesters Overview</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Program &amp; Semester</th>
                    <th>Academic Session</th>
                    <th>Classes / Sections</th>
                    <th>Active Students</th>
                    <th>Preserved Old Students</th>
                    <th>Status</th>
                    <th>Inspect</th>
                </tr>
            </thead>
            <tbody>
            @forelse($terms as $term)
                @php $stat = $termStats[$term->id] ?? ['classes' => 0, 'active_students' => 0, 'completed_students' => 0]; @endphp
                <tr>
                    <td><strong>{{ $term->program?->name ?? 'Program' }} · Semester {{ $term->semester_number }}</strong></td>
                    <td>{{ $term->session?->name ?? '—' }}</td>
                    <td>{{ $stat['classes'] }} class(es)</td>
                    <td><strong style="color:#15803d;">{{ $stat['active_students'] }}</strong></td>
                    <td style="color:#475569;">{{ $stat['completed_students'] }} archived/completed</td>
                    <td>
                        <span style="padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;background:{{ $term->status === 'completed' ? '#e2e8f0' : '#dcfce7' }};color:{{ $term->status === 'completed' ? '#334155' : '#15803d' }};">
                            {{ ucfirst($term->status ?? 'active') }}
                        </span>
                    </td>
                    <td style="white-space:nowrap;">
                        <a href="{{ route('tenant.admin.users.index', ['role' => 'student', 'academic_term_id' => $term->id]) }}" class="btn sm">View Students →</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No semesters created yet. Create your first semester in Academic Setup.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<!-- Student Directory Lookup & Recent Semester Changes -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:18px;">
    <section class="card">
        <h2 style="font-size:16px;font-weight:800;margin:0 0 10px 0;">👥 Quick Student Search</h2>
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
            <input name="search" value="{{ request('search') }}" placeholder="Search student name, email, admission no" style="flex:1;min-width:180px;">
            <select name="cohort_id" style="max-width:190px;">
                <option value="">All batches</option>
                @foreach($cohorts as $cohort)
                    <option value="{{ $cohort->id }}" @selected((string)request('cohort_id') === (string)$cohort->id)>{{ $cohort->name }}</option>
                @endforeach
            </select>
            <button class="btn sm" type="submit">Search</button>
            <a href="{{ route('tenant.admin.academics.lifecycle') }}" class="btn gray sm">Reset</a>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Student</th><th>Program &amp; Batch</th><th>Status</th><th>Profile</th></tr></thead>
                <tbody>
                @forelse($students as $student)
                    <tr>
                        <td>
                            <strong>{{ $student->user?->name ?? 'Student #'.$student->id }}</strong>
                            <div class="muted" style="font-size:11px;">{{ $student->user?->username }} &bull; {{ $student->user?->email }}</div>
                        </td>
                        <td>{{ $student->program?->name ?? '—' }}<div class="muted" style="font-size:11px;">{{ $student->cohort?->name ?? '—' }}</div></td>
                        <td>{{ ucfirst($student->academic_status ?? 'active') }}</td>
                        <td><a href="{{ route('tenant.admin.students.show', $student->id) }}" class="btn sm gray">Open →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No students found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:12px;">{{ $students->links() }}</div>
    </section>

    <section class="card">
        <h2 style="font-size:16px;font-weight:800;margin:0 0 10px 0;">📜 Recent Semester Changes Log</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Student</th><th>From</th><th>To</th><th>Note</th></tr></thead>
                <tbody>
                @forelse($transitions as $transition)
                    <tr>
                        <td style="white-space:nowrap;">{{ $transition->effective_on?->format('d M Y') }}</td>
                        <td><strong>{{ $transition->student?->user?->name ?? 'Student #'.$transition->student_id }}</strong></td>
                        <td>{{ $transition->fromTerm ? 'Semester '.$transition->fromTerm->semester_number : ($transition->fromCohort?->name ?? '—') }}</td>
                        <td><strong>{{ $transition->toTerm ? 'Semester '.$transition->toTerm->semester_number : ($transition->toCohort?->name ?? '—') }}</strong></td>
                        <td class="muted" style="font-size:12px;">{{ $transition->reason ?: 'Moved' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No semester changes recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:12px;">{{ $transitions->links() }}</div>
    </section>
</div>

@push('scripts')
<script>
    function syncSuggestedNextSemester() {
        const select = document.getElementById('sourceTermSelect');
        const nextInput = document.getElementById('nextSemesterInput');
        if (!select || !nextInput) return;
        const opt = select.options[select.selectedIndex];
        const curSem = parseInt(opt?.dataset?.sem || '0', 10);
        if (curSem > 0) {
            nextInput.value = curSem + 1;
        }
    }
    document.addEventListener('DOMContentLoaded', syncSuggestedNextSemester);
</script>
@endpush
@endsection
