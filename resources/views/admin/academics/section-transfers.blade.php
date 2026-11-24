<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Section Transfers | NEXUS</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f4f6fa;color:#202b3c;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
main{max-width:1450px;margin:auto;padding:30px}
.heading{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;gap:15px;flex-wrap:wrap}
h1{font-size:25px;margin:0 0 6px}
.muted{color:#788599;font-size:13px}
.card{background:#fff;border:1px solid #e7ebf1;border-radius:13px;padding:22px;box-shadow:0 3px 12px #172b4d08;margin-bottom:22px}
.card h2{font-size:17px;margin:0 0 18px}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-bottom:20px}
.field label{display:block;font-size:12px;font-weight:650;margin-bottom:6px;color:#596579}
input,select{width:100%;padding:11px 12px;border:1px solid #dfe4ec;border-radius:7px;background:white;font:inherit;font-size:13px;color:#273449}
.btn{display:inline-block;border:0;border-radius:7px;padding:11px 16px;background:#2563eb;color:white;font-weight:650;cursor:pointer;text-decoration:none;font-size:13px}
.btn.secondary{background:#fff;color:#334155;border:1px solid #dfe4ec}
.btn:hover{filter:brightness(.96)}
.alert{padding:13px 16px;border-radius:8px;margin-bottom:15px;background:#e8f7ef;color:#12643e;font-size:13px}
.alert.error{background:#fff0ed;color:#a83225}
.toolbar{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:15px}
.toolbar .actions{display:flex;gap:8px}
.table-wrap{overflow-x:auto;border:1px solid #edf0f4;border-radius:9px}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;color:#728096;background:#f8f9fb;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
th,td{padding:13px 11px;border-bottom:1px solid #edf0f4}
td{vertical-align:middle}
.empty{text-align:center;color:#788599;padding:30px}
.footer{display:flex;justify-content:flex-end;margin-top:20px}
.small{font-size:11px;color:#788599;margin-top:6px}
@media(max-width:800px){main{padding:16px}.grid{grid-template-columns:1fr}.card{padding:16px}}
</style>
</head>
<body>
<main>
    <div class="heading">
        <div>
            <h1>Section Transfers</h1>
            <div class="muted">Move students between sections while preserving their academic history.</div>
        </div>
        <a href="{{ route('tenant.admin.academics.lifecycle') }}" class="btn secondary">Academic Lifecycle</a>
    </div>

    @if(session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert error">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('tenant.admin.academics.section-transfers.store') }}"
          onsubmit="return confirm('Transfer the selected students to this section?');">
        @csrf

        <section class="card">
            <h2>Transfer details</h2>
            <div class="grid">
                <div class="field">
                    <label for="target_class_id">Destination class</label>
                    <select id="target_class_id" name="target_class_id" required>
                        <option value="">Choose destination class</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected(old('target_class_id') == $class->id)>
                                {{ $class->program_name }} — Semester {{ $class->semester_number }}
                                — {{ $class->name }} — Section {{ $class->section }}
                                (Capacity: {{ $class->capacity }})
                            </option>
                        @endforeach
                    </select>
                    <div class="small">The destination must match the students' program, semester and cohort.</div>
                </div>
                <div class="field">
                    <label for="remarks">Transfer remarks</label>
                    <input id="remarks" name="remarks" value="{{ old('remarks') }}"
                           placeholder="Reason for transfer">
                </div>
            </div>
        </section>

        <section class="card">
            <div class="toolbar">
                <h2 style="margin:0">Students with active class memberships</h2>
                <div class="actions">
                    <button type="button" class="btn secondary" onclick="selectStudents(true)">Select all</button>
                    <button type="button" class="btn secondary" onclick="selectStudents(false)">Clear</button>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Select</th>
                            <th>Student</th>
                            <th>Admission number</th>
                            <th>Current class</th>
                            <th>Section</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $student)
                            <tr>
                                <td><input style="width:auto" type="checkbox" class="transfer-student"
                                           name="student_ids[]" value="{{ $student->id }}"></td>
                                <td>{{ $student->name ?? 'Student '.$student->id }}</td>
                                <td>{{ $student->admission_number ?? '—' }}</td>
                                <td>{{ $student->class_name }}</td>
                                <td>{{ $student->section ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">No students with active class memberships were found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="footer">
                <button type="submit" class="btn">Transfer selected students</button>
            </div>
        </section>
    </form>
</main>

<script>
function selectStudents(checked) {
    document.querySelectorAll('.transfer-student').forEach(input => input.checked = checked);
}
</script>
</body>
</html>
