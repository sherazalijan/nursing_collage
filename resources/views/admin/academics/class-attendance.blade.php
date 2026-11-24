@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Class Attendance</h2>
            <div class="text-muted">{{ $class->name }} · Section {{ $class->section }} · {{ $class->program_name }} · {{ $class->term_name }}</div>
            <small class="text-muted">{{ $studentCount }} active students</small>
        </div>
        <a href="{{ route('tenant.admin.academics.classes') }}" class="btn btn-outline-secondary">Back to Classes</a>
    </div>

    @if(session('status')) <div class="alert alert-success">{{ session('status') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-semibold mb-3">Create Daily Attendance Session</h5>
            @if($offerings->isEmpty())
                <div class="alert alert-warning">Assign subjects to this class before creating attendance.</div>
            @elseif($studentCount === 0)
                <div class="alert alert-warning">Add students to this class before creating attendance.</div>
            @else
            <form method="POST" action="{{ route('tenant.admin.academics.classes.attendance.store', $class->id) }}" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label">Subject</label>
                    <select name="course_offering_id" class="form-select" required>
                        <option value="">Select subject</option>
                        @foreach($offerings as $offering)
                            <option value="{{ $offering->id }}">{{ $offering->subject_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Session title</label>
                    <input name="title" class="form-control" placeholder="e.g. Anatomy Lecture 01" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Type</label>
                    <select name="session_type" class="form-select">
                        <option value="lecture">Lecture</option>
                        <option value="practical">Practical</option>
                        <option value="clinical">Clinical</option>
                        <option value="lab">Lab</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Date</label>
                    <input type="date" name="attendance_date" class="form-control" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Start time</label>
                    <input type="time" name="starts_at" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">End time</label>
                    <input type="time" name="ends_at" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Late after (minutes)</label>
                    <input type="number" name="late_after_minutes" class="form-control" min="0" max="180" value="15" required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary w-100">Create Session</button>
                </div>
            </form>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="fw-semibold mb-3">Attendance History</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Date</th><th>Subject</th><th>Session</th><th>Time</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    @forelse($sessions as $session)
                        <tr>
                            <td>{{ $session->attendance_date->format('d M Y') }}</td>
                            <td>{{ $session->offering->subject->name ?? '—' }}</td>
                            <td>{{ $session->title }}</td>
                            <td>{{ substr($session->starts_at, 0, 5) }}–{{ substr($session->ends_at, 0, 5) }}</td>
                            <td>{{ ucfirst($session->status) }}</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('tenant.attendance.show', $session->id) }}">Take / View</a>
                                <a class="btn btn-sm btn-outline-secondary" target="_blank" href="{{ route('tenant.admin.academics.classes.attendance.print', [$class->id, $session->id]) }}">Print Register</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No attendance sessions yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $sessions->links() }}
        </div>
    </div>
</div>
@endsection
