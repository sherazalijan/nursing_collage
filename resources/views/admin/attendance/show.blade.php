<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Live Attendance | NEXUS</title>
<style>
body{font-family:Arial;background:#f4f5f7;color:#20242b;margin:0}
header{background:#20242b;color:white;padding:20px 5%}
main{max-width:1100px;margin:30px auto;padding:0 20px}
.card{background:white;padding:22px;border:1px solid #eee;border-radius:12px;margin-bottom:20px}
.qr{text-align:center;min-height:290px;padding:15px}
button,.btn{background:#20242b;color:white;border:0;border-radius:7px;padding:11px 16px;cursor:pointer;text-decoration:none;display:inline-block}
table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:12px;border-bottom:1px solid #eee}
select{padding:9px;border:1px solid #ddd;border-radius:7px}
.scroll{overflow-x:auto}.stats{display:flex;gap:15px;flex-wrap:wrap}
.stat{padding:13px;background:#f4f5f7;border-radius:8px}
</style>
</head>
<body>
<header><strong>NEXUS — {{ $attendanceSession->offering->subject->name }}</strong></header>
<main>
<h1>{{ $attendanceSession->title }}</h1>
<p>{{ $attendanceSession->attendance_date->format('d M Y') }} · {{ $attendanceSession->session_type }} · {{ $attendanceSession->status }}</p>
@if(session('status'))<p style="background:#eef8f0;padding:12px">{{ session('status') }}</p>@endif
@if($errors->any())<p style="color:#b42318">@foreach($errors->all() as $error){{ $error }}<br>@endforeach</p>@endif

@if($attendanceSession->status === 'open')
<section class="card">
<h2>Rotating QR attendance</h2>
<p>Code rotates every 10 seconds and expires after 15 seconds. Students must log into their own college account.</p>
<div class="qr"><canvas id="qrCanvas" width="280" height="280"></canvas></div>
<p id="qrStatus" style="text-align:center">Generating code...</p>
<p id="qrUrl" style="overflow-wrap:anywhere;text-align:center"></p>
</section>
@endif

<section class="card">
<h2>Manual attendance</h2>
<form method="POST" action="{{ route('tenant.attendance.manual',$attendanceSession->id) }}">
@csrf
<div class="scroll"><table>
<tr><th>Student</th><th>Roll number</th><th>Recorded</th><th>Status</th></tr>
@foreach($students as $student)
<tr>
<td>{{ $student->user->name }}</td>
<td>{{ $student->user->username }}</td>
<td>{{ $records->get($student->id)?->status ?? 'Not marked' }}</td>
<td><select name="records[{{ $student->id }}]">
@foreach(['present'=>'Present','late'=>'Late','absent'=>'Absent','excused'=>'Excused'] as $value=>$label)
<option value="{{ $value }}" @selected(($records->get($student->id)?->status ?? 'present') === $value)>{{ $label }}</option>
@endforeach
</select></td>
</tr>
@endforeach
</table></div>
<p><button type="submit">Save manual attendance</button></p>
</form>
</section>

<section class="card">
<h2>Summary</h2>
<div class="stats">
<div class="stat">Enrolled: {{ $students->count() }}</div>
<div class="stat">Present: {{ $records->where('status','present')->count() }}</div>
<div class="stat">Late: {{ $records->where('status','late')->count() }}</div>
<div class="stat">Absent: {{ $records->where('status','absent')->count() }}</div>
<div class="stat">Excused: {{ $records->where('status','excused')->count() }}</div>
</div>
</section>

@if($attendanceSession->status === 'open')
<section class="card">
<form method="POST" action="{{ route('tenant.attendance.close',$attendanceSession->id) }}">
@csrf<button type="submit">Close attendance session</button>
</form>
</section>
@endif
<a class="btn" href="{{ route('tenant.attendance.index') }}">Back</a>
</main>

@if($attendanceSession->status === 'open')
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.4/build/qrcode.min.js"></script>
<script>
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const canvas = document.getElementById('qrCanvas');
const statusElement = document.getElementById('qrStatus');
const urlElement = document.getElementById('qrUrl');

async function refreshQr() {
    try {
        const response = await fetch(
            @json(route('tenant.attendance.qr',$attendanceSession->id)),
            {method:'POST',headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}}
        );
        if (!response.ok) throw new Error('QR refresh failed.');

        const data = await response.json();
        urlElement.textContent = data.scan_url;

        if (typeof QRCode !== 'undefined') {
            await QRCode.toCanvas(canvas,data.scan_url,{
                width:280,margin:2,errorCorrectionLevel:'M'
            });
        } else {
            statusElement.textContent = 'QR library unavailable. Use the scan URL shown below.';
        }

        statusElement.textContent = 'Code refreshed. Expires after 15 seconds.';
    } catch(error) {
        statusElement.textContent = error.message;
    }
}
refreshQr();
setInterval(refreshQr,10000);
</script>
@endif
</body>
</html>
