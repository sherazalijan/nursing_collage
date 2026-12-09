@extends('layouts.tenant')

@section('title', 'My Fee Account | NEXUS')

@section('crumb')
    <span>Student Portal</span>
    <span>›</span>
    <strong>My Fee Account &amp; Challans</strong>
@endsection

@section('content')
@php
    $totalBilled = $invoices->sum(fn ($i) => (float) $i->total_amount);
    $totalPaid = $invoices->sum(fn ($i) => (float) $i->paid_amount);
    $totalOutstanding = max(0, round($totalBilled - $totalPaid, 2));
@endphp

<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
    <div>
        <h1 style="font-size:22px; font-weight:800; color:#0f172a; margin:0 0 4px 0;">My Fee Account &amp; Bank Challans</h1>
        <p style="color:#64748b; font-size:13px; margin:0;">
            {{ $student->user->name }} &bull; Roll Number: <strong>{{ $student->user->username }}</strong> &bull; Program: {{ $student->program->name ?? 'BS Nursing' }} ({{ $student->cohort->name ?? 'BSN 2025' }})
        </p>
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

<!-- Summary Cards -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:16px; margin-bottom:24px;">
    <div class="card" style="margin:0; border-left:4px solid #2563eb;">
        <div style="font-size:11px; text-transform:uppercase; font-weight:700; color:#64748b; letter-spacing:0.5px;">Total Billed</div>
        <div style="font-size:24px; font-weight:800; color:#0f172a; margin-top:6px;">PKR {{ number_format($totalBilled, 2) }}</div>
        <div style="font-size:11px; color:#64748b; margin-top:4px;">Across {{ $invoices->count() }} fee invoice(s)</div>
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
            {{ $totalOutstanding > 0 ? 'Payable in full or custom installments' : 'All accounts settled' }}
        </div>
    </div>
</div>

<!-- Challans List -->
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h2 style="font-size:16px; font-weight:700; margin:0; color:#0f172a;">Semester Fee Challans, Installments &amp; Paid Proof Uploads</h2>
        <span style="font-size:12px; color:#64748b;">Open any semester folder to view challans, generate custom installment challans, or upload paid proof</span>
    </div>

    @forelse($invoicesBySemester as $semesterGroup)
        <details open style="margin-bottom:18px; border:1px solid #cbd5e1; border-radius:10px; overflow:hidden; background:#fff;">
            <summary style="cursor:pointer; padding:12px 16px; background:#f1f5f9; font-weight:700; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <span>📁 {{ $semesterGroup['label'] }}</span>
                <span style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; font-size:12px;">
                    <span class="pill" style="background:#e0f2fe; color:#0369a1;">Billed: PKR {{ number_format($semesterGroup['billed'], 2) }}</span>
                    <span class="pill" style="background:#dcfce7; color:#15803d;">Paid: PKR {{ number_format($semesterGroup['paid'], 2) }}</span>
                    <span class="pill" style="background:{{ $semesterGroup['outstanding'] > 0 ? '#fee2e2' : '#dcfce7' }}; color:{{ $semesterGroup['outstanding'] > 0 ? '#b91c1c' : '#15803d' }};">
                        Due: PKR {{ number_format($semesterGroup['outstanding'], 2) }}
                    </span>
                </span>
            </summary>
            <div style="padding:14px;">
        @foreach($semesterGroup['invoices'] as $invoice)
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:18px; margin-bottom:18px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; border-bottom:1px solid #e2e8f0; padding-bottom:12px; margin-bottom:12px;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span style="font-size:16px; font-weight:800; color:#0f172a;">Challan: {{ $invoice->invoice_number }}</span>
                        @if($invoice->challan_type)
                            <span style="background:#e0f2fe; color:#0369a1; font-size:11px; font-weight:700; padding:2px 8px; border-radius:12px;">{{ $invoice->challan_type }}</span>
                        @endif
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
                            &bull; Schedule: <strong>{{ $invoice->installment->label }}</strong>
                        @endif
                    </div>
                </div>

                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <a href="{{ route('tenant.student.finance.challan', $invoice) }}" class="btn sm" style="background:#0f172a;">
                        🖨️ View / Print Full Challan
                    </a>
                    <a href="{{ route('tenant.student.finance.challan', ['invoice' => $invoice, 'pdf' => 1]) }}" class="btn sm" style="background:#2563eb;">
                        📥 Full PDF
                    </a>
                    <a href="{{ \App\Support\WhatsAppHelper::feeChallanLink($invoice, $layoutCollege->name ?? 'Demo Nursing College') }}" target="_blank" class="btn sm" style="background:#16a34a; color:#fff;">
                        📲 WhatsApp
                    </a>
                </div>
            </div>

            <!-- Fee Breakdown -->
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:20px; align-items:flex-start;">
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

                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:12px 16px; font-size:12px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:4px; color:#64748b;">
                        <span>Total Billed:</span>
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

            @if($invoice->balance > 0)
                <!-- Custom Installment Builder + Upload Paid Challan Proof -->
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(290px, 1fr)); gap:14px; margin-top:16px;">
                    <!-- 1. Pay in Custom Installment -->
                    <div style="background:#ffffff; border:1px solid #bfdbfe; border-left:4px solid #2563eb; border-radius:8px; padding:14px;">
                        <div style="font-size:13px; font-weight:800; color:#1e3a8a; margin-bottom:4px;">✂️ Pay in Installment (Generate Partial Challan)</div>
                        <p style="font-size:11.5px; color:#475569; margin:0 0 10px 0;">
                            Choose how much you want to pay right now out of <strong>PKR {{ number_format($invoice->balance, 2) }}</strong>. The generated challan will show only this amount + your remaining dues.
                        </p>

                        <form method="POST" action="{{ route('tenant.student.finance.installment-challan.store', $invoice) }}" class="installment-calc-form" data-balance="{{ $invoice->balance }}">
                            @csrf
                            <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:8px;">
                                <button type="button" class="btn sm gray" style="padding:4px 8px; font-size:11px;" onclick="setInstallmentPct(this, 0.25)">25%</button>
                                <button type="button" class="btn sm gray" style="padding:4px 8px; font-size:11px;" onclick="setInstallmentPct(this, 0.50)">50% (Half)</button>
                                <button type="button" class="btn sm gray" style="padding:4px 8px; font-size:11px;" onclick="setInstallmentPct(this, 1.0)">Full Remaining</button>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:8px;">
                                <div>
                                    <label style="display:block; font-size:11px; font-weight:700; color:#334155; margin-bottom:3px;">Amount to Pay Now (PKR) *</label>
                                    <input type="number" name="amount_to_pay" min="0.01" max="{{ $invoice->balance }}" step="0.01"
                                        value="{{ round($invoice->balance / 2, 2) }}" required
                                        oninput="updateRemainingPreview(this)"
                                        style="width:100%; padding:7px 9px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; font-weight:700;">
                                </div>
                                <div>
                                    <label style="display:block; font-size:11px; font-weight:700; color:#334155; margin-bottom:3px;">Installment Label</label>
                                    <input type="text" name="installment_label" placeholder="e.g. 1st Installment"
                                        style="width:100%; padding:7px 9px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;">
                                </div>
                            </div>
                            <div style="background:#f1f5f9; border-radius:6px; padding:7px 10px; font-size:12px; display:flex; justify-content:space-between; margin-bottom:10px;">
                                <span style="color:#475569;">Remaining After This Payment:</span>
                                <strong class="remaining-preview" style="color:#b91c1c;">PKR {{ number_format(max(0, round($invoice->balance - round($invoice->balance / 2, 2), 2)), 2) }}</strong>
                            </div>
                            <button type="submit" class="btn sm" style="width:100%; background:#2563eb;">🧾 Generate Challan for Amount to Pay Now</button>
                        </form>
                    </div>

                    <!-- 2. Upload Paid Challan Pic / PDF -->
                    <div style="background:#ffffff; border:1px solid #bbf7d0; border-left:4px solid #16a34a; border-radius:8px; padding:14px;">
                        <div style="font-size:13px; font-weight:800; color:#166534; margin-bottom:4px;">📤 Upload Paid Challan (Image or PDF)</div>
                        <p style="font-size:11.5px; color:#475569; margin:0 0 10px 0;">
                            Already deposited fee in bank? Upload a clear photo (JPG/PNG) or PDF of your stamped challan copy for verification.
                        </p>

                        <form method="POST" action="{{ route('tenant.student.finance.upload-proof', $invoice) }}" enctype="multipart/form-data">
                            @csrf
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:8px;">
                                <div>
                                    <label style="display:block; font-size:11px; font-weight:700; color:#334155; margin-bottom:3px;">Amount Paid (PKR)</label>
                                    <input type="number" name="amount_paid" min="0.01" max="{{ $invoice->balance }}" step="0.01" value="{{ $invoice->balance }}" required
                                        style="width:100%; padding:7px 9px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;">
                                </div>
                                <div>
                                    <label style="display:block; font-size:11px; font-weight:700; color:#334155; margin-bottom:3px;">Bank Slip / Ref #</label>
                                    <input type="text" name="proof_reference" placeholder="e.g. NBP-88421"
                                        style="width:100%; padding:7px 9px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;">
                                </div>
                            </div>
                            <div style="margin-bottom:8px;">
                                <label style="display:block; font-size:11px; font-weight:700; color:#334155; margin-bottom:3px;">Paid Challan File (Pic or PDF, max 5MB) *</label>
                                <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf" required
                                    style="width:100%; padding:5px; border:1px solid #cbd5e1; border-radius:6px; font-size:11.5px; background:#f8fafc;">
                            </div>
                            <button type="submit" class="btn green sm" style="width:100%;">📤 Upload Paid Challan Proof</button>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Generated Installment Challans & Uploaded Proofs -->
            @if($invoice->installmentChallans->isNotEmpty())
                <div style="margin-top:16px; background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px;">
                    <div style="font-size:12px; font-weight:800; color:#0f172a; margin-bottom:8px;">📑 Installment Challans &amp; Uploaded Payment Proofs</div>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        @foreach($invoice->installmentChallans as $ic)
                            <div style="border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; background:#f8fafc; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                                <div>
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <strong style="font-size:13px; color:#0f172a;">{{ $ic->voucher_number }}</strong>
                                        <span style="font-size:11.5px; color:#475569;">({{ $ic->installment_label }})</span>
                                        @if($ic->status === 'paid')
                                            <span style="background:#dcfce7; color:#15803d; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">VERIFIED &amp; PAID</span>
                                        @elseif($ic->status === 'proof_uploaded')
                                            <span style="background:#fef3c7; color:#b45309; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">PROOF UPLOADED · PENDING</span>
                                        @elseif($ic->status === 'rejected')
                                            <span style="background:#fee2e2; color:#b91c1c; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">REJECTED</span>
                                        @else
                                            <span style="background:#e0f2fe; color:#0369a1; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">PENDING PAYMENT</span>
                                        @endif
                                    </div>
                                    <div style="font-size:12px; color:#334155; margin-top:4px;">
                                        Pay This Challan: <strong style="color:#1d4ed8;">PKR {{ number_format((float)$ic->amount_to_pay, 2) }}</strong>
                                        &bull; Remaining After: <strong>PKR {{ number_format((float)$ic->remaining_after_payment, 2) }}</strong>
                                        &bull; Due: {{ $ic->due_date->format('d M Y') }}
                                    </div>
                                    @if($ic->status === 'rejected' && $ic->rejection_reason)
                                        <div style="font-size:11px; color:#b91c1c; margin-top:3px;">Reason: {{ $ic->rejection_reason }}</div>
                                    @endif
                                    @if($ic->proof_file_path)
                                        <div style="font-size:11px; color:#15803d; margin-top:3px;">
                                            Uploaded: <a href="{{ route('tenant.student.finance.proof.download', $ic) }}" target="_blank" style="text-decoration:underline; font-weight:700; color:#1d4ed8;">{{ $ic->proof_original_name ?: 'View Uploaded Proof' }}</a>
                                            @if($ic->proof_reference) &bull; Ref: {{ $ic->proof_reference }} @endif
                                        </div>
                                    @endif
                                </div>

                                <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                    <a href="{{ route('tenant.student.finance.installment-challan.view', $ic) }}" class="btn sm" style="background:#0f172a; font-size:11px;">🖨️ Print Challan</a>
                                    <a href="{{ route('tenant.student.finance.installment-challan.view', ['installmentChallan' => $ic, 'pdf' => 1]) }}" class="btn sm" style="background:#2563eb; font-size:11px;">📥 PDF</a>
                                    @if(in_array($ic->status, ['pending', 'rejected'], true) && $invoice->balance > 0)
                                        <details>
                                            <summary class="btn green sm" style="font-size:11px; list-style:none;">📤 Upload Paid Pic/PDF</summary>
                                            <form method="POST" action="{{ route('tenant.student.finance.upload-proof', $invoice) }}" enctype="multipart/form-data" style="margin-top:6px; background:#fff; border:1px solid #cbd5e1; border-radius:6px; padding:8px; min-width:220px;">
                                                @csrf
                                                <input type="hidden" name="installment_challan_id" value="{{ $ic->id }}">
                                                <input type="hidden" name="amount_paid" value="{{ $ic->amount_to_pay }}">
                                                <input type="text" name="proof_reference" placeholder="Bank Slip / Ref #" style="width:100%; padding:5px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px; margin-bottom:5px;">
                                                <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf" required style="width:100%; font-size:11px; margin-bottom:5px;">
                                                <button type="submit" class="btn green sm" style="width:100%; font-size:11px;">Submit Proof</button>
                                            </form>
                                        </details>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Payment Receipts if any -->
            @if($invoice->payments->isNotEmpty())
                <div style="margin-top:12px; padding-top:10px; border-top:1px dashed #cbd5e1; font-size:12px;">
                    <strong style="color:#0f172a;">Verified Payment Receipts:</strong>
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
        @endforeach
            </div>
        </details>
    @empty
        <div style="text-align:center; padding:40px; color:#64748b;">
            <div style="font-size:32px; margin-bottom:8px;">💳</div>
            <strong>No fee challans found</strong>
            <p style="margin:4px 0 0 0; font-size:12px;">No active fee invoices have been generated for your student account.</p>
        </div>
    @endforelse
</div>

<!-- Complete Payment Route (Day 1 -> Today) -->
<div class="card" style="margin-top:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h2 style="font-size:16px; font-weight:800; margin:0; color:#0f172a;">📜 Complete Payment Route &amp; Running Ledger (Day 1 → Today)</h2>
            <p style="margin:3px 0 0 0; font-size:12px; color:#64748b;">
                Full chronological record of every fee billed, old unpaid carry-forward, installment requested, proof uploaded, and verified receipt.
            </p>
        </div>
        <div style="display:flex; gap:8px; align-items:center;">
            <a href="{{ route('tenant.student.finance.ledger.export') }}" class="btn sm gray">📥 Download Ledger CSV</a>
        </div>
    </div>

    @if(isset($ledger) && $ledger['events']->isNotEmpty())
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Semester</th>
                        <th>Activity</th>
                        <th>Reference #</th>
                        <th>Details</th>
                        <th style="text-align:right;">+ Billed</th>
                        <th style="text-align:right;">- Paid / Credit</th>
                        <th style="text-align:right;">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($ledger['events'] as $event)
                    <tr>
                        <td style="white-space:nowrap;">
                            <strong>{{ $event['date']?->format('d M Y') ?? '—' }}</strong>
                            <div style="font-size:11px; color:#64748b;">{{ $event['date']?->format('H:i') }}</div>
                        </td>
                        <td>{{ $event['semester'] }}</td>
                        <td>
                            <span class="pill" style="background:{{ $event['type'] === 'payment_received' ? '#dcfce7' : ($event['type'] === 'invoice_billed' ? '#e0f2fe' : '#f1f5f9') }}; color:{{ $event['type'] === 'payment_received' ? '#15803d' : ($event['type'] === 'invoice_billed' ? '#0369a1' : '#334155') }};">
                                {{ $event['type_label'] }}
                            </span>
                        </td>
                        <td><code>{{ $event['reference'] }}</code></td>
                        <td>
                            <strong>{{ $event['title'] }}</strong>
                            @if(!empty($event['details']))
                                <div style="font-size:11.5px; color:#64748b;">{{ $event['details'] }}</div>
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
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div style="color:#64748b; font-size:12.5px;">No payment transactions recorded yet.</div>
    @endif
</div>

@push('scripts')
<script>
    function formatPkr(val) {
        return 'PKR ' + Number(Math.max(0, val)).toLocaleString('en-PK', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function updateRemainingPreview(inputEl) {
        const form = inputEl.closest('.installment-calc-form');
        const balance = parseFloat(form.dataset.balance || '0');
        const payNow = Math.min(balance, Math.max(0, parseFloat(inputEl.value || '0')));
        const remaining = Math.max(0, balance - payNow);
        const preview = form.querySelector('.remaining-preview');
        if (preview) {
            preview.textContent = formatPkr(remaining);
            preview.style.color = remaining <= 0 ? '#15803d' : '#b91c1c';
        }
    }

    function setInstallmentPct(btnEl, pct) {
        const form = btnEl.closest('.installment-calc-form');
        const balance = parseFloat(form.dataset.balance || '0');
        const input = form.querySelector('input[name="amount_to_pay"]');
        if (input) {
            input.value = (Math.round(balance * pct * 100) / 100).toFixed(2);
            updateRemainingPreview(input);
        }
    }
</script>
@endpush
@endsection
