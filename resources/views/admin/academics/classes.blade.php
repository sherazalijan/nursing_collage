<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Class Management | NEXUS</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#243247;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
main{max-width:1450px;margin:auto;padding:28px}.top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:22px}
h1{font-size:25px;margin:0 0 5px}h2{font-size:17px;margin:0 0 16px}.muted{color:#78869a;font-size:13px}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-bottom:20px}
.card{background:#fff;border:1px solid #e6ebf2;border-radius:12px;padding:21px;box-shadow:0 3px 12px #172b4d08}
.field{margin-bottom:12px}.field label{display:block;font-size:12px;font-weight:650;margin-bottom:6px;color:#58677d}
input,select,textarea{width:100%;border:1px solid #dce3ed;border-radius:7px;padding:10px 11px;font:inherit;font-size:13px;background:white}
.btn{display:inline-block;border:0;border-radius:7px;background:#2563eb;color:white;padding:10px 15px;font-size:13px;font-weight:650;text-decoration:none;cursor:pointer}
.btn.green{background:#11845b}.btn.gray{background:#64748b}.btn.red{background:#c03935;padding:7px 10px}
table{width:100%;border-collapse:collapse;font-size:13px}th{text-align:left;background:#f8fafc;color:#718096;font-size:11px;text-transform:uppercase}
th,td{padding:12px 10px;border-bottom:1px solid #edf0f4}td{vertical-align:middle}
.table-wrap{overflow-x:auto}.pill{display:inline-block;padding:4px 9px;border-radius:20px;background:#eef4ff;color:#2456a6;font-size:11px}
.alert{padding:12px 15px;background:#e8f7ef;color:#12643e;border-radius:8px;margin-bottom:15px;font-size:13px}
.errors{background:#fff0ed;color:#a83225;padding:12px 30px;border-radius:8px;margin-bottom:15px;font-size:13px}
.toolbar{display:flex;gap:9px;flex-wrap:wrap;margin-bottom:14px}.toolbar input{max-width:300px}
.actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
@media(max-width:800px){main{padding:15px}.grid{grid-template-columns:1fr}.card{padding:15px}}
@media print{body{background:white}main{padding:0;max-width:none}.no-print,.top,.grid,.alert,.errors{display:none!important}.card{border:0;box-shadow:none;padding:0}.print-title{display:block!important}table{font-size:11px}th,td{padding:8px;border:1px solid #aaa}}
</style>
</head>
<body>
<main>
<div class="top">
 <div><h1>Class & Section Management</h1><div class="muted">Create academic classes, manage student rosters and preserve class history</div></div>
 <div class="actions">
  <a class="btn gray" href="{{ route('tenant.admin.academics.index') }}">Academic Management</a>
  <a class="btn gray" href="{{ route('tenant.admin.academics.lifecycle') }}">Student Lifecycle</a>
  <a class="btn gray" href="{{ route('tenant.admin.academics.reports') }}">Academic Reports</a>
 </div>
</div>

@if(session('success'))<div class="alert">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors"><strong>Please correct the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="grid no-print">
<section class="card">
 <h2>Create a Class / Section</h2>
 <form method="POST" action="{{ route('tenant.admin.academics.classes.store') }}">
 @csrf
 <div class="field"><label>Class code (unique)</label><input name="class_code" required placeholder="BSN-S1-A-2026"></div>
 <div class="field"><label>Class name</label><input name="name" required placeholder="BS Nursing — Semester 1 — Section A"></div>
 <div class="field"><label>Program</label><select name="program_id" required><option value="">Select program</option>@foreach($programs as $program)<option value="{{ $program->id }}">{{ $program->name }}</option>@endforeach</select></div>
 <div class="field"><label>Academic semester / term</label><select name="academic_term_id" required><option value="">Select term</option>@foreach($terms as $term)<option value="{{ $term->id }}">{{ $term->program_name }} — {{ $term->session_name }} — Semester {{ $term->semester_number }}</option>@endforeach</select></div>
 <div class="field"><label>Student cohort (optional)</label><select name="cohort_id"><option value="">No cohort linked</option>@foreach($cohorts as $cohort)<option value="{{ $cohort->id }}">{{ $cohort->name }}</option>@endforeach</select></div>
 <div class="grid" style="gap:10px;margin:0">
  <div class="field"><label>Section</label><input name="section" value="A" required></div>
  <div class="field"><label>Capacity</label><input name="capacity" type="number" min="1" placeholder="e.g. 50"></div>
 </div>
 <div class="field"><label>Room label (optional)</label><input name="room_label" placeholder="Classroom 01"></div>
 <div class="field"><label>Assigned Class Teacher / In-charge (Editable)</label>
  <select name="class_teacher_user_id">
   <option value="">-- No Class Teacher Assigned --</option>
   @foreach($teachers as $teacher)
    <option value="{{ $teacher->id }}">{{ $teacher->name }} (@ {{ $teacher->username }})</option>
   @endforeach
  </select>
 </div>
 <button class="btn" type="submit">Create Class</button>
 </form>
</section>

<section class="card">
 <h2>Class Operations</h2>
 <p class="muted">Choose a class from the list to manage its roster. Removing a student preserves their membership history.</p>
 <form method="GET" class="toolbar">
  <input name="search" value="{{ request('search') }}" placeholder="Search class, code or program">
  <button class="btn" type="submit">Search</button>
 </form>
 <div class="muted">Classes: <strong>{{ $classes->total() }}</strong></div>
 <div style="margin-top:12px">
  <a class="btn green" href="#class-list">Manage class roster</a>
 </div>
</section>
</div>

<section class="card" id="class-list" style="margin-bottom:20px">
 <h2>Academic Classes</h2>
 <div class="table-wrap"><table>
 <thead><tr><th>Class</th><th>Program</th><th>Semester</th><th>Section</th><th>Cohort</th><th>Students</th><th>Status</th><th>Action</th></tr></thead>
 <tbody>
 @forelse($classes as $class)
 <tr>
  <td><strong>{{ $class->name }}</strong><div class="muted">{{ $class->class_code }}</div></td>
  <td>{{ $class->program_name }}</td><td>Semester {{ $class->semester_number }}</td>
  <td>{{ $class->section }}</td><td>{{ $class->cohort_name ?? '—' }}</td>
  <td><strong>{{ $class->student_count }}</strong>{{ $class->capacity ? ' / '.$class->capacity : '' }}</td>
  <td><span class="pill">{{ ucfirst($class->status) }}</span></td>
  <td><a class="btn" href="{{ route('tenant.admin.academics.classes', ['class_id'=>$class->id]) }}">Manage</a></td>
 </tr>
 @empty<tr><td colspan="8">No classes created yet.</td></tr>@endforelse
 </tbody></table></div>
 <div style="margin-top:15px">{{ $classes->links() }}</div>
</section>

@if($selectedClass)
<section class="card" style="margin-bottom:20px">
 <div class="top">
  <div><h2>{{ $selectedClass->name }}</h2><div class="muted">{{ $selectedClass->class_code }} · Student roster</div></div>
  <button class="btn gray no-print" onclick="window.print()">Print Class Register</button>
 </div>
 <div class="print-title" style="display:none;text-align:center;margin-bottom:20px">
  <h2>{{ config('app.name') }}</h2><h3>{{ $selectedClass->name }} — Student Register</h3>
  <p>Class Code: {{ $selectedClass->class_code }} | Date: {{ now()->format('d M Y') }}</p>
 </div>
 <div class="grid no-print">
  <form method="POST" action="{{ route('tenant.admin.academics.classes.students.add', $selectedClass->id) }}">
   @csrf
   <h2>Add Student</h2>
   <div class="field"><label>Student</label><select name="student_id" required><option value="">Choose student</option>@foreach($availableStudents as $student)<option value="{{ $student->id }}">{{ $student->name ?? 'Student #'.$student->id }} — {{ $student->admission_number ?? $student->admission_number ?? 'No ID' }}</option>@endforeach</select></div>
   <div class="field"><label>Remarks (optional)</label><input name="remarks" placeholder="Enrollment note"></div>
   <button class="btn green">Add to Class</button>
  </form>
  <form method="POST" action="{{ route('tenant.admin.academics.classes.update', $selectedClass->id) }}">
   @csrf @method('PUT')
   <h2>Edit Class</h2>
   <div class="field"><label>Class name</label><input name="name" value="{{ $selectedClass->name }}" required></div>
   <div class="grid" style="gap:10px;margin:0">
    <div class="field"><label>Section</label><input name="section" value="{{ $selectedClass->section }}" required></div>
    <div class="field"><label>Capacity</label><input name="capacity" type="number" min="1" value="{{ $selectedClass->capacity }}"></div>
   </div>
   <div class="field"><label>Room label</label><input name="room_label" value="{{ $selectedClass->room_label }}"></div>
   <div class="field"><label>Assigned Class Teacher / In-charge (Editable)</label>
    <select name="class_teacher_user_id">
     <option value="">-- No Class Teacher Assigned --</option>
     @foreach($teachers as $teacher)
      <option value="{{ $teacher->id }}" @selected(($selectedClass->class_teacher_user_id ?? null) == $teacher->id)>{{ $teacher->name }} (@ {{ $teacher->username }})</option>
     @endforeach
    </select>
   </div>
   <div class="field"><label>Status</label><select name="status">@foreach(['active','inactive','completed'] as $status)<option value="{{ $status }}" @selected($selectedClass->status===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
   <div style="display:flex;gap:10px;align-items:center">
    <button class="btn">Save Class Changes</button>
    <a class="btn green" href="{{ route('tenant.admin.academics.classes.subjects.index', $selectedClass->id) }}">📚 Manage Subjects & Syllabus</a>
   </div>
  </form>
 </div>
 <div class="muted" style="margin:10px 0">Current students: {{ $roster->count() }}</div>
 <div class="table-wrap"><table>
  <thead><tr><th>#</th><th>Student</th><th>Student / Admission ID</th><th>Email</th><th>Phone</th><th class="no-print">Action</th></tr></thead>
  <tbody>
  @forelse($roster as $i=>$student)
   <tr>
    <td>{{ $i+1 }}</td><td>{{ $student->name ?? 'Student #'.$student->student_id }}</td>
    <td>{{ $student->admission_number ?? $student->admission_number ?? '—' }}</td>
    <td>{{ $student->email ?? '—' }}</td><td>{{ $student->phone ?? '—' }}</td>
    <td class="no-print"><form method="POST" action="{{ route('tenant.admin.academics.classes.students.remove', [$selectedClass->id,$student->student_id]) }}" onsubmit="return confirm('Remove this student from the active roster? History will be preserved.')">@csrf @method('DELETE')<button class="btn red">Remove</button></form></td>
   </tr>
  @empty<tr><td colspan="6">No students assigned to this class.</td></tr>@endforelse
  </tbody>
 </table></div>
</section>
@endif
</main>
</body>
</html>
