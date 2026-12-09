@extends('layouts.tenant')

@section('title', 'Finance & Fee Management | NEXUS')

@section('crumb')
    <span>Finance</span>
    <span>›</span>
    <strong>Fee Structures, Challans & Collections</strong>
@endsection

@push('styles')
<style>
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 22px;
    }
    .kpi-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 16px 18px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }
    .kpi-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--muted);
        letter-spacing: 0.5px;
    }
    .kpi-value {
        font-size: 22px;
        font-weight: 800;
        color: var(--ink);
        margin-top: 6px;
    }
    .kpi-sub {
        font-size: 11px;
        color: var(--muted);
        margin-top: 4px;
    }
    .finance-nav {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }
    .finance-nav a {
        background: #fff;
        border: 1px solid var(--line);
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--ink);
        transition: 0.15s;
    }
    .finance-nav a:hover {
        background: var(--blue-soft);
        border-color: var(--blue);
        color: var(--blue);
    }
    .grid-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px;
        margin-bottom: 14px;
    }
    .form-group label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--ink);
        margin-bottom: 5px;
    }
    .form-group input, .form-group select {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid var(--line);
        border-radius: 7px;
        font-size: 13px;
        background: #fff;
        outline: none;
    }
    .form-group input:focus, .form-group select:focus {
        border-color: var(--blue);
    }
    .action-row {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }
    .badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 700;
    }
    .badge-paid { background: #dcfce7; color: #15803d; }
    .badge-unpaid { background: #fee2e2; color: #b91c1c; }
    .badge-partial { background: #fef3c7; color: #b45309; }
    .badge-overdue { background: #fef2f2; color: #ef4444; border: 1px solid #fecaca; }
    .table-sub {
        font-size: 11px;
        color: var(--muted);
        margin-top: 2px;
    }
    .inline-action-box {
        background: #f8fafc;
        border: 1px solid var(--line);
        border-radius: 6px;
        padding: 8px;
        margin-top: 6px;
    }
</style>
@endpush

@section('content')
<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
    <div>
        <h1 style="font-size:22px; font-weight:800; color:var(--ink); margin:0 0 4px 0;">Finance & Fee Management</h1>
        <p style="color:var(--muted); font-size:13px; margin:0;">
            Institutional billing, fee structure templates, bank challan generation, fee concessions, and payment accounting.
        </p>
    </div>
    <div style="display:flex; gap:8px;">
        <a href="{{ route('tenant.finance.reports.export', request()->only(['search','cohort_id','academic_session_id','from','to'])) }}" class="btn gray sm">
            📥 Download Ledger CSV
        </a>
    </div>
</div>

@if(session('status'))
    <div class="notice">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="notice err">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<!-- Quick Anchor Navigation -->
<div class="finance-nav">
    <a href="#quick-semester-fee">⚡ Quick Semester / All Fee</a>
    <a href="#fines">⚖️ Student Fines</a>
    <a href="#fee-notifications">📢 Fee Notifications</a>
    <a href="#uploaded-proofs">📤 Paid Uploads ({{ $pendingProofChallans->where('status', 'proof_uploaded')->count() }})</a>
    <a href="#invoices">🧾 Challans &amp; Payments</a>
    <a href="#assign">🎓 Assign Fee Structure</a>
    <a href="#challan-settings">🏦 Bank &amp; Challan Settings</a>
    <a href="#structures">📑 Fee Structures</a>
    <a href="#heads">🏷️ Fee Categories</a>
    <a href="#analytics">📈 Collections Analytics</a>
</div>

<!-- KPI Summary Cards -->
<div class="kpi-grid" id="overview">
    <div class="kpi-card" style="border-left:4px solid var(--blue);">
        <div class="kpi-title">Total Billed</div>
        <div class="kpi-value">PKR {{ number_format($financeAnalytics['billed'], 2) }}</div>
        <div class="kpi-sub">{{ $financeAnalytics['invoice_count'] }} total invoices issued</div>
    </div>
    <div class="kpi-card" style="border-left:4px solid var(--green);">
        <div class="kpi-title">Total Collected</div>
        <div class="kpi-value" style="color:var(--green);">PKR {{ number_format($financeAnalytics['collected'], 2) }}</div>
        <div class="kpi-sub">{{ $financeAnalytics['fully_paid'] }} fully paid, {{ $financeAnalytics['partial'] }} partial</div>
    </div>
    <div class="kpi-card" style="border-left:4px solid {{ $financeAnalytics['outstanding'] > 0 ? 'var(--red)' : 'var(--green)' }};">
        <div class="kpi-title">Outstanding Balance</div>
        <div class="kpi-value" style="color:{{ $financeAnalytics['outstanding'] > 0 ? 'var(--red)' : 'var(--green)' }};">
            PKR {{ number_format($financeAnalytics['outstanding'], 2) }}
        </div>
        <div class="kpi-sub">{{ $financeAnalytics['unpaid'] }} unpaid, {{ $financeAnalytics['overdue'] }} overdue</div>
    </div>
    <div class="kpi-card" style="border-left:4px solid var(--purple);">
        <div class="kpi-title">Concessions / Scholarships</div>
        <div class="kpi-value">{{ $financeAnalytics['discounted'] }}</div>
        <div class="kpi-sub">{{ $financeAnalytics['scholarship'] }} merit scholarships, {{ $financeAnalytics['half_fee'] }} 50% waivers</div>
    </div>
</div>

<!-- Semester-Wise Fee Summary Folders -->
<section class="card" style="margin-bottom:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
        <div>
            <h2 style="font-size:16px; font-weight:800; color:var(--ink); margin:0;">📁 Semester-Wise Fee Summary &amp; Cumulative Balance</h2>
            <div style="font-size:12px; color:var(--muted);">Open any semester folder to filter its challans or inspect cumulative totals across all semesters.</div>
        </div>
        <span class="pill" style="background:#e0f2fe; color:#0369a1; font-weight:700;">
            Cumulative: PKR {{ number_format($financeAnalytics['billed'], 2) }} Billed &bull; PKR {{ number_format($financeAnalytics['collected'], 2) }} Paid &bull; PKR {{ number_format($financeAnalytics['outstanding'], 2) }} Remaining
        </span>
    </div>
    @forelse($semesterFeeSummary as $sem)
        <details open style="margin-bottom:10px; border:1px solid var(--line); border-radius:8px; overflow:hidden; background:#fff;">
            <summary style="cursor:pointer; padding:10px 14px; background:#f8fafc; font-weight:700; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <span>📁 {{ $sem['label'] }}</span>
                <span style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; font-size:12px;">
                    <span>{{ $sem['student_count'] }} student(s) &bull; {{ $sem['invoice_count'] }} invoice(s)</span>
                    <span class="pill" style="background:#e0f2fe; color:#0369a1;">Billed: PKR {{ number_format($sem['billed'], 2) }}</span>
                    <span class="pill" style="background:#dcfce7; color:#15803d;">Paid: PKR {{ number_format($sem['collected'], 2) }}</span>
                    <span class="pill" style="background:{{ $sem['outstanding'] > 0 ? '#fee2e2' : '#dcfce7' }}; color:{{ $sem['outstanding'] > 0 ? '#b91c1c' : '#15803d' }};">Due: PKR {{ number_format($sem['outstanding'], 2) }}</span>
                </span>
            </summary>
            <div style="padding:10px 14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; font-size:12.5px; color:var(--muted);">
                <span>Totals for <strong>{{ $sem['label'] }}</strong> included in the cumulative college ledger above.</span>
                @if($sem['term_id'])
                    <a href="{{ route('tenant.finance.index', ['academic_term_id' => $sem['term_id']]) }}#invoices" class="btn sm">Filter {{ $sem['label'] }} Invoices →</a>
                @endif
            </div>
        </details>
    @empty
        <div class="muted">No semester fee records match the current filter.</div>
    @endforelse
</section>

<!-- SIMPLE 1-STEP WORKFLOWS: QUICK SEMESTER / ALL FEE + DEDICATED FINES SECTION -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(380px, 1fr)); gap:18px; margin-bottom:20px;">
    <!-- 1. Simple Quick Semester / All-At-Once Fee Assignment -->
    <section class="card" id="quick-semester-fee" style="margin-bottom:0; border-top:4px solid #2563eb; background:linear-gradient(180deg, #eff6ff 0%, #ffffff 95px);">
        <h2 style="font-size:16px; font-weight:800; color:#1e3a8a; margin:0 0 4px 0;">⚡ Quick Assign Fee (Whole Semester or All at Once)</h2>
        <p style="font-size:12px; color:var(--muted); margin:0 0 14px 0;">
            No complicated templates needed — just choose All Students, a Whole Semester, or a Class, enter the PKR fee amount, and generate challans immediately.
        </p>

        <form method="POST" action="{{ route('tenant.finance.quick-assign') }}" onsubmit="return confirm('Generate fee challans for all active students in this group?')">
            @csrf
            <div class="form-group" style="margin-bottom:10px;">
                <label>Who to Charge <span style="color:var(--red);">*</span></label>
                <select name="target_scope" id="quickTargetScope" onchange="toggleQuickScope()" required>
                    <option value="all">🌍 All Active Students at Once</option>
                    <option value="academic_term">🎓 Whole Semester</option>
                    <option value="academic_class">🏫 Specific Class &amp; Section</option>
                    <option value="cohort">📚 Entire Batch / Cohort</option>
                </select>
            </div>

            <div class="form-group scope-box" id="scope_academic_term" style="display:none; margin-bottom:10px;">
                <label>Select Semester <span style="color:var(--red);">*</span></label>
                <select name="academic_term_id">
                    <option value="">-- Choose semester --</option>
                    @foreach($academicTerms as $term)
                        <option value="{{ $term->id }}">{{ $term->program?->code ?? 'Program' }} · Semester {{ $term->semester_number }} ({{ $term->session?->name ?? '' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group scope-box" id="scope_academic_class" style="display:none; margin-bottom:10px;">
                <label>Select Class &amp; Section <span style="color:var(--red);">*</span></label>
                <select name="academic_class_id">
                    <option value="">-- Choose class &amp; section --</option>
                    @foreach($academicClasses as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }} (Sec {{ $cls->section }})</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group scope-box" id="scope_cohort" style="display:none; margin-bottom:10px;">
                <label>Select Batch / Cohort <span style="color:var(--red);">*</span></label>
                <select name="cohort_id">
                    <option value="">-- Choose batch --</option>
                    @foreach($cohorts as $cohort)
                        <option value="{{ $cohort->id }}">{{ $cohort->name }} ({{ $cohort->code }})</option>
                    @endforeach
                </select>
            </div>

            <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:10px; margin-bottom:10px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label>Fee Title / Challan Type <span style="color:var(--red);">*</span></label>
                    <input name="fee_title" list="challanTypeList" value="{{ old('fee_title', 'Semester Tuition Fee') }}" required>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Fee Amount (PKR) <span style="color:var(--red);">*</span></label>
                    <input type="number" name="amount" min="1" step="0.01" placeholder="e.g. 65000" required>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label>Due Date</label>
                <input type="date" name="due_date" value="{{ now()->addDays(30)->toDateString() }}">
            </div>

            <button type="submit" class="btn" style="background:#2563eb; width:100%;">⚡ Assign Fee &amp; Generate Challans</button>
        </form>
    </section>

    <!-- 2. Dedicated Simple Fine Section -->
    <section class="card" id="fines" style="margin-bottom:0; border-top:4px solid #dc2626; background:linear-gradient(180deg, #fef2f2 0%, #ffffff 95px);">
        <h2 style="font-size:16px; font-weight:800; color:#991b1b; margin:0 0 4px 0;">⚖️ Fine (Simple Student Fine Entry)</h2>
        <p style="font-size:12px; color:var(--muted); margin:0 0 14px 0;">
            Enter or select a student (by Name or Roll No), add the fine amount, and write a short description.
        </p>

        <form method="POST" action="{{ route('tenant.finance.fines.quick') }}">
            @csrf
            <div class="form-group" style="margin-bottom:10px;">
                <label>Student Name or Roll Number <span style="color:var(--red);">*</span></label>
                <input name="student_lookup" list="studentLookupList" value="{{ old('student_lookup') }}" placeholder="Type Roll No (e.g. BSN-2025-0001) or Name" required>
                <datalist id="studentLookupList">
                    @foreach($students as $st)
                        @php $roll = $st->identifiers->firstWhere('type', 'roll_number')?->value ?? $st->user->username; @endphp
                        <option value="{{ $roll }}">{{ $st->user->name }} ({{ $roll }})</option>
                    @endforeach
                </datalist>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:10px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label>Fine Amount (PKR) <span style="color:var(--red);">*</span></label>
                    <input type="number" name="amount" min="1" step="0.01" value="{{ old('amount') }}" placeholder="e.g. 500" required>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Due Date</label>
                    <input type="date" name="due_date" value="{{ now()->addDays(14)->toDateString() }}">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label>Description / Reason <span style="color:var(--red);">*</span></label>
                <input name="description" value="{{ old('description') }}" placeholder="e.g. Late fee, Lab breakage, Library overdue fine" required>
            </div>

            <button type="submit" class="btn red" style="width:100%;">➕ Add Fine</button>
        </form>

        @if(isset($recentFines) && $recentFines->isNotEmpty())
            <div style="margin-top:14px; border-top:1px solid var(--line); padding-top:10px;">
                <div style="font-size:11.5px; font-weight:800; color:#475569; text-transform:uppercase; margin-bottom:6px;">Recent Fines ({{ $recentFines->count() }})</div>
                <div style="max-height:190px; overflow-y:auto;">
                    <table style="font-size:11.5px;">
                        <thead>
                            <tr>
                                <th>Student / Roll</th>
                                <th>Description</th>
                                <th>Fine</th>
                                <th>Challan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentFines as $fineItem)
                                @php
                                    $fineInv = $fineItem->invoice;
                                    $fineStu = $fineInv?->student;
                                    $fineRoll = $fineStu?->identifiers?->firstWhere('type', 'roll_number')?->value ?? ($fineStu?->user?->username ?? '—');
                                @endphp
                                <tr>
                                    <td><strong>{{ $fineStu?->user?->name ?? '—' }}</strong><br><small style="color:var(--muted)">{{ $fineRoll }}</small></td>
                                    <td>{{ $fineItem->description }}</td>
                                    <td style="font-weight:800; color:#b91c1c;">PKR {{ number_format((float) $fineItem->amount, 0) }}</td>
                                    <td>
                                        @if($fineInv)
                                            <a href="{{ route('tenant.finance.invoices.challan', $fineInv) }}" target="_blank" style="color:#1d4ed8; font-weight:700;">{{ $fineInv->invoice_number }} ↗</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
</div>

<script>
function toggleQuickScope() {
    const scope = document.getElementById('quickTargetScope').value;
    document.querySelectorAll('.scope-box').forEach(el => { el.style.display = 'none'; });
    const target = document.getElementById('scope_' + scope);
    if (target) { target.style.display = 'block'; }
}
function toggleNoticeCohort() {
    const audience = document.getElementById('noticeAudience').value;
    const box = document.getElementById('noticeCohortBox');
    if (box) { box.style.display = audience === 'cohort' ? 'block' : 'none'; }
}
</script>

<!-- SECTION 3: WEBSITE FEE NOTIFICATIONS + PAID CHALLAN UPLOADS QUEUE -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(380px, 1fr)); gap:18px; margin-bottom:20px;">
    <!-- Website Fee Notification Publisher -->
    <section class="card" id="fee-notifications" style="margin-bottom:0; border-top:4px solid #7c3aed; background:linear-gradient(180deg, #f5f3ff 0%, #ffffff 95px);">
        <h2 style="font-size:16px; font-weight:800; color:#4c1d95; margin:0 0 4px 0;">📢 Website Fee Notification (Student Portal Alert)</h2>
        <p style="font-size:12px; color:var(--muted); margin:0 0 12px 0;">
            Send an instant banner alert to all students (or unpaid students) across their portal dashboard and fee pages.
        </p>

        <form method="POST" action="{{ route('tenant.finance.notifications.store') }}" style="margin-bottom:14px;">
            @csrf
            <div style="display:grid; grid-template-columns:1.4fr 1fr; gap:8px; margin-bottom:8px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label>Notice Headline *</label>
                    <input name="title" placeholder="e.g. Semester Tuition Fee Due Reminder" required>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Who Sees This *</label>
                    <select name="audience" id="noticeAudience" onchange="toggleNoticeCohort()" required>
                        <option value="all">🌍 All Students</option>
                        <option value="unpaid">⚠️ Students With Unpaid Dues</option>
                        <option value="cohort">📚 Specific Batch / Cohort</option>
                    </select>
                </div>
            </div>
            <div class="form-group" id="noticeCohortBox" style="display:none; margin-bottom:8px;">
                <label>Select Batch / Cohort *</label>
                <select name="cohort_id">
                    <option value="">-- Choose batch --</option>
                    @foreach($cohorts as $cohort)
                        <option value="{{ $cohort->id }}">{{ $cohort->name }} ({{ $cohort->code }})</option>
                    @endforeach
                </select>
            </div>
            <div style="display:grid; grid-template-columns:1.6fr 1fr; gap:8px; margin-bottom:8px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label>Notification Message *</label>
                    <input name="message" placeholder="Deposit your challan or pay via installments and upload proof on My Fees." required>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Due Date (optional)</label>
                    <input type="date" name="due_date">
                </div>
            </div>
            <button type="submit" class="btn" style="background:#7c3aed; width:100%;">📢 Publish Fee Notification to Website</button>
        </form>

        @if($feeNotifications->isNotEmpty())
            <div style="border-top:1px solid #e2e8f0; padding-top:10px; max-height:220px; overflow-y:auto;">
                <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--muted); margin-bottom:6px;">Published Website Fee Notices</div>
                @foreach($feeNotifications as $notice)
                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:7px; padding:8px 10px; margin-bottom:6px; display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                        <div style="font-size:11.5px;">
                            <div style="font-weight:700; color:var(--ink);">
                                {{ $notice->title }}
                                @if($notice->is_active)
                                    <span class="badge badge-paid" style="margin-left:4px;">LIVE</span>
                                @else
                                    <span class="badge" style="background:#e2e8f0; color:#475569; margin-left:4px;">PAUSED</span>
                                @endif
                            </div>
                            <div style="color:#475569; margin-top:2px;">{{ $notice->message }}</div>
                            <div style="color:var(--muted); font-size:10.5px; margin-top:2px;">
                                Target: {{ $notice->audience === 'all' ? 'All Students' : ($notice->audience === 'unpaid' ? 'Unpaid Dues Only' : ($notice->cohort?->name ?? 'Batch')) }}
                                @if($notice->due_date) &bull; Due: {{ $notice->due_date->format('d M Y') }} @endif
                            </div>
                        </div>
                        <div style="display:flex; gap:4px; flex-shrink:0;">
                            <form method="POST" action="{{ route('tenant.finance.notifications.toggle', $notice) }}">
                                @csrf
                                <button type="submit" class="btn sm gray" style="padding:3px 7px; font-size:10px;">{{ $notice->is_active ? 'Pause' : 'Activate' }}</button>
                            </form>
                            <form method="POST" action="{{ route('tenant.finance.notifications.destroy', $notice) }}" onsubmit="return confirm('Delete this notification?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn sm red" style="padding:3px 7px; font-size:10px;">✕</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Uploaded Paid Challan Verification Queue -->
    <section class="card" id="uploaded-proofs" style="margin-bottom:0; border-top:4px solid #16a34a; background:linear-gradient(180deg, #ecfdf5 0%, #ffffff 95px);">
        <h2 style="font-size:16px; font-weight:800; color:#14532d; margin:0 0 4px 0;">
            📤 Student Paid Challan Uploads ({{ $pendingProofChallans->where('status', 'proof_uploaded')->count() }} Pending)
        </h2>
        <p style="font-size:12px; color:var(--muted); margin:0 0 12px 0;">
            Review bank challan photos or PDFs uploaded by students. Approving automatically records the payment receipt and updates remaining dues.
        </p>

        @forelse($pendingProofChallans as $upload)
            <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:10px 12px; margin-bottom:8px;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; flex-wrap:wrap;">
                    <div>
                        <div style="font-size:12.5px; font-weight:800; color:#0f172a;">
                            {{ $upload->student?->user?->name ?? 'Student' }}
                            <span style="font-weight:500; color:var(--muted);">({{ $upload->student?->user?->username }})</span>
                        </div>
                        <div style="font-size:11.5px; color:#334155; margin-top:2px;">
                            Voucher: <strong>{{ $upload->voucher_number }}</strong> (Inv: {{ $upload->invoice?->invoice_number }})
                            &bull; Claimed: <strong style="color:#15803d;">PKR {{ number_format((float)$upload->amount_to_pay, 2) }}</strong>
                        </div>
                        <div style="font-size:11px; color:var(--muted); margin-top:2px;">
                            Uploaded: {{ $upload->proof_uploaded_at?->format('d M Y h:i A') ?? 'Recently' }}
                            @if($upload->proof_reference) &bull; Ref: <strong>{{ $upload->proof_reference }}</strong> @endif
                        </div>
                        @if($upload->status === 'rejected')
                            <div style="font-size:11px; color:#b91c1c; margin-top:3px;">Rejected: {{ $upload->rejection_reason }}</div>
                        @endif
                    </div>
                    <div>
                        @if($upload->proof_file_path)
                            <a href="{{ route('tenant.finance.installment-challans.proof', $upload) }}" target="_blank" class="btn sm" style="background:#0f172a; padding:5px 9px; font-size:11px;">
                                🖼️ View Pic / PDF
                            </a>
                        @endif
                    </div>
                </div>

                @if($upload->status === 'proof_uploaded')
                    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-top:8px; padding-top:8px; border-top:1px dashed #cbd5e1;">
                        <form method="POST" action="{{ route('tenant.finance.installment-challans.approve', $upload) }}" style="display:flex; gap:5px; align-items:center; flex:1;">
                            @csrf
                            <input type="number" name="approved_amount" step="0.01" min="0.01" max="{{ max(0.01, (float)$upload->invoice?->balance) }}" value="{{ $upload->amount_to_pay }}" style="width:110px; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11.5px;" required>
                            <button type="submit" class="btn green sm" style="padding:5px 10px; font-size:11px;">✅ Approve &amp; Record Paid</button>
                        </form>
                        <form method="POST" action="{{ route('tenant.finance.installment-challans.reject', $upload) }}" style="display:flex; gap:4px; align-items:center;">
                            @csrf
                            <input name="rejection_reason" placeholder="Reason if invalid" required style="width:130px; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                            <button type="submit" class="btn red sm" style="padding:5px 9px; font-size:11px;">❌ Reject</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div style="text-align:center; padding:26px 12px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:8px; color:var(--muted); font-size:12px;">
                No pending paid challan uploads right now. When students upload a photo or PDF from <strong>My Fees</strong>, it appears here for verification.
            </div>
        @endforelse
    </section>
</div>

<!-- SECTION 4: Invoices, Challans & Payments Ledger -->
<section class="card" id="invoices">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div>
            <h2 style="font-size:16px; font-weight:700; margin:0; color:var(--ink);">Student Challans, Invoices & Collections</h2>
            <div style="font-size:12px; color:var(--muted);">Filter by student, roll number, invoice #, cohort, or payment status</div>
        </div>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            @php $activeStatus = $financeFilters['status'] ?? ''; @endphp
            <a href="{{ route('tenant.finance.index', request()->except('status', 'page')) }}" class="btn sm {{ $activeStatus === '' ? '' : 'gray' }}">All ({{ $financeAnalytics['invoice_count'] }})</a>
            <a href="{{ route('tenant.finance.index', array_merge(request()->except('page'), ['status' => 'unpaid'])) }}" class="btn sm {{ $activeStatus === 'unpaid' ? '' : 'gray' }}" style="{{ $activeStatus === 'unpaid' ? 'background:#b45309;' : '' }}">Unpaid / Partial ({{ $financeAnalytics['unpaid'] + $financeAnalytics['partial'] }})</a>
            <a href="{{ route('tenant.finance.index', array_merge(request()->except('page'), ['status' => 'overdue'])) }}" class="btn sm {{ $activeStatus === 'overdue' ? 'red' : 'gray' }}">Overdue ({{ $financeAnalytics['overdue'] }})</a>
            <a href="{{ route('tenant.finance.index', array_merge(request()->except('page'), ['status' => 'paid'])) }}" class="btn sm {{ $activeStatus === 'paid' ? 'green' : 'gray' }}">Paid ({{ $financeAnalytics['fully_paid'] }})</a>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('tenant.finance.index') }}" class="grid-form" style="background:#f8fafc; padding:14px; border-radius:8px; border:1px solid var(--line); margin-bottom:18px;">
        @if($activeStatus)<input type="hidden" name="status" value="{{ $activeStatus }}">@endif
        <div class="form-group">
            <label>Student Name, Roll or Invoice #</label>
            <input name="search" value="{{ $financeFilters['search'] ?? '' }}" placeholder="Search name, roll no, or NEX-...">
        </div>
        <div class="form-group">
            <label>Cohort / Batch</label>
            <select name="cohort_id">
                <option value="">All cohorts</option>
                @foreach($cohorts as $cohort)
                    <option value="{{ $cohort->id }}" @selected(($financeFilters['cohort_id'] ?? '') == $cohort->id)>{{ $cohort->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Semester</label>
            <select name="academic_term_id">
                <option value="">All semesters</option>
                @foreach($academicTerms as $term)
                    <option value="{{ $term->id }}" @selected(($financeFilters['academic_term_id'] ?? '') == $term->id)>
                        {{ $term->program?->code ?? $term->program?->name ?? 'Program' }} · Semester {{ $term->semester_number }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Class &amp; Section</label>
            <select name="academic_class_id">
                <option value="">All classes</option>
                @foreach($academicClasses as $class)
                    <option value="{{ $class->id }}" @selected(($financeFilters['academic_class_id'] ?? '') == $class->id)>
                        {{ $class->class_code }} — {{ $class->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Academic Session</label>
            <select name="academic_session_id">
                <option value="">All sessions</option>
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}" @selected(($financeFilters['academic_session_id'] ?? '') == $session->id)>{{ $session->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>From Date</label>
            <input type="date" name="from" value="{{ request('from') }}">
        </div>
        <div class="form-group">
            <label>To Date</label>
            <input type="date" name="to" value="{{ request('to') }}">
        </div>
        <div style="display:flex; gap:8px; align-items:flex-end;">
            <button type="submit" class="btn sm" style="height:38px;">Apply Filters</button>
            <a href="{{ route('tenant.finance.index') }}" class="btn gray sm" style="height:38px; display:inline-flex; align-items:center;">Clear</a>
        </div>
    </form>

    <!-- Invoices Table -->
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Challan / Invoice #</th>
                    <th>Student Details</th>
                    <th>Issue / Due Date</th>
                    <th>Billed (PKR)</th>
                    <th>Paid (PKR)</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Official Challan</th>
                    <th>Record Payment / Fine / Refund</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                <tr>
                    <td style="font-weight:700;">
                        {{ $invoice->invoice_number }}
                        @if($invoice->challan_type)
                            <div class="table-sub" style="color:var(--blue); font-weight:700;">{{ $invoice->challan_type }}</div>
                        @endif
                        @if($invoice->installment)
                            <div class="table-sub">{{ $invoice->installment->label }}</div>
                        @endif
                    </td>
                    <td>
                        <strong style="color:var(--ink);">{{ $invoice->student->user->name }}</strong>
                        <div class="table-sub">Roll: {{ $invoice->student->user->username }} &bull; {{ $invoice->student->cohort->name ?? 'Cohort' }}</div>
                    </td>
                    <td>
                        {{ $invoice->issue_date->format('d M Y') }}
                        <div class="table-sub" style="color:{{ $invoice->due_date->lt(today()) && $invoice->balance > 0 ? 'var(--red)' : 'var(--muted)' }}; font-weight:{{ $invoice->due_date->lt(today()) && $invoice->balance > 0 ? '700' : 'normal' }};">
                            Due: {{ $invoice->due_date->format('d M Y') }}
                        </div>
                    </td>
                    <td>
                        PKR {{ number_format((float)$invoice->total_amount, 2) }}
                        @if((float)$invoice->discount_amount > 0)
                            <div class="table-sub" style="color:var(--green);">-PKR {{ number_format((float)$invoice->discount_amount, 2) }} (Waiver)</div>
                        @endif
                        @if((float)$invoice->fine_amount > 0)
                            <div class="table-sub" style="color:var(--red);">+PKR {{ number_format((float)$invoice->fine_amount, 2) }} (Fine)</div>
                        @endif
                    </td>
                    <td style="color:var(--green); font-weight:600;">
                        PKR {{ number_format($invoice->paid_amount, 2) }}
                    </td>
                    <td style="font-weight:700; color:{{ $invoice->balance > 0 ? 'var(--red)' : 'var(--green)' }};">
                        PKR {{ number_format($invoice->balance, 2) }}
                    </td>
                    <td>
                        @if($invoice->status === 'paid')
                            <span class="badge badge-paid">PAID</span>
                        @elseif($invoice->status === 'partial')
                            <span class="badge badge-partial">PARTIAL</span>
                        @else
                            <span class="badge badge-unpaid">UNPAID</span>
                        @endif

                        @if($invoice->due_date->lt(today()) && $invoice->balance > 0)
                            <div style="margin-top:3px;"><span class="badge badge-overdue">OVERDUE</span></div>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column; gap:4px;">
                            <a href="{{ route('tenant.finance.invoices.challan', $invoice) }}" target="_blank" class="btn sm" style="background:#0f172a; padding:4px 8px; font-size:11px; text-align:center;">
                                🖨️ View Challan
                            </a>
                            <a href="{{ route('tenant.finance.invoices.challan', ['invoice' => $invoice, 'pdf' => 1]) }}" class="btn sm gray" style="padding:4px 8px; font-size:11px; text-align:center;">
                                📥 PDF Download
                            </a>
                            <a href="{{ route('tenant.finance.students.ledger', $invoice->student_id) }}" class="btn sm" style="background:#1e40af; padding:4px 8px; font-size:11px; text-align:center;">
                                📜 Payment Route
                            </a>
                            <a href="{{ \App\Support\WhatsAppHelper::feeChallanLink($invoice, $layoutCollege->name ?? 'Demo Nursing College') }}" target="_blank" class="btn sm green" style="padding:4px 8px; font-size:11px; text-align:center; background:#16a34a;" title="Send 1-Click WhatsApp Fee Reminder">
                                📲 WhatsApp Alert
                            </a>
                        </div>
                    </td>
                    <td style="min-width:250px;">
                        <details style="margin-bottom:6px;">
                            <summary style="font-size:11.5px; font-weight:700; color:#475569; cursor:pointer;">✏️ Edit Challan Type / Bank A/C</summary>
                            <form method="POST" action="{{ route('tenant.finance.invoices.update', $invoice) }}" class="inline-action-box">
                                @csrf
                                @method('PATCH')
                                <div style="margin-bottom:5px;">
                                    <input name="challan_type" list="challanTypeList" value="{{ $invoice->challan_type }}" placeholder="Challan Type (e.g. Exam Fee Challan)" style="width:100%; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                </div>
                                <div style="display:flex; gap:4px; margin-bottom:5px;">
                                    <input name="bank_name" value="{{ $invoice->bank_name }}" placeholder="Bank Name (optional)" style="flex:1; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                    <input type="date" name="due_date" value="{{ $invoice->due_date->format('Y-m-d') }}" style="flex:1; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                </div>
                                <div style="display:flex; gap:4px; margin-bottom:5px;">
                                    <input name="account_number" value="{{ $invoice->account_number }}" placeholder="A/C Number override" style="flex:1.2; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                    <input name="branch_code" value="{{ $invoice->branch_code }}" placeholder="Branch" style="flex:0.8; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                </div>
                                <div style="margin-bottom:5px;">
                                    <input name="notes" value="{{ $invoice->notes }}" placeholder="Custom remarks on challan..." style="width:100%; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                </div>
                                <button type="submit" class="btn sm" style="width:100%; padding:5px; font-size:11px;">Save Challan Changes</button>
                            </form>
                        </details>

                        @if($invoice->balance > 0)
                            <!-- Record Payment Form -->
                            <details style="margin-bottom:6px;">
                                <summary style="font-size:11.5px; font-weight:700; color:var(--blue); cursor:pointer;">+ Record Payment</summary>
                                <form method="POST" action="{{ route('tenant.finance.payments.store', $invoice) }}" class="inline-action-box">
                                    @csrf
                                    <div style="margin-bottom:6px;">
                                        <input type="number" name="amount" min="0.01" max="{{ $invoice->balance }}" step="0.01" value="{{ $invoice->balance }}" placeholder="Amount (PKR)" required style="width:100%; padding:6px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px;">
                                    </div>
                                    <div style="display:flex; gap:4px; margin-bottom:6px;">
                                        <select name="payment_method" required style="flex:1; padding:6px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                            <option value="bank_transfer">Bank transfer</option>
                                            <option value="cash">Cash counter</option>
                                            <option value="cheque">Cheque / Pay order</option>
                                            <option value="online">Online deposit</option>
                                            <option value="other">Other</option>
                                        </select>
                                        <input name="reference" placeholder="Ref / Slip #" style="flex:1; padding:6px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                    </div>
                                    <button type="submit" class="btn green sm" style="width:100%; padding:5px; font-size:11px;">Save Receipt</button>
                                </form>
                            </details>

                            <!-- Custom Installment Challan Generator -->
                            <details style="margin-bottom:6px;">
                                <summary style="font-size:11.5px; font-weight:700; color:#7c3aed; cursor:pointer;">✂️ Issue Custom Installment Challan</summary>
                                <form method="POST" action="{{ route('tenant.finance.installment-challans.store', $invoice) }}" class="inline-action-box">
                                    @csrf
                                    <div style="margin-bottom:5px; font-size:10.5px; color:#475569;">
                                        Balance: <strong>PKR {{ number_format($invoice->balance, 2) }}</strong>
                                    </div>
                                    <div style="display:flex; gap:4px; margin-bottom:5px;">
                                        <input type="number" name="amount_to_pay" min="0.01" max="{{ $invoice->balance }}" step="0.01" value="{{ round($invoice->balance / 2, 2) }}" placeholder="Pay Now PKR" required style="flex:1; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                        <input name="installment_label" placeholder="Label (e.g. 1st Inst)" style="flex:1; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                    </div>
                                    <button type="submit" class="btn sm" style="background:#7c3aed; width:100%; padding:5px; font-size:11px;">Generate Partial Challan</button>
                                </form>
                            </details>

                            <!-- Add Late Fine Form -->
                            <details style="margin-bottom:6px;">
                                <summary style="font-size:11.5px; font-weight:700; color:var(--orange); cursor:pointer;">+ Add Fine / Late Surcharge</summary>
                                <form method="POST" action="{{ route('tenant.finance.fines.store', $invoice) }}" class="inline-action-box">
                                    @csrf
                                    <div style="display:flex; gap:4px; margin-bottom:6px;">
                                        <input type="number" name="amount" min="1" step="0.01" placeholder="Fine PKR" required style="width:80px; padding:6px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                        <input name="description" placeholder="Reason (e.g. Late fee)" required style="flex:1; padding:6px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                                    </div>
                                    <button type="submit" class="btn sm" style="background:var(--orange); width:100%; padding:5px; font-size:11px;">Apply Fine</button>
                                </form>
                            </details>
                        @endif

                        @foreach($invoice->installmentChallans as $ic)
                            <div style="background:#eff6ff; border:1px solid #bfdbfe; padding:4px 8px; border-radius:4px; font-size:10.5px; margin-bottom:4px;">
                                <strong>{{ $ic->voucher_number }}</strong> &bull; Pay Now: <strong>PKR {{ number_format((float)$ic->amount_to_pay, 2) }}</strong>
                                <div class="table-sub">Rem After: PKR {{ number_format((float)$ic->remaining_after_payment, 2) }} &bull; {{ strtoupper(str_replace('_', ' ', $ic->status)) }}</div>
                                <div style="display:flex; gap:6px; margin-top:2px;">
                                    <a href="{{ route('tenant.finance.installment-challans.challan', $ic) }}" target="_blank" style="color:#1d4ed8; font-weight:700; font-size:10px; text-decoration:underline;">Print Challan</a>
                                    <a href="{{ route('tenant.finance.installment-challans.challan', ['installmentChallan' => $ic, 'pdf' => 1]) }}" style="color:#0f172a; font-weight:700; font-size:10px; text-decoration:underline;">PDF</a>
                                    @if($ic->proof_file_path)
                                        <a href="{{ route('tenant.finance.installment-challans.proof', $ic) }}" target="_blank" style="color:#15803d; font-weight:700; font-size:10px; text-decoration:underline;">Proof</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        <!-- Payment Receipts -->
                        @foreach($invoice->payments as $payment)
                            <div style="background:#f1f5f9; padding:4px 8px; border-radius:4px; font-size:10.5px; margin-bottom:4px;">
                                <strong>{{ $payment->receipt_number }}</strong> &bull; PKR {{ number_format((float)$payment->amount, 2) }}
                                <div class="table-sub">{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }} &bull; {{ $payment->received_at?->format('d M Y') }}</div>

                                @php
                                    $refundReserved = $payment->refunds->whereIn('status', ['pending', 'approved'])->sum('amount');
                                    $refundAvailable = max(0, round((float)$payment->amount - (float)$refundReserved, 2));
                                @endphp

                                @if($refundAvailable > 0)
                                    <details style="margin-top:3px;">
                                        <summary style="color:#b91c1c; font-size:10px; cursor:pointer;">Request Refund</summary>
                                        <form method="POST" action="{{ route('tenant.finance.refunds.store', $payment) }}" style="margin-top:4px;">
                                            @csrf
                                            <input type="number" name="amount" min="0.01" max="{{ $refundAvailable }}" step="0.01" placeholder="Amount (Max {{ $refundAvailable }})" required style="width:100%; padding:4px; font-size:10px; border:1px solid #cbd5e1; border-radius:3px; margin-bottom:3px;">
                                            <input name="reason" placeholder="Refund reason" required style="width:100%; padding:4px; font-size:10px; border:1px solid #cbd5e1; border-radius:3px; margin-bottom:3px;">
                                            <button type="submit" class="btn red sm" style="width:100%; padding:3px; font-size:10px;">Submit Refund</button>
                                        </form>
                                    </details>
                                @endif

                                @foreach($payment->refunds as $refund)
                                    <div style="margin-top:2px; font-size:9.5px; color:#b91c1c;">
                                        Refund #{{ $refund->id }}: PKR {{ number_format((float)$refund->amount, 2) }} ({{ ucfirst($refund->status) }})
                                        @if($refund->status === 'pending' && auth('tenant')->user()->hasRole('college_admin'))
                                            <form method="POST" action="{{ route('tenant.finance.refunds.decision', $refund) }}" style="display:inline-flex; gap:3px; margin-top:2px;">
                                                @csrf
                                                <button type="submit" name="decision" value="approved" class="btn green sm" style="padding:1px 5px; font-size:9px;">Approve</button>
                                                <button type="submit" name="decision" value="rejected" class="btn red sm" style="padding:1px 5px; font-size:9px;">Reject</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align:center; padding:30px; color:var(--muted);">No invoices or challans matching filter criteria.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px;">{{ $invoices->links() }}</div>
</section>

<!-- SECTION 3: Assign Fee Structure (Single Student OR Whole Batch) -->
<section class="card" id="assign">
    <div style="border-bottom:1px solid var(--line); padding-bottom:12px; margin-bottom:16px;">
        <h2 style="font-size:16px; font-weight:700; margin:0; color:var(--ink);">Assign Fee Structure & Generate Challans</h2>
        <div style="font-size:12px; color:var(--muted);">Assign to an entire Batch / Cohort in 1 click, or assign to an individual student. Installment challans and scholarships are computed automatically.</div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:20px;">
        <!-- Bulk Batch Assignment -->
        <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:16px;">
            <h3 style="font-size:14px; font-weight:800; color:#1e40af; margin:0 0 6px 0;">⚡ Bulk Assign to Entire Batch / Cohort</h3>
            <p style="font-size:12px; color:#3b82f6; margin:0 0 12px 0;">Generates challans for all active students in the selected batch at once (skips already-assigned students).</p>
            <form method="POST" action="{{ route('tenant.finance.assignments.bulk') }}" onsubmit="return confirm('Generate installment fee challans for every active student in this batch?')">
                @csrf
                <div class="form-group" style="margin-bottom:10px;">
                    <label>Select Batch / Cohort <span style="color:var(--red);">*</span></label>
                    <select name="cohort_id" required>
                        <option value="">-- Choose batch / cohort --</option>
                        @foreach($cohorts as $cohort)
                            <option value="{{ $cohort->id }}">{{ $cohort->name }} ({{ $cohort->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:10px;">
                    <label>Select Fee Structure <span style="color:var(--red);">*</span></label>
                    <select name="fee_structure_id" required>
                        <option value="">-- Choose fee structure --</option>
                        @foreach($structures as $structure)
                            @if($structure->status === 'active')
                                <option value="{{ $structure->id }}">{{ $structure->name }} ({{ $structure->code }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:10px;">
                    <label>Academic Session</label>
                    <select name="academic_session_id">
                        <option value="">Use structure's default session</option>
                        @foreach($sessions as $session)
                            <option value="{{ $session->id }}">{{ $session->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label>Challan Type (Optional)</label>
                    <input name="challan_type" list="challanTypeList" placeholder="Default: {{ $challanSetting->default_challan_type ?? 'Semester Tuition Fee Challan' }}">
                </div>
                <button type="submit" class="btn" style="background:#1d4ed8; width:100%;">⚡ Assign to Whole Batch & Generate Challans</button>
            </form>
        </div>

        <!-- Single Student Assignment -->
        <div style="background:#f8fafc; border:1px solid var(--line); border-radius:10px; padding:16px;">
            <h3 style="font-size:14px; font-weight:800; color:var(--ink); margin:0 0 6px 0;">🎓 Assign to Individual Student</h3>
            <p style="font-size:12px; color:var(--muted); margin:0 0 12px 0;">Use this for late admissions or custom student fee assignments.</p>
            <form method="POST" action="{{ route('tenant.finance.assignments.store') }}">
                @csrf
                <div class="form-group" style="margin-bottom:10px;">
                    <label>Select Student <span style="color:var(--red);">*</span></label>
                    <select name="student_id" required>
                        <option value="">-- Choose student --</option>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">{{ $st->user->name }} ({{ $st->user->username }}) - {{ $st->program->name ?? 'Program' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:10px;">
                    <label>Select Fee Structure <span style="color:var(--red);">*</span></label>
                    <select name="fee_structure_id" required>
                        <option value="">-- Choose fee structure --</option>
                        @foreach($structures as $structure)
                            @if($structure->status === 'active')
                                <option value="{{ $structure->id }}">{{ $structure->name }} ({{ $structure->code }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:10px;">
                    <label>Academic Session</label>
                    <select name="academic_session_id">
                        <option value="">Use structure's default session</option>
                        @foreach($sessions as $session)
                            <option value="{{ $session->id }}">{{ $session->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label>Challan Type (Optional)</label>
                    <input name="challan_type" list="challanTypeList" placeholder="Default: {{ $challanSetting->default_challan_type ?? 'Semester Tuition Fee Challan' }}">
                </div>
                <button type="submit" class="btn" style="width:100%;">Assign Fee & Generate Student Challan</button>
            </form>
        </div>
    </div>
</section>

<datalist id="challanTypeList">
    <option value="Semester Tuition Fee Challan">
    <option value="Admission Fee Challan">
    <option value="Examination Fee Challan">
    <option value="Clinical & Hospital Training Challan">
    <option value="Hostel & Mess Challan">
    <option value="Library / Fine Challan">
</datalist>

<!-- SECTION: Editable Bank Account & Challan Settings -->
<section class="card" id="challan-settings">
    <div style="border-bottom:1px solid var(--line); padding-bottom:12px; margin-bottom:16px;">
        <h2 style="font-size:16px; font-weight:700; margin:0; color:var(--ink);">🏦 Bank Account &amp; Challan Print Settings</h2>
        <div style="font-size:12px; color:var(--muted);">Customize the Bank Name, Account Title, Account Number, Branch Code, IBAN, Default Challan Type, Late Fee, and Instructions printed on every 3-copy fee challan.</div>
    </div>

    <form method="POST" action="{{ route('tenant.finance.challan-settings.update') }}">
        @csrf
        <div class="grid-form">
            <div class="form-group">
                <label>Default Challan Type <span style="color:var(--red);">*</span></label>
                <input name="default_challan_type" list="challanTypeList" value="{{ $challanSetting->default_challan_type ?? 'Semester Tuition Fee Challan' }}" required>
            </div>
            <div class="form-group">
                <label>Bank Name <span style="color:var(--red);">*</span></label>
                <input name="bank_name" value="{{ $challanSetting->bank_name ?? 'National Bank of Pakistan (NBP)' }}" required>
            </div>
            <div class="form-group">
                <label>Account Title</label>
                <input name="account_title" value="{{ $challanSetting->account_title ?? (($layoutCollege->name ?? 'College').' - Fees') }}" placeholder="e.g. Demo Nursing College - Fees">
            </div>
            <div class="form-group">
                <label>Account Number <span style="color:var(--red);">*</span></label>
                <input name="account_number" value="{{ $challanSetting->account_number ?? '0142-0045892103' }}" required>
            </div>
            <div class="form-group">
                <label>Branch Code</label>
                <input name="branch_code" value="{{ $challanSetting->branch_code ?? '0142' }}" placeholder="e.g. 0142">
            </div>
            <div class="form-group">
                <label>IBAN (Optional)</label>
                <input name="iban" value="{{ $challanSetting->iban ?? '' }}" placeholder="PK00NBPA0142000045892103">
            </div>
            <div class="form-group">
                <label>After Due Date Late Fee (PKR) <span style="color:var(--red);">*</span></label>
                <input type="number" name="late_fee_amount" min="0" step="0.01" value="{{ $challanSetting->late_fee_amount ?? 500 }}" required>
            </div>
        </div>
        <div class="form-group" style="margin-bottom:14px;">
            <label>Challan Print Instructions (One line per bullet)</label>
            <textarea name="instructions" rows="3" style="width:100%;padding:9px 12px;border:1px solid var(--line);border-radius:7px;font-size:13px;">{{ $challanSetting->instructions ?? "Payment can be deposited at any online branch of the designated bank.\nFee once deposited is non-refundable and non-transferable.\nBank stamp & cashier signature are compulsory on all copies." }}</textarea>
        </div>
        <button type="submit" class="btn">💾 Save Bank &amp; Challan Settings</button>
    </form>
</section>

<!-- SECTION 2: Create Fee Structure -->
<section class="card" id="structures">
    <div style="border-bottom:1px solid var(--line); padding-bottom:12px; margin-bottom:16px;">
        <h2 style="font-size:16px; font-weight:700; margin:0; color:var(--ink);">Fee Structure Builder & Installments</h2>
        <div style="font-size:12px; color:var(--muted);">Define comprehensive fee packages with itemized heads and installment percentage schedules (must sum to 100%).</div>
    </div>

    <form method="POST" action="{{ route('tenant.finance.structures.store') }}">
        @csrf
        <div class="grid-form">
            <div class="form-group">
                <label>Structure Code <span style="color:var(--red);">*</span></label>
                <input name="code" placeholder="e.g. BSN-GEN-2025" required>
            </div>
            <div class="form-group">
                <label>Structure Name <span style="color:var(--red);">*</span></label>
                <input name="name" placeholder="e.g. BS Nursing Semester 1 Package" required>
            </div>
            <div class="form-group">
                <label>Target Program</label>
                <select name="program_id">
                    <option value="">All programs</option>
                    @foreach(\App\Models\Program::orderBy('name')->get() as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Target Cohort</label>
                <select name="cohort_id">
                    <option value="">All cohorts</option>
                    @foreach($cohorts as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Academic Session</label>
                <select name="academic_session_id">
                    <option value="">Not restricted</option>
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}">{{ $session->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Effective From</label>
                <input type="date" name="effective_from">
            </div>
        </div>

        <h3 style="font-size:14px; font-weight:700; color:var(--ink); margin:16px 0 8px 0;">Itemized Fee Components</h3>
        <div id="feeItems" style="margin-bottom:12px;">
            <div class="action-row fee-item" style="margin-bottom:8px;">
                <select name="items[0][fee_head_id]" required style="flex:2; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
                    <option value="">-- Select fee category --</option>
                    @foreach($heads as $head)
                        <option value="{{ $head->id }}">{{ $head->name }} ({{ $head->code }})</option>
                    @endforeach
                </select>
                <input type="number" name="items[0][amount]" min="0.01" step="0.01" placeholder="Amount (PKR)" required style="flex:1; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
            </div>
        </div>
        <button type="button" onclick="addFeeItem()" class="btn sm gray" style="margin-bottom:16px;">+ Add Another Fee Component</button>

        <h3 style="font-size:14px; font-weight:700; color:var(--ink); margin:16px 0 4px 0;">Installment Schedule</h3>
        <p style="font-size:12px; color:var(--muted); margin:0 0 10px 0;">Installment percentages must sum to exactly 100%. Example: 50% & 50%, or 40%, 30%, 30%.</p>
        <div id="installments" style="margin-bottom:12px;">
            <div class="action-row installment" style="margin-bottom:8px;">
                <input name="installments[0][label]" value="First Installment" placeholder="Installment Title" required style="flex:2; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
                <input type="date" name="installments[0][due_date]" style="flex:1; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
                <input type="number" name="installments[0][percentage]" min="0.01" max="100" step="0.01" value="100" placeholder="%" required style="flex:1; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
            </div>
        </div>
        <button type="button" onclick="addInstallment()" class="btn sm gray" style="margin-bottom:16px;">+ Add Installment Split</button>

        <div>
            <button type="submit" class="btn">Save Fee Structure</button>
        </div>
    </form>

    <div style="margin-top:24px; border-top:1px solid var(--line); padding-top:16px;">
        <h3 style="font-size:14px; font-weight:700; color:var(--ink); margin-bottom:10px;">Active Fee Structures</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Structure Name</th>
                        <th>Program / Cohort</th>
                        <th>Fee Components</th>
                        <th>Installment Plan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($structures as $structure)
                    <tr>
                        <td style="font-weight:700;">{{ $structure->code }}</td>
                        <td>{{ $structure->name }}</td>
                        <td>{{ $structure->program->name ?? 'All Programs' }} &bull; {{ $structure->cohort->name ?? 'All Cohorts' }}</td>
                        <td>
                            @php $tot = $structure->items->sum('amount'); @endphp
                            <strong>PKR {{ number_format($tot, 2) }}</strong>
                            <div class="table-sub">
                                @foreach($structure->items as $it)
                                    {{ $it->feeHead->name ?? 'Item' }}: {{ number_format($it->amount, 0) }}@if(!$loop->last), @endif
                                @endforeach
                            </div>
                        </td>
                        <td>
                            @foreach($structure->installments as $ins)
                                <span class="badge" style="background:#e0f2fe; color:#0369a1;">{{ $ins->label }}: {{ $ins->percentage }}%</span>
                            @endforeach
                        </td>
                        <td><span class="badge badge-paid">{{ ucfirst($structure->status) }}</span></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- SECTION 1: Fee Heads / Categories -->
<section class="card" id="heads">
    <div style="border-bottom:1px solid var(--line); padding-bottom:12px; margin-bottom:16px;">
        <h2 style="font-size:16px; font-weight:700; margin:0; color:var(--ink);">Fee Categories (Fee Heads)</h2>
        <div style="font-size:12px; color:var(--muted);">Maintain standard chart of fee heads (Tuition, Admission, Clinical Training, Lab, Library, Examination).</div>
    </div>

    <form method="POST" action="{{ route('tenant.finance.heads.store') }}" style="margin-bottom:20px;">
        @csrf
        <div class="grid-form">
            <div class="form-group">
                <label>Category Code <span style="color:var(--red);">*</span></label>
                <input name="code" placeholder="e.g. CLINICAL_FEE" required>
            </div>
            <div class="form-group">
                <label>Category Name <span style="color:var(--red);">*</span></label>
                <input name="name" placeholder="e.g. Hospital Clinical Training Fee" required>
            </div>
            <div class="form-group">
                <label>Mandatory?</label>
                <select name="is_mandatory">
                    <option value="1">Yes (Mandatory for all students)</option>
                    <option value="0">No (Optional / Ancillary)</option>
                </select>
            </div>
            <div class="form-group" style="grid-column: span 2;">
                <label>Description</label>
                <input name="description" placeholder="Brief note explaining the fee head purpose...">
            </div>
        </div>
        <button type="submit" class="btn sm">Create Fee Category</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Category Name</th>
                    <th>Mandatory</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                @foreach($heads as $head)
                <tr>
                    <td style="font-weight:700;">{{ $head->code }}</td>
                    <td>{{ $head->name }}</td>
                    <td>
                        @if($head->is_mandatory)
                            <span class="badge badge-paid">Yes</span>
                        @else
                            <span class="badge" style="background:#f1f5f9; color:#475569;">No</span>
                        @endif
                    </td>
                    <td style="color:var(--muted);">{{ $head->description ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<!-- SECTION 5: Analytics and Reports Partial -->
@include('admin.finance.analytics')

@endsection

@push('scripts')
<script>
let feeIndex = 1;
let installmentIndex = 1;

function addFeeItem() {
    const container = document.getElementById('feeItems');
    const row = document.createElement('div');
    row.className = 'action-row fee-item';
    row.style.marginBottom = '8px';
    row.innerHTML = `
        <select name="items[${feeIndex}][fee_head_id]" required style="flex:2; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
            <option value="">-- Select fee category --</option>
            @foreach($heads as $head)
                <option value="{{ $head->id }}">{{ $head->name }} ({{ $head->code }})</option>
            @endforeach
        </select>
        <input type="number" name="items[${feeIndex}][amount]" min="0.01" step="0.01" placeholder="Amount (PKR)" required style="flex:1; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
        <button type="button" class="btn red sm" onclick="this.parentElement.remove()" style="padding:6px 10px;">✕</button>
    `;
    container.appendChild(row);
    feeIndex++;
}

function addInstallment() {
    const container = document.getElementById('installments');
    const row = document.createElement('div');
    row.className = 'action-row installment';
    row.style.marginBottom = '8px';
    row.innerHTML = `
        <input name="installments[${installmentIndex}][label]" placeholder="Installment Title (e.g. 2nd Installment)" required style="flex:2; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
        <input type="date" name="installments[${installmentIndex}][due_date]" style="flex:1; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
        <input type="number" name="installments[${installmentIndex}][percentage]" min="0.01" max="100" step="0.01" placeholder="%" required style="flex:1; padding:8px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px;">
        <button type="button" class="btn red sm" onclick="this.parentElement.remove()" style="padding:6px 10px;">✕</button>
    `;
    container.appendChild(row);
    installmentIndex++;
}
</script>
@endpush
