<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Finance Management | NEXUS</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif}
        header{background:#20242b;color:white;padding:20px 5%;display:flex;justify-content:space-between}
        main{max-width:1250px;margin:30px auto;padding:0 20px}
        .card{background:white;border:1px solid #e5e7eb;border-radius:12px;padding:22px;margin-bottom:22px}
        .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
        label{display:block;font-size:13px;font-weight:600;margin-bottom:6px}
        input,select{width:100%;padding:11px;border:1px solid #d1d5db;border-radius:7px;background:white}
        button,.btn{display:inline-block;padding:10px 15px;background:#20242b;color:white;border:0;border-radius:7px;cursor:pointer;text-decoration:none}
        table{width:100%;border-collapse:collapse;font-size:13px}
        th,td{text-align:left;padding:11px;border-bottom:1px solid #eee;vertical-align:top}
        .muted{color:#697386;font-size:13px;line-height:1.5}
        .notice{background:#eef8f0;border:1px solid #b7dfc0;padding:13px;border-radius:8px;margin-bottom:18px}
        .error{color:#b42318}
        .scroll{overflow-x:auto}
        .row{display:flex;gap:8px;align-items:end;margin:10px 0}
        .row>div{flex:1}
        .remove{background:#8e2525}
        .tag{background:#eef0f3;border-radius:15px;padding:4px 8px}
        nav{display:flex;gap:8px;flex-wrap:wrap;margin:20px 0}
        nav a{padding:8px 12px;border-radius:20px;background:white;border:1px solid #ddd;color:#20242b;text-decoration:none;font-size:13px}
        @media(max-width:750px){.grid{grid-template-columns:1fr}.row{align-items:stretch;flex-direction:column}}
    </style>
</head>
<body>
<header>
    <strong>NEXUS — Finance Management</strong>
    <a href="{{ route('tenant.dashboard') }}" style="color:white">Dashboard</a>
</header>
<main>
    <h1>Finance and Fee Management</h1>
    <p class="muted">Manage fee structures, installments, scholarships, challans and student payments.</p>

    @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="notice error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif

    <nav>
        <a href="#heads">Fee categories</a>
        <a href="#structures">Fee structures</a>
        <a href="#assign">Assign student fees</a>
        <a href="#invoices">Invoices and payments</a>
    </nav>

    <section class="card" id="heads">
        <h2>1. Fee categories</h2>
        <form method="POST" action="{{ route('tenant.finance.heads.store') }}">
            @csrf
            <div class="grid">
                <div><label>Code</label><input name="code" placeholder="TUITION" required></div>
                <div><label>Fee name</label><input name="name" placeholder="Tuition Fee" required></div>
                <div><label>Mandatory?</label><select name="is_mandatory"><option value="1">Yes</option><option value="0">No</option></select></div>
            </div>
            <p><label>Description</label><input name="description"></p>
            <button>Create fee category</button>
        </form>
        <div class="scroll"><table>
            <tr><th>Code</th><th>Fee category</th><th>Mandatory</th></tr>
            @foreach($heads as $head)
                <tr><td>{{ $head->code }}</td><td>{{ $head->name }}</td><td>{{ $head->is_mandatory ? 'Yes' : 'No' }}</td></tr>
            @endforeach
        </table></div>
    </section>

    <section class="card" id="structures">
        <h2>2. Create fee structure</h2>
        <form method="POST" action="{{ route('tenant.finance.structures.store') }}">
            @csrf
            <div class="grid">
                <div><label>Structure code</label><input name="code" placeholder="BSN-2026-FEE" required></div>
                <div><label>Structure name</label><input name="name" placeholder="BS Nursing 2026 Fee Schedule" required></div>
                <div><label>Program</label><select name="program_id"><option value="">All programs</option>
                    @foreach(\App\Models\Program::orderBy('name')->get() as $program)
                        <option value="{{ $program->id }}">{{ $program->name }}</option>
                    @endforeach
                </select></div>
                <div><label>Cohort</label><select name="cohort_id"><option value="">All cohorts</option>
                    @foreach(\App\Models\Cohort::orderBy('name')->get() as $cohort)
                        <option value="{{ $cohort->id }}">{{ $cohort->name }}</option>
                    @endforeach
                </select></div>
                <div><label>Academic session</label><select name="academic_session_id"><option value="">Not specified</option>
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}">{{ $session->name }}</option>
                    @endforeach
                </select></div>
                <div><label>Effective from</label><input type="date" name="effective_from"></div>
                <div><label>Effective until</label><input type="date" name="effective_until"></div>
            </div>

            <h3>Fee items</h3>
            <div id="feeItems">
                <div class="row fee-item">
                    <div><label>Fee category</label><select name="items[0][fee_head_id]" required>
                        <option value="">Select category</option>
                        @foreach($heads as $head)
                            <option value="{{ $head->id }}">{{ $head->name }}</option>
                        @endforeach
                    </select></div>
                    <div><label>Amount (PKR)</label><input type="number" name="items[0][amount]" min="0.01" step="0.01" required></div>
                </div>
            </div>
            <button type="button" onclick="addFeeItem()">Add fee item</button>

            <h3>Installment schedule</h3>
            <p class="muted">All installment percentages must total 100%. Example: 40%, 30%, 30%.</p>
            <div id="installments">
                <div class="row installment">
                    <div><label>Installment name</label><input name="installments[0][label]" value="First Installment" required></div>
                    <div><label>Due date</label><input type="date" name="installments[0][due_date]"></div>
                    <div><label>Percentage</label><input type="number" name="installments[0][percentage]" min="0.01" max="100" step="0.01" value="100" required></div>
                </div>
            </div>
            <button type="button" onclick="addInstallment()">Add installment</button>
            <p><button type="submit">Save fee structure</button></p>
        </form>
    </section>

    <section class="card" id="assign">
        <h2>3. Assign fee structure to a student</h2>
        <form method="POST" action="{{ route('tenant.finance.assignments.store') }}">
            @csrf
            <div class="grid">
                <div><label>Student</label><select name="student_id" required>
                    <option value="">Select student</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}">{{ $student->user->name }} — {{ $student->user->username }}</option>
                    @endforeach
                </select></div>
                <div><label>Fee structure</label><select name="fee_structure_id" required>
                    <option value="">Select fee structure</option>
                    @foreach($structures as $structure)
                        @if($structure->status === 'active')
                            <option value="{{ $structure->id }}">{{ $structure->name }} ({{ $structure->code }})</option>
                        @endif
                    @endforeach
                </select></div>
                <div><label>Academic session</label><select name="academic_session_id">
                    <option value="">Use structure session</option>
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}">{{ $session->name }}</option>
                    @endforeach
                </select></div>
            </div>
            <p class="muted">Invoices are generated automatically for each installment. Active approved scholarships are applied during generation.</p>
            <button type="submit">Assign fees and generate invoices</button>
        </form>

        <h3>Existing fee structures</h3>
        @foreach($structures as $structure)
            <p>
                <strong>{{ $structure->name }}</strong> —
                {{ $structure->items->count() }} fee items,
                {{ $structure->installments->count() }} installments
                @foreach($structure->installments as $installment)
                    <span class="tag">{{ $installment->label }}: {{ $installment->percentage }}%</span>
                @endforeach
            </p>
        @endforeach
    </section>

    <section class="card" id="invoices">
        <h2>4. Student invoices, challans and payments</h2>
        <div class="scroll"><table>
            <thead>
                <tr><th>Invoice</th><th>Student</th><th>Due date</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th>Payment</th></tr>
            </thead>
            <tbody>
            @forelse($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->invoice_number }}</td>
                    <td>{{ $invoice->student->user->name }}<br>{{ $invoice->student->user->username }}</td>
                    <td>{{ $invoice->due_date->format('d M Y') }}</td>
                    <td>PKR {{ number_format((float)$invoice->total_amount, 2) }}</td>
                    <td>PKR {{ number_format($invoice->paid_amount, 2) }}</td>
                    <td>PKR {{ number_format($invoice->balance, 2) }}</td>
                    <td>{{ ucfirst($invoice->status) }}</td>
                    <td>
                        @if($invoice->balance > 0)
                            <form method="POST" action="{{ route('tenant.finance.payments.store', $invoice) }}">
                                @csrf
                                <input type="number" name="amount" min="0.01" max="{{ $invoice->balance }}" step="0.01" placeholder="Amount" required>
                                <select name="payment_method" required>
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer">Bank transfer</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="online">Online</option>
                                    <option value="other">Other</option>
                                </select>
                                <input name="reference" placeholder="Reference (optional)">
                                <button type="submit">Record payment</button>
                            </form>
                            <form method="POST" action="{{ route('tenant.finance.fines.store', $invoice) }}">
                                @csrf
                                <input type="number" name="amount" min="0.01" step="0.01" placeholder="Fine amount" required>
                                <input name="description" placeholder="Fine reason" required>
                                <button type="submit">Add fine</button>
                            </form>
                        @else
                            Fully paid
                        @endif
                        @foreach($invoice->payments as $payment)
                            <div class="tag">
                                {{ $payment->receipt_number }} — PKR {{ number_format((float)$payment->amount, 2) }}
                            </div>

                            @php
                                $refundReserved = $payment->refunds
                                    ->whereIn('status', ['pending', 'approved'])
                                    ->sum('amount');
                                $refundAvailable = max(
                                    0,
                                    round((float)$payment->amount - (float)$refundReserved, 2)
                                );
                            @endphp

                            @if($refundAvailable > 0)
                                <form method="POST" action="{{ route('tenant.finance.refunds.store', $payment) }}">
                                    @csrf
                                    <input type="number" name="amount" min="0.01"
                                           max="{{ $refundAvailable }}" step="0.01"
                                           placeholder="Refund amount (PKR)" required>
                                    <input name="reason" maxlength="1000"
                                           placeholder="Refund reason" required>
                                    <button type="submit">Request refund</button>
                                </form>
                            @endif

                            @foreach($payment->refunds as $refund)
                                <div class="tag">
                                    Refund #{{ $refund->id }}:
                                    PKR {{ number_format((float)$refund->amount, 2) }}
                                    — {{ ucfirst($refund->status) }}
                                </div>

                                @if($refund->status === 'pending' && auth('tenant')->user()->hasRole('college_admin'))
                                    <form method="POST" action="{{ route('tenant.finance.refunds.decision', $refund) }}">
                                        @csrf
                                        <button type="submit" name="decision" value="approved">Approve refund</button>
                                        <button type="submit" name="decision" value="rejected">Reject refund</button>
                                    </form>
                                @endif
                            @endforeach
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">No invoices generated yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div>{{ $invoices->links() }}</div>
    </section>

@include('admin.finance.analytics')
</main>

<script>
let feeIndex = 1;
let installmentIndex = 1;

function addFeeItem() {
    const container = document.getElementById('feeItems');
    const row = document.createElement('div');
    row.className = 'row fee-item';
    row.innerHTML = `
        <div><label>Fee category</label><select name="items[${feeIndex}][fee_head_id]" required>
            <option value="">Select category</option>
            @foreach($heads as $head)
                <option value="{{ $head->id }}">{{ $head->name }}</option>
            @endforeach
        </select></div>
        <div><label>Amount (PKR)</label><input type="number" name="items[${feeIndex}][amount]" min="0.01" step="0.01" required></div>
        <button type="button" class="remove" onclick="this.parentElement.remove()">Remove</button>`;
    container.appendChild(row);
    feeIndex++;
}

function addInstallment() {
    const container = document.getElementById('installments');
    const row = document.createElement('div');
    row.className = 'row installment';
    row.innerHTML = `
        <div><label>Installment name</label><input name="installments[${installmentIndex}][label]" required></div>
        <div><label>Due date</label><input type="date" name="installments[${installmentIndex}][due_date]"></div>
        <div><label>Percentage</label><input type="number" name="installments[${installmentIndex}][percentage]" min="0.01" max="100" step="0.01" required></div>
        <button type="button" class="remove" onclick="this.parentElement.remove()">Remove</button>`;
    container.appendChild(row);
    installmentIndex++;
}
</script>
</body>
</html>
