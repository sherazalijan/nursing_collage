@extends('layouts.tenant')

@section('title', 'Faculty & Staff Attendance + HR | ' . ($college->name ?? 'NEXUS'))
@section('crumb', 'HR & Faculty Attendance')

@push('styles')
<style>
    .top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
    .top h1{font-size:22px;font-weight:800;margin:0 0 4px}
    .muted{color:var(--muted);font-size:13px}
    .grid3{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px}
    label{display:block;font-size:11.5px;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:5px}
    input,select,textarea{width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:7px;font-size:13px;background:#fff;box-sizing:border-box}
    .toolbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;justify-content:space-between;margin-bottom:12px}
    .stat-row{display:flex;gap:8px;flex-wrap:wrap}
    .stat-pill{padding:5px 11px;border-radius:999px;font-size:12px;font-weight:700;background:#f1f5f9;color:#334155}
    .stat-pill.p{background:#dcfce7;color:#166534}
    .stat-pill.a{background:#fee2e2;color:#991b1b}
    .stat-pill.l{background:#fef3c7;color:#92400e}
    .bio-badge{display:inline-flex;align-items:center;gap:4px;background:#e8f7ef;color:#12643e;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:700}
    .man-badge{display:inline-flex;align-items:center;gap:4px;background:#eff6ff;color:#1d4ed8;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:700}
</style>
@endpush

@section('content')
    <div class="top">
        <div>
            <h1>Faculty &amp; Staff Attendance (Manual P/A &amp; Biometric)</h1>
            <div class="muted">Mark faculty attendance in one tap using P / A switches, or sync automatically from your biometric fingerprint/face machine.</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <form method="POST" action="{{ route('tenant.hr.biometric.sync') }}" style="margin:0;">
                @csrf
                <button class="btn green sm" type="submit">⚡ Sync Biometric Punches</button>
            </form>
            <a href="{{ route('tenant.hr.biometric') }}" class="btn sm">📟 Biometric Machine ({{ $biometricDevicesCount ?? 0 }})</a>
            <a href="{{ route('tenant.hr.payroll') }}" class="btn gray sm">💵 Payroll</a>
        </div>
    </div>

    @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="notice err">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <!-- FACULTY DAILY ATTENDANCE: MANUAL P/A SWITCHES + BIOMETRIC STATUS -->
    <section class="card" style="border-left:4px solid #2563eb;">
        <div class="toolbar">
            <div>
                <h2 style="margin:0 0 4px;font-size:17px;">Faculty Daily Attendance — {{ \Carbon\Carbon::parse($selectedDate ?? today())->format('d M Y') }}</h2>
                <div class="stat-row">
                    <span class="stat-pill">Active Faculty: {{ ($activeStaff ?? $staff)->count() }}</span>
                    <span class="stat-pill p">Present: <span id="facCntP">0</span></span>
                    <span class="stat-pill a">Absent: <span id="facCntA">0</span></span>
                    <span class="stat-pill l">Late: <span id="facCntL">0</span></span>
                </div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <form method="GET" action="{{ route('tenant.hr.index') }}" style="display:flex;gap:6px;align-items:center;margin:0;">
                    <input type="date" name="date" value="{{ $selectedDate ?? date('Y-m-d') }}" style="width:auto;padding:7px 10px;" onchange="this.form.submit()">
                </form>
                @if(($activeStaff ?? $staff)->isNotEmpty())
                    <button type="button" class="btn green sm" onclick="markAllStaff('present')">All P (Present)</button>
                    <button type="button" class="btn red sm" onclick="markAllStaff('absent')">All A (Absent)</button>
                @endif
            </div>
        </div>

        @if(($activeStaff ?? $staff)->isEmpty())
            <div class="notice warn" style="margin:0;">
                No staff/faculty profiles added yet. Open <strong>+ Add Faculty / Staff Profile</strong> below to add your teachers.
            </div>
        @else
            <form method="POST" action="{{ route('tenant.hr.attendance.bulk') }}">
                @csrf
                <input type="hidden" name="attendance_date" value="{{ $selectedDate ?? date('Y-m-d') }}">
                <input type="hidden" name="shift" value="day">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Faculty / Staff Name</th>
                                <th>Designation</th>
                                <th>Source / Machine Punch</th>
                                <th>P / A Switch</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(($activeStaff ?? $staff) as $index => $person)
                                @php
                                    $rec = ($todayAttendanceByStaff ?? collect())->get($person->id);
                                    $st = $rec?->status ?? 'present';
                                @endphp
                                <tr>
                                    <td style="color:var(--muted);font-size:12px;">{{ $index + 1 }}</td>
                                    <td>
                                        <strong>{{ $person->user->name }}</strong>
                                        <div style="font-size:11.5px;color:var(--muted);">Emp #{{ $person->employee_number }}</div>
                                    </td>
                                    <td>{{ $person->designation ?? 'Faculty' }}</td>
                                    <td>
                                        @if($rec?->recorded_via === 'biometric')
                                            <span class="bio-badge">📟 Biometric {{ $rec->check_in ? substr($rec->check_in, 0, 5) : '' }}</span>
                                        @elseif($rec)
                                            <span class="man-badge">✏️ Manual {{ $rec->check_in ? substr($rec->check_in, 0, 5) : '' }}</span>
                                        @else
                                            <span style="color:var(--muted);font-size:12px;">Not marked yet</span>
                                        @endif
                                    </td>
                                    <td>
                                        <input type="hidden" name="records[{{ $person->id }}]" id="facVal{{ $person->id }}" class="fac-val" value="{{ $st }}">
                                        <div class="pa-group" data-staff="{{ $person->id }}">
                                            <button type="button" class="pa-btn {{ $st === 'present' ? 'is-present' : '' }}" data-status="present" onclick="setStaffStatus({{ $person->id }}, 'present')">P</button>
                                            <button type="button" class="pa-btn {{ $st === 'absent' ? 'is-absent' : '' }}" data-status="absent" onclick="setStaffStatus({{ $person->id }}, 'absent')">A</button>
                                            <button type="button" class="pa-btn {{ $st === 'late' ? 'is-late' : '' }}" data-status="late" onclick="setStaffStatus({{ $person->id }}, 'late')">L</button>
                                            <button type="button" class="pa-btn {{ $st === 'leave' ? 'is-leave' : '' }}" data-status="leave" onclick="setStaffStatus({{ $person->id }}, 'leave')">Leave</button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:16px; display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <button type="submit" class="btn green" style="font-size:14px;padding:11px 22px;">💾 Save &amp; Upload Faculty Attendance</button>
                    @if(($todayAttendanceByStaff ?? collect())->isNotEmpty())
                        <span style="background:#dcfce7;color:#15803d;font-size:12px;font-weight:700;padding:6px 12px;border-radius:999px;">
                            ✅ Uploaded &amp; Live ({{ ($todayAttendanceByStaff ?? collect())->count() }}/{{ ($activeStaff ?? $staff)->count() }} marked)
                        </span>
                    @endif
                </div>
            </form>
        @endif
    </section>

    <!-- ADD STAFF PROFILE (COLLAPSED BY DEFAULT WHEN STAFF ALREADY EXIST) -->
    <section class="card">
        <details @if($staff->isEmpty()) open @endif>
            <summary style="cursor:pointer;font-weight:750;font-size:15px;">+ Add Faculty / Staff Profile ({{ $staff->count() }} in directory)</summary>
            <div style="margin-top:14px;">
                <form method="POST" action="{{ route('tenant.hr.profiles.store') }}">
                    @csrf
                    <div class="grid3">
                        <div><label>Staff User Account *</label><select name="user_id" required>
                            <option value="">Select employee</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} — {{ $user->username }}</option>
                            @endforeach
                        </select></div>
                        <div><label>Employee Number *</label><input name="employee_number" placeholder="FAC-001" required></div>
                        <div><label>Department</label><select name="department_id">
                            <option value="">Unassigned</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}">{{ $department->name }}</option>
                            @endforeach
                        </select></div>
                        <div><label>Designation</label><input name="designation" placeholder="Senior Lecturer"></div>
                        <div><label>Qualification</label><input name="highest_qualification" placeholder="MS Nursing"></div>
                        <div><label>Employment Type</label><select name="employment_type">
                            <option value="full_time">Full time</option><option value="part_time">Part time</option>
                            <option value="contract">Contract</option><option value="visiting">Visiting</option>
                        </select></div>
                        <div><label>Joining Date</label><input type="date" name="joining_date"></div>
                        <div><label>Basic Salary</label><input type="number" step="0.01" min="0" name="basic_salary" placeholder="0.00"></div>
                        <div><label>Monthly Allowances</label><input type="number" step="0.01" min="0" name="allowances" placeholder="0.00"></div>
                    </div>
                    <button type="submit" class="btn sm">Create Staff Profile</button>
                </form>
            </div>
        </details>
    </section>

    <!-- LEAVE REQUESTS -->
    <section class="card">
        <h2 style="margin:0 0 12px;font-size:16px;">Leave Requests ({{ $leaveRequests->count() }})</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Staff</th><th>Leave Type</th><th>Dates</th><th>Days</th><th>Reason</th><th>Status / Action</th></tr></thead>
                <tbody>
                @forelse($leaveRequests as $leave)
                    <tr>
                        <td><strong>{{ $leave->staff->user->name }}</strong></td>
                        <td>{{ $leave->leaveType->name }}</td>
                        <td>{{ $leave->from_date->format('d M Y') }} – {{ $leave->to_date->format('d M Y') }}</td>
                        <td>{{ $leave->days }}</td>
                        <td>{{ $leave->reason }}</td>
                        <td>
                            <strong>{{ ucfirst($leave->status) }}</strong>
                            @if($leave->status === 'pending')
                                <form method="POST" action="{{ route('tenant.hr.leave.review', $leave) }}" style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap;">
                                    @csrf
                                    <input name="review_note" placeholder="Note (optional)" style="width:150px;padding:6px 8px;">
                                    <button class="btn green sm" name="decision" value="approved">Approve</button>
                                    <button class="btn red sm" name="decision" value="rejected">Reject</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:var(--muted);">No leave requests found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <script>
        function setStaffStatus(staffId, status) {
            const input = document.getElementById('facVal' + staffId);
            const group = document.querySelector('.pa-group[data-staff="' + staffId + '"]');
            if (!input || !group) return;
            input.value = status;
            group.querySelectorAll('.pa-btn').forEach(btn => {
                btn.classList.remove('is-present', 'is-absent', 'is-late', 'is-leave');
                if (btn.dataset.status === status) {
                    btn.classList.add('is-' + status);
                }
            });
            updateStaffCounters();
        }

        function markAllStaff(status) {
            document.querySelectorAll('.pa-group[data-staff]').forEach(group => {
                setStaffStatus(group.dataset.staff, status);
            });
        }

        function updateStaffCounters() {
            let p = 0, a = 0, l = 0;
            document.querySelectorAll('.fac-val').forEach(inp => {
                if (inp.value === 'present') p++;
                else if (inp.value === 'absent') a++;
                else if (inp.value === 'late') l++;
            });
            const cp = document.getElementById('facCntP');
            const ca = document.getElementById('facCntA');
            const cl = document.getElementById('facCntL');
            if (cp) cp.textContent = p;
            if (ca) ca.textContent = a;
            if (cl) cl.textContent = l;
        }
        document.addEventListener('DOMContentLoaded', updateStaffCounters);
    </script>
@endsection
