<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Challan - {{ $invoice->invoice_number }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        }
        body {
            background-color: #f1f5f9;
            color: #1e293b;
            font-size: 11px;
            line-height: 1.3;
            padding: 15px;
        }
        .action-bar {
            max-width: 1200px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .btn-print {
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-back {
            background: #e2e8f0;
            color: #334155;
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            font-size: 13px;
            text-decoration: none;
        }
        .challan-container {
            max-width: 1200px;
            margin: 0 auto;
            background: #ffffff;
            display: flex;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        .challan-copy {
            flex: 1;
            padding: 16px;
            border-right: 1.5px dashed #94a3b8;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .challan-copy:last-child {
            border-right: none;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .college-title {
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.5px;
        }
        .college-sub {
            font-size: 9px;
            color: #64748b;
            margin-top: 1px;
        }
        .copy-tag {
            display: inline-block;
            background: #0f172a;
            color: #ffffff;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-top: 5px;
            text-transform: uppercase;
        }
        .bank-details {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 5px 8px;
            margin-bottom: 8px;
            font-size: 9.5px;
        }
        .bank-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }
        .bank-row:last-child {
            margin-bottom: 0;
        }
        .bank-label {
            color: #64748b;
            font-weight: 500;
        }
        .bank-val {
            font-weight: 700;
            color: #0f172a;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 9.5px;
        }
        .meta-table td {
            padding: 2.5px 0;
        }
        .meta-table .label {
            color: #64748b;
            width: 38%;
            font-weight: 500;
        }
        .meta-table .val {
            font-weight: 700;
            color: #0f172a;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 9.5px;
        }
        .items-table th {
            background: #f1f5f9;
            color: #475569;
            font-weight: 700;
            text-align: left;
            padding: 4px 6px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            text-transform: uppercase;
            font-size: 8.5px;
        }
        .items-table td {
            padding: 3.5px 6px;
            border-bottom: 1px solid #f1f5f9;
        }
        .items-table .amount-col {
            text-align: right;
            font-weight: 600;
        }
        .summary-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 8px;
            margin-bottom: 8px;
            font-size: 10px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        .summary-row.total {
            border-top: 1.5px solid #cbd5e1;
            padding-top: 4px;
            margin-top: 4px;
            font-weight: 800;
            font-size: 11px;
            color: #0f172a;
        }
        .summary-row.late {
            color: #b91c1c;
            font-weight: 700;
            font-size: 9.5px;
        }
        .status-badge {
            text-align: center;
            font-size: 9px;
            font-weight: 800;
            padding: 3px;
            border-radius: 4px;
            text-transform: uppercase;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }
        .status-paid {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }
        .status-unpaid {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }
        .status-partial {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .instructions {
            font-size: 8px;
            color: #64748b;
            line-height: 1.35;
            margin-bottom: 15px;
            padding-left: 12px;
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: auto;
            padding-top: 18px;
        }
        .sig-block {
            text-align: center;
            width: 45%;
            border-top: 1px solid #64748b;
            padding-top: 4px;
            font-size: 8.5px;
            font-weight: 600;
            color: #334155;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .action-bar {
                display: none !important;
            }
            .challan-container {
                box-shadow: none;
                border: 1px solid #000000;
                width: 100%;
                max-width: 100%;
            }
            .challan-copy {
                border-right: 1px dashed #000000;
                padding: 10px;
            }
            @page {
                size: A4 landscape;
                margin: 8mm;
            }
        }
    </style>
</head>
<body>

<div class="action-bar">
    <div>
        <strong style="font-size:15px; color:#0f172a;">
            {{ isset($installmentChallan) && $installmentChallan ? 'Custom Installment Bank Fee Challan' : 'Official Bank Fee Challan' }}
        </strong>
        <span style="color:#64748b; margin-left:8px; font-size:13px;">
            Challan # {{ isset($installmentChallan) && $installmentChallan ? $installmentChallan->voucher_number : $invoice->invoice_number }}
        </span>
    </div>
    <div style="display:flex; gap:10px;">
        @php
            $isStudent = auth('tenant')->check() && auth('tenant')->user()->hasRole('student');
        @endphp
        <a href="{{ $isStudent ? route('tenant.student.finance') : route('tenant.finance.index') }}" class="btn-back">← Back to Fees</a>
        <a href="?pdf=1" class="btn-print" style="background:#0f172a;">📥 Download PDF</a>
        <button onclick="window.print()" class="btn-print">🖨️ Print Challan (3-Copy)</button>
        <a href="{{ \App\Support\WhatsAppHelper::feeChallanLink($invoice, $college->name ?? 'Demo Nursing College') }}" target="_blank" class="btn-print" style="background:#16a34a;">📲 Share on WhatsApp</a>
    </div>
</div>

<div class="challan-container">
    @php
        $copies = [
            'Bank Copy' => 'For Bank processing & records',
            'College Copy' => 'Submit to Accounts Department',
            'Student Copy' => 'Retain for Student personal records',
        ];
        $studentUser = $invoice->student->user;
        $student = $invoice->student;
        $cohort = $student->cohort;
        $program = $student->program;
        $installment = $invoice->installment;
        $customInstallment = $installmentChallan ?? null;
        $setting = $challanSetting ?? \App\Models\FinanceChallanSetting::current($college->name ?? null);
        $challanType = $invoice->challan_type ?: ($setting->default_challan_type ?: 'Semester Tuition Fee Challan');
        $bankName = $invoice->bank_name ?: ($setting->bank_name ?: 'National Bank of Pakistan (NBP)');
        $accountTitle = $invoice->account_title ?: ($setting->account_title ?: (($college->name ?? 'College').' - Fees'));
        $accountNumber = $invoice->account_number ?: ($setting->account_number ?: '0142-0045892103');
        $branchCode = $invoice->branch_code ?: ($setting->branch_code ?: '');
        $iban = $setting->iban ?: null;
        $lateFee = (float) ($setting->late_fee_amount ?? 500.00);
        $payableNow = $customInstallment
            ? (float) $customInstallment->amount_to_pay
            : ($invoice->balance > 0 ? (float) $invoice->balance : (float) $invoice->total_amount);
        $remainingAfterThis = ($customInstallment && $customInstallment->status === 'paid')
            ? (float) $customInstallment->remaining_after_payment
            : max(0, round((float) $invoice->balance - $payableNow, 2));
        $effectiveDueDate = $customInstallment?->due_date ?? $invoice->due_date;
        $afterDueTotal = $payableNow + $lateFee;
        $instructionLines = collect(preg_split('/\r\n|\r|\n/', (string) ($setting->instructions ?? '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();
        if ($instructionLines->isEmpty()) {
            $instructionLines = collect([
                "Payment can be deposited at any online branch of {$bankName}.",
                'Fee once deposited is non-refundable and non-transferable.',
                'Bank stamp & cashier signature are compulsory on all copies.',
            ]);
        }
    @endphp

    @foreach($copies as $copyName => $copySub)
    <div class="challan-copy">
        <div>
            <!-- Header -->
            <div class="header">
                <div class="college-title">{{ $college->name ?? 'Demo Nursing College' }}</div>
                <div class="college-sub">{{ $challanType }} · Affiliated with PNC &amp; Provincial Examination Board</div>
                <span class="copy-tag">{{ $copyName }}</span>
            </div>

            <!-- Bank Accounts Info -->
            <div class="bank-details">
                <div class="bank-row">
                    <span class="bank-label">Bank:</span>
                    <span class="bank-val">{{ $bankName }}</span>
                </div>
                <div class="bank-row">
                    <span class="bank-label">A/C Title:</span>
                    <span class="bank-val">{{ $accountTitle }}</span>
                </div>
                <div class="bank-row">
                    <span class="bank-label">A/C Number:</span>
                    <span class="bank-val">{{ $accountNumber }}{{ $branchCode ? " (Branch: {$branchCode})" : '' }}</span>
                </div>
                @if($iban)
                <div class="bank-row">
                    <span class="bank-label">IBAN:</span>
                    <span class="bank-val">{{ $iban }}</span>
                </div>
                @endif
            </div>

            <!-- Invoice / Installment Status -->
            @if($customInstallment)
                @if($customInstallment->status === 'paid')
                    <div class="status-badge status-paid">INSTALLMENT PAID ({{ $customInstallment->voucher_number }})</div>
                @elseif($customInstallment->status === 'proof_uploaded')
                    <div class="status-badge status-partial">PROOF UPLOADED · PENDING VERIFICATION</div>
                @elseif($customInstallment->status === 'rejected')
                    <div class="status-badge status-unpaid">PROOF REJECTED · RE-UPLOAD REQUIRED</div>
                @else
                    <div class="status-badge status-partial">INSTALLMENT DUE BY {{ $effectiveDueDate->format('d M Y') }} · PAY NOW: PKR {{ number_format($payableNow, 2) }}</div>
                @endif
            @else
                @if($invoice->status === 'paid')
                    <div class="status-badge status-paid">PAID IN FULL (Receipt Issued)</div>
                @elseif($invoice->status === 'partial')
                    <div class="status-badge status-partial">PARTIALLY PAID (Bal: PKR {{ number_format($invoice->balance, 2) }})</div>
                @else
                    <div class="status-badge status-unpaid">UNPAID - DUE BY {{ $invoice->due_date->format('d M Y') }}</div>
                @endif
            @endif

            <!-- Metadata -->
            <table class="meta-table">
                <tr>
                    <td class="label">Challan Type:</td>
                    <td class="val">{{ $challanType }}</td>
                </tr>
                <tr>
                    <td class="label">Challan / Voucher #:</td>
                    <td class="val">
                        {{ $customInstallment ? $customInstallment->voucher_number : $invoice->invoice_number }}
                        @if($customInstallment)
                            <span style="font-weight:500; color:#64748b;">(Inv: {{ $invoice->invoice_number }})</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="label">Issue Date:</td>
                    <td class="val">{{ ($customInstallment?->created_at ?? $invoice->issue_date)->format('d-M-Y') }}</td>
                </tr>
                <tr>
                    <td class="label">Due Date:</td>
                    <td class="val" style="color:#b91c1c;">{{ $effectiveDueDate->format('d-M-Y') }}</td>
                </tr>
                <tr>
                    <td class="label">Student Name:</td>
                    <td class="val">{{ $studentUser->name }}</td>
                </tr>
                <tr>
                    <td class="label">Roll / Reg No:</td>
                    <td class="val">{{ $studentUser->username }}</td>
                </tr>
                <tr>
                    <td class="label">Program:</td>
                    <td class="val">{{ $program->name ?? 'BS Nursing' }}</td>
                </tr>
                <tr>
                    <td class="label">Cohort / Class:</td>
                    <td class="val">{{ $cohort->name ?? 'BSN 2025' }}</td>
                </tr>
                <tr>
                    <td class="label">Fee Schedule:</td>
                    <td class="val">{{ $customInstallment ? ($customInstallment->installment_label ?: 'Custom Installment') : ($installment->label ?? 'Installment') }}</td>
                </tr>
                @if($invoice->notes)
                <tr>
                    <td class="label">Remarks:</td>
                    <td class="val">{{ $invoice->notes }}</td>
                </tr>
                @endif
            </table>

            <!-- Itemized Particulars -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Particulars</th>
                        <th class="amount-col">Amount (PKR)</th>
                    </tr>
                </thead>
                <tbody>
                    @if($customInstallment)
                        <tr>
                            <td>{{ $challanType }} — {{ $customInstallment->installment_label }} (Total Inv: PKR {{ number_format((float)$invoice->total_amount, 2) }})</td>
                            <td class="amount-col">{{ number_format($payableNow, 2) }}</td>
                        </tr>
                    @else
                        @foreach($invoice->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td class="amount-col">{{ number_format((float)$item->amount, 2) }}</td>
                        </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>

            <!-- Summary Calculations -->
            <div class="summary-box">
                @if($customInstallment)
                    <div class="summary-row">
                        <span>Total Invoice Billed:</span>
                        <span>PKR {{ number_format((float)$invoice->total_amount, 2) }}</span>
                    </div>
                    @if($invoice->paid_amount > 0)
                    <div class="summary-row" style="color:#15803d;">
                        <span>Already Paid Earlier:</span>
                        <span>- PKR {{ number_format($invoice->paid_amount, 2) }}</span>
                    </div>
                    @endif
                    <div class="summary-row total" style="color:#1d4ed8;">
                        <span>Amount Payable Now (This Installment):</span>
                        <span>PKR {{ number_format($payableNow, 2) }}</span>
                    </div>
                    <div class="summary-row" style="font-weight:700; color:#475569;">
                        <span>Remaining Balance After This Payment:</span>
                        <span>PKR {{ number_format($remainingAfterThis, 2) }}</span>
                    </div>
                    @if($customInstallment->status !== 'paid')
                    <div class="summary-row late">
                        <span>Payable after Due Date (+{{ number_format($lateFee, 0) }} Late Fee):</span>
                        <span>PKR {{ number_format($afterDueTotal, 2) }}</span>
                    </div>
                    @endif
                @else
                    <div class="summary-row">
                        <span>Gross Subtotal:</span>
                        <span>PKR {{ number_format((float)$invoice->subtotal, 2) }}</span>
                    </div>
                    @if((float)$invoice->discount_amount > 0)
                    <div class="summary-row" style="color:#15803d;">
                        <span>Scholarship / Concession:</span>
                        <span>- PKR {{ number_format((float)$invoice->discount_amount, 2) }}</span>
                    </div>
                    @endif
                    @if((float)$invoice->fine_amount > 0)
                    <div class="summary-row" style="color:#b91c1c;">
                        <span>Adjustments / Fines:</span>
                        <span>+ PKR {{ number_format((float)$invoice->fine_amount, 2) }}</span>
                    </div>
                    @endif
                    @if($invoice->paid_amount > 0 && $invoice->status !== 'paid')
                    <div class="summary-row" style="color:#15803d;">
                        <span>Already Paid:</span>
                        <span>- PKR {{ number_format($invoice->paid_amount, 2) }}</span>
                    </div>
                    @endif
                    <div class="summary-row total">
                        <span>Payable within Due Date:</span>
                        <span>PKR {{ number_format($payableNow, 2) }}</span>
                    </div>
                    @if($invoice->status !== 'paid')
                    <div class="summary-row late">
                        <span>Payable after Due Date (+{{ number_format($lateFee, 0) }} Late Fee):</span>
                        <span>PKR {{ number_format($afterDueTotal, 2) }}</span>
                    </div>
                    @else
                    <div class="summary-row" style="color:#15803d; font-weight:700;">
                        <span>Net Paid: PKR {{ number_format($invoice->paid_amount, 2) }}</span>
                        <span>Bal: PKR 0.00</span>
                    </div>
                    @endif
                @endif
                @if(($previousArrears ?? 0) > 0)
                    <div class="summary-row" style="border-top:1px dashed #cbd5e1; margin-top:4px; padding-top:4px; color:#9a3412; font-weight:700;">
                        <span>Previous Unpaid Arrears (Other Semesters):</span>
                        <span>+ PKR {{ number_format((float) $previousArrears, 2) }}</span>
                    </div>
                    <div class="summary-row" style="color:#b91c1c; font-weight:800;">
                        <span>Total Combined Balance Due (Old + Current):</span>
                        <span>PKR {{ number_format(((float) ($customInstallment ? $invoice->balance : $payableNow)) + (float) $previousArrears, 2) }}</span>
                    </div>
                @endif
            </div>

            <!-- Notes -->
            <ol class="instructions">
                @foreach($instructionLines as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ol>
        </div>

        <!-- Signature Lines -->
        <div class="signatures">
            <div class="sig-block">Depositor / Student</div>
            <div class="sig-block">Bank Officer / Cashier</div>
        </div>
    </div>
    @endforeach
</div>

</body>
</html>
