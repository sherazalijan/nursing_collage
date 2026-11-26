<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Attendance | NEXUS</title>
<style>
body{font-family:Arial;background:#f4f5f7;color:#20242b;margin:0}
header{background:#20242b;color:white;padding:20px 5%}
main{max-width:1100px;margin:30px auto;padding:0 20px}
.card{background:white;padding:22px;border:1px solid #eee;border-radius:12px;margin-bottom:20px}
.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
label{display:block;font-size:13px;font-weight:bold;margin-bottom:6px}
input,select{width:100%;padding:11px;border:1px solid #ddd;border-radius:7px}
button,.btn{display:inline-block;background:#20242b;color:white;padding:10px 15px;border:0;border-radius:7px;text-decoration:none;cursor:pointer}
table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:12px;border-bottom:1px solid #eee}
.scroll{overflow-x:auto}.notice{background:#eef8f0;padding:12px;border-radius:8px}
@media(max-width:700px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<header>
    <strong>NEXUS — Attendance Management</strong>
    &nbsp; <a href="{{ route('tenant.dashboard') }}" style="color:white">Dashboard</a>
    @if(auth('tenant')->user()?->hasRole('college_admin'))
        &nbsp; · &nbsp; <a href="{{ route('tenant.admin.attendance.analytics.index') }}" style="color:white">Attendance Analytics</a>
    @endif
</header>
<main>
<h1>Attendance Management</h1>
@if(session('status'))<p class="notice">{{ session('status') }}</p>@endif
@if($errors->any())<p style="color:#b42318">@foreach($errors->all() as $error){{ $error }}<br>@endforeach</p>@endif

<section class="card">
<h2>Create attendance session</h2>
<form method="POST" action="{{ route('tenant.attendance.store') }}">
@csrf
<div class="grid">
<div><label>Course</label><select name="course_offering_id" required>
<option value="">Select course</option>
@foreach($offerings as $item)<option value="{{ $item->id }}">{{ $item->offering_code }} — {{ $item->subject->name }}</option>@endforeach
</select></div>
<div><label>Cohort (optional)</label><select name="cohort_id"><option value="">Use course cohort</option>
@foreach(\App\Models\Cohort::all() as $cohort)<option value="{{ $cohort->id }}">{{ $cohort->name }}</option>@endforeach
</select></div>
<div><label>Session title</label><input name="title" required placeholder="Anatomy lecture"></div>
<div><label>Session type</label><select name="session_type">
<option value="lecture">Lecture</option><option value="practical">Practical</option><option value="clinical">Clinical</option><option value="lab">Laboratory</option><option value="other">Other</option>
</select></div>
<div><label>Date</label><input type="date" name="attendance_date" value="{{ date('Y-m-d') }}" required></div>
<div><label>Start time</label><input type="time" name="starts_at" required></div>
<div><label>End time</label><input type="time" name="ends_at" required></div>
<div><label>Late after minutes</label><input type="number" name="late_after_minutes" value="15" min="0" max="180" required></div>
</div>
<p><button>Create session</button></p>
</form>
</section>

<section class="card">
<h2>Attendance sessions</h2>
<div class="scroll"><table>
<tr><th>Date</th><th>Session</th><th>Course</th><th>Type</th><th>Status</th><th>Action</th></tr>
@forelse($sessions as $session)
<tr>
<td>{{ $session->attendance_date->format('d M Y') }}</td>
<td>{{ $session->title }}</td><td>{{ $session->offering->subject->name }}</td>
<td>{{ ucfirst($session->session_type) }}</td><td>{{ ucfirst($session->status) }}</td>
<td><a class="btn" href="{{ route('tenant.attendance.show',$session->id) }}">Open</a></td>
</tr>
@empty
<tr><td colspan="6">No attendance sessions found.</td></tr>
@endforelse
</table></div>
</section>
</main>
</body>
</html>
