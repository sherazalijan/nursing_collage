@extends('layouts.tenant')

@section('title', 'Parent Portal | ' . ($college->name ?? 'NEXUS'))
@section('crumb', 'Parent portal — Student progress, fees & results')

@push('styles')
<style>
    .child-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:22px;margin-bottom:22px;box-shadow:0 2px 6px rgba(20,40,70,.03)}
    .child-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:14px;margin-bottom:16px}
    .child-name{font-size:19px;font-weight:800;color:#172a46;margin:0 0 4px}
    .child-meta{font-size:12px;color:var(--muted)}
    .summary-strip{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:18px}
    .mini-box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:9px;padding:12px 14px}
    .mini-label{font-size:10px;text-transform:uppercase;font-weight:700;color:#64748b;letter-spacing:.5px}
    .mini-val{font-size:20px;font-weight:800;color:#111827;margin:4px 0 2px}
    .mini-sub{font-size:11px;color:#64748b}
    .badge{display:inline-block;padding:3px 9px;border-radius:12px;font-size:11px;font-weight:700}
    .badge-pass{background:#dcfce7;color:#15803d}
    .badge-fail{background:#fee2e2;color:#b91c1c}
    .badge-warn{background:#fef3c7;color:#b45309}
    .section-title{font-size:14px;font-weight:750;color:#1e293b;margin:18px 0 10px}
    @media(max-width:750px){.summary-strip{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div style="margin-bottom:20px;">
        <h1 style="font-size:22px;font-weight:800;color:#172a46;margin:0 0 4px;">Parent & Guardian Portal</h1>
        <p style="font-size:12px;color:var(--muted);margin:0;">Monitor your child's attendance, semester fee status, and official published examination results.</p>
    </div>

    @forelse($links as $link)
        @php
            $student = $link->student;
            $studentResults = $results->get($link->student_id, collect());
            $att = $attendanceByStudent->get($link->student_id, ['total' => 0, 'present' => 0, 'rate' => null]);
            $studentInvoices = $invoicesByStudent->get($link->student_id, collect());
            $totalBilled = (float) $studentInvoices->sum('total_amount');
            $totalPaid = (float) $studentInvoices->sum('paid_amount');
            $outstanding = max(0, round($totalBilled - $totalPaid, 2));
            $roll = $student->identifiers->firstWhere('type', 'roll_number')?->value ?? ($student->user?->username ?? '—');
        @endphp
        <section class="child-card">
            <div class="child-head">
                <div>
                    <h2 class="child-name">{{ $student->user?->name ?? 'Student' }}</h2>
                    <div class="child-meta">
                        Roll No: <strong>{{ $roll }}</strong>
                        · Program: <strong>{{ $student->program?->name ?? $student->program_name ?? 'BS Nursing' }}</strong>
                        · Batch: <strong>{{ $student->cohort?->name ?? $student->cohort_name ?? '—' }}</strong>
                        · Relationship: <strong>{{ $link->relationship }}</strong>
                    </div>
                </div>
                <span class="badge badge-pass">✓ Linked & Approved</span>
            </div>

            <div class="summary-strip">
                <div class="mini-box" style="border-left:4px solid {{ $att['rate'] !== null && $att['rate'] < 75 ? '#dc2626' : '#2563eb' }}">
                    <div class="mini-label">Attendance Rate (PNC Min 75%)</div>
                    <div class="mini-val">{{ $att['rate'] !== null ? $att['rate'].'%' : 'No records' }}</div>
                    <div class="mini-sub">{{ $att['present'] }} present out of {{ $att['total'] }} classes</div>
                </div>
                <div class="mini-box" style="border-left:4px solid {{ $outstanding > 0 ? '#dc2626' : '#16a34a' }}">
                    <div class="mini-label">Outstanding Fee Balance</div>
                    <div class="mini-val" style="color:{{ $outstanding > 0 ? '#dc2626' : '#16a34a' }}">PKR {{ number_format($outstanding, 0) }}</div>
                    <div class="mini-sub">Paid: PKR {{ number_format($totalPaid, 0) }} / Billed: PKR {{ number_format($totalBilled, 0) }}</div>
                </div>
                <div class="mini-box" style="border-left:4px solid #7c3aed">
                    <div class="mini-label">Published Results</div>
                    <div class="mini-val">{{ $studentResults->count() }} Subject(s)</div>
                    <div class="mini-sub">{{ $studentResults->where('is_pass', true)->count() }} passed · {{ $studentResults->where('is_pass', false)->count() }} failed</div>
                </div>
            </div>

            <div class="section-title">🏆 Published Examination Results</div>
            @if($studentResults->isEmpty())
                <p style="font-size:12px;color:var(--muted);margin:0 0 12px;">No examination results have been published for this student yet.</p>
            @else
                <div class="table-wrap" style="margin-bottom:16px;">
                    <table>
                        <thead>
                            <tr><th>Subject</th><th>Semester</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Outcome</th></tr>
                        </thead>
                        <tbody>
                        @foreach($studentResults as $result)
                            <tr>
                                <td><strong>{{ $result->offering->subject->name }}</strong></td>
                                <td>Semester {{ $result->offering->term->semester_number }}</td>
                                <td>{{ $result->total_marks }} / {{ $result->total_possible }}</td>
                                <td><strong>{{ $result->percentage }}%</strong></td>
                                <td><span class="badge" style="background:#eef4ff;color:#1d4ed8">{{ $result->grade }}</span></td>
                                <td><span class="badge {{ $result->is_pass ? 'badge-pass' : 'badge-fail' }}">{{ $result->is_pass ? 'Pass' : 'Fail' }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="section-title">💳 Fee Challans & Payment History</div>
            @if($studentInvoices->isEmpty())
                <p style="font-size:12px;color:var(--muted);margin:0;">No fee challans have been issued yet.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Challan #</th><th>Issue / Due Date</th><th>Billed</th><th>Paid</th><th>Balance</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                        @foreach($studentInvoices as $invoice)
                            <tr>
                                <td><strong>{{ $invoice->invoice_number }}</strong></td>
                                <td>{{ $invoice->issue_date->format('d M Y') }} (Due: {{ $invoice->due_date->format('d M Y') }})</td>
                                <td>PKR {{ number_format((float) $invoice->total_amount, 2) }}</td>
                                <td style="color:#15803d;font-weight:600">PKR {{ number_format((float) $invoice->paid_amount, 2) }}</td>
                                <td style="font-weight:700;color:{{ $invoice->balance > 0 ? '#b91c1c' : '#15803d' }}">PKR {{ number_format($invoice->balance, 2) }}</td>
                                <td>
                                    @if($invoice->status === 'paid')
                                        <span class="badge badge-pass">PAID</span>
                                    @elseif($invoice->status === 'partial')
                                        <span class="badge badge-warn">PARTIAL</span>
                                    @else
                                        <span class="badge badge-fail">UNPAID</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @empty
        <section class="panel">
            <p style="margin:0;color:var(--muted);">No student has been linked to your parent account yet. Please contact the college administration.</p>
        </section>
    @endforelse
@endsection
