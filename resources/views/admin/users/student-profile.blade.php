<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $user?->name ?? 'Student' }} | NEXUS</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:#f4f6fa;color:#202938;font-family:Arial,sans-serif}
        header{background:#17243b;color:white;padding:19px 5%;display:flex;justify-content:space-between;align-items:center}
        header a{color:white;text-decoration:none}
        main{max-width:1150px;margin:32px auto;padding:0 20px}
        .back{color:#2563eb;text-decoration:none;font-size:14px}
        .hero,.card{background:white;border:1px solid #e5e9f0;border-radius:13px;padding:23px;margin:18px 0}
        .hero{display:flex;justify-content:space-between;align-items:center;gap:20px}
        h1{font-size:25px;margin:0 0 8px}
        h2{font-size:17px;margin:0 0 19px}
        .muted{color:#697586}
        .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px}
        .field label{display:block;color:#778195;font-size:12px;margin-bottom:7px}
        .field strong{font-size:14px;overflow-wrap:anywhere}
        .tag{display:inline-block;padding:6px 11px;border-radius:20px;background:#edf3ff;color:#2455a4;font-size:12px}
        input,select,textarea{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:7px;background:white;font:inherit}
        button{padding:11px 17px;border:0;border-radius:7px;background:#2455a4;color:white;cursor:pointer}
        table{width:100%;border-collapse:collapse}
        th,td{text-align:left;padding:13px;border-bottom:1px solid #edf0f4;font-size:13px}
        th{color:#667085;background:#f8fafc}
        .empty{color:#778195;padding:14px 0}
        @media(max-width:700px){.grid{grid-template-columns:1fr 1fr}.hero{align-items:flex-start;flex-direction:column}}
        @media(max-width:430px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header>
    <strong>NEXUS — {{ $college?->name ?? 'College Management' }}</strong>
    <a href="{{ route('tenant.dashboard') }}">Dashboard</a>
</header>

<main>
    <a class="back" href="{{ route('tenant.admin.users.index') }}">← Back to student directory</a>

    <section class="hero">
        <div>
            <h1>{{ $user?->name ?? 'Student record' }}</h1>
            <div class="muted">
                {{ $user?->username ?? 'No username' }}
                @if($student->admission_number) · Admission {{ $student->admission_number }} @endif
            </div>
        </div>
        <span class="tag">{{ ucfirst(str_replace('_', ' ', $student->academic_status ?? 'unknown')) }}</span>
    </section>


    @if(session('success'))
        <div class="card" style="border-color:#a7dfbd;background:#f0fdf4;color:#166534">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="card" style="border-color:#f2b8b5;background:#fff5f5;color:#b42318">
            <strong>Please correct the following:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <h2>Update student information</h2>
        <form method="POST" action="{{ route('tenant.admin.students.update', $student->id) }}">
            @csrf
            @method('PUT')
            <div class="grid">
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
                <div class="field"><label>Program</label><input name="program_name" value="{{ old('program_name', $student->program_name) }}"></div>
                <div class="field"><label>Batch / cohort</label><input name="cohort_name" value="{{ old('cohort_name', $student->cohort_name) }}"></div>
                <div class="field">
                    <label>Academic status</label>
                    <select name="academic_status" required>
                        @foreach(['active' => 'Active', 'graduated' => 'Graduated', 'suspended' => 'Suspended', 'withdrawn' => 'Withdrawn', 'deferred' => 'Deferred'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('academic_status', $student->academic_status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p class="field" style="margin-top:20px">
                <label>Address</label>
                <textarea name="address" rows="3">{{ old('address', $student->address) }}</textarea>
            </p>
            <button type="submit">Save student changes</button>
        </form>
    </section>

    <section class="card">
        <h2>Personal information</h2>
        <div class="grid">
            <div class="field"><label>Full name</label><strong>{{ $user?->name ?? '—' }}</strong></div>
            <div class="field"><label>Email</label><strong>{{ $user?->email ?? '—' }}</strong></div>
            <div class="field"><label>Student phone</label><strong>{{ $user?->phone ?? '—' }}</strong></div>
            <div class="field"><label>Father's name</label><strong>{{ $student->father_name ?? '—' }}</strong></div>
            <div class="field"><label>Father's phone</label><strong>{{ $student->father_phone ?? '—' }}</strong></div>
            <div class="field"><label>Date of birth</label><strong>{{ $student->date_of_birth?->format('d M Y') ?? '—' }}</strong></div>
            <div class="field"><label>Gender</label><strong>{{ $student->gender ? ucfirst($student->gender) : '—' }}</strong></div>
            <div class="field"><label>Address</label><strong>{{ $student->address ?? '—' }}</strong></div>
            <div class="field"><label>Account status</label><strong>{{ ucfirst($user?->status ?? 'unknown') }}</strong></div>
        </div>
    </section>

    <section class="card">
        <h2>Admission and academic information</h2>
        <div class="grid">
            <div class="field"><label>Admission number</label><strong>{{ $student->admission_number ?? '—' }}</strong></div>
            <div class="field"><label>Admission date</label><strong>{{ $student->admission_date?->format('d M Y') ?? '—' }}</strong></div>
            <div class="field"><label>Enrollment date</label><strong>{{ $student->enrollment_date?->format('d M Y') ?? '—' }}</strong></div>
            <div class="field"><label>Program</label><strong>{{ $student->program?->name ?? $student->program_name ?? '—' }}</strong></div>
            <div class="field"><label>Batch / cohort</label><strong>{{ $student->cohort?->name ?? $student->cohort_name ?? '—' }}</strong></div>
            <div class="field"><label>Academic status</label><strong>{{ ucfirst(str_replace('_', ' ', $student->academic_status ?? 'unknown')) }}</strong></div>
        </div>
    </section>

    <section class="card">
        <h2>Student identifiers</h2>
        @forelse($student->identifiers as $identifier)
            <div style="padding:10px 0;border-bottom:1px solid #edf0f4">
                <strong>{{ ucfirst(str_replace('_', ' ', $identifier->type)) }}:</strong>
                {{ $identifier->value }}
                @if($identifier->is_primary)<span class="tag">Primary</span>@endif
            </div>
        @empty
            <p class="empty">No student identifiers recorded.</p>
        @endforelse
    </section>

    <section class="card">
        <h2>Account roles</h2>
        @forelse($user?->roles ?? [] as $role)
            <span class="tag">{{ $role->name }}</span>
        @empty
            <p class="empty">No roles assigned.</p>
        @endforelse
    </section>


    <section class="card">
        <h2>Student documents</h2>
        <p class="muted">Upload admission records, identification, certificates and other supporting documents. Maximum file size: 10 MB. Accepted formats: PDF, JPG, PNG, DOC and DOCX.</p>

        <form method="POST" enctype="multipart/form-data"
              action="{{ route('tenant.admin.students.documents.upload', $student->id) }}"
              style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end;margin:20px 0">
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
            <button type="submit">Upload document</button>
        </form>

        @if($errors->has('document') || $errors->has('document_type'))
            <p style="color:#b42318">{{ $errors->first('document') ?: $errors->first('document_type') }}</p>
        @endif

        @if($studentDocuments->isNotEmpty())
            <div style="overflow-x:auto">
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
                                <a href="{{ route('tenant.admin.students.documents.download', [$student->id, $document->id]) }}">Download</a>
                                <form method="POST" action="{{ route('tenant.admin.students.documents.delete', [$student->id, $document->id]) }}" style="display:inline" onsubmit="return confirm('Delete this document permanently?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="background:#b42318;padding:7px 10px;margin-left:8px">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty">No documents uploaded for this student yet.</p>
        @endif
    </section>

    <section class="card">
        <h2>Parent and guardian accounts</h2>
        @if($parentLinks->isNotEmpty())
            <div style="overflow-x:auto">
                <table>
                    <thead>
                        <tr><th>Parent / Guardian</th><th>Username</th><th>Relationship</th><th>Access status</th><th>Approved on</th></tr>
                    </thead>
                    <tbody>
                    @foreach($parentLinks as $link)
                        <tr>
                            <td>{{ $link->parent?->name ?? 'Unavailable account' }}</td>
                            <td>{{ $link->parent?->username ?? '—' }}</td>
                            <td>{{ $link->relationship ? ucfirst($link->relationship) : '—' }}</td>
                            <td><span class="tag">{{ ucfirst($link->status ?? 'unknown') }}</span></td>
                            <td>{{ $link->approved_at?->format('d M Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty">No parent or guardian accounts are linked to this student.</p>
        @endif
    </section>
</main>
</body>
</html>
