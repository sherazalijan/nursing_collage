@extends('layouts.tenant')

@section('title', 'Smart Bulk Student Admission & Onboarding | NEXUS')
@section('crumb', 'Administration / Smart Bulk Import')

@push('styles')
<style>
    .top { display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap; margin-bottom: 22px; }
    h1 { font-size: 24px; margin: 0 0 6px; }
    h2 { font-size: 16px; margin: 0 0 12px; }
    .muted { color: var(--muted); font-size: 13px; line-height: 1.5; }
    .grid-2 { display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 18px; margin-bottom: 20px; }
    .step-card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; background: #fff; margin-bottom: 12px; }
    .step-num { display: inline-flex; width: 26px; height: 26px; border-radius: 50%; background: #2563eb; color: #fff; font-size: 12px; font-weight: 700; align-items: center; justify-content: center; margin-right: 8px; }
    .field { margin-bottom: 14px; }
    .field label { display: block; font-size: 12px; font-weight: 650; margin-bottom: 6px; color: #475569; }
    input[type="file"] { border: 2px dashed #cbd5e1; border-radius: 9px; padding: 22px; width: 100%; text-align: center; background: #f8fafc; cursor: pointer; box-sizing: border-box; }
    .info-box { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px 14px; font-size: 13px; color: #1e40af; margin-bottom: 14px; }
    .feature-list { list-style: none; padding: 0; margin: 0; font-size: 13px; }
    .feature-list li { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 10px; color: #334155; }
    @media(max-width: 850px) { .grid-2 { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="top">
    <div>
        <h1>Smart Student & Faculty Bulk Onboarding</h1>
        <div class="muted">Fast-track hundreds of student admissions in seconds from Excel/CSV with automatic credentials and profile creation</div>
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('tenant.admin.users.template') }}" class="btn green">
            📥 Download Standard Excel / CSV Template
        </a>
        <a href="{{ route('tenant.admin.users.index') }}" class="btn gray">← User Directory</a>
    </div>
</div>

@if($errors->any())
    <div class="notice err">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="grid-2">
    <!-- Upload Section -->
    <section class="card">
        <h2>Upload Student Register</h2>
        <p class="muted">Upload your existing spreadsheet. NEXUS will validate roll numbers, automatically generate usernames, create academic profiles, and prepare one-time login credentials.</p>

        <form method="POST" action="{{ route('tenant.admin.users.preview') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label>Assign All Imported Students to Class &amp; Section (Optional)</label>
                <select name="default_academic_class_id" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;background:#fff;">
                    <option value="">-- Do not assign to a specific class (or use CSV class_code column) --</option>
                    @foreach($academicClasses ?? [] as $cls)
                        <option value="{{ $cls->id }}" @selected(old('default_academic_class_id') == $cls->id)>
                            {{ $cls->name }} — Section {{ $cls->section }} ({{ $cls->class_code }} · {{ $cls->program?->name ?? 'Program' }})
                        </option>
                    @endforeach
                </select>
                <div class="muted" style="font-size:11.5px;margin-top:4px;">
                    Students imported with this option will automatically join that Class &amp; Section and its Program/Batch. Need a new section? <a href="{{ route('tenant.admin.academics.classes') }}">Create Classes &amp; Sections →</a>
                </div>
            </div>

            <div class="field">
                <label>Select CSV / Excel File *</label>
                <input type="file" name="file" accept=".csv,.txt" required>
            </div>

            <div class="info-box">
                💡 <strong>Pre-Import Verification:</strong> No accounts are modified or created immediately. You will see a full interactive review screen highlighting valid rows and any formatting errors before confirming.
            </div>

            <button class="btn" type="submit" style="font-size: 14px; padding: 11px 20px;">
                🚀 Upload & Review Preview
            </button>
        </form>
    </section>

    <!-- Value Proposition & Smart Features -->
    <section class="card">
        <h2>Why Colleges Choose This Import</h2>
        <ul class="feature-list">
            <li>
                <span style="font-size: 18px;">⚡</span>
                <div>
                    <strong>Instantly Onboards 100 to 1,000+ Students</strong>
                    <div class="muted">Eliminates manual data entry. Entire cohorts can be admitted in less than 30 seconds.</div>
                </div>
            </li>
            <li>
                <span style="font-size: 18px;">🛡️</span>
                <div>
                    <strong>Zero Duplicate Guarantee</strong>
                    <div class="muted">NEXUS normalizes roll numbers and checks against database records to prevent duplicate admissions.</div>
                </div>
            </li>
            <li>
                <span style="font-size: 18px;">🔑</span>
                <div>
                    <strong>Automated Login Generation</strong>
                    <div class="muted">Roll numbers (e.g. <code>BSN-2025-001</code>) automatically become student usernames. Passwords are securely hashed.</div>
                </div>
            </li>
            <li>
                <span style="font-size: 18px;">👨‍👩‍👧</span>
                <div>
                    <strong>Father & Guardian Records Linked</strong>
                    <div class="muted">Emergency contacts and father phone numbers are automatically linked to student profiles.</div>
                </div>
            </li>
            <li>
                <span style="font-size: 18px;">📊</span>
                <div>
                    <strong>Supports Programs & Batches</strong>
                    <div class="muted">Students are automatically grouped into their respective degree programs and academic cohorts.</div>
                </div>
            </li>
        </ul>
    </section>
</div>

<!-- Field Guide -->
<section class="card">
    <h2>Supported Spreadsheet Columns</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Column Header</th>
                    <th>Required?</th>
                    <th>Example Value</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>name</code></td>
                    <td><span class="pill" style="background:#fee2e2;color:#991b1b">Required</span></td>
                    <td>Amina Khan</td>
                    <td>Student full name</td>
                </tr>
                <tr>
                    <td><code>role</code></td>
                    <td><span class="pill" style="background:#fee2e2;color:#991b1b">Required</span></td>
                    <td><code>student</code></td>
                    <td>Role type (student or teacher)</td>
                </tr>
                <tr>
                    <td><code>identifier</code></td>
                    <td><span class="pill" style="background:#dcfce7;color:#166534">Recommended</span></td>
                    <td><code>BSN-2025-001</code></td>
                    <td>Official College Roll Number / Enrollment No</td>
                </tr>
                <tr>
                    <td><code>father_name</code></td>
                    <td>Optional</td>
                    <td>Mohammad Khan</td>
                    <td>Father / Guardian name</td>
                </tr>
                <tr>
                    <td><code>father_phone</code></td>
                    <td>Optional</td>
                    <td>+92-300-1122334</td>
                    <td>Emergency contact & parent phone</td>
                </tr>
                <tr>
                    <td><code>email</code></td>
                    <td>Optional</td>
                    <td>amina@example.com</td>
                    <td>Student email address</td>
                </tr>
                <tr>
                    <td><code>gender</code></td>
                    <td>Optional</td>
                    <td>female / male</td>
                    <td>Student gender</td>
                </tr>
                <tr>
                    <td><code>date_of_birth</code></td>
                    <td>Optional</td>
                    <td>2006-05-14</td>
                    <td>Birth date in YYYY-MM-DD format</td>
                </tr>
                <tr>
                    <td><code>program_name</code></td>
                    <td>Optional</td>
                    <td>BS Nursing</td>
                    <td>Degree program title</td>
                </tr>
                <tr>
                    <td><code>cohort_name</code></td>
                    <td>Optional</td>
                    <td>BSN Batch 2025</td>
                    <td>Academic batch / session</td>
                </tr>
                <tr>
                    <td><code>class_code</code></td>
                    <td>Optional</td>
                    <td>BSN-2025-S1-A</td>
                    <td>Target class code (overrides the upload form dropdown for this row)</td>
                </tr>
                <tr>
                    <td><code>section</code></td>
                    <td>Optional</td>
                    <td>A</td>
                    <td>Section letter / label when matching or tagging a class section</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
@endsection
