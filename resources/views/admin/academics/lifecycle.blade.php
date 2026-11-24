<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Academic Lifecycle | NEXUS</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#202b3c;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
main{max-width:1450px;margin:auto;padding:30px}.heading{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;gap:15px;flex-wrap:wrap}
h1{font-size:25px;margin:0 0 6px}.muted{color:#788599;font-size:13px}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin-bottom:22px}
.card{background:#fff;border:1px solid #e7ebf1;border-radius:13px;padding:22px;box-shadow:0 3px 12px #172b4d08}
.card h2{font-size:17px;margin:0 0 18px}.field{margin-bottom:13px}.field label{display:block;font-size:12px;font-weight:650;margin-bottom:6px;color:#596579}
input,select,textarea{width:100%;padding:11px 12px;border:1px solid #dfe4ec;border-radius:7px;background:white;font:inherit;font-size:13px;color:#273449}
textarea{min-height:65px;resize:vertical}.btn{border:0;border-radius:7px;padding:11px 16px;background:#2563eb;color:white;font-weight:650;cursor:pointer}.btn:hover{background:#1d4ed8}
.btn.green{background:#12845b}.btn.green:hover{background:#08734d}
table{width:100%;border-collapse:collapse;font-size:13px}th{text-align:left;color:#728096;background:#f8f9fb;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
th,td{padding:13px 11px;border-bottom:1px solid #edf0f4}td{vertical-align:middle}
.table-wrap{overflow-x:auto}.pill{padding:4px 8px;background:#eef4ff;color:#2456a6;border-radius:20px;font-size:11px}
.alert{padding:13px 16px;border-radius:8px;margin-bottom:15px;background:#e8f7ef;color:#12643e;font-size:13px}
.alert.error{background:#fff0ed;color:#a83225}.actions{display:flex;gap:10px;flex-wrap:wrap}
.toolbar{display:flex;gap:10px;margin-bottom:15px;flex-wrap:wrap}.toolbar input{max-width:300px}
.pagination{margin-top:18px}.pagination nav{display:flex;justify-content:space-between}
.small{font-size:11px;color:#788599}
@media(max-width:800px){main{padding:16px}.grid{grid-template-columns:1fr}.card{padding:16px}}
</style>
</head>
<body>
<main>
    <div class="heading">
        <div>
            <h1>Academic Lifecycle</h1>
            <div class="muted">Student promotions, cohort transfers and academic transition records</div>
        </div>
        <a href="{{ route('tenant.admin.academics.index') }}" class="btn" style="text-decoration:none">Academic Management</a>
    </div>

    @if(session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif

    @if(session('failures'))
        <div class="alert error">
            <strong>Some operations could not be completed:</strong>
            <ul>@foreach(session('failures') as $failure)<li>{{ $failure }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid">
        <section class="card">
            <h2>Semester Promotion</h2>
            <p class="muted">Select students and promote them to a later semester. Each student is validated independently.</p>
            <form method="POST" action="{{ route('tenant.admin.academics.lifecycle.promote') }}" id="promotionForm">
                @csrf
                <div class="field">
                    <label>Target academic term</label>
                    <select name="target_term_id" required>
                        <option value="">Select target term</option>
                        @foreach($terms as $term)
                            <option value="{{ $term->id }}">{{ $term->program?->name }} — {{ $term->session?->name }} — Semester {{ $term->semester_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>New cohort (optional)</label>
                    <select name="target_cohort_id">
                        <option value="">Keep current cohort</option>
                        @foreach($cohorts as $cohort)
                            <option value="{{ $cohort->id }}">{{ $cohort->name }} — {{ $cohort->program?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Effective date</label><input type="date" name="effective_on" value="{{ date('Y-m-d') }}" required></div>
                <div class="field"><label>Reason</label><input name="reason" maxlength="2000" placeholder="e.g. Successful completion of previous semester"></div>
                <div class="field"><label>Remarks</label><textarea name="remarks" placeholder="Additional academic notes"></textarea></div>
                <div class="actions">
                    <button class="btn" type="submit"
                        formaction="{{ route('tenant.admin.academics.lifecycle.preview') }}"
                        formmethod="POST">Preview eligibility</button>
                    <button class="btn green" type="submit">Promote selected students</button>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Cohort Transfer</h2>
            <p class="muted">Transfer selected students between cohorts within the same academic program.</p>
            <form method="POST" action="{{ route('tenant.admin.academics.lifecycle.transfer') }}" id="transferForm">
                @csrf
                <div class="field">
                    <label>Destination cohort</label>
                    <select name="target_cohort_id" required>
                        <option value="">Select destination cohort</option>
                        @foreach($cohorts as $cohort)
                            <option value="{{ $cohort->id }}">{{ $cohort->name }} — {{ $cohort->program?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Effective date</label><input type="date" name="effective_on" value="{{ date('Y-m-d') }}" required></div>
                <div class="field"><label>Reason</label><input name="reason" maxlength="2000" placeholder="Reason for transfer"></div>
                <div class="field"><label>Remarks</label><textarea name="remarks" placeholder="Additional notes"></textarea></div>
                <button class="btn green" type="submit">Transfer selected students</button>
            </form>
            <p class="small">Select students from the list below before submitting either operation.</p>
        </section>
    </div>

    <section class="card" style="margin-bottom:22px">
        <h2>Student Selection</h2>
        <form method="GET" class="toolbar">
            <input name="search" value="{{ request('search') }}" placeholder="Search student name, email or ID">
            <select name="cohort_id" style="max-width:240px">
                <option value="">All cohorts</option>
                @foreach($cohorts as $cohort)
                    <option value="{{ $cohort->id }}" @selected((string)request('cohort_id') === (string)$cohort->id)>{{ $cohort->name }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit">Search</button>
            <a href="{{ route('tenant.admin.academics.lifecycle') }}" style="padding:10px;color:#52627a">Clear</a>
        </form>

        <div class="actions" style="margin-bottom:12px">
            <button type="button" class="btn" onclick="selectAll(true)">Select all on page</button>
            <button type="button" class="btn" style="background:#64748b" onclick="selectAll(false)">Clear selection</button>
            <span class="muted" id="selectedCount">0 selected</span>
        </div>

        <div class="table-wrap">
        <table>
            <thead><tr><th><input type="checkbox" onclick="togglePage(this)" style="width:auto"></th><th>Student</th><th>Program</th><th>Cohort</th><th>Academic status</th></tr></thead>
            <tbody>
            @forelse($students as $student)
                <tr>
                    <td><input class="student-check" type="checkbox" value="{{ $student->id }}" style="width:auto"></td>
                    <td><strong>{{ $student->user?->name ?? 'Student #'.$student->id }}</strong><div class="small">{{ $student->user?->email }}</div></td>
                    <td>{{ $student->program?->name ?? $student->program_name ?? '—' }}</td>
                    <td>{{ $student->cohort?->name ?? $student->cohort_name ?? '—' }}</td>
                    <td><span class="pill">{{ ucfirst($student->academic_status ?? 'active') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5">No students found.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        <div class="pagination">{{ $students->links() }}</div>
    </section>

    <section class="card">
        <h2>Academic Transition History</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Student</th><th>Transition</th><th>From</th><th>To</th><th>Approved by</th><th>Reason</th></tr></thead>
            <tbody>
            @forelse($transitions as $transition)
                <tr>
                    <td>{{ $transition->effective_on?->format('d M Y') }}</td>
                    <td>{{ $transition->student?->user?->name ?? 'Student #'.$transition->student_id }}</td>
                    <td><span class="pill">{{ ucfirst(str_replace('_', ' ', $transition->transition_type)) }}</span></td>
                    <td>{{ $transition->fromCohort?->name ?? '—' }}<div class="small">{{ $transition->fromTerm ? 'Semester '.$transition->fromTerm->semester_number : '' }}</div></td>
                    <td>{{ $transition->toCohort?->name ?? '—' }}<div class="small">{{ $transition->toTerm ? 'Semester '.$transition->toTerm->semester_number : '' }}</div></td>
                    <td>{{ $transition->approver?->name ?? '—' }}</td>
                    <td>{{ $transition->reason ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No academic transitions recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        <div class="pagination">{{ $transitions->links() }}</div>
    </section>
</main>

<script>
function selectedIds(){
    return Array.from(document.querySelectorAll('.student-check:checked')).map(el=>el.value);
}
function updateCount(){
    document.getElementById('selectedCount').textContent=selectedIds().length+' selected';
}
function selectAll(value){
    document.querySelectorAll('.student-check').forEach(el=>el.checked=value);
    updateCount();
}
function togglePage(el){selectAll(el.checked);}
document.querySelectorAll('.student-check').forEach(el=>el.addEventListener('change',updateCount));
['promotionForm','transferForm'].forEach(id=>{
    document.getElementById(id).addEventListener('submit',function(e){
        const ids=selectedIds();
        if(!ids.length){e.preventDefault();alert('Select at least one student first.');return;}
        ids.forEach(id=>{
            const input=document.createElement('input');
            input.type='hidden';input.name='student_ids[]';input.value=id;
            this.appendChild(input);
        });
    });
});
</script>
</body>
</html>
