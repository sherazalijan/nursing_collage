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
        <h1>Easy Bulk Student &amp; Staff Upload</h1>
        <div class="muted">Add dozens or hundreds of students in seconds — just paste from Excel or upload any simple spreadsheet.</div>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="{{ route('tenant.admin.users.template', ['mode' => 'simple']) }}" class="btn green">
            📥 Download Easy 4-Column Excel/CSV
        </a>
        <a href="{{ route('tenant.admin.users.template') }}" class="btn gray" title="Includes DOB, Address, Admission No, Gender, Program">
            Full Template
        </a>
        <a href="{{ route('tenant.admin.users.index') }}" class="btn gray">← Back to Users</a>
    </div>
</div>

@if($errors->any())
    <div class="notice err">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<form method="POST" action="{{ route('tenant.admin.users.preview') }}" enctype="multipart/form-data">
    @csrf

    <div class="grid-2">
        <section class="card">
            <h2><span class="step-num">1</span> Pick Class &amp; Who You Are Adding</h2>

            <div class="field">
                <label>Who is in this list?</label>
                <select name="default_role" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13.5px;background:#fff;">
                    <option value="student" @selected(old('default_role', 'student') === 'student')>Students (Recommended — Roll No optional)</option>
                    <option value="teacher" @selected(old('default_role') === 'teacher')>Teachers / Faculty</option>
                </select>
                <div class="muted" style="font-size:12px;margin-top:4px;">
                    You do <strong>not</strong> need to write <code>role = student</code> on every row anymore.
                </div>
            </div>

            <div class="field">
                <label>Put All Students in Class &amp; Section (Optional)</label>
                <select name="default_academic_class_id" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13.5px;background:#fff;">
                    <option value="">-- Optional: Pick Class &amp; Section --</option>
                    @foreach($academicClasses ?? [] as $cls)
                        <option value="{{ $cls->id }}" @selected(old('default_academic_class_id') == $cls->id)>
                            {{ $cls->name }} — Section {{ $cls->section }} ({{ $cls->class_code }} · {{ $cls->program?->name ?? 'Program' }})
                        </option>
                    @endforeach
                </select>
                <div class="muted" style="font-size:12px;margin-top:4px;">
                    Saves time — every student below automatically joins this class. Need a new section? <a href="{{ route('tenant.admin.academics.classes') }}">Create Classes &amp; Sections →</a>
                </div>
            </div>

            <hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0;">

            <h2><span class="step-num">2</span> Choose Easiest Way to Add</h2>

            <div class="step-card" style="background:#f8fafc;">
                <div style="font-weight:750;font-size:14px;margin-bottom:6px;">Option A: Copy &amp; Paste from Excel or Type Names (Fastest!)</div>
                <div class="muted" style="font-size:12.5px;margin-bottom:8px;">
                    Type or paste one student per line: <code>Name, Roll No, Father Name, Father Phone</code>.<br>
                    Even <strong>just Student Names</strong> work — Roll Numbers will be created automatically!
                </div>
                <textarea
                    name="pasted_rows"
                    rows="7"
                    placeholder="Amina Khan, BSN-2026-001, Mohammad Khan, 03001122334&#10;Bilal Ahmed, BSN-2026-002, Tariq Ahmed, 03015566778&#10;Sara Bibi"
                    style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;box-sizing:border-box;background:#fff;"
                >{{ old('pasted_rows') }}</textarea>
            </div>

            <div style="text-align:center;color:#64748b;font-weight:700;font-size:12px;margin:10px 0;">— OR UPLOAD A FILE INSTEAD —</div>

            <div class="field">
                <label>Option B: Upload Any Excel CSV / Text File</label>
                <input type="file" name="file" accept=".csv,.txt">
                <div class="muted" style="font-size:12px;margin-top:5px;">
                    Works with simple headers like <strong>Name</strong>, <strong>Roll No</strong>, <strong>Father Name</strong>, <strong>Father Phone</strong>. Extra columns (like Sr. No. or Remarks) are safely ignored.
                </div>
            </div>

            <div class="info-box">
                💡 <strong>Safe Preview Before Saving:</strong> Clicking below only shows a preview first. Nothing is saved until you click Confirm on the next screen.
            </div>

            <button class="btn" type="submit" style="font-size: 14px; padding: 11px 22px;">
                🚀 Preview List Before Saving
            </button>
        </section>

        <!-- Simple Visual Help Card -->
        <section class="card">
            <h2>Only 1 Thing Is Needed!</h2>
            <ul class="feature-list">
                <li>
                    <span style="font-size: 18px;">✅</span>
                    <div>
                        <strong>Just Names Work!</strong>
                        <div class="muted">If you don't have roll numbers or emails ready, leave them blank — NEXUS auto-creates roll numbers (like <code>STD-2026-001</code>) and default password <code>12345678</code>.</div>
                    </div>
                </li>
                <li>
                    <span style="font-size: 18px;">📋</span>
                    <div>
                        <strong>Copy-Paste Directly from Excel</strong>
                        <div class="muted">Select your columns in Excel (Name, Roll No, Father Name, Phone), press Copy, and paste straight into <strong>Option A</strong>. No CSV saving needed!</div>
                    </div>
                </li>
                <li>
                    <span style="font-size: 18px;">💬</span>
                    <div>
                        <strong>Plain English Column Names Accepted</strong>
                        <div class="muted">Already have an Excel sheet? Headers like <code>Student Name</code>, <code>Roll No</code>, <code>Father Name</code>, <code>Mobile</code>, or <code>DOB</code> work automatically — you don't need technical column names.</div>
                    </div>
                </li>
                <li>
                    <span style="font-size: 18px;">🛡️</span>
                    <div>
                        <strong>No Duplicate Admissions</strong>
                        <div class="muted">Existing roll numbers are highlighted clearly in the preview so you never create duplicate accounts.</div>
                    </div>
                </li>
            </ul>

            <div style="margin-top:16px;padding:12px 14px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;font-size:12.5px;color:#166534;">
                <strong>4 Easy Columns (if using Excel):</strong><br>
                <code>Name</code> &nbsp;|&nbsp; <code>Roll Number</code> &nbsp;|&nbsp; <code>Father Name</code> &nbsp;|&nbsp; <code>Father Phone</code>
            </div>
        </section>
    </div>
</form>

<!-- Collapsible Optional Columns Reference (hidden by default so clerks aren't overwhelmed) -->
<section class="card">
    <details>
        <summary style="cursor:pointer;font-weight:750;font-size:14px;color:#1e293b;">
            Optional &amp; Advanced Spreadsheet Columns (Click to expand if importing full profiles)
        </summary>
        <div class="muted" style="margin:8px 0 12px;">
            You do <strong>not</strong> need any of these columns for normal uploads. Plain English headers (e.g. <code>Student Name</code>, <code>Roll No</code>, <code>DOB</code>) and dates like <code>14/05/2006</code> also work.
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Column Header (or Plain Name)</th>
                        <th>Needed?</th>
                        <th>Example Value</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>name</code> / <code>Student Name</code></td>
                        <td><span class="pill" style="background:#fee2e2;color:#991b1b">Required</span></td>
                        <td>Amina Khan</td>
                        <td>Full name of student or teacher</td>
                    </tr>
                    <tr>
                        <td><code>identifier</code> / <code>Roll No</code></td>
                        <td><span class="pill" style="background:#dcfce7;color:#166534">Recommended</span></td>
                        <td><code>BSN-2025-001</code></td>
                        <td>Roll No (auto-created as <code>STD-...</code> if left blank)</td>
                    </tr>
                    <tr>
                        <td><code>father_name</code> / <code>Father Name</code></td>
                        <td>Optional</td>
                        <td>Mohammad Khan</td>
                        <td>Father / Guardian name</td>
                    </tr>
                    <tr>
                        <td><code>father_phone</code> / <code>Father Phone</code></td>
                        <td>Optional</td>
                        <td>0300-1122334</td>
                        <td>Emergency contact &amp; parent phone</td>
                    </tr>
                    <tr>
                        <td><code>email</code></td>
                        <td>Optional</td>
                        <td>amina@example.com</td>
                        <td>Email address (auto-generated if blank)</td>
                    </tr>
                    <tr>
                        <td><code>gender</code></td>
                        <td>Optional</td>
                        <td>female / male</td>
                        <td>Also accepts F / M</td>
                    </tr>
                    <tr>
                        <td><code>date_of_birth</code> / <code>DOB</code></td>
                        <td>Optional</td>
                        <td>14/05/2006</td>
                        <td>Supports YYYY-MM-DD or DD/MM/YYYY</td>
                    </tr>
                    <tr>
                        <td><code>role</code></td>
                        <td>Optional</td>
                        <td>student / teacher</td>
                        <td>Only needed if mixing students &amp; teachers in one file</td>
                    </tr>
                    <tr>
                        <td><code>program_name</code> / <code>Program</code></td>
                        <td>Optional</td>
                        <td>BS Nursing</td>
                        <td>Degree program title</td>
                    </tr>
                    <tr>
                        <td><code>cohort_name</code> / <code>Batch</code></td>
                        <td>Optional</td>
                        <td>BSN Batch 2025</td>
                        <td>Academic batch / session</td>
                    </tr>
                    <tr>
                        <td><code>class_code</code> / <code>Class</code> &amp; <code>section</code></td>
                        <td>Optional</td>
                        <td>BSN-2025-S1-A</td>
                        <td>Overrides the dropdown above per row if provided</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </details>
</section>
@endsection
