@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Class Subjects</h2>
            <div class="text-muted">
                {{ $class->name }} · {{ $class->section }} |
                {{ $class->program_name }} · {{ $class->term_name }}
            </div>
        </div>
        <a href="{{ route('tenant.admin.academics.classes.attendance', $class->id) }}"
           class="btn btn-outline-primary me-2">Class Attendance</a>
        <a href="{{ route('tenant.admin.academics.classes') }}"
           class="btn btn-outline-secondary">Back to Classes</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-semibold mb-3">Add Semester Subject</h5>
            <form method="POST"
                  action="{{ route('tenant.admin.academics.classes.subjects.store', $class->id) }}"
                  class="row g-3 align-items-end">
                @csrf
                <div class="col-md-9">
                    <label class="form-label">Available subject offerings</label>
                    <select name="course_offering_id" class="form-select" required>
                        <option value="">Select a subject</option>
                        @foreach($availableOfferings as $offering)
                            <option value="{{ $offering->id }}">
                                {{ $offering->subject_name }}
                                @if(!empty($offering->subject_code))
                                    ({{ $offering->subject_code }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @if($availableOfferings->isEmpty())
                        <small class="text-muted">
                            No unassigned offerings are available for this program and semester.
                            Create the subject offering in Academic Management first.
                        </small>
                    @endif
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary w-100"
                            {{ $availableOfferings->isEmpty() ? 'disabled' : '' }}>
                        Add Subject
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="fw-semibold mb-3">Subjects Assigned to This Class</h5>

            @forelse($assigned as $subject)
                <div class="d-flex justify-content-between align-items-center border rounded p-3 mb-2">
                    <div>
                        <div class="fw-semibold">{{ $subject->subject_name }}</div>
                        <small class="text-muted">Course offering #{{ $subject->offering_id }}</small>
                    </div>
                    <form method="POST"
                          action="{{ route('tenant.admin.academics.classes.subjects.destroy', [$class->id, $subject->link_id]) }}"
                          onsubmit="return confirm('Remove this subject from the class? Existing results and attendance will remain unchanged.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                </div>
            @empty
                <div class="text-center text-muted py-4">
                    No subjects have been assigned to this class yet.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
