<section class="card" id="examination-analytics" style="margin-top:24px">
<h2>Examination analytics and merit reports</h2>
<p class="muted">Official analytics include approved and published results only.</p>

<form method="GET" action="" class="grid" style="margin:18px 0">
    <div>
        <label>Find student / roll number</label>
        <input name="search" value="{{ $examFilters['search'] ?? '' }}" placeholder="Student name or roll number">
    </div>
    <div>
        <label>Cohort / batch</label>
        <select name="cohort_id">
            <option value="">All cohorts</option>
            @foreach($examCohorts as $cohort)
                <option value="{{ $cohort->id }}" @selected(($examFilters['cohort_id'] ?? '') == $cohort->id)>{{ $cohort->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label>Academic term / semester</label>
        <select name="academic_term_id">
            <option value="">All terms</option>
            @foreach($examTerms as $term)
                <option value="{{ $term->id }}" @selected(($examFilters['academic_term_id'] ?? '') == $term->id)>
                    {{ $term->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div style="display:flex;gap:8px;align-items:end">
        <button type="submit">Apply filters</button>
        <a class="btn" href="{{ url()->current() }}">Clear</a>
    </div>
</form>

<div class="grid">
    @foreach([
        ['Published / approved results', $examAnalytics['total']],
        ['Passed', $examAnalytics['pass']],
        ['Failed', $examAnalytics['fail']],
        ['Pass rate', $examAnalytics['pass_rate'].'%'],
        ['Fail rate', $examAnalytics['fail_rate'].'%'],
        ['Overall average', $examAnalytics['average'].'%'],
    ] as [$label, $value])
        <div style="background:#f7f8fa;border:1px solid #e5e7eb;border-radius:9px;padding:15px">
            <div class="muted">{{ $label }}</div>
            <strong style="font-size:21px">{{ $value }}</strong>
        </div>
    @endforeach
</div>

<h3 style="margin-top:24px">Merit list — top 10 students</h3>
<div class="scroll">
<table>
    <tr><th>Rank</th><th>Student</th><th>Roll number</th><th>Batch</th><th>Average</th><th>Passed</th><th>Failed</th></tr>
    @forelse($examAnalytics['top_students'] as $row)
        <tr>
            <td><strong>{{ $row['rank'] }}</strong></td>
            <td>{{ $row['student']->user->name ?? 'Student' }}</td>
            <td>{{ $row['student']->user->username ?? '—' }}</td>
            <td>{{ $row['student']->cohort->name ?? '—' }}</td>
            <td><strong>{{ number_format($row['average'],2) }}%</strong></td>
            <td>{{ $row['passed'] }}</td>
            <td>{{ $row['failed'] }}</td>
        </tr>
    @empty
        <tr><td colspan="7">No approved or published results match these filters.</td></tr>
    @endforelse
</table>
</div>

<div class="grid" style="margin-top:20px">
    <div>
        <h3>Top 3 students</h3>
        <ol>
            @forelse($examAnalytics['top_three'] as $row)
                <li>{{ $row['student']->user->name ?? 'Student' }} — {{ number_format($row['average'],2) }}%</li>
            @empty
                <li>No results yet.</li>
            @endforelse
        </ol>
    </div>
    <div>
        <h3>Top 5 students</h3>
        <ol>
            @forelse($examAnalytics['top_five'] as $row)
                <li>{{ $row['student']->user->name ?? 'Student' }} — {{ number_format($row['average'],2) }}%</li>
            @empty
                <li>No results yet.</li>
            @endforelse
        </ol>
    </div>
</div>

<h3 style="margin-top:24px">Subject-wise performance</h3>
<div class="scroll"><table>
    <tr><th>Subject</th><th>Students / results</th><th>Average</th><th>Passed</th><th>Failed</th></tr>
    @forelse($examAnalytics['subject_performance'] as $row)
        <tr>
            <td>{{ $row['subject'] }}</td>
            <td>{{ $row['count'] }}</td>
            <td>{{ number_format($row['average'],2) }}%</td>
            <td>{{ $row['pass'] }}</td>
            <td>{{ $row['fail'] }}</td>
        </tr>
    @empty
        <tr><td colspan="5">No subject results available.</td></tr>
    @endforelse
</table></div>

<h3 style="margin-top:24px">Batch / cohort performance</h3>
<div class="scroll"><table>
    <tr><th>Cohort</th><th>Results</th><th>Average</th><th>Passed</th><th>Failed</th></tr>
    @forelse($examAnalytics['cohort_performance'] as $row)
        <tr>
            <td>{{ $row['cohort'] }}</td>
            <td>{{ $row['count'] }}</td>
            <td>{{ number_format($row['average'],2) }}%</td>
            <td>{{ $row['pass'] }}</td>
            <td>{{ $row['fail'] }}</td>
        </tr>
    @empty
        <tr><td colspan="5">No cohort results available.</td></tr>
    @endforelse
</table></div>

<h3 style="margin-top:24px">Grade distribution</h3>
<div class="scroll"><table>
    <tr><th>Grade</th><th>Number of results</th></tr>
    @forelse($examAnalytics['grade_distribution'] as $row)
        <tr><td>{{ $row['grade'] }}</td><td>{{ $row['count'] }}</td></tr>
    @empty
        <tr><td colspan="2">No grade data available.</td></tr>
    @endforelse
</table></div>
</section>
