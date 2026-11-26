@extends('layouts.tenant')

@section('title', 'Class Attendance | NEXUS')
@section('crumb', 'Academics / Class attendance')

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px}
    h1{font-size:23px;margin:0 0 5px}h2{font-size:16px;margin:0 0 14px}.muted{color:var(--muted);font-size:13px}
    .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:14px}
    label{display:block;font-size:12px;font-weight:650;margin-bottom:6px;color:#58677d}
    input,select{width:100%;border:1px solid #dce3ed;border-radius:7px;padding:10px 11px;font:inherit;font-size:13px;background:#fff}
    .actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
    .pagination{margin-top:16px}
    @media(max-width:750px){.grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>Class Attendance</h1>
            <div class="muted">{{ $class->name }} · Section {{ $class->section }} · {{ $class->program_name }} · {{ $class->term_name }}</div>
            <div class="muted">{{ $studentCount }} active students</div>
        </div>
        <div class="actions">
            <a href="{{ route('tenant.admin.academics.classes.subjects.index', $class->id) }}" class="btn">Class Subjects</a>
            <a href="{{ route('tenant.admin.academics.classes') }}" class="btn gray">Back to Classes</a>
        </div>
    </div>

    @if(session('status')) <div class="notice">{{ session('status') }}</div> @endif
    @if($errors->any())
        <div class="notice err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <section class="card">
        <h2>Create Daily Attendance Session</h2>
        @if($offerings->isEmpty())
            <div class="notice warn">Assign subjects to this class before creating attendance.</div>
        @elseif($studentCount === 0)
            <div class="notice warn">Add students to this class before creating attendance.</div>
        @else
        <form method="POST" action="{{ route('tenant.admin.academics.classes.attendance.store', $class->id) }}">
            @csrf
            <div class="grid">
                <div>
                    <label>Subject</label>
                    <select name="course_offering_id" required>
                        <option value="">Select subject</option>
                        @foreach($offerings as $offering)
                            <option value="{{ $offering->id }}">{{ $offering->subject_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Session title</label>
                    <input name="title" placeholder="e.g. Anatomy Lecture 01" required>
                </div>
                <div>
                    <label>Type</label>
                    <select name="session_type">
                        <option value="lecture">Lecture</option>
                        <option value="practical">Practical</option>
                        <option value="clinical">Clinical</option>
                        <option value="lab">Lab</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label>Date</label>
                    <input type="date" name="attendance_date" value="{{ now()->toDateString() }}" required>
                </div>
                <div>
                    <label>Start time</label>
                    <input type="time" name="starts_at" required>
                </div>
                <div>
                    <label>End time</label>
                    <input type="time" name="ends_at" required>
                </div>
                <div>
                    <label>Late after (minutes)</label>
                    <input type="number" name="late_after_minutes" min="0" max="180" value="15" required>
                </div>
            </div>
            <button class="btn" type="submit">Create Session</button>
        </form>
        @endif
    </section>

    <section class="card">
        <h2>Attendance History</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Subject</th><th>Session</th><th>Time</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($sessions as $session)
                    <tr>
                        <td>{{ $session->attendance_date->format('d M Y') }}</td>
                        <td>{{ $session->offering->subject->name ?? '—' }}</td>
                        <td>{{ $session->title }}</td>
                        <td>{{ substr($session->starts_at, 0, 5) }}–{{ substr($session->ends_at, 0, 5) }}</td>
                        <td>{{ ucfirst($session->status) }}</td>
                        <td>
                            <div class="actions">
                                <a class="btn sm" href="{{ route('tenant.attendance.show', $session->id) }}">Take / View</a>
                                <a class="btn sm gray" target="_blank" href="{{ route('tenant.admin.academics.classes.attendance.print', [$class->id, $session->id]) }}">Print Register</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No attendance sessions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $sessions->links() }}</div>
    </section>
@endsection
