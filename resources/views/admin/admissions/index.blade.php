@extends('layouts.tenant')

@section('title', 'Admissions | NEXUS')
@section('crumb', 'Administration / Admissions')

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px}
    h1{font-size:23px;margin:0 0 5px}h2{font-size:16px;margin:0 0 14px}.muted{color:var(--muted);font-size:13px}
    .stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:18px}
    .stat{background:#fff;border:1px solid var(--line);border-radius:10px;padding:14px}
    .stat strong{display:block;font-size:22px;margin-top:6px}
    .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:14px}
    label{display:block;font-size:12px;font-weight:650;margin-bottom:5px;color:#58677d}
    input,select,textarea{width:100%;border:1px solid #dce3ed;border-radius:7px;padding:9px 10px;font:inherit;font-size:13px;background:#fff}
    .filters{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
    .filters input,.filters select{max-width:230px}
    .pill{display:inline-block;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;background:#eef4ff;color:#2456a6}
    .pill.approved{background:#e8f7ef;color:#12643e}.pill.rejected{background:#fff0ed;color:#a83225}.pill.enrolled{background:#f1edff;color:#5b3cc4}
    details summary{cursor:pointer;color:var(--blue);font-weight:650;font-size:12px}
    .inline-form{margin-top:10px;padding:12px;background:#f8fafc;border:1px solid var(--line);border-radius:8px;display:grid;gap:8px}
    @media(max-width:950px){.stats{grid-template-columns:repeat(2,1fr)}.grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>Admissions Management</h1>
            <div class="muted">Track applicants, review merit qualifications, and enroll approved students</div>
        </div>
        <a href="{{ route('tenant.admin.users.index') }}" class="btn gray">Users & Students</a>
    </div>

    @if(session('status')) <div class="notice">{{ session('status') }}</div> @endif
    @if($errors->any())
        <div class="notice err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="stats">
        @foreach([
            ['Submitted', 'submitted'],
            ['Under review', 'under_review'],
            ['Approved', 'approved'],
            ['Enrolled', 'enrolled'],
            ['Rejected', 'rejected'],
        ] as [$label, $key])
            <div class="stat"><span class="muted">{{ $label }}</span><strong>{{ $counts[$key] ?? 0 }}</strong></div>
        @endforeach
    </div>

    <section class="card">
        <h2>New Admission Application</h2>
        <form method="POST" action="{{ route('tenant.admin.admissions.store') }}">
            @csrf
            <div class="grid">
                <div><label>Full name *</label><input name="full_name" required></div>
                <div><label>Program *</label><select name="program_id" required>
                    <option value="">Select program</option>
                    @foreach($programs as $program)<option value="{{ $program->id }}">{{ $program->name }}</option>@endforeach
                </select></div>
                <div><label>Academic session</label><select name="academic_session_id">
                    <option value="">Optional session</option>
                    @foreach($sessions as $session)<option value="{{ $session->id }}">{{ $session->name }}</option>@endforeach
                </select></div>
                <div><label>CNIC / National ID</label><input name="cnic_or_id" placeholder="42101-1234567-1"></div>
                <div><label>Phone</label><input name="phone"></div>
                <div><label>Email</label><input type="email" name="email"></div>
                <div><label>Date of birth</label><input type="date" name="date_of_birth"></div>
                <div><label>Gender</label><select name="gender"><option value="">Select</option><option value="female">Female</option><option value="male">Male</option><option value="other">Other</option></select></div>
                <div><label>Guardian name</label><input name="guardian_name"></div>
                <div><label>Guardian phone</label><input name="guardian_phone"></div>
                <div><label>Guardian relation</label><input name="guardian_relation" placeholder="Father / Mother"></div>
                <div><label>Emergency contact name</label><input name="emergency_contact_name"></div>
                <div><label>Emergency contact phone</label><input name="emergency_contact_phone"></div>
                <div><label>Previous qualification</label><input name="previous_qualification" placeholder="FSc Pre-Medical"></div>
                <div><label>Previous institution</label><input name="previous_institution"></div>
                <div><label>Obtained marks</label><input type="number" step="0.01" min="0" name="obtained_marks"></div>
                <div><label>Total marks</label><input type="number" step="0.01" min="1" name="total_marks"></div>
                <div><label>Address</label><input name="address"></div>
            </div>
            <button class="btn" type="submit">Submit Application</button>
        </form>
    </section>

    <section class="card">
        <h2>Applications & Merit List</h2>
        <form method="GET" class="filters">
            <input name="search" value="{{ request('search') }}" placeholder="Search name, app #, CNIC, phone">
            <select name="program_id">
                <option value="">All programs</option>
                @foreach($programs as $program)<option value="{{ $program->id }}" @selected((string)request('program_id') === (string)$program->id)>{{ $program->name }}</option>@endforeach
            </select>
            <select name="status">
                <option value="">All statuses</option>
                @foreach(['submitted','under_review','approved','enrolled','rejected'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_',' ',$st)) }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit">Filter</button>
            <a class="btn gray" href="{{ route('tenant.admin.admissions.index') }}">Clear</a>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr><th>App #</th><th>Applicant</th><th>Program</th><th>Qualification & Merit</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($applications as $app)
                    <tr>
                        <td><strong>{{ $app->application_number }}</strong><div class="muted">{{ $app->created_at->format('d M Y') }}</div></td>
                        <td>
                            <strong>{{ $app->full_name }}</strong>
                            <div class="muted">{{ $app->cnic_or_id ?? '—' }} · {{ $app->phone ?? '—' }}</div>
                            @if($app->guardian_name)<div class="muted">Guardian: {{ $app->guardian_name }} ({{ $app->guardian_phone ?? '—' }})</div>@endif
                        </td>
                        <td>{{ $app->program?->name ?? '—' }}<div class="muted">{{ $app->session?->name ?? '' }}</div></td>
                        <td>
                            {{ $app->previous_qualification ?? '—' }}
                            @if($app->merit_percentage !== null)
                                <div><strong>{{ $app->merit_percentage }}%</strong> ({{ $app->obtained_marks }}/{{ $app->total_marks }})</div>
                            @endif
                        </td>
                        <td>
                            <span class="pill {{ $app->status }}">{{ ucfirst(str_replace('_', ' ', $app->status)) }}</span>
                            @if($app->review_notes)<div class="muted">{{ $app->review_notes }}</div>@endif
                        </td>
                        <td>
                            @if($app->status !== 'enrolled')
                                <details>
                                    <summary>Review</summary>
                                    <form method="POST" action="{{ route('tenant.admin.admissions.review', $app->id) }}" class="inline-form">
                                        @csrf
                                        <select name="status" required>
                                            <option value="under_review" @selected($app->status==='under_review')>Under review</option>
                                            <option value="approved" @selected($app->status==='approved')>Approve</option>
                                            <option value="rejected" @selected($app->status==='rejected')>Reject</option>
                                        </select>
                                        <input name="review_notes" value="{{ $app->review_notes }}" placeholder="Review notes">
                                        <button class="btn sm" type="submit">Save Review</button>
                                    </form>
                                </details>
                            @endif

                            @if($app->status === 'approved')
                                <details style="margin-top:6px">
                                    <summary>Enroll Student</summary>
                                    <form method="POST" action="{{ route('tenant.admin.admissions.enroll', $app->id) }}" class="inline-form">
                                        @csrf
                                        <input name="identifier" placeholder="Roll number (e.g. BSN-2026-01)" required>
                                        <select name="identifier_type">
                                            <option value="roll_number">Roll number</option>
                                            <option value="file_number">File number</option>
                                        </select>
                                        <select name="cohort_id">
                                            <option value="">Assign cohort later</option>
                                            @foreach($cohorts->where('program_id', $app->program_id) as $cohort)
                                                <option value="{{ $cohort->id }}">{{ $cohort->name }}</option>
                                            @endforeach
                                        </select>
                                        <input name="admission_number" value="{{ $app->application_number }}" placeholder="Admission #">
                                        <input type="date" name="admission_date" value="{{ now()->toDateString() }}">
                                        <button class="btn green sm" type="submit">Convert & Enroll</button>
                                    </form>
                                </details>
                            @elseif($app->converted_student_id)
                                <a class="btn sm" href="{{ route('tenant.admin.students.show', $app->converted_student_id) }}">View Student →</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No admission applications found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $applications->links() }}</div>
    </section>
@endsection
