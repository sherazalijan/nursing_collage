<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Clinical Logbook | NEXUS</title></head>
<body style="font-family:Arial;background:#f4f5f7;color:#20242b;padding:25px">
<main style="max-width:950px;margin:20px auto;background:white;padding:25px;border-radius:12px">
<h1>My clinical logbook</h1>
<p>{{ $student->user->name }} — {{ $student->user->username }}</p>
@if(session('status'))<p style="background:#eef8f0;padding:12px">{{ session('status') }}</p>@endif
@if($errors->any())<div style="color:#b42318">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

<h2>Submit clinical activity</h2>
<form method="POST" action="{{ route('tenant.clinical.logs.store') }}">
@csrf
<p><label>Rotation<br><select name="clinical_rotation_id" required style="width:100%;padding:10px">
@foreach($rotations as $rotation)<option value="{{ $rotation->id }}">{{ $rotation->code }} — {{ $rotation->ward->name }}</option>@endforeach
</select></label></p>
<p><label>Log date<br><input type="date" name="log_date" required style="width:100%;padding:10px"></label></p>
<p><label>Clinical hours<br><input type="number" name="hours" min="0.5" max="24" step="0.5" required style="width:100%;padding:10px"></label></p>
<p><label>Clinical activities performed<br><textarea name="activity_summary" required rows="4" style="width:100%;padding:10px"></textarea></label></p>
<p><label>Reflection and learning<br><textarea name="reflection" rows="4" style="width:100%;padding:10px"></textarea></label></p>
<p style="color:#a12b2b"><strong>Privacy:</strong> Never enter patient names, medical record numbers, contact details or other identifiable patient information.</p>
<button type="submit" style="padding:12px 18px;background:#20242b;color:white;border:0;border-radius:7px">Submit logbook entry</button>
</form>

<h2>My submissions</h2>
@forelse($logs as $log)
<section style="border:1px solid #ddd;padding:15px;border-radius:8px;margin:14px 0">
<strong>{{ $log->rotation->code }}</strong> · {{ $log->log_date->format('d M Y') }}
<p>{{ $log->activity_summary }}</p>
<p>Hours: {{ $log->hours }} · Status: {{ ucfirst($log->status) }}</p>
@if($log->supervisor_feedback)<p>Feedback: {{ $log->supervisor_feedback }}</p>@endif
</section>
@empty
<p>No clinical log entries yet.</p>
@endforelse
<p><a href="{{ route('tenant.dashboard') }}">Back to dashboard</a></p>
</main>
</body>
</html>
