@extends('layouts.tenant')

@section('title', 'My Profile | NEXUS')
@section('crumb', 'Student portal / My profile')

@push('styles')
<style>
    .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
    .summary-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-bottom:18px}
    .summary-grid .card{margin-bottom:0}
    .metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
    .metric{border:1px solid var(--line);border-radius:9px;padding:12px 14px;background:#fafcff}
    .metric small{display:block;color:var(--muted);font-size:11px;margin-bottom:5px}
    .metric strong{font-size:16px;font-weight:800;color:#1b2e49;overflow-wrap:anywhere}
    .metric strong.ok{color:#15966b}
    .metric strong.warn{color:#b42318}
    .section-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
    .section-head h2{margin:0}
    .section-link{font-size:12px;font-weight:650;color:var(--blue)}
    .section-link:hover{text-decoration:underline}
    .field small{display:block;color:var(--muted);font-size:11px;margin-bottom:4px}
    .field strong{font-size:14px;overflow-wrap:anywhere}
    h1{font-size:22px;margin:0 0 6px}h2{font-size:16px;margin:0 0 14px}
    .muted{color:var(--muted);font-size:13px}
    .pill{display:inline-block;padding:4px 9px;border-radius:20px;background:#eaf2ff;color:#1b4d91;font-size:11px;font-weight:700}
    .pill.green{background:#e7f7f0;color:#157f59}
    .pill.warn{background:#fff4e6;color:#9a5800}
    .pill.red{background:#fff0ed;color:#b42318}
    .note-box{border:1px solid var(--line);border-left:3px solid var(--blue);background:#f9fbff;border-radius:8px;padding:13px 15px;font-size:13px;line-height:1.6;white-space:pre-line}
    @media(max-width:950px){.summary-grid{grid-template-columns:1fr}}
    @media(max-width:750px){.grid,.metrics{grid-template-columns:1fr}}
</style>
@endpush

@php
    $statusTone = static fn (?string $status): string => match (strtolower((string) $status)) {
        'active', 'verified', 'approved', 'completed', 'graduated' => 'green',
        'pending', 'planned', 'deferred' => 'warn',
        'suspended', 'withdrawn', 'rejected', 'cancelled' => 'red',
        default => '',
    };
@endphp

@section('content')
    <section class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
        <div>
            <h1>{{ $user->name }}</h1>
            <div class="muted">{{ $user->username }} · Admission {{ $student->admission_number ?? '—' }}</div>
        </div>
        <span class="pill {{ $statusTone($student->academic_status ?? 'active') }}">{{ ucfirst(str_replace('_', ' ', $student->academic_status ?? 'active')) }}</span>
    </section>

    <div class="summary-grid">
        <section class="card">
            <div class="section-head">
                <h2>Attendance Summary</h2>
                <a class="section-link" href="{{ route('tenant.student.attendance') }}">Full attendance →</a>
            </div>
            <div class="metrics">
                <div class="metric">
                    <small>Total Classes</small>
                    <strong>{{ $attendanceSummary['total'] }}</strong>
                </div>
                <div class="metric">
                    <small>Present / Late</small>
                    <strong>{{ $attendanceSummary['present'] }}</strong>
                </div>
                <div class="metric">
                    <small>Attendance Rate</small>
                    <strong class="{{ $attendanceSummary['rate'] !== null ? ($attendanceSummary['rate'] >= 75 ? 'ok' : 'warn') : '' }}">
                        {{ $attendanceSummary['rate'] !== null ? number_format($attendanceSummary['rate'], 1) . '%' : '—' }}
                    </strong>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="section-head">
                <h2>Finance Summary</h2>
                <a class="section-link" href="{{ route('tenant.student.finance') }}">View fee account →</a>
            </div>
            <div class="metrics">
                <div class="metric">
                    <small>Total Billed</small>
                    <strong>PKR {{ number_format($financeSummary['billed'], 2) }}</strong>
                </div>
                <div class="metric">
                    <small>Total Paid</small>
                    <strong class="ok">PKR {{ number_format($financeSummary['paid'], 2) }}</strong>
                </div>
                <div class="metric">
                    <small>Outstanding Balance</small>
                    <strong class="{{ $financeSummary['outstanding'] > 0 ? 'warn' : 'ok' }}">
                        PKR {{ number_format($financeSummary['outstanding'], 2) }}
                    </strong>
                </div>
            </div>
        </section>
    </div>

    <section class="card">
        <h2>Academic & Personal Details</h2>
        <div class="grid">
            <div class="field"><small>Program</small><strong>{{ $student->program?->name ?? $student->program_name ?? '—' }}</strong></div>
            <div class="field"><small>Batch / Cohort</small><strong>{{ $student->cohort?->name ?? $student->cohort_name ?? '—' }}</strong></div>
            <div class="field"><small>Current Class / Section</small><strong>{{ $enrolledClass?->name ?? 'Section A' }}</strong></div>
            <div class="field"><small>Class In-charge / Teacher</small><strong>{{ $enrolledClass?->class_teacher_name ?? 'Faculty In-Charge' }}</strong></div>
            <div class="field"><small>Admission Date</small><strong>{{ $student->admission_date?->format('d M Y') ?? '—' }}</strong></div>
            <div class="field"><small>Email</small><strong>{{ $user->email ?? '—' }}</strong></div>
            <div class="field"><small>Phone</small><strong>{{ $user->phone ?? '—' }}</strong></div>
            <div class="field"><small>Date of Birth</small><strong>{{ $student->date_of_birth?->format('d M Y') ?? '—' }}</strong></div>
            <div class="field"><small>Guardian</small><strong>{{ $student->father_name ?? '—' }} ({{ $student->father_phone ?? '—' }})</strong></div>
            <div class="field"><small>Emergency Contact</small><strong>{{ $student->emergency_contact_name ?? '—' }} ({{ $student->emergency_contact_phone ?? '—' }})</strong></div>
            <div class="field"><small>Previous Qualification</small><strong>{{ $student->previous_qualification ?? '—' }}</strong></div>
        </div>
    </section>

    <!-- Enrolled Subjects, Teachers & Syllabus Section -->
    <section class="card">
        <div class="section-head">
            <h2>Enrolled Subjects, Faculty & Syllabus</h2>
            <span class="muted">{{ $enrolledClass ? $enrolledClass->name : 'Current Semester' }}</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Credits</th>
                        <th>Assigned Faculty / Teacher</th>
                        <th>Course Outline & Syllabus</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($enrolledSubjects as $subj)
                        <tr>
                            <td>
                                <strong>{{ $subj->subject_name }}</strong>
                                @if(!empty($subj->subject_code))
                                    <span class="pill" style="margin-left: 4px;">{{ $subj->subject_code }}</span>
                                @endif
                                <div class="muted" style="font-size: 11px;">Code: {{ $subj->offering_code ?? '—' }}</div>
                            </td>
                            <td>{{ $subj->credit_hours ?? 3 }} Cr</td>
                            <td>
                                @forelse($subj->teachers as $tch)
                                    <div><strong>{{ $tch->name }}</strong> <small class="muted">({{ ucfirst(str_replace('_', ' ', $tch->assignment_role)) }})</small></div>
                                @empty
                                    <span class="muted">Faculty TBA</span>
                                @endforelse
                            </td>
                            <td>
                                @if($subj->syllabus_summary)
                                    <div style="font-size: 12px; margin-bottom: 4px; color: #334155;">{{ $subj->syllabus_summary }}</div>
                                @endif

                                @if($subj->syllabus_file_path)
                                    <a class="btn sm green" href="{{ route('tenant.student.syllabus.download', $subj->offering_id) }}">
                                        📥 Download Syllabus (PDF)
                                    </a>
                                @else
                                    <span class="muted" style="font-size: 11px;">No syllabus PDF uploaded</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="muted">No subject offerings currently linked to this class.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="section-head">
            <h2>Clinical Rotation Records</h2>
            <a class="section-link" href="{{ route('tenant.clinical.logbook') }}">Clinical logbook →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Rotation</th><th>Hospital &amp; Ward</th><th>Dates</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($student->clinicalRotations as $rotation)
                    <tr>
                        <td>
                            <strong>{{ $rotation->offering?->subject?->name ?? $rotation->code }}</strong>
                            @if($rotation->offering?->subject?->name)
                                <div class="muted" style="font-size:12px">{{ $rotation->code }}</div>
                            @endif
                        </td>
                        <td>
                            {{ $rotation->site?->name ?? '—' }}
                            @if($rotation->ward?->name)
                                <div class="muted" style="font-size:12px">{{ $rotation->ward->name }}</div>
                            @endif
                        </td>
                        <td>{{ $rotation->starts_on?->format('d M Y') ?? '—' }} – {{ $rotation->ends_on?->format('d M Y') ?? '—' }}</td>
                        <td>
                            <span class="pill {{ $statusTone($rotation->status ?? 'planned') }}">
                                {{ ucfirst(str_replace('_', ' ', $rotation->status ?? 'planned')) }}
                            </span>
                            @if($rotation->pivot?->status && $rotation->pivot->status !== $rotation->status)
                                <div class="muted" style="font-size:11px;margin-top:4px">
                                    Placement: {{ ucfirst(str_replace('_', ' ', $rotation->pivot->status)) }}
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No clinical rotation records assigned.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>Academic Progression History</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>From Status</th><th>To Status</th><th>Reason</th><th>Updated By</th></tr></thead>
                <tbody>
                @forelse($student->statusHistories as $history)
                    <tr>
                        <td>{{ $history->changed_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td>{{ $history->from_status ? ucfirst(str_replace('_', ' ', $history->from_status)) : '—' }}</td>
                        <td>
                            <span class="pill {{ $statusTone($history->to_status) }}">
                                {{ ucfirst(str_replace('_', ' ', $history->to_status)) }}
                            </span>
                        </td>
                        <td>{{ $history->reason ?? '—' }}</td>
                        <td>{{ $history->changer?->name ?? 'System' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No academic status changes recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="section-head">
            <h2>Disciplinary Notes</h2>
            <span class="muted" style="font-size:11px">Read-only</span>
        </div>
        @if(filled($student->disciplinary_notes))
            <div class="note-box">{{ $student->disciplinary_notes }}</div>
        @else
            <p class="muted" style="margin:0">No disciplinary notes recorded.</p>
        @endif
    </section>

    <section class="card">
        <h2>Uploaded Documents</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Document</th><th>Category</th><th>Verification</th><th>Uploaded</th></tr></thead>
                <tbody>
                @forelse($student->documents as $doc)
                    <tr>
                        <td>{{ $doc->original_name }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $doc->document_type)) }}</td>
                        <td><span class="pill {{ $statusTone($doc->verification_status ?? 'pending') }}">{{ ucfirst($doc->verification_status ?? 'pending') }}</span></td>
                        <td>{{ $doc->created_at?->format('d M Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No documents on file.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
