<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Clinical Placements | NEXUS</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif}
header{background:#20242b;color:white;padding:20px 5%}main{max-width:1200px;margin:30px auto;padding:0 20px}
.card{background:white;border:1px solid #e5e7eb;padding:22px;border-radius:12px;margin-bottom:20px}
.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
label{display:block;font-size:13px;font-weight:600;margin-bottom:6px}
input,select,textarea{width:100%;padding:11px;border:1px solid #d1d5db;border-radius:7px;background:white}
button,.btn{background:#20242b;color:white;padding:10px 15px;border:0;border-radius:7px;cursor:pointer;text-decoration:none;display:inline-block}
table{width:100%;border-collapse:collapse;font-size:13px}th,td{text-align:left;padding:11px;border-bottom:1px solid #eee}
.scroll{overflow-x:auto}.notice{background:#eef8f0;padding:13px;border-radius:8px;margin:14px 0}
.error{color:#b42318}.muted{color:#697386;font-size:13px}
@media(max-width:750px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<header><strong>NEXUS — Clinical Education</strong> <a href="{{ route('tenant.dashboard') }}" style="color:white">Dashboard</a></header>
<main>
<h1>Clinical Placements and Rotations</h1>
<p class="muted">Manage hospital affiliations, clinical wards, preceptors, placement capacity and student competency.</p>
@if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

<section class="card">
<h2>1. Register affiliated hospital</h2>
<form method="POST" action="{{ route('tenant.clinical.sites.store') }}">
@csrf
<div class="grid">
<div><label>Hospital code</label><input name="code" required placeholder="SWAT-HOSP"></div>
<div><label>Hospital name</label><input name="name" required placeholder="Teaching Hospital"></div>
<div><label>Contact person</label><input name="contact_person"></div>
<div><label>Contact phone</label><input name="contact_phone"></div>
<div><label>Address</label><input name="address"></div>
</div><p><button>Add hospital</button></p>
</form>
<div class="scroll"><table><tr><th>Code</th><th>Hospital</th><th>Address</th><th>Status</th></tr>
@foreach($sites as $site)
<tr><td>{{ $site->code }}</td><td>{{ $site->name }}</td><td>{{ $site->address }}</td><td>{{ $site->status }}</td></tr>
@endforeach
</table></div>
</section>

<section class="card">
<h2>2. Register hospital ward</h2>
<form method="POST" action="{{ route('tenant.clinical.wards.store') }}">
@csrf
<div class="grid">
<div><label>Hospital</label><select name="hospital_site_id" required>
@foreach($sites as $site)<option value="{{ $site->id }}">{{ $site->name }}</option>@endforeach
</select></div>
<div><label>Ward code</label><input name="code" required placeholder="ICU-01"></div>
<div><label>Ward name</label><input name="name" required placeholder="Intensive Care Unit"></div>
<div><label>Student capacity</label><input type="number" name="capacity" min="1" required></div>
<div><label>Specialty</label><input name="specialty" placeholder="Critical Care"></div>
</div><p><button>Add ward</button></p>
</form>
</section>

<section class="card">
<h2>3. Register external clinical preceptor</h2>
<form method="POST" action="{{ route('tenant.clinical.preceptors.store') }}">
@csrf
<div class="grid">
<div><label>Hospital</label><select name="hospital_site_id" required>
@foreach($sites as $site)<option value="{{ $site->id }}">{{ $site->name }}</option>@endforeach
</select></div>
<div><label>Ward (optional)</label><select name="hospital_ward_id"><option value="">Not specified</option>
@foreach($wards as $ward)<option value="{{ $ward->id }}">{{ $ward->site->name }} — {{ $ward->name }}</option>@endforeach
</select></div>
<div><label>Preceptor name</label><input name="name" required></div>
<div><label>Designation</label><input name="designation"></div>
<div><label>Qualification</label><input name="qualification"></div>
<div><label>Registration number</label><input name="registration_number"></div>
<div><label>Phone</label><input name="phone"></div>
<div><label>Email</label><input type="email" name="email"></div>
</div><p><button>Register preceptor</button></p>
</form>
</section>

<section class="card">
<h2>4. Create clinical rotation and allocate students</h2>
<form method="POST" action="{{ route('tenant.clinical.rotations.store') }}">
@csrf
<div class="grid">
<div><label>Rotation code</label><input name="code" placeholder="BSN-ICU-2026-A" required></div>
<div><label>Course offering</label><select name="course_offering_id" required>
@foreach($offerings as $item)<option value="{{ $item->id }}">{{ $item->offering_code }} — {{ $item->subject->name }}</option>@endforeach
</select></div>
<div><label>Cohort</label><select name="cohort_id" required>
@foreach($cohorts as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
</select></div>
<div><label>Hospital</label><select name="hospital_site_id" required>
@foreach($sites as $site)<option value="{{ $site->id }}">{{ $site->name }}</option>@endforeach
</select></div>
<div><label>Ward</label><select name="hospital_ward_id" required>
@foreach($wards as $ward)<option value="{{ $ward->id }}">{{ $ward->site->name }} — {{ $ward->name }} ({{ $ward->capacity }} capacity)</option>@endforeach
</select></div>
<div><label>Maximum students</label><input type="number" name="max_students" min="1" required></div>
<div><label>Start date</label><input type="date" name="starts_on" required></div>
<div><label>End date</label><input type="date" name="ends_on" required></div>
<div><label>Required clinical hours</label><input type="number" name="required_hours" min="0" step="0.5" value="40" required></div>
</div>
<p><label>Clinical objectives</label><textarea name="objectives" rows="2"></textarea></p>
<label>Select allocated students (multiple selection)</label>
<select name="student_ids[]" multiple required size="8">
@foreach($students as $student)
<option value="{{ $student->id }}">{{ $student->user->name }} — {{ $student->user->username }} ({{ $student->cohort?->name ?? 'No cohort' }})</option>
@endforeach
</select>
<p class="muted">Only students who are enrolled in the offering's academic term and belong to the selected cohort can be assigned. A student cannot have overlapping active rotations.</p>
<p><button>Create rotation and allocate students</button></p>
</form>
</section>

<section class="card">
<h2>5. Schedule a clinical shift</h2>
<form method="POST" action="{{ route('tenant.clinical.sessions.store') }}">
@csrf
<div class="grid">
<div><label>Clinical rotation</label><select name="clinical_rotation_id" required>
@foreach($rotations as $rotation)<option value="{{ $rotation->id }}">{{ $rotation->code }} — {{ $rotation->ward->name }}</option>@endforeach
</select></div>
<div><label>Date</label><input type="date" name="session_date" required></div>
<div><label>Start time</label><input type="time" name="starts_at" required></div>
<div><label>End time</label><input type="time" name="ends_at" required></div>
<div><label>Clinical instructor</label><select name="instructor_user_id">
<option value="">Choose instructor</option>
@foreach($instructors as $instructor)<option value="{{ $instructor->id }}">{{ $instructor->name }}</option>@endforeach
</select></div>
<div><label>Hospital preceptor</label><select name="preceptor_id">
<option value="">Choose preceptor</option>
@foreach($preceptors as $preceptor)<option value="{{ $preceptor->id }}">{{ $preceptor->name }} — {{ $preceptor->site->name }}</option>@endforeach
</select></div>
</div><p><button>Schedule shift</button></p>
</form>
</section>

<section class="card">
<h2>6. Clinical competency catalogue</h2>
<form method="POST" action="{{ route('tenant.clinical.competencies.store') }}">
@csrf
<div class="grid">
<div><label>Code</label><input name="code" required placeholder="COMP-001"></div>
<div><label>Competency name</label><input name="name" required placeholder="Vital signs assessment"></div>
<div><label>Category</label><input name="category" required placeholder="Patient assessment"></div>
</div>
<p><label>Description</label><textarea name="description" rows="2"></textarea></p>
<button>Create competency</button>
</form>
<div class="scroll"><table><tr><th>Code</th><th>Competency</th><th>Category</th></tr>
@foreach($competencies as $item)<tr><td>{{ $item->code }}</td><td>{{ $item->name }}</td><td>{{ $item->category }}</td></tr>@endforeach
</table></div>
</section>

<section class="card">
<h2>7. Existing clinical rotations</h2>
<div class="scroll"><table>
<tr><th>Rotation</th><th>Hospital / Ward</th><th>Cohort</th><th>Period</th><th>Students</th><th>Shifts</th><th>Actions</th></tr>
@forelse($rotations as $rotation)
<tr>
<td>{{ $rotation->code }}<br>{{ $rotation->offering->subject->name }}</td>
<td>{{ $rotation->site->name }}<br>{{ $rotation->ward->name }}</td>
<td>{{ $rotation->cohort->name }}</td>
<td>{{ $rotation->starts_on->format('d M Y') }} – {{ $rotation->ends_on->format('d M Y') }}</td>
<td>{{ $rotation->students->count() }} / {{ $rotation->max_students }}</td>
<td>
@foreach($rotation->sessions as $session)
<div>{{ $session->session_date->format('d M') }} — {{ $session->starts_at }}</div>
<a href="{{ route('tenant.clinical.attendance',$session->id) }}">Attendance</a>
@endforeach
</td>
<td> {{ $rotation->status }}</td>
</tr>
@empty
<tr><td colspan="7">No clinical rotations yet.</td></tr>
@endforelse
</table></div>
</section>

<section class="card">
<h2>8. Student clinical logbook reviews</h2>
<div class="scroll"><table>
<tr><th>Student</th><th>Rotation</th><th>Date</th><th>Hours</th><th>Activity</th><th>Status / review</th></tr>
@foreach($logs as $log)
<tr>
<td>{{ $log->student->user->name }}</td><td>{{ $log->rotation->code }}</td>
<td>{{ $log->log_date->format('d M Y') }}</td><td>{{ $log->hours }}</td>
<td>{{ \Illuminate\Support\Str::limit($log->activity_summary,100) }}</td>
<td>
{{ $log->status }}
@if($log->status === 'submitted')
<form method="POST" action="{{ route('tenant.clinical.logs.review',$log->id) }}">
@csrf
<input name="supervisor_feedback" placeholder="Supervisor feedback">
<button name="decision" value="approved">Approve</button>
<button name="decision" value="rejected">Reject</button>
</form>
@endif
</td>
</tr>
@endforeach
</table></div>
</section>
</main>
</body>
</html>
