@extends('layouts.tenant')

@section('title', 'HR Payroll Management | NEXUS')
@section('crumb', 'Human Resources / Payroll')

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px}
    h1{font-size:23px;margin:0 0 5px}
    h2{font-size:16px;margin:0 0 12px}
    .muted{color:var(--muted);font-size:13px;line-height:1.5}
    .stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:18px}
    .stat{background:#fff;border:1px solid var(--line);border-radius:10px;padding:14px}
    .stat strong{display:block;font-size:20px;margin-top:6px}
    .filters{display:flex;gap:10px;align-items:end;flex-wrap:wrap}
    label{display:block;font-size:12px;font-weight:650;margin-bottom:5px;color:#58677d}
    input,select,textarea{width:100%;border:1px solid #dce3ed;border-radius:7px;padding:8px 10px;font:inherit;font-size:13px;background:#fff}
    .num-input{min-width:110px}
    .pill{display:inline-block;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;background:#eef4ff;color:#2456a6}
    .pill.paid{background:#e8f7ef;color:#12643e}
    .pill.pending{background:#fff8eb;color:#8a5200}
    .actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
    form.inline{display:inline}
    @media(max-width:950px){.stats{grid-template-columns:repeat(2,1fr)}}
    @media(max-width:600px){.stats{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>HR Payroll Processing</h1>
            <div class="muted">Configure staff salaries, process monthly payroll for {{ $monthLabel }}, and download PDF payslips.</div>
        </div>
        <a href="{{ route('tenant.hr.index') }}" class="btn gray">&larr; HR &amp; Staff Directory</a>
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

    <section class="card">
        <form method="GET" action="{{ route('tenant.hr.payroll') }}" class="filters">
            <div>
                <label for="payroll-month">Payroll month</label>
                <input id="payroll-month" type="month" name="month" value="{{ $month }}" required>
            </div>
            <button type="submit" class="btn">Load Month</button>
            <a href="{{ route('tenant.hr.payroll') }}" class="btn gray">Current Month</a>
        </form>
    </section>

    <div class="stats">
        <div class="stat"><span class="muted">Active staff</span><strong>{{ $summary['active_staff'] }}</strong></div>
        <div class="stat"><span class="muted">Processed ({{ $monthLabel }})</span><strong>{{ $summary['processed_count'] }}</strong></div>
        <div class="stat"><span class="muted">Marked paid</span><strong>{{ $summary['paid_count'] }}</strong></div>
        <div class="stat"><span class="muted">Total gross salary</span><strong>{{ number_format($summary['total_gross'], 2) }}</strong></div>
        <div class="stat"><span class="muted">Total net payable</span><strong>{{ number_format($summary['total_net'], 2) }}</strong></div>
    </div>

    <section class="card">
        <h2>1. Salary Structure &amp; Monthly Payroll Run ({{ $monthLabel }})</h2>
        <p class="muted">Enter or review each active staff member's basic salary, allowances, and fixed deductions. Attendance absences, half-days, and approved unpaid leave for {{ $monthLabel }} are deducted automatically from basic pay.</p>

        <form method="POST" action="{{ route('tenant.hr.payroll.process') }}">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Basic Salary</th>
                            <th>Allowances</th>
                            <th>Other Deductions</th>
                            <th>Month Attendance / Leave</th>
                            <th>Payroll Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($staff as $person)
                        @php
                            $existingPayroll = $payrollsByStaff->get($person->id);
                            $preview = $attendancePreviews->get($person->id, ['absent_days' => 0, 'half_days' => 0, 'unpaid_leave_days' => 0]);
                            $isPaid = $existingPayroll && $existingPayroll->status === 'paid';
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $person->user->name ?? 'Staff' }}</strong><br>
                                <span class="muted">{{ $person->employee_number }}{{ $person->designation ? ' · ' . $person->designation : '' }}</span>
                            </td>
                            <td>{{ $person->department?->name ?? '—' }}</td>
                            <td>
                                <input class="num-input" type="number" step="0.01" min="0"
                                       name="salaries[{{ $person->id }}][basic_salary]"
                                       value="{{ old("salaries.{$person->id}.basic_salary", number_format((float) ($person->basic_salary ?? 0), 2, '.', '')) }}"
                                       @disabled($isPaid)>
                            </td>
                            <td>
                                <input class="num-input" type="number" step="0.01" min="0"
                                       name="salaries[{{ $person->id }}][allowances]"
                                       value="{{ old("salaries.{$person->id}.allowances", number_format((float) ($person->allowances ?? 0), 2, '.', '')) }}"
                                       @disabled($isPaid)>
                            </td>
                            <td>
                                <input class="num-input" type="number" step="0.01" min="0"
                                       name="salaries[{{ $person->id }}][deductions]"
                                       value="{{ old("salaries.{$person->id}.deductions", number_format((float) ($person->deductions ?? 0), 2, '.', '')) }}"
                                       @disabled($isPaid)>
                            </td>
                            <td class="muted">
                                Absent: {{ $preview['absent_days'] }}d · Half: {{ $preview['half_days'] }}d · Unpaid Leave: {{ $preview['unpaid_leave_days'] }}d
                            </td>
                            <td>
                                @if($existingPayroll)
                                    <span class="pill {{ $existingPayroll->status === 'paid' ? 'paid' : '' }}">
                                        {{ ucfirst($existingPayroll->status) }}
                                    </span>
                                @else
                                    <span class="pill pending">Not processed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No active staff profiles found. Create staff profiles in HR Management first.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if($staff->isNotEmpty())
                <div style="margin-top:16px;display:grid;gap:12px;max-width:520px">
                    <div>
                        <label for="payroll-notes">Payroll Run Notes (optional)</label>
                        <input id="payroll-notes" name="notes" value="{{ old('notes') }}" placeholder="Monthly payroll cycle notes">
                    </div>
                    <div>
                        <button type="submit" class="btn green">Process Monthly Payroll ({{ $monthLabel }})</button>
                    </div>
                </div>
            @endif
        </form>
    </section>

    <section class="card">
        <h2>2. Processed Payroll Register &amp; Payslips ({{ $monthLabel }})</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Basic</th>
                        <th>Allowances</th>
                        <th>Gross</th>
                        <th>Att. / Leave Ded.</th>
                        <th>Other Ded.</th>
                        <th>Net Salary</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($payrolls as $record)
                    <tr>
                        <td>
                            <strong>{{ $record->staff->user->name ?? 'Staff' }}</strong><br>
                            <span class="muted">{{ $record->staff->employee_number ?? '—' }} · {{ $record->staff->department?->name ?? 'Unassigned' }}</span>
                        </td>
                        <td>{{ number_format((float) $record->basic_salary, 2) }}</td>
                        <td>{{ number_format((float) $record->allowances, 2) }}</td>
                        <td>{{ number_format((float) $record->gross_salary, 2) }}</td>
                        <td>
                            {{ number_format((float) $record->attendance_deduction, 2) }}
                            <div class="muted" style="font-size:11px">
                                A:{{ $record->absent_days }} H:{{ $record->half_days }} L:{{ $record->unpaid_leave_days }}
                            </div>
                        </td>
                        <td>{{ number_format((float) $record->other_deductions, 2) }}</td>
                        <td><strong>{{ number_format((float) $record->net_salary, 2) }}</strong></td>
                        <td>
                            <span class="pill {{ $record->status === 'paid' ? 'paid' : '' }}">
                                {{ ucfirst($record->status) }}
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="btn sm" href="{{ route('tenant.hr.payroll.payslip', [$record->staff_profile_id, $record->payroll_month]) }}">Download Payslip PDF</a>
                                @if($record->status !== 'paid')
                                    <form class="inline" method="POST" action="{{ route('tenant.hr.payroll.paid', $record) }}">
                                        @csrf
                                        <button type="submit" class="btn green sm">Mark Paid</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9">No payroll records processed for {{ $monthLabel }} yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
