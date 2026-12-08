@extends('layouts.tenant')

@section('title', 'Student Biometric Attendance | ' . ($college->name ?? 'NEXUS'))
@section('crumb')
    <a href="{{ route('tenant.attendance.index') }}" style="color:var(--muted);">Attendance</a>
    <span>›</span>
    <strong>Student Biometric Devices</strong>
@endsection

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
    .top h1{font-size:22px;font-weight:800;margin:0 0 4px}
    .muted{color:var(--muted);font-size:13px}
    .grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px}
    label{display:block;font-size:11.5px;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:5px}
    input,select{width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;background:#fff;box-sizing:border-box}
    .pill{display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;background:#eef4ff;color:#2456a6}
    .pill.synced{background:#dcfce7;color:#166534}
    .pill.pending{background:#fef3c7;color:#92400e}
    @media(max-width:900px){.grid2{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>📟 Student Biometric Machine Attendance</h1>
            <div class="muted">Map student roll numbers to biometric device User IDs so fingerprint/face punches sync straight into class attendance (alongside P/A switches &amp; QR).</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <form method="POST" action="{{ route('tenant.attendance.biometric.sync') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn green sm">⚡ Sync Pending Punches</button>
            </form>
            @if(auth('tenant')->user()?->hasRole('college_admin'))
                <a href="{{ route('tenant.hr.biometric') }}" class="btn sm" style="background:#0f172a;">⚙️ Register / Manage Devices</a>
            @endif
            <a href="{{ route('tenant.attendance.index') }}" class="btn gray sm">← Back to Attendance</a>
        </div>
    </div>

    @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="notice err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="grid2">
        <!-- Map Student to Biometric ID -->
        <section class="card" style="border-left:4px solid #2563eb; margin-bottom:0;">
            <h2 style="margin:0 0 10px;font-size:17px;">🔗 Map Student to Biometric ID</h2>
            <p class="muted" style="margin:0 0 12px;font-size:12px;">Enter the User / Enroll ID assigned to the student on the fingerprint, face, or RFID machine.</p>

            <form method="POST" action="{{ route('tenant.attendance.biometric.map-student') }}">
                @csrf
                <div style="display:grid;gap:10px;">
                    <div>
                        <label>Student *</label>
                        <select name="student_id" required>
                            <option value="">-- Select Student --</option>
                            @foreach($studentsWithoutBiometric as $stu)
                                @php $roll = $stu->identifiers->first()?->value ?? $stu->user->username; @endphp
                                <option value="{{ $stu->id }}">{{ $stu->user->name }} ({{ $roll }} · {{ $stu->cohort?->name ?? 'Batch' }})</option>
                            @endforeach
                            @foreach($studentsWithBiometric as $stu)
                                @php $roll = $stu->identifiers->first()?->value ?? $stu->user->username; @endphp
                                <option value="{{ $stu->id }}">✓ {{ $stu->user->name }} ({{ $roll }} · Bio ID: {{ $stu->biometric_id }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label>Biometric Machine User ID *</label>
                        <input name="biometric_id" placeholder="e.g. 2025001 or 501" required>
                    </div>
                    <button type="submit" class="btn">Save Student Biometric ID</button>
                </div>
            </form>
        </section>

        <!-- Registered Devices Summary -->
        <section class="card" style="margin-bottom:0;">
            <h2 style="margin:0 0 10px;font-size:17px;">📟 Connected Biometric Machines ({{ $devices->count() }})</h2>
            <div class="table-wrap" style="max-height:250px;overflow-y:auto;">
                <table>
                    <thead><tr><th>Device</th><th>Serial</th><th>Location</th><th>Punches</th></tr></thead>
                    <tbody>
                        @forelse($devices as $dev)
                            <tr>
                                <td><strong>{{ $dev->name }}</strong><div style="font-size:11px;color:var(--muted);">{{ $dev->device_model ?? 'Biometric Terminal' }}</div></td>
                                <td><code>{{ $dev->serial_number }}</code></td>
                                <td>{{ $dev->location ?? '—' }}</td>
                                <td><strong>{{ $dev->punch_logs_count }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="muted">No biometric devices registered yet. College Admin can add machines under HR → Biometric Devices.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Mapped Students -->
    <section class="card">
        <h2 style="margin:0 0 12px;font-size:17px;">Mapped Students ({{ $studentsWithBiometric->count() }})</h2>
        <div class="table-wrap" style="max-height:260px;overflow-y:auto;">
            <table>
                <thead><tr><th>Biometric ID</th><th>Student Name</th><th>Roll Number</th><th>Batch / Cohort</th></tr></thead>
                <tbody>
                    @forelse($studentsWithBiometric as $stu)
                        @php $roll = $stu->identifiers->first()?->value ?? $stu->user->username; @endphp
                        <tr>
                            <td><span class="pill">{{ $stu->biometric_id }}</span></td>
                            <td><strong>{{ $stu->user->name }}</strong></td>
                            <td><code>{{ $roll }}</code></td>
                            <td>{{ $stu->cohort?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">No students mapped to biometric IDs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Live Student Punch Stream -->
    <section class="card">
        <h2 style="margin:0 0 12px;font-size:17px;">Recent Student Biometric Punches</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Punch Time</th><th>Biometric ID</th><th>Student</th><th>Device</th><th>Mode</th><th>Sync Status</th></tr></thead>
                <tbody>
                    @forelse($recentStudentPunches as $punch)
                        <tr>
                            <td><strong>{{ $punch->punched_at->format('d M Y, h:i:s A') }}</strong></td>
                            <td><span class="pill">{{ $punch->biometric_id }}</span></td>
                            <td>
                                @if($punch->student)
                                    <strong>{{ $punch->student->user->name }}</strong>
                                    <div style="font-size:11px;color:var(--muted);">{{ $punch->student->identifiers->first()?->value ?? $punch->student->user->username }}</div>
                                @else
                                    <span style="color:#b91c1c;font-size:12px;">⚠️ Unmapped ID</span>
                                @endif
                            </td>
                            <td>{{ $punch->device?->name ?? 'API / Agent' }}</td>
                            <td>{{ ucfirst($punch->verification_mode) }}</td>
                            <td>
                                @if($punch->synced_to_attendance)
                                    <span class="pill synced">✓ Synced</span>
                                @else
                                    <span class="pill pending">Waiting Open Class</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No student biometric punches recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
