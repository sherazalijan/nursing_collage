@extends('layouts.tenant')

@section('title', 'Student Payment Route & Ledger | NEXUS')

@section('crumb')
    <a href="{{ route('tenant.finance.index') }}">Finance &amp; Fees</a>
    <span>›</span>
    <strong>Payment Route: {{ $student->user->name }}</strong>
@endsection

@push('styles')
<style>
    .ledger-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-bottom: 20px; }
    .ledger-kpi { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 15px 18px; }
    .ledger-kpi .lbl { font-size: 11px; text-transform: uppercase; font-weight: 700; color: #64748b; }
    .ledger-kpi .val { font-size: 21px; font-weight: 800; color: #0f172a; margin-top: 5px; }
    .ledger-kpi .sub { font-size: 11px; color: #64748b; margin-top: 4px; }
    .ev-badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
    .ev-invoice_billed { background: #e0f2fe; color: #0369a1; }
    .ev-payment_received { background: #dcfce7; color: #15803d; }
    .ev-discount { background: #ede9fe; color: #5b21b6; }
    .ev-fine { background: #fee2e2; color: #b91c1c; }
    .ev-installment_challan { background: #fef3c7; color: #92400e; }
    .ev-refund_approved { background: #ffe4e6; color: #9f1239; }
    .ev-account_opened { background: #f1f5f9; color: #334155; }
</style>
@endpush

@section('content')
<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
    <div>
        <h1 style="font-size:22px; font-weight:800; color:#0f172a; margin:0 0 4px 0;">📜 Student Payment Route &amp; Running Ledger (Day 1 → Today)</h1>
        <p class="muted" style="margin:0;">
            <strong>{{ $student->user->name }}</strong> &bull;
            Roll: <code>{{ $student->user->username }}</code> &bull;
            {{ $student->program->name ?? 'Program' }}
            @if($student->cohort)
                ({{ $student->cohort->name }})
            @endif
            @if($summary['first_activity_at'])
                &bull; Since {{ $summary['first_activity_at']->format('d M Y') }}
            @endif
        </p>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;" class="no-print">
        <a href="{{ route('tenant.finance.students.ledger', ['student' => $student, 'csv' => 1]) }}" class="btn gray sm">📥 Download CSV</a>
        <button type="button" onclick="window.print()" class="btn sm" style="background:#0f172a;">🖨️ Print Ledger</button>
        <a href="{{ route('tenant.admin.students.show', $student->id) }}" class="btn gray sm">👤 Student Profile</a>
        <a href="{{ route('tenant.finance.index') }}" class="btn gray sm">← Back to Finance</a>
    </div>
</div>

<!-- Cumulative KPI Summary -->
<div class="ledger-kpis">
    <div class="ledger-kpi" style="border-left:4px solid #2563eb;">
        <div class="lbl">Net Billed (All Semesters)</div>
        <div class="val">PKR {{ number_format($summary['net_billed'], 2) }}</div>
        <div class="sub">{{ $summary['invoice_count'] }} invoice(s) issued</div>
    </div>
    <div class="ledger-kpi" style="border-left:4px solid #16a34a;">
        <div class="lbl">Total Paid Since Day 1</div>
        <div class="val" style="color:#15803d;">PKR {{ number_format($summary['net_paid'], 2) }}</div>
        <div class="sub">{{ $summary['payment_count'] }} verified payment(s)</div>
    </div>
    <div class="ledger-kpi" style="border-left:4px solid {{ $summary['current_balance'] > 0 ? '#dc2626' : '#16a34a' }};">
        <div class="lbl">Combined Remaining Balance</div>
        <div class="val" style="color:{{ $summary['current_balance'] > 0 ? '#dc2626' : '#15803d' }};">PKR {{ number_format($summary['current_balance'], 2) }}</div>
        <div class="sub">{{ $summary['current_balance'] > 0 ? 'Old + new unpaid added together' : 'Account settled in full' }}</div>
    </div>
    <div class="ledger-kpi" style="border-left:4px solid #7c3aed;">
        <div class="lbl">Concessions / Fines</div>
        <div class="val" style="font-size:17px;">
            <span style="color:#15803d;">-{{ number_format($summary['total_discounts'], 0) }}</span> /
            <span style="color:#dc2626;">+{{ number_format($summary['total_fines'], 0) }}</span>
        </div>
        <div class="sub">Gross Billed: PKR {{ number_format($summary['gross_billed'], 2) }}</div>
    </div>
</div>

<!-- Semester-by-Semester Breakdown -->
@if($semesterBreakdown->isNotEmpty())
<section class="card" style="margin-bottom:18px;">
    <h2 style="font-size:16px; font-weight:800; margin:0 0 10px 0;">📁 Semester-by-Semester Dues Carry-Forward</h2>
    <p class="muted" style="margin:0 0 12px 0;">Any unpaid fee from an earlier semester carries forward and adds directly into the combined balance below.</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Semester</th>
                    <th>Invoices</th>
                    <th>Billed (PKR)</th>
                    <th>Paid (PKR)</th>
                    <th>Unpaid Balance (PKR)</th>
                </tr>
            </thead>
            <tbody>
            @foreach($semesterBreakdown as $sem)
                <tr>
                    <td><strong>{{ $sem['label'] }}</strong></td>
                    <td>{{ $sem['invoice_count'] }}</td>
                    <td>PKR {{ number_format($sem['billed'], 2) }}</td>
                    <td style="color:#15803d; font-weight:700;">PKR {{ number_format($sem['paid'], 2) }}</td>
                    <td style="font-weight:800; color:{{ $sem['outstanding'] > 0 ? '#dc2626' : '#15803d' }};">
                        PKR {{ number_format($sem['outstanding'], 2) }}
                    </td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#f8fafc; font-weight:800;">
                    <td colspan="2">TOTAL COMBINED ACCOUNT (ALL SEMESTERS)</td>
                    <td>PKR {{ number_format($summary['net_billed'], 2) }}</td>
                    <td style="color:#15803d;">PKR {{ number_format($summary['net_paid'], 2) }}</td>
                    <td style="color:{{ $summary['current_balance'] > 0 ? '#dc2626' : '#15803d' }};">PKR {{ number_format($summary['current_balance'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>
@endif

<!-- Chronological Day-1-to-Today Payment Route -->
<section class="card">
    <h2 style="font-size:16px; font-weight:800; margin:0 0 4px 0;">🧭 Chronological Transaction Route (Day 1 → Today)</h2>
    <p class="muted" style="margin:0 0 14px 0;">Complete timeline of admission, fee billings, scholarships, fines, installment slips, uploaded proofs, and verified payments with live running balance.</p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date &amp; Time</th>
                    <th>Semester</th>
                    <th>Event</th>
                    <th>Reference #</th>
                    <th>Description &amp; Details</th>
                    <th style="text-align:right;">+ Billed</th>
                    <th style="text-align:right;">- Paid / Credit</th>
                    <th style="text-align:right;">Running Balance</th>
                </tr>
            </thead>
            <tbody>
            @forelse($events as $event)
                <tr>
                    <td style="white-space:nowrap;">
                        <strong>{{ $event['date']?->format('d M Y') ?? '—' }}</strong>
                        <div class="muted" style="font-size:11px;">{{ $event['date']?->format('H:i') }}</div>
                    </td>
                    <td>{{ $event['semester'] }}</td>
                    <td>
                        <span class="ev-badge ev-{{ $event['type'] }}">{{ $event['type_label'] }}</span>
                    </td>
                    <td><code>{{ $event['reference'] }}</code></td>
                    <td>
                        <strong>{{ $event['title'] }}</strong>
                        @if(!empty($event['details']))
                            <div class="muted" style="font-size:12px;">{{ $event['details'] }}</div>
                        @endif
                        @if(!empty($event['proof_challan_id']))
                            <div style="margin-top:4px;" class="no-print">
                                <a href="{{ route('tenant.finance.installment-challans.proof', $event['proof_challan_id']) }}" target="_blank" class="btn sm gray" style="padding:3px 8px; font-size:11px;">📎 View Uploaded Proof</a>
                            </div>
                        @endif
                    </td>
                    <td style="text-align:right; color:#b91c1c; font-weight:600; white-space:nowrap;">
                        {{ $event['debit'] > 0 ? '+ PKR '.number_format($event['debit'], 2) : '—' }}
                    </td>
                    <td style="text-align:right; color:#15803d; font-weight:700; white-space:nowrap;">
                        {{ $event['credit'] > 0 ? '- PKR '.number_format($event['credit'], 2) : '—' }}
                    </td>
                    <td style="text-align:right; font-weight:800; color:{{ $event['running_balance'] > 0 ? '#0f172a' : '#15803d' }}; white-space:nowrap;">
                        PKR {{ number_format($event['running_balance'], 2) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">No financial events recorded for this student yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
