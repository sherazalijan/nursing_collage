<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Timetable Management | NEXUS</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial;background:#f4f5f7;color:#20242b}
header{background:#20242b;color:white;padding:20px 5%}
main{max-width:1200px;margin:30px auto;padding:0 20px}
.card{background:white;border:1px solid #e5e7eb;padding:22px;border-radius:12px;margin-bottom:22px}
.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
label{display:block;font-weight:600;font-size:13px;margin-bottom:6px}
input,select{width:100%;padding:11px;border:1px solid #d1d5db;border-radius:7px;background:white}
button,.btn{background:#20242b;color:white;padding:10px 15px;border:0;border-radius:7px;cursor:pointer;text-decoration:none;display:inline-block}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{text-align:left;padding:11px;border-bottom:1px solid #eee}
.scroll{overflow-x:auto}.notice{padding:13px;background:#eef8f0;border-radius:8px;margin:14px 0}
.error{color:#b42318}.muted{color:#697386;font-size:13px}
@media(max-width:750px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<header><strong>NEXUS — Timetable Management</strong> <a href="{{ route('tenant.dashboard') }}" style="color:white">Dashboard</a></header>
<main>
<h1>Timetable and Class Scheduling</h1>
<p class="muted">Manage rooms, assign weekly classes and detect clashes before saving schedules.</p>

@if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

<section class="card">
<h2>1. Add classroom / laboratory</h2>
<form method="POST" action="{{ route('tenant.timetable.rooms.store') }}">
@csrf
<div class="grid">
<div><label>Room code</label><input name="code" placeholder="LAB-01" required></div>
<div><label>Room name</label><input name="name" placeholder="Nursing Skills Lab" required></div>
<div><label>Capacity</label><input type="number" name="capacity" min="1" value="40" required></div>
<div><label>Room type</label><select name="room_type">
<option value="classroom">Classroom</option>
<option value="laboratory">Laboratory</option>
<option value="clinical_lab">Clinical skills lab</option>
<option value="auditorium">Auditorium</option>
<option value="meeting_room">Meeting room</option>
</select></div>
<div><label>Location</label><input name="location" placeholder="First floor"></div>
</div>
<p><button>Create room</button></p>
</form>

<h3>Available rooms</h3>
<div class="scroll"><table>
<tr><th>Code</th><th>Name</th><th>Type</th><th>Capacity</th><th>Location</th></tr>
@foreach($rooms as $room)
<tr><td>{{ $room->code }}</td><td>{{ $room->name }}</td><td>{{ $room->room_type }}</td><td>{{ $room->capacity }}</td><td>{{ $room->location ?? '—' }}</td></tr>
@endforeach
</table></div>
</section>

<section class="card">
<h2>2. Schedule a recurring weekly class</h2>
<form method="POST" action="{{ route('tenant.timetable.store') }}">
@csrf
<div class="grid">
<div><label>Course offering</label><select name="course_offering_id" required>
<option value="">Select course</option>
@foreach($offerings as $item)
<option value="{{ $item->id }}">{{ $item->offering_code }} — {{ $item->subject->name }} ({{ $item->term->program->name }})</option>
@endforeach
</select></div>
<div><label>Student batch</label><select name="cohort_id" required>
<option value="">Select batch</option>
@foreach($cohorts as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
</select></div>
<div><label>Teacher</label><select name="teacher_user_id" required>
<option value="">Select teacher</option>
@foreach($teachers as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
</select></div>
<div><label>Classroom</label><select name="room_id" required>
<option value="">Select room</option>
@foreach($rooms->where('status','active') as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->capacity }} seats)</option>@endforeach
</select></div>
<div><label>Weekday</label><select name="day_of_week" required>
<option value="1">Monday</option><option value="2">Tuesday</option>
<option value="3">Wednesday</option><option value="4">Thursday</option>
<option value="5">Friday</option><option value="6">Saturday</option>
<option value="7">Sunday</option>
</select></div>
<div><label>Start time</label><input type="time" name="starts_at" required></div>
<div><label>End time</label><input type="time" name="ends_at" required></div>
<div><label>Effective from</label><input type="date" name="effective_from"></div>
<div><label>Effective until</label><input type="date" name="effective_until"></div>
</div>
<p class="muted">The scheduler checks for overlapping room, teacher and student-batch schedules on the same weekday and within overlapping effective dates.</p>
<button type="submit">Save timetable entry</button>
</form>
</section>

<section class="card">
<h2>3. Weekly timetable</h2>
<div class="scroll"><table>
<thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Batch</th><th>Teacher</th><th>Room</th><th>Effective period</th><th>Action</th></tr></thead>
<tbody>
@php($days = [1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'])
@forelse($entries as $entry)
<tr>
<td>{{ $days[$entry->day_of_week] }}</td>
<td>{{ substr($entry->starts_at,0,5) }}–{{ substr($entry->ends_at,0,5) }}</td>
<td>{{ $entry->offering->subject->name }}</td>
<td>{{ $entry->cohort->name }}</td>
<td>{{ $entry->teacher->name }}</td>
<td>{{ $entry->room->name }}</td>
<td>{{ $entry->effective_from?->format('d M Y') ?? 'No start' }} – {{ $entry->effective_until?->format('d M Y') ?? 'Ongoing' }}</td>
<td>
<form method="POST" action="{{ route('tenant.timetable.cancel',$entry) }}">
@csrf<button type="submit">Cancel</button></form>
</td>
</tr>
@empty
<tr><td colspan="8">No timetable entries created yet.</td></tr>
@endforelse
</tbody>
</table></div>
</section>
</main>
</body>
</html>
