<section class="card" id="analytics">
<h2>5. Finance analytics and reports</h2>
<p class="muted">Calculations use posted payments. Partial payment and fee concessions are classified separately.</p>

<form method="GET" action="{{ route('tenant.finance.index') }}" class="grid" style="margin:18px 0">
    <div><label>Student / roll number</label><input name="search" value="{{ $financeFilters['search'] ?? '' }}" placeholder="Search student"></div>
    <div><label>Cohort</label><select name="cohort_id"><option value="">All cohorts</option>
        @foreach($cohorts as $cohort)<option value="{{ $cohort->id }}" @selected(($financeFilters['cohort_id'] ?? '') == $cohort->id)>{{ $cohort->name }}</option>@endforeach
    </select></div>
    <div><label>From issue date</label><input type="date" name="from" value="{{ request('from') }}"></div>
    <div><label>To issue date</label><input type="date" name="to" value="{{ request('to') }}"></div>
    <div><label>Academic session</label><select name="academic_session_id"><option value="">All sessions</option>
        @foreach($sessions as $session)<option value="{{ $session->id }}" @selected(($financeFilters['academic_session_id'] ?? '') == $session->id)>{{ $session->name }}</option>@endforeach
    </select></div>
    <div style="display:flex;gap:8px;align-items:end;flex-wrap:wrap"><button>Apply filters</button><a class="btn" href="{{ route('tenant.finance.index') }}">Clear</a><a class="btn" href="{{ route('tenant.finance.reports.export', request()->only(['search','cohort_id','academic_session_id','from','to'])) }}">Download CSV</a></div>
</form>

<div class="grid">
@foreach([
    ['Invoices',$financeAnalytics['invoice_count']],
    ['Total billed','PKR '.number_format($financeAnalytics['billed'],2)],
    ['Collected','PKR '.number_format($financeAnalytics['collected'],2)],
    ['Outstanding','PKR '.number_format($financeAnalytics['outstanding'],2)],
    ['Fully paid',$financeAnalytics['fully_paid']],
    ['Partially paid',$financeAnalytics['partial']],
    ['Unpaid',$financeAnalytics['unpaid']],
    ['Overdue',$financeAnalytics['overdue']],
    ['Discounted',$financeAnalytics['discounted']],
    ['50% fee concessions',$financeAnalytics['half_fee']],
    ['Scholarship invoices',$financeAnalytics['scholarship']]
] as [$label,$value])
<div style="background:#f7f8fa;border:1px solid #e5e7eb;border-radius:9px;padding:15px">
    <div class="muted">{{ $label }}</div><strong style="font-size:20px">{{ $value }}</strong>
</div>
@endforeach
</div>

<div class="grid" style="margin-top:20px">
@foreach(['top_payers'=>'Highest fee payers','lowest_payers'=>'Lowest paying students (with payments)'] as $key=>$heading)
<div><h3>{{ $heading }}</h3><div class="scroll"><table>
<tr><th>Student</th><th>Paid (PKR)</th><th>Balance</th></tr>
@forelse($financeAnalytics[$key] as $row)
<tr><td>{{ $row['student']->user->name }}<br><span class="muted">{{ $row['student']->user->username }}</span></td>
<td>{{ number_format($row['paid'],2) }}</td><td>{{ number_format($row['balance'],2) }}</td></tr>
@empty<tr><td colspan="3">No posted payments found.</td></tr>@endforelse
</table></div></div>
@endforeach
</div>

<h3>Monthly collections</h3>
<div class="scroll"><table><tr><th>Month</th><th>Collected (PKR)</th></tr>
@forelse($financeAnalytics['monthly'] as $month)
<tr><td>{{ $month['month'] }}</td><td>{{ number_format($month['amount'],2) }}</td></tr>
@empty<tr><td colspan="2">No collections found.</td></tr>@endforelse
</table></div>
</section>
