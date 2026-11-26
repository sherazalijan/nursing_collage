@extends('layouts.tenant')

@section('title', 'My Fee Account | NEXUS')

@section('crumb')
    <span>Student Portal</span>
    <span>›</span>
    <strong>My Fee Account & Challans</strong>
@endsection

@section('content')
@php
    $totalBilled = $invoices->sum(fn($i) => (float)$i->total_amount);
    $totalPaid = $invoices->sum(fn($i) => (float)$i->paid_amount);
    $totalOutstanding = max(0, round($totalBilled - $totalPaid, 2));
@endphp

<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
    <div>
        <h1 style="font-size:22px; font-weight:800; color:#0f172a; margin:0 0 4px 0;">My Fee Account & Bank Challans</h1>
        <p style="color:#64748b; font-size:13px; margin:0;">
            {{ $student->user->name }} &bull; Roll Number: <strong>{{ $student->user->username }}</strong> &bull; Program: {{ $student->program->name ?? 'BS Nursing' }} ({{ $student->cohort->name ?? 'BSN 2025' }})
        </p>
    </div>
</div>

@if(session('status'))
    <div class="notice">{{ session('status') }}</div>
@endif

<!-- Summary Cards -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:16px; margin-bottom:24px;">
    <div class="card" style="margin:0; border-left:4px solid #2563eb;">
        <div style="font-size:11px; text-transform:uppercase; font-weight:700; color:#64748b; letter-spacing:0.5px;">Total Billed</div>
        <div style="font-size:24px; font-weight:800; color:#0f172a; margin-top:6px;">PKR {{ number_format($totalBilled, 2) }}</div>
        <div style="font-size:11px; color:#64748b; margin-top:4px;">Across {{ $invoices->count() }} semester installment(s)</div>
    </div>
    <div class="card" style="margin:0; border-left:4px solid #16a34a;">
        <div style="font-size:11px; text-transform:uppercase; font-weight:700; color:#64748b; letter-spacing:0.5px;">Total Paid</div>
        <div style="font-size:24px; font-weight:800; color:#16a34a; margin-top:6px;">PKR {{ number_format($totalPaid, 2) }}</div>
        <div style="font-size:11px; color:#64748b; margin-top:4px;">Verified college receipts</div>
    </div>
    <div class="card" style="margin:0; border-left:4px solid {{ $totalOutstanding > 0 ? '#dc2626' : '#16a34a' }};">
        <div style="font-size:11px; text-transform:uppercase; font-weight:700; color:#64748b; letter-spacing:0.5px;">Outstanding Dues</div>
        <div style="font-size:24px; font-weight:800; color:{{ $totalOutstanding > 0 ? '#dc2626' : '#16a34a' }}; margin-top:6px;">
            PKR {{ number_format($totalOutstanding, 2) }}
        </div>
        <div style="font-size:11px; color:#64748b; margin-top:4px;">
            {{ $totalOutstanding > 0 ? 'Payable at bank before due date' : 'All accounts settled' }}
        </div>
    </div>
</div>

<!-- Challans List -->
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <h2 style="font-size:16px; font-weight:700; margin:0; color:#0f172a;">Semester Fee Challans & Vouchers</h2>
        <span style="font-size:12px; color:#64748b;">Deposit challans at any designated NBP branch</span>
    </div>

    @forelse($invoices as $invoice)
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:18px; margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; border-bottom:1px solid #e2e8f0; padding-bottom:12px; margin-bottom:12px;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="font-size:16px; font-weight:800; color:#0f172a;">Challan: {{ $invoice->invoice_number }}</span>
                        @if($invoice->status === 'paid')
                            <span style="background:#dcfce7; color:#15803d; font-size:11px; font-weight:700; padding:2px 8px; border-radius:12px;">PAID</span>
                        @elseif($invoice->status === 'partial')
                            <span style="background:#fef3c7; color:#b45309; font-size:11px; font-weight:700; padding:2px 8px; border-radius:12px;">PARTIAL</span>
                        @else
                            <span style="background:#fee2e2; color:#b91c1c; font-size:11px; font-weight:700; padding:2px 8px; border-radius:12px;">UNPAID</span>
                        @endif
                        @if($invoice->due_date->lt(today()) && $invoice->balance > 0)
                            <span style="background:#fef2f2; color:#ef4444; border:1px solid #fecaca; font-size:10px; font-weight:700; padding:2px 6px; border-radius:4px;">OVERDUE</span>
                        @endif
                    </div>
                    <div style="font-size:12px; color:#64748b; margin-top:4px;">
                        Issue Date: <strong>{{ $invoice->issue_date->format('d M Y') }}</strong> &bull; Due Date: <strong style="color:{{ $invoice->due_date->lt(today()) && $invoice->balance > 0 ? '#dc2626' : '#0f172a' }}">{{ $invoice->due_date->format('d M Y') }}</strong>
                        @if($invoice->installment)
                            &bull; Installment: <strong>{{ $invoice->installment->label }}</strong> ({{ $invoice->installment->percentage }}%)
                        @endif
                    </div>
                </div>

                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <a href="{{ route('tenant.student.finance.challan', $invoice) }}" class="btn" style="background:#0f172a; padding:7px 12px; font-size:12px;">
                        🖨️ View / Print Challan
                    </a>
                    <a href="{{ route('tenant.student.finance.challan', ['invoice' => $invoice, 'pdf' => 1]) }}" class="btn" style="background:#2563eb; padding:7px 12px; font-size:12px;">
                        📥 Download PDF
                    </a>
                    <a href="{{ \App\Support\WhatsAppHelper::feeChallanLink($invoice, $layoutCollege->name ?? 'Demo Nursing College') }}" target="_blank" class="btn" style="background:#16a34a; padding:7px 12px; font-size:12px; color:#fff;">
                        📲 WhatsApp
                    </a>
                </div>
            </div>

            <!-- Fee Breakdown -->
            <div style="display:grid; grid-template-columns:1fr auto; gap:20px; align-items:flex-start;">
                <div>
                    <div style="font-size:12px; font-weight:700; text-transform:uppercase; color:#64748b; margin-bottom:6px;">Itemized Particulars</div>
                    <table style="width:100%; border-collapse:collapse; font-size:12px;">
                        <tbody>
                            @foreach($invoice->items as $item)
                                <tr>
                                    <td style="padding:4px 0; color:#334155;">{{ $item->description }}</td>
                                    <td style="padding:4px 0; text-align:right; font-weight:600; color:#0f172a;">PKR {{ number_format((float)$item->amount, 2) }}</td>
                                </tr>
                            @endforeach
                            @if((float)$invoice->discount_amount > 0)
                                <tr>
                                    <td style="padding:4px 0; color:#15803d; font-weight:600;">Scholarship / Fee Concession</td>
                                    <td style="padding:4px 0; text-align:right; font-weight:600; color:#15803d;">- PKR {{ number_format((float)$invoice->discount_amount, 2) }}</td>
                                </tr>
                            @endif
                            @if((float)$invoice->fine_amount > 0)
                                <tr>
                                    <td style="padding:4px 0; color:#b91c1c; font-weight:600;">Late Surcharge / Fines</td>
                                    <td style="padding:4px 0; text-align:right; font-weight:600; color:#b91c1c;">+ PKR {{ number_format((float)$invoice->fine_amount, 2) }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:12px 16px; min-width:220px; font-size:12px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:4px; color:#64748b;">
                        <span>Total Payable:</span>
                        <strong style="color:#0f172a;">PKR {{ number_format((float)$invoice->total_amount, 2) }}</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:4px; color:#15803d;">
                        <span>Paid to Date:</span>
                        <strong>PKR {{ number_format($invoice->paid_amount, 2) }}</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; border-top:1px solid #e2e8f0; padding-top:6px; margin-top:6px; font-size:13px;">
                        <span style="font-weight:700; color:#0f172a;">Remaining Balance:</span>
                        <strong style="color:{{ $invoice->balance > 0 ? '#dc2626' : '#15803d' }};">PKR {{ number_format($invoice->balance, 2) }}</strong>
                    </div>
                </div>
            </div>

            <!-- Payment Receipts if any -->
            @if($invoice->payments->isNotEmpty())
                <div style="margin-top:12px; padding-top:10px; border-top:1px dashed #cbd5e1; font-size:12px;">
                    <strong style="color:#0f172a;">Payment History:</strong>
                    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:6px;">
                        @foreach($invoice->payments as $payment)
                            <div style="background:#eef2ff; border:1px solid #c7d2fe; padding:4px 10px; border-radius:6px; font-size:11px; color:#1e1b4b;">
                                <strong>{{ $payment->receipt_number }}</strong> &bull;
                                PKR {{ number_format((float)$payment->amount, 2) }} &bull;
                                Method: {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }} &bull;
                                Date: {{ $payment->received_at?->format('d M Y') ?? 'N/A' }}
                                @if($payment->reference)
                                    &bull; Ref: {{ $payment->reference }}
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @empty
        <div style="text-align:center; padding:40px; color:#64748b;">
            <div style="font-size:32px; margin-bottom:8px;">💳</div>
            <strong>No fee challans found</strong>
            <p style="margin:4px 0 0 0; font-size:12px;">No active fee invoices have been generated for your student account.</p>
        </div>
    @endforelse
</div>
@endsection
