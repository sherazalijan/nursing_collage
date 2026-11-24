<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Class Rosters | NEXUS</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#202b3c;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
main{max-width:1400px;margin:auto;padding:30px}.heading{display:flex;justify-content:space-between;gap:15px;align-items:center;flex-wrap:wrap;margin-bottom:24px}
h1{font-size:25px;margin:0 0 6px}.muted{font-size:13px;color:#788599}
.card{background:#fff;border:1px solid #e7ebf1;border-radius:13px;padding:22px;margin-bottom:20px;box-shadow:0 3px 12px #172b4d08}
.grid{display:grid;grid-template-columns:2fr 1fr;gap:15px}.field label{display:block;font-size:12px;font-weight:650;margin-bottom:6px;color:#596579}
input,select{width:100%;padding:11px 12px;border:1px solid #dfe4ec;border-radius:7px;font:inherit;font-size:13px;background:white}
.btn{border:0;border-radius:7px;padding:11px 16px;background:#2563eb;color:white;font-weight:650;cursor:pointer;text-decoration:none;font-size:13px;display:inline-block}
.btn.secondary{background:white;color:#334155;border:1px solid #dfe4ec}.btn.danger{background:#fff0ed;color:#a83225;border:1px solid #ffd5cc}
.toolbar{display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:15px}
.stats{display:flex;gap:10px;flex-wrap:wrap}.stat{padding:12px 15px;background:#f8faff;border:1px solid #e7edf7;border-radius:9px;font-size:13px}
.alert{padding:13px 16px;border-radius:8px;margin-bottom:15px;background:#e8f7ef;color:#12643e;font-size:13px}.alert.error{background:#fff0ed;color:#a83225}
.table-wrap{overflow-x:auto;border:1px solid #edf0f4;border-radius:9px}table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;color:#728096;background:#f8f9fb;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
th,td{padding:13px 11px;border-bottom:1px solid #edf0f4}td{vertical-align:middle}.empty{text-align:center;color:#788599;padding:30px}
@media(max-width:750px){main{padding:15px}.grid{grid-template-columns:1fr}.card{padding:15px}}
</style>
</head>
<body>
<main>
    <div class="heading">
        <div>
            <h1>Class Roster Management</h1>
            <div class="muted">Manage class membership, capacity and printable registers.</div>
        </div>
        <a class="btn secondary" href="{{ route('tenant.admin.academics.section-transfers.index') }}">Section Transfers</a>
    </div>

    @if(session('success'))<div class="alert">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <section class="card">
        <form method="GET" action="{{ route('tenant.admin.academics.rosters.index') }}" class="grid">
            <div class="field">
                <label for="class_id">Choose class</label>
                <select id="class_id" name="class_id" required>
                    <option value="">Select a class</option>
                    @foreach($classes as $item)
                        <option value="{{ $item->id }}" @selected(request('class_id') == $item->id)>
                            {{ $item->program_name }} — Semester {{ $item->semester_number }}
                            — {{ $item->name }} / Section {{ $item->section }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;align-items:end">
                <button class="btn" type="submit">View roster</button>
            </div>
        </form>
    </section>

    @if($class)
        <section class="card">
            <div class="toolbar">
                <div>
                    <h2 style="margin:0 0 5px">{{ $class->name }} — Section {{ $class->section }}</h2>
                    <div class="muted">Class roster and active student memberships</div>
                </div>
                <div class="stats">
                    <div class="stat"><strong>{{ $activeCount }}</strong> / {{ $class->capacity }} students</div>
                    <div class="stat"><strong>{{ max(0, (int)$class->capacity - $activeCount) }}</strong> seats available</div>
                    <a class="btn secondary" target="_blank"
                       href="{{ route('tenant.admin.academics.rosters.print', ['class_id' => $class->id]) }}">Print register</a>
                </div>
            </div>

            <form method="POST" action="{{ route('tenant.admin.academics.rosters.store') }}" class="grid" style="margin-bottom:22px">
                @csrf
                <input type="hidden" name="class_id" value="{{ $class->id }}">
                <div class="field">
                    <label for="student_id">Add eligible student</label>
                    <select id="student_id" name="student_id" required>
                        <option value="">Choose student</option>
                        @foreach($availableStudents as $student)
                            <option value="{{ $student->id }}">
                                {{ $student->name ?? 'Student '.$student->id }}
                                — {{ $student->admission_number ?? 'No admission number' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;align-items:end">
                    <button class="btn" type="submit" @disabled($activeCount >= (int)$class->capacity)>Add student</button>
                </div>
            </form>

            <div class="table-wrap">
                <table>
                    <thead><tr><th>#</th><th>Student</th><th>Admission number</th><th>Joined</th><th>Action</th></tr></thead>
                    <tbody>
                    @forelse($students as $i => $student)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $student->name ?? 'Student '.$student->student_id }}</td>
                            <td>{{ $student->admission_number ?? '—' }}</td>
                            <td>{{ $student->joined_on ?? '—' }}</td>
                            <td>
                                <form method="POST" action="{{ route('tenant.admin.academics.rosters.destroy', $student->membership_id) }}"
                                      onsubmit="return confirm('Remove this student from the active class roster?');">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="class_id" value="{{ $class->id }}">
                                    <button class="btn danger" type="submit">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No active students in this class yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</main>
</body>
</html>
