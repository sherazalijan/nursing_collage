@extends('layouts.tenant')

@section('title', 'Biometric Device & Faculty Attendance | NEXUS')
@section('crumb', 'Human Resources / Biometric Attendance')

@push('styles')
<style>
    .top { display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap; margin-bottom: 20px; }
    h1 { font-size: 22px; margin: 0 0 5px; }
    h2 { font-size: 16px; margin: 0 0 14px; }
    .muted { color: var(--muted); font-size: 13px; }
    .grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 14px; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    label { display: block; font-size: 12px; font-weight: 650; margin-bottom: 5px; color: #58677d; }
    input, select, textarea { width: 100%; border: 1px solid #dce3ed; border-radius: 7px; padding: 9px 10px; font: inherit; font-size: 13px; background: #fff; box-sizing: border-box; }
    .pill { display: inline-block; padding: 4px 9px; border-radius: 20px; font-size: 11px; font-weight: 700; background: #eef4ff; color: #2456a6; }
    .pill.online { background: #e8f7ef; color: #12643e; }
    .pill.offline { background: #fff0ed; color: #a83225; }
    .pill.synced { background: #e8f7ef; color: #12643e; }
    .pill.pending { background: #fff8e6; color: #9a6700; }
    .device-card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 14px; margin-bottom: 10px; }
    .code-box { font-family: monospace; background: #f1f5f9; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
    @media(max-width: 900px) { .grid, .grid-2 { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="top">
    <div>
        <h1>Biometric Device & Faculty Attendance</h1>
        <div class="muted">Live integration for ZKTeco, Anviz, Hikvision, and IP biometric machines</div>
    </div>
    <div style="display: flex; gap: 8px;">
        <form method="POST" action="{{ route('tenant.hr.biometric.sync') }}">
            @csrf
            <button class="btn green" type="submit">⚡ Sync Pending Punches</button>
        </form>
        <a href="{{ route('tenant.hr.index') }}" class="btn gray">HR Staff & Attendance</a>
    </div>
</div>

@if(session('status')) <div class="notice">{{ session('status') }}</div> @endif
@if($errors->any())
    <div class="notice err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif

<div class="grid-2">
    <!-- Register Biometric Device -->
    <section class="card">
        <h2>Register Biometric Device</h2>
        <form method="POST" action="{{ route('tenant.hr.biometric.devices.store') }}">
            @csrf
            <div style="display: grid; gap: 10px;">
                <div>
                    <label>Device Name *</label>
                    <input name="name" placeholder="Main Faculty Entrance" required>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label>Serial Number (Unique) *</label>
                        <input name="serial_number" placeholder="ZK-MB20-998822" required>
                    </div>
                    <div>
                        <label>Device Model</label>
                        <input name="device_model" placeholder="ZKTeco K40 / SilkBio">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px;">
                    <div>
                        <label>Machine IP Address</label>
                        <input name="ip_address" placeholder="192.168.1.201">
                    </div>
                    <div>
                        <label>Port</label>
                        <input name="port" type="number" value="4370">
                    </div>
                </div>
                <div>
                    <label>Location / Gate</label>
                    <input name="location" placeholder="Ground Floor, Nursing Faculty Wing">
                </div>
                <button class="btn" type="submit">Register Machine</button>
            </div>
        </form>
    </section>

    <!-- Faculty to Biometric ID Mapping -->
    <section class="card">
        <h2>Map Faculty to Biometric Machine ID</h2>
        <form method="POST" action="{{ route('tenant.hr.biometric.map') }}">
            @csrf
            <div style="display: grid; gap: 10px;">
                <div>
                    <label>Select Faculty / Staff Member *</label>
                    <select name="staff_profile_id" required>
                        <option value="">-- Choose Staff --</option>
                        @foreach($staffWithoutBiometric as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->user->name }} (Emp #{{ $staff->employee_number }}) - {{ $staff->designation ?? 'Faculty' }}</option>
                        @endforeach
                        @foreach($staffWithBiometric as $staff)
                            <option value="{{ $staff->id }}">✓ {{ $staff->user->name }} (Currently Bio ID: {{ $staff->biometric_id }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Biometric Machine User ID / Enroll ID *</label>
                    <input name="biometric_id" placeholder="e.g. 101, 1002" required>
                    <small class="muted">The ID registered for this user inside the fingerprint/face machine.</small>
                </div>
                <button class="btn" type="submit">Save Mapping</button>
            </div>
        </form>

        <div style="margin-top: 20px;">
            <h3 style="font-size: 14px; margin-bottom: 8px;">Mapped Faculty ({{ $staffWithBiometric->count() }})</h3>
            <div class="table-wrap" style="max-height: 180px; overflow-y: auto;">
                <table>
                    <thead><tr><th>Biometric ID</th><th>Name</th><th>Designation</th></tr></thead>
                    <tbody>
                        @forelse($staffWithBiometric as $st)
                            <tr>
                                <td><span class="pill">{{ $st->biometric_id }}</span></td>
                                <td><strong>{{ $st->user->name }}</strong></td>
                                <td>{{ $st->designation ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">No faculty mapped yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<!-- Map Student to Biometric Machine ID -->
<section class="card" style="margin-top: 16px;">
    <h2>Map Student to Biometric Machine ID</h2>
    <div class="grid-2">
        <form method="POST" action="{{ route('tenant.hr.biometric.map-student') }}">
            @csrf
            <div style="display: grid; gap: 10px;">
                <div>
                    <label>Select Active Student *</label>
                    <select name="student_id" required>
                        <option value="">-- Choose Student --</option>
                        @foreach($studentsWithoutBiometric as $stu)
                            @php $roll = $stu->identifiers->first()?->value ?? $stu->user->username; @endphp
                            <option value="{{ $stu->id }}">{{ $stu->user->name }} ({{ $roll }}) - {{ $stu->cohort?->name ?? 'Batch' }}</option>
                        @endforeach
                        @foreach($studentsWithBiometric as $stu)
                            @php $roll = $stu->identifiers->first()?->value ?? $stu->user->username; @endphp
                            <option value="{{ $stu->id }}">✓ {{ $stu->user->name }} ({{ $roll }} · Bio ID: {{ $stu->biometric_id }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Biometric Machine User ID / Enroll ID *</label>
                    <input name="biometric_id" placeholder="e.g. 2025001 or 501" required>
                </div>
                <button class="btn" type="submit">Save Student Biometric ID</button>
            </div>
        </form>

        <div>
            <h3 style="font-size: 14px; margin: 0 0 8px;">Mapped Students ({{ $studentsWithBiometric->count() }})</h3>
            <div class="table-wrap" style="max-height: 190px; overflow-y: auto;">
                <table>
                    <thead><tr><th>Biometric ID</th><th>Student Name</th><th>Roll No</th></tr></thead>
                    <tbody>
                        @forelse($studentsWithBiometric as $stu)
                            @php $roll = $stu->identifiers->first()?->value ?? $stu->user->username; @endphp
                            <tr>
                                <td><span class="pill">{{ $stu->biometric_id }}</span></td>
                                <td><strong>{{ $stu->user->name }}</strong></td>
                                <td><code>{{ $roll }}</code></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">No students mapped yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- Active Connected Devices -->
<section class="card">
    <h2>Registered Biometric Machines ({{ $devices->count() }})</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Device Name</th>
                    <th>Serial Number</th>
                    <th>IP & Port</th>
                    <th>Location</th>
                    <th>API Key (for Webhook / Machine Agent)</th>
                    <th>Status</th>
                    <th>Total Punches</th>
                </tr>
            </thead>
            <tbody>
                @forelse($devices as $dev)
                    <tr>
                        <td><strong>{{ $dev->name }}</strong><div class="muted">{{ $dev->device_model ?? 'Standard Biometric' }}</div></td>
                        <td><code>{{ $dev->serial_number }}</code></td>
                        <td>{{ $dev->ip_address ? $dev->ip_address.':'.$dev->port : 'DHCP / Agent' }}</td>
                        <td>{{ $dev->location ?? '—' }}</td>
                        <td><span class="code-box">{{ $dev->api_key }}</span></td>
                        <td><span class="pill {{ $dev->status }}">{{ ucfirst($dev->status) }}</span></td>
                        <td><strong>{{ $dev->punch_logs_count }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">No biometric devices configured yet. Add your first machine above.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<!-- Live Punch Stream -->
<section class="card">
    <h2>Live Biometric Punch Stream (Recent 50 Punches — Faculty &amp; Students)</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Punch Time</th>
                    <th>Biometric ID</th>
                    <th>User (Faculty / Student)</th>
                    <th>Machine</th>
                    <th>Verification Mode</th>
                    <th>Sync Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentPunches as $punch)
                    <tr>
                        <td><strong>{{ $punch->punched_at->format('d M Y, h:i:s A') }}</strong></td>
                        <td><span class="pill">{{ $punch->biometric_id }}</span></td>
                        <td>
                            @if($punch->staffProfile)
                                <strong>{{ $punch->staffProfile->user->name }}</strong>
                                <div class="muted">Faculty · Emp #{{ $punch->staffProfile->employee_number }}</div>
                            @elseif($punch->student)
                                <strong>{{ $punch->student->user->name }}</strong>
                                <div class="muted">Student · {{ $punch->student->user->username }}</div>
                            @else
                                <span class="muted" style="color:#d9534f">⚠️ Unmapped Biometric ID</span>
                            @endif
                        </td>
                        <td>{{ $punch->device?->name ?? 'Direct API / Network' }}</td>
                        <td>{{ ucfirst($punch->verification_mode) }}</td>
                        <td>
                            @if($punch->synced_to_attendance)
                                <span class="pill synced">✓ Synced to Attendance</span>
                            @else
                                <span class="pill pending">Pending mapping / open session</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No punches recorded yet. Biometric punches will appear here in real time.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
