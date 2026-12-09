@extends('layouts.tenant')

@section('title', ($user?->name ?? 'Student') . ' | NEXUS')
@section('crumb')
    <a href="{{ route('tenant.admin.users.index', ['role' => 'student']) }}" style="color:var(--muted);">Students</a>
    <span>›</span>
    <strong>{{ $user?->name ?? 'Student Profile' }}</strong>
@endsection

@push('styles')
<style>
    .hero{background:#fff;border:1px solid var(--line);border-radius:12px;padding:22px;margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
    .hero h1{font-size:22px;font-weight:800;margin:0 0 6px;color:#172a46}
    .hero-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
    .kpi-strip{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:18px}
    .kpi-box{background:#fff;border:1px solid var(--line);border-radius:10px;padding:15px}
    .kpi-label{font-size:11px;font-weight:700;text-transform:uppercase;color:#64748b}
    .kpi-val{font-size:22px;font-weight:800;color:#111827;margin:5px 0 2px}
    .kpi-sub{font-size:11px;color:#64748b}
    .info-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:20px;margin-bottom:18px}
    .info-card h2{font-size:15px;font-weight:750;margin:0 0 14px;color:#172a46}
    .info-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
    .field label{display:block;color:#64748b;font-size:11px;font-weight:700;text-transform:uppercase;margin-bottom:4px}
    .field strong{font-size:13.5px;color:#1e293b;overflow-wrap:anywhere}
    .field input,.field select,.field textarea{width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;background:#fff}
    .tag{display:inline-block;padding:4px 10px;border-radius:20px;background:#edf3ff;color:#1d4ed8;font-size:11px;font-weight:700}
    @media(max-width:800px){.kpi-strip,.info-grid{grid-template-columns:1fr 1fr}}
    @media(max-width:500px){.kpi-strip,.info-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    @php
        $roll = $student->identifiers->firstWhere('type', 'roll_number')?->value ?? ($user?->username ?? 'No roll number');
        $contactPhone = $student->father_phone ?: $user?->phone;
        $cleanPhone = \App\Support\WhatsAppHelper::cleanPhone($contactPhone);
    @endphp

    <div style="margin-bottom:12px;">
        <a href="{{ route('tenant.admin.users.index', ['role' => 'student']) }}" style="font-size:12px;color:var(--blue);font-weight:600;">← Back to student directory</a>
    </div>

    <section class="hero">
        <div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <h1>{{ $user?->name ?? 'Student record' }}</h1>
                <span class="tag">{{ ucfirst(str_replace('_', ' ', $student->academic_status ?? 'active')) }}</span>
            </div>
            <div style="font-size:12.5px;color:var(--muted);">
                Roll: <strong>{{ $roll }}</strong>
                @if($student->admission_number) · Admission: <strong>{{ $student->admission_number }}</strong> @endif
                · {{ $student->program?->name ?? $student->program_name ?? 'Program not set' }}
            </div>
        </div>
        <div class="hero-actions">
            <button type="button" class="btn sm" onclick="document.getElementById('editStudentDetails').toggleAttribute('open')">✏️ Edit Details</button>
            <a href="{{ route('tenant.admin.students.id-card', $student->id) }}" target="_blank" class="btn gray sm">🪪 ID Card</a>
            <a href="{{ route('tenant.admin.students.print', $student->id) }}" target="_blank" class="btn gray sm">🖨️ Print Record</a>
            @if($cleanPhone)
                <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" class="btn green sm">📲 WhatsApp</a>
            @endif
        </div>
    </section>

    @if(session('success'))
        <div class="notice" style="margin-bottom:16px;">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="notice err" style="margin-bottom:16px;">
            <strong>Please correct the following:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <!-- Live Summary KPIs -->
    <div class="kpi-strip">
        <div class="kpi-box" style="border-left:4px solid {{ ($attendanceSummary['rate'] ?? 100) < 75 ? '#dc2626' : '#2563eb' }};">
            <div class="kpi-label">Attendance Rate</div>
            <div class="kpi-val">{{ $attendanceSummary['rate'] !== null ? $attendanceSummary['rate'].'%' : '—' }}</div>
            <div class="kpi-sub">{{ $attendanceSummary['present'] }} / {{ $attendanceSummary['total'] }} classes attended</div>
        </div>
        <div class="kpi-box" style="border-left:4px solid {{ $financeSummary['outstanding'] > 0 ? '#dc2626' : '#16a34a' }};">
            <div class="kpi-label">Fee Balance</div>
            <div class="kpi-val" style="color:{{ $financeSummary['outstanding'] > 0 ? '#dc2626' : '#16a34a' }};">PKR {{ number_format($financeSummary['outstanding'], 0) }}</div>
            <div class="kpi-sub">Paid: PKR {{ number_format($financeSummary['paid'], 0) }} / Billed: PKR {{ number_format($financeSummary['billed'], 0) }}</div>
        </div>
        <div class="kpi-box" style="border-left:4px solid #059669;">
            <div class="kpi-label">Parent Portal Access</div>
            <div class="kpi-val">{{ $parentLinks->where('status', 'approved')->count() > 0 ? 'Active' : 'Not Linked' }}</div>
            <div class="kpi-sub">
                @if($firstLink = $parentLinks->where('status', 'approved')->first())
                    Username: <code>{{ $firstLink->parent?->username }}</code>
                @else
                    No approved parent account yet
                @endif
            </div>
        </div>
    </div>

    <!-- Collapsible Edit Student Information -->
    <details id="editStudentDetails" class="info-card" style="background:#f8fafc;" @if($errors->any()) open @endif>
        <summary style="font-size:14px;font-weight:750;cursor:pointer;color:#1d4ed8;">
            ✏️ Update Student Information (Click to expand/collapse)
        </summary>
        <form method="POST" action="{{ route('tenant.admin.students.update', $student->id) }}" style="margin-top:16px;">
            @csrf
            @method('PUT')
            <div class="info-grid">
                <div class="field"><label>Full name</label><input name="name" required value="{{ old('name', $user?->name) }}"></div>
                <div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email', $user?->email) }}"></div>
                <div class="field"><label>Student phone</label><input name="phone" value="{{ old('phone', $user?->phone) }}"></div>
                <div class="field"><label>Father's name</label><input name="father_name" value="{{ old('father_name', $student->father_name) }}"></div>
                <div class="field"><label>Father's phone</label><input name="father_phone" value="{{ old('father_phone', $student->father_phone) }}"></div>
                <div class="field"><label>Date of birth</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}"></div>
                <div class="field">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="">Not specified</option>
                        <option value="male" @selected(old('gender', $student->gender) === 'male')>Male</option>
                        <option value="female" @selected(old('gender', $student->gender) === 'female')>Female</option>
                        <option value="other" @selected(old('gender', $student->gender) === 'other')>Other</option>
                    </select>
                </div>
                <div class="field"><label>Admission date</label><input type="date" name="admission_date" value="{{ old('admission_date', $student->admission_date?->format('Y-m-d')) }}"></div>
                <div class="field"><label>Admission number</label><input name="admission_number" value="{{ old('admission_number', $student->admission_number) }}"></div>
                <div class="field">
                    <label>Program</label>
                    <input name="program_name" list="profilePrograms" value="{{ old('program_name', $student->program?->name ?? $student->program_name) }}">
                    <datalist id="profilePrograms">@foreach($programs as $p)<option value="{{ $p->name }}">@endforeach</datalist>
                </div>
                <div class="field">
                    <label>Batch / cohort</label>
                    <input name="cohort_name" list="profileCohorts" value="{{ old('cohort_name', $student->cohort?->name ?? $student->cohort_name) }}">
                    <datalist id="profileCohorts">@foreach($cohorts as $c)<option value="{{ $c->name }}">@endforeach</datalist>
                </div>
                <div class="field">
                    <label>Academic status</label>
                    <select name="academic_status" required>
                        @foreach(['active' => 'Active', 'graduated' => 'Graduated', 'suspended' => 'Suspended', 'withdrawn' => 'Withdrawn', 'deferred' => 'Deferred'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('academic_status', $student->academic_status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="field" style="margin-top:14px;">
                <label>Address</label>
                <textarea name="address" rows="2">{{ old('address', $student->address) }}</textarea>
            </div>
            <div style="margin-top:14px;">
                <button type="submit" class="btn sm">Save student changes</button>
            </div>
        </form>
    </details>

    <section class="info-card">
        <h2>Personal, Class &amp; Admission Information</h2>
        @php $activeClass = $student->classMemberships->first()?->academicClass; @endphp
        <div class="info-grid">
            <div class="field"><label>Full name</label><strong>{{ $user?->name ?? '—' }}</strong></div>
            <div class="field"><label>Roll / Username</label><strong>{{ $roll }}</strong></div>
            <div class="field"><label>Active Class &amp; Section</label><strong>{{ $activeClass ? "{$activeClass->name} (Section {$activeClass->section})" : 'Not assigned yet' }}</strong></div>
            <div class="field"><label>Admission number</label><strong>{{ $student->admission_number ?? '—' }}</strong></div>
            <div class="field"><label>Email</label><strong>{{ $user?->email ?? '—' }}</strong></div>
            <div class="field"><label>Student phone</label><strong>{{ $user?->phone ?? '—' }}</strong></div>
            <div class="field"><label>Father's name</label><strong>{{ $student->father_name ?? '—' }}</strong></div>
            <div class="field"><label>Father's phone</label><strong>{{ $student->father_phone ?? '—' }}</strong></div>
            <div class="field"><label>Date of birth</label><strong>{{ $student->date_of_birth?->format('d M Y') ?? '—' }}</strong></div>
            <div class="field"><label>Gender</label><strong>{{ $student->gender ? ucfirst($student->gender) : '—' }}</strong></div>
            <div class="field"><label>Program</label><strong>{{ $student->program?->name ?? $student->program_name ?? '—' }}</strong></div>
            <div class="field"><label>Batch / cohort</label><strong>{{ $student->cohort?->name ?? $student->cohort_name ?? '—' }}</strong></div>
            <div class="field"><label>Admission date</label><strong>{{ $student->admission_date?->format('d M Y') ?? '—' }}</strong></div>
        </div>
        <div class="field" style="margin-top:14px;"><label>Address</label><strong>{{ $student->address ?? '—' }}</strong></div>
    </section>

    <section class="info-card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
            <h2 style="margin:0;">💳 Fee Challans &amp; Payment History</h2>
            <a href="{{ route('tenant.finance.students.ledger', $student->id) }}" class="btn sm" style="background:#1e40af;">📜 Full Payment Route (Day 1 → Today) →</a>
        </div>
        @if(($invoices ?? collect())->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Challan #</th><th>Type</th><th>Due Date</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    @foreach($invoices as $inv)
                        <tr>
                            <td><strong>{{ $inv->invoice_number }}</strong></td>
                            <td>{{ $inv->challan_type ?: 'Semester Tuition Fee Challan' }}</td>
                            <td>{{ $inv->due_date->format('d M Y') }}</td>
                            <td>PKR {{ number_format((float)$inv->total_amount, 2) }}</td>
                            <td style="color:#059669;font-weight:600">PKR {{ number_format((float)$inv->paid_amount, 2) }}</td>
                            <td style="font-weight:700;color:{{ $inv->balance > 0 ? '#dc2626' : '#059669' }}">PKR {{ number_format($inv->balance, 2) }}</td>
                            <td><span class="tag">{{ strtoupper($inv->status) }}</span></td>
                            <td>
                                <a href="{{ route('tenant.finance.invoices.challan', $inv) }}" target="_blank" class="btn sm" style="padding:4px 8px;font-size:11px;">🖨️ Challan</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p style="color:var(--muted);font-size:13px;">No fee challans issued for this student yet.</p>
        @endif
    </section>

    <section class="info-card">
        <h2>🏆 Examination Results</h2>
        @if($student->courseResults->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Subject</th><th>Semester</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($student->courseResults as $res)
                        <tr>
                            <td><strong>{{ $res->offering?->subject?->name ?? 'Subject' }}</strong></td>
                            <td>Semester {{ $res->offering?->term?->semester_number ?? '—' }}</td>
                            <td>{{ $res->total_marks }} / {{ $res->total_possible }}</td>
                            <td><strong>{{ $res->percentage }}%</strong></td>
                            <td><span class="tag">{{ $res->grade }}</span></td>
                            <td>{{ ucfirst($res->status) }} ({{ $res->is_pass ? 'Pass' : 'Fail' }})</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p style="color:var(--muted);font-size:13px;">No examination results recorded for this student yet.</p>
        @endif
    </section>

    <section class="info-card">
        <h2>Parent and guardian accounts</h2>
        @if($parentLinks->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Parent / Guardian</th><th>Portal Username</th><th>Phone</th><th>Relationship</th><th>Status</th><th>Approved on</th></tr>
                    </thead>
                    <tbody>
                    @foreach($parentLinks as $link)
                        <tr>
                            <td><strong>{{ $link->parent?->name ?? 'Unavailable account' }}</strong></td>
                            <td><code>{{ $link->parent?->username ?? '—' }}</code></td>
                            <td>{{ $link->parent?->phone ?? $student->father_phone ?? '—' }}</td>
                            <td>{{ $link->relationship ? ucfirst($link->relationship) : '—' }}</td>
                            <td><span class="tag">{{ ucfirst($link->status ?? 'unknown') }}</span></td>
                            <td>{{ $link->approved_at?->format('d M Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p style="color:var(--muted);font-size:13px;">No parent or guardian accounts are linked to this student.</p>
        @endif
    </section>

    <section class="info-card">
        <h2>Student documents</h2>
        <p style="color:var(--muted);font-size:12px;margin:0 0 12px;">Upload admission records, CNIC/B-Form, certificates, or student photos (Max 10 MB; PDF, JPG, PNG, DOC, DOCX).</p>

        <form method="POST" enctype="multipart/form-data"
              action="{{ route('tenant.admin.students.documents.upload', $student->id) }}"
              style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end;margin-bottom:18px;background:#f8fafc;padding:12px;border-radius:8px;">
            @csrf
            <div class="field">
                <label>Document category</label>
                <select name="document_type" required>
                    <option value="photograph">Student photograph</option>
                    <option value="cnic_bform">CNIC / B-Form</option>
                    <option value="admission_form">Admission form</option>
                    <option value="matric_certificate">Matric certificate</option>
                    <option value="fsc_certificate">FSc / equivalent certificate</option>
                    <option value="transcript">Transcript / marks sheet</option>
                    <option value="medical_certificate">Medical certificate</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="field">
                <label>Select file</label>
                <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
            </div>
            <button type="submit" class="btn sm">Upload document</button>
        </form>

        @if($studentDocuments->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Document</th><th>Category</th><th>Size</th><th>Uploaded</th><th>Actions</th></tr></thead>
                    <tbody>
                    @foreach($studentDocuments as $document)
                        <tr>
                            <td>{{ $document->original_name }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $document->document_type)) }}</td>
                            <td>{{ number_format($document->file_size / 1024, 1) }} KB</td>
                            <td>{{ $document->created_at->format('d M Y') }}</td>
                            <td style="white-space:nowrap">
                                <a href="{{ route('tenant.admin.students.documents.download', [$student->id, $document->id]) }}" class="btn gray sm" style="padding:4px 8px;font-size:11px;">Download</a>
                                <form method="POST" action="{{ route('tenant.admin.students.documents.delete', [$student->id, $document->id]) }}" style="display:inline" onsubmit="return confirm('Delete this document permanently?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn red sm" style="padding:4px 8px;font-size:11px;">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p style="color:var(--muted);font-size:13px;">No documents uploaded for this student yet.</p>
        @endif
    </section>
@endsection
