<section class="card" id="analytics" style="margin-top:20px;">
    <div style="border-bottom:1px solid var(--line); padding-bottom:12px; margin-bottom:16px;">
        <h2 style="font-size:16px; font-weight:700; margin:0; color:var(--ink);">5. Financial Analytics & Collection Trends</h2>
        <div style="font-size:12px; color:var(--muted);">Calculations derive from verified posted receipts. Partial payments, fee waivers, and refunds are audited separately.</div>
    </div>

    <!-- Analytics Breakdown Grid -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; margin-bottom:20px;">
        @foreach([
            ['Invoices Generated', $financeAnalytics['invoice_count'], 'var(--ink)'],
            ['Gross Billed', 'PKR '.number_format($financeAnalytics['billed'], 2), 'var(--blue)'],
            ['Verified Collections', 'PKR '.number_format($financeAnalytics['collected'], 2), 'var(--green)'],
            ['Outstanding Receivables', 'PKR '.number_format($financeAnalytics['outstanding'], 2), $financeAnalytics['outstanding'] > 0 ? 'var(--red)' : 'var(--green)'],
            ['Fully Settled Challans', $financeAnalytics['fully_paid'], 'var(--green)'],
            ['Partially Paid Challans', $financeAnalytics['partial'], 'var(--orange)'],
            ['Unpaid Challans', $financeAnalytics['unpaid'], 'var(--red)'],
            ['Overdue Accounts', $financeAnalytics['overdue'], 'var(--red)'],
            ['Discounted Accounts', $financeAnalytics['discounted'], 'var(--purple)'],
            ['50% Fee Concessions', $financeAnalytics['half_fee'], 'var(--purple)'],
            ['Scholarship Allocations', $financeAnalytics['scholarship'], 'var(--purple)']
        ] as [$label, $value, $color])
        <div style="background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:12px 14px;">
            <div style="font-size:11px; text-transform:uppercase; font-weight:700; color:var(--muted); letter-spacing:0.5px;">{{ $label }}</div>
            <strong style="font-size:18px; color:{{ $color }}; display:block; margin-top:4px;">{{ $value }}</strong>
        </div>
        @endforeach
    </div>

    <!-- Top & Lowest Payers -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:18px; margin-bottom:20px;">
        <div>
            <h3 style="font-size:13.5px; font-weight:700; color:var(--ink); margin-bottom:10px;">🌟 Highest Fee Contributors</h3>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Paid (PKR)</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($financeAnalytics['top_payers'] as $row)
                        <tr>
                            <td>
                                <strong>{{ $row['student']->user->name }}</strong>
                                <div class="table-sub">{{ $row['student']->user->username }}</div>
                            </td>
                            <td style="color:var(--green); font-weight:600;">PKR {{ number_format($row['paid'], 2) }}</td>
                            <td style="font-weight:600;">PKR {{ number_format($row['balance'], 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" style="text-align:center; color:var(--muted); padding:16px;">No posted payments found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <h3 style="font-size:13.5px; font-weight:700; color:var(--ink); margin-bottom:10px;">📉 Lowest Paying Students (With Payments)</h3>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Paid (PKR)</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($financeAnalytics['lowest_payers'] as $row)
                        <tr>
                            <td>
                                <strong>{{ $row['student']->user->name }}</strong>
                                <div class="table-sub">{{ $row['student']->user->username }}</div>
                            </td>
                            <td style="color:var(--orange); font-weight:600;">PKR {{ number_format($row['paid'], 2) }}</td>
                            <td style="font-weight:600; color:var(--red);">PKR {{ number_format($row['balance'], 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" style="text-align:center; color:var(--muted); padding:16px;">No posted payments found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Monthly Collections -->
    <h3 style="font-size:13.5px; font-weight:700; color:var(--ink); margin-bottom:10px;">📅 Monthly Net Collections (Receipts minus Refunds)</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Billing Month</th>
                    <th>Net Collected (PKR)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($financeAnalytics['monthly'] as $month)
                <tr>
                    <td style="font-weight:600;">{{ $month['month'] }}</td>
                    <td style="color:var(--green); font-weight:700;">PKR {{ number_format($month['amount'], 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="2" style="text-align:center; color:var(--muted); padding:16px;">No monthly collection events recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
