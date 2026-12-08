@extends('layouts.tenant')

@section('title', 'Take Attendance | ' . ($attendanceSession->offering->subject->name ?? 'NEXUS'))
@section('crumb')
    <a href="{{ route('tenant.attendance.index') }}" style="color:var(--muted);">Attendance</a>
    <span>›</span>
    <strong>{{ $attendanceSession->title }}</strong>
@endsection

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
    .top h1{font-size:21px;font-weight:800;margin:0 0 4px}
    .muted{color:var(--muted);font-size:12.5px}
    .att-grid{display:grid;grid-template-columns:1.4fr 0.9fr;gap:18px;align-items:start}
    .toolbar{display:flex;gap:8px;align-items:center;flex-wrap:wrap;justify-content:space-between;margin-bottom:12px}
    .stat-row{display:flex;gap:8px;flex-wrap:wrap}
    .stat-pill{padding:5px 11px;border-radius:999px;font-size:12px;font-weight:700;background:#f1f5f9;color:#334155}
    .stat-pill.p{background:#dcfce7;color:#166534}
    .stat-pill.a{background:#fee2e2;color:#991b1b}
    .stat-pill.l{background:#fef3c7;color:#92400e}
    .qr-box{text-align:center;padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px}
    @media(max-width:900px){.att-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>{{ $attendanceSession->offering->subject->name }} — {{ $attendanceSession->title }}</h1>
            <div class="muted">
                {{ $attendanceSession->attendance_date->format('d M Y') }}
                · {{ substr($attendanceSession->starts_at, 0, 5) }}–{{ substr($attendanceSession->ends_at, 0, 5) }}
                · Status: <strong>{{ ucfirst($attendanceSession->status) }}</strong>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            @if($attendanceSession->status === 'open')
                <form method="POST" action="{{ route('tenant.attendance.sync-biometric', $attendanceSession->id) }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn sm" style="background:#0f172a;">📟 Sync Biometric</button>
                </form>
                <form method="POST" action="{{ route('tenant.attendance.close', $attendanceSession->id) }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn gray sm">Close Session</button>
                </form>
            @endif
            <a class="btn gray sm" href="{{ route('tenant.attendance.index') }}">← All Sessions</a>
        </div>
    </div>

    @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="notice err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="att-grid">
        <!-- LEFT: FAST MANUAL P / A / L SWITCHES -->
        <section class="card">
            <div class="toolbar">
                <div>
                    <h2 style="margin:0 0 4px;font-size:17px;">Manual Roll Call (P / A Switch)</h2>
                    <div class="stat-row">
                        <span class="stat-pill">Total: {{ $students->count() }}</span>
                        <span class="stat-pill p">Present: <span id="cntP">{{ $records->where('status', 'present')->count() }}</span></span>
                        <span class="stat-pill a">Absent: <span id="cntA">{{ $records->where('status', 'absent')->count() }}</span></span>
                        <span class="stat-pill l">Late: <span id="cntL">{{ $records->where('status', 'late')->count() }}</span></span>
                        @if($records->isNotEmpty())
                            <span class="stat-pill" style="background:#eff6ff;color:#1d4ed8;">✅ Uploaded &amp; Live ({{ $records->count() }}/{{ $students->count() }})</span>
                        @else
                            <span class="stat-pill l">⏳ Pending — Tap Save &amp; Upload</span>
                        @endif
                    </div>
                </div>
                @if($attendanceSession->status === 'open' && $students->isNotEmpty())
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button type="button" class="btn green sm" onclick="markAllStudents('present')">All P (Present)</button>
                        <button type="button" class="btn red sm" onclick="markAllStudents('absent')">All A (Absent)</button>
                    </div>
                @endif
            </div>

            @if($students->isEmpty())
                <div class="notice warn">No students enrolled in this class/semester yet.</div>
            @else
                <form method="POST" action="{{ route('tenant.attendance.manual', $attendanceSession->id) }}" id="manualAttForm">
                    @csrf
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Student Name</th>
                                    <th>Roll No</th>
                                    <th>P / A Switch</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students as $index => $student)
                                    @php
                                        $existing = $records->get($student->id);
                                        $currentStatus = $existing?->status ?? 'present';
                                        $rollNo = $student->identifiers->first()?->value ?? $student->user->username;
                                    @endphp
                                    <tr>
                                        <td style="color:var(--muted);font-size:12px;">{{ $index + 1 }}</td>
                                        <td>
                                            <strong>{{ $student->user->name }}</strong>
                                            @if($existing?->method === 'qr')
                                                <span style="background:#eff6ff;color:#1d4ed8;font-size:10.5px;font-weight:700;padding:2px 6px;border-radius:10px;margin-left:4px;">📱 QR</span>
                                            @elseif($existing?->method === 'biometric')
                                                <span style="background:#ecfdf5;color:#15803d;font-size:10.5px;font-weight:700;padding:2px 6px;border-radius:10px;margin-left:4px;">📟 Bio</span>
                                            @endif
                                        </td>
                                        <td><code>{{ $rollNo }}</code></td>
                                        <td>
                                            <input type="hidden" name="records[{{ $student->id }}]" id="stuVal{{ $student->id }}" class="stu-val" value="{{ $currentStatus }}">
                                            <div class="pa-group" data-student="{{ $student->id }}">
                                                <button type="button" class="pa-btn {{ $currentStatus === 'present' ? 'is-present' : '' }}" data-status="present" onclick="setStudentStatus({{ $student->id }}, 'present')" {{ $attendanceSession->status !== 'open' ? 'disabled' : '' }}>P</button>
                                                <button type="button" class="pa-btn {{ $currentStatus === 'absent' ? 'is-absent' : '' }}" data-status="absent" onclick="setStudentStatus({{ $student->id }}, 'absent')" {{ $attendanceSession->status !== 'open' ? 'disabled' : '' }}>A</button>
                                                <button type="button" class="pa-btn {{ $currentStatus === 'late' ? 'is-late' : '' }}" data-status="late" onclick="setStudentStatus({{ $student->id }}, 'late')" {{ $attendanceSession->status !== 'open' ? 'disabled' : '' }}>L</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($attendanceSession->status === 'open')
                        <div style="margin-top:16px; display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                            <button type="submit" name="after_save" value="stay" class="btn green" style="font-size:14px;padding:11px 20px;">💾 Save &amp; Upload Attendance</button>
                            <button type="submit" name="after_save" value="close" class="btn" style="background:#0f172a;font-size:13.5px;padding:11px 18px;">✅ Save, Upload &amp; Finish Session</button>
                        </div>
                    @endif
                </form>
            @endif
        </section>

        <!-- RIGHT: LIVE STUDENT QR CODE CHECK-IN -->
        <section class="card">
            <h2 style="margin:0 0 6px;font-size:17px;">📱 Student QR Code Check-in</h2>
            <p class="muted" style="margin:0 0 12px;">Students scan this code with their phone while logged into their student portal. Auto-refreshes every 10s.</p>

            @if($attendanceSession->status === 'open')
                <div class="qr-box">
                    <canvas id="qrCanvas" width="240" height="240" style="max-width:100%;height:auto;"></canvas>
                    <p id="qrStatus" style="margin:8px 0 4px;font-size:12.5px;font-weight:700;color:#1e40af;">Generating live QR code...</p>
                    <p id="qrUrl" style="overflow-wrap:anywhere;font-size:11px;color:#64748b;margin:0;"></p>
                </div>
            @else
                <div class="notice warn" style="margin:0;">This attendance session is closed. QR scanning is disabled.</div>
            @endif
        </section>
    </div>

    <script>
        function setStudentStatus(studentId, status) {
            const input = document.getElementById('stuVal' + studentId);
            const group = document.querySelector('.pa-group[data-student="' + studentId + '"]');
            if (!input || !group) return;
            input.value = status;
            group.querySelectorAll('.pa-btn').forEach(btn => {
                btn.classList.remove('is-present', 'is-absent', 'is-late');
                if (btn.dataset.status === status) {
                    btn.classList.add('is-' + status);
                }
            });
            updateStudentCounters();
        }

        function markAllStudents(status) {
            document.querySelectorAll('.pa-group[data-student]').forEach(group => {
                setStudentStatus(group.dataset.student, status);
            });
        }

        function updateStudentCounters() {
            let p = 0, a = 0, l = 0;
            document.querySelectorAll('.stu-val').forEach(inp => {
                if (inp.value === 'present') p++;
                else if (inp.value === 'absent') a++;
                else if (inp.value === 'late') l++;
            });
            const cp = document.getElementById('cntP');
            const ca = document.getElementById('cntA');
            const cl = document.getElementById('cntL');
            if (cp) cp.textContent = p;
            if (ca) ca.textContent = a;
            if (cl) cl.textContent = l;
        }
        document.addEventListener('DOMContentLoaded', updateStudentCounters);
    </script>

    @if($attendanceSession->status === 'open')
    <script src="{{ asset('vendor/qrcode.min.js') }}"></script>
    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const canvas = document.getElementById('qrCanvas');
            const statusElement = document.getElementById('qrStatus');
            const urlElement = document.getElementById('qrUrl');

            async function refreshQr() {
                try {
                    const response = await fetch(
                        @json(route('tenant.attendance.qr', $attendanceSession->id)),
                        { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } }
                    );
                    if (!response.ok) throw new Error('QR refresh failed.');

                    const data = await response.json();
                    urlElement.textContent = data.scan_url;

                    if (typeof QRCode !== 'undefined') {
                        await QRCode.toCanvas(canvas, data.scan_url, {
                            width: 240, margin: 2, errorCorrectionLevel: 'M'
                        });
                        statusElement.textContent = 'Live QR active · Refreshes every 10s';
                    } else {
                        statusElement.textContent = 'Use the student scan link below:';
                    }
                } catch (error) {
                    statusElement.textContent = error.message;
                }
            }
            refreshQr();
            setInterval(refreshQr, 10000);
        })();
    </script>
    @endif
@endsection
