<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payslip | {{ $staff->user?->name ?? 'Staff' }} | {{ $monthLabel }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px; font-family: DejaVu Sans, Arial, sans-serif; color: #1c2a3d; font-size: 12px; background: #fff; }
        .header { width: 100%; border-bottom: 2px solid #14243d; padding-bottom: 12px; margin-bottom: 18px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; color: #14243d; }
        .muted { color: #64748b; font-size: 11px; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 12px; font-size: 10px; font-weight: bold; background: #eaf2ff; color: #2456a6; text-transform: uppercase; }
        .badge.paid { background: #e8f7ef; color: #12643e; }
        .badge.provisional { background: #fff8eb; color: #8a5200; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { padding: 8px 10px; border: 1px solid #e2e8f0; text-align: left; }
        th { background: #f8fafc; color: #475569; font-size: 11px; text-transform: uppercase; }
        .right { text-align: right; }
        .total-row td { font-weight: bold; background: #f8fafc; }
        .net-box { border: 2px solid #14243d; background: #f8fafc; padding: 12px 14px; margin-top: 8px; }
        .net-box table { margin: 0; }
        .net-box td { border: 0; padding: 2px 0; font-size: 14px; font-weight: bold; }
        .footer { margin-top: 26px; font-size: 10px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
    <table class="header" style="border:0;margin-bottom:18px">
        <tr>
            <td style="border:0;padding:0">
                <h1>{{ $college?->name ?? 'NEXUS College' }}</h1>
                <div class="muted">Official Monthly Salary Payslip — {{ $monthLabel }} ({{ $month }})</div>
            </td>
            <td style="border:0;padding:0;text-align:right;vertical-align:top">
                <span class="badge {{ $payroll->status === 'paid' ? 'paid' : ($payroll->status === 'provisional' ? 'provisional' : '') }}">
                    {{ ucfirst($payroll->status) }}
                </span>
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr><th colspan="4">Employee Details</th></tr>
        </thead>
        <tbody>
            <tr>
                <td style="width:20%"><strong>Employee Name</strong></td>
                <td style="width:30%">{{ $staff->user?->name ?? '—' }}</td>
                <td style="width:20%"><strong>Employee #</strong></td>
                <td style="width:30%">{{ $staff->employee_number }}</td>
            </tr>
            <tr>
                <td><strong>Department</strong></td>
                <td>{{ $staff->department?->name ?? 'Unassigned' }}</td>
                <td><strong>Designation</strong></td>
                <td>{{ $staff->designation ?? '—' }}</td>
            </tr>
            <tr>
                <td><strong>Employment Type</strong></td>
                <td>{{ ucfirst(str_replace('_', ' ', $staff->employment_type)) }}</td>
                <td><strong>Working Days</strong></td>
                <td>{{ $payroll->working_days }}</td>
            </tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width:55%">Earnings</th>
                <th class="right" style="width:45%">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Basic Salary</td>
                <td class="right">{{ number_format((float) $payroll->basic_salary, 2) }}</td>
            </tr>
            <tr>
                <td>Allowances</td>
                <td class="right">{{ number_format((float) $payroll->allowances, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td>Gross Salary</td>
                <td class="right">{{ number_format((float) $payroll->gross_salary, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width:55%">Deductions</th>
                <th class="right" style="width:45%">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    Attendance &amp; Unpaid Leave Deduction
                    <span class="muted">
                        (Absent: {{ $payroll->absent_days }}d, Half-days: {{ $payroll->half_days }}d, Unpaid Leave: {{ $payroll->unpaid_leave_days }}d)
                    </span>
                </td>
                <td class="right">{{ number_format((float) $payroll->attendance_deduction, 2) }}</td>
            </tr>
            <tr>
                <td>Other Deductions</td>
                <td class="right">{{ number_format((float) $payroll->other_deductions, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td>Total Deductions</td>
                <td class="right">{{ number_format((float) $payroll->total_deductions, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="net-box">
        <table>
            <tr>
                <td>Net Payable Salary</td>
                <td class="right">{{ number_format((float) $payroll->net_salary, 2) }}</td>
            </tr>
        </table>
    </div>

    @if($payroll->notes)
        <p class="muted" style="margin-top:12px"><strong>Notes:</strong> {{ $payroll->notes }}</p>
    @endif

    <div class="footer">
        Generated on {{ now()->format('d M Y H:i') }}
        @if($payroll->processor)
            · Processed by {{ $payroll->processor->name }}
        @endif
        @if($payroll->paid_at)
            · Paid on {{ $payroll->paid_at->format('d M Y H:i') }}
        @endif
    </div>
</body>
</html>
