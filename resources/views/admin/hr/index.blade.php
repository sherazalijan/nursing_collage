<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HR Management | NEXUS</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif}
        header{background:#20242b;color:white;padding:20px 5%}main{max-width:1200px;margin:30px auto;padding:0 20px}
        .card{background:white;border:1px solid #e5e7eb;border-radius:12px;padding:22px;margin-bottom:22px}
        .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
        label{display:block;font-weight:600;font-size:13px;margin-bottom:6px}
        input,select,textarea{width:100%;padding:11px;border:1px solid #d1d5db;border-radius:7px}
        button{padding:10px 15px;background:#20242b;color:white;border:0;border-radius:7px;cursor:pointer}
        table{width:100%;border-collapse:collapse;font-size:13px}
        th,td{text-align:left;padding:11px;border-bottom:1px solid #eee;vertical-align:top}
        .scroll{overflow-x:auto}.notice{background:#eef8f0;padding:12px;border-radius:8px;margin:15px 0}
        .muted{color:#697386;font-size:13px}.error{color:#b42318}
        @media(max-width:700px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header><strong>NEXUS — Human Resources</strong> &nbsp; <a href="{{ route('tenant.dashboard') }}" style="color:white">Dashboard</a> &nbsp; | &nbsp; <a href="{{ route('tenant.hr.payroll') }}" style="color:white">Payroll Management</a></header>
<main>
    <h1>HR and Staff Management</h1>
    <p class="muted">Staff records, attendance, leave approvals and payroll.</p>

    @if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="notice error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <section class="card">
        <h2>Create staff profile</h2>
        <form method="POST" action="{{ route('tenant.hr.profiles.store') }}">
            @csrf
            <div class="grid">
                <div><label>Staff user account</label><select name="user_id" required>
                    <option value="">Select employee</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} — {{ $user->username }}</option>
                    @endforeach
                </select></div>
                <div><label>Employee number</label><input name="employee_number" required></div>
                <div><label>Department</label><select name="department_id">
                    <option value="">Unassigned</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select></div>
                <div><label>Designation</label><input name="designation" placeholder="Senior Lecturer"></div>
                <div><label>Highest qualification</label><input name="highest_qualification" placeholder="MS Nursing"></div>
                <div><label>Employment type</label><select name="employment_type">
                    <option value="full_time">Full time</option><option value="part_time">Part time</option>
                    <option value="contract">Contract</option><option value="visiting">Visiting</option>
                </select></div>
                <div><label>Joining date</label><input type="date" name="joining_date"></div>
                <div><label>Emergency contact</label><input name="emergency_contact"></div>
                <div><label>Basic salary</label><input type="number" step="0.01" min="0" name="basic_salary" placeholder="0.00"></div>
                <div><label>Monthly allowances</label><input type="number" step="0.01" min="0" name="allowances" placeholder="0.00"></div>
                <div><label>Fixed deductions</label><input type="number" step="0.01" min="0" name="deductions" placeholder="0.00"></div>
            </div>
            <p><button>Create staff profile</button></p>
        </form>
    </section>

    <section class="card">
        <h2>Staff directory ({{ $staff->count() }})</h2>
        <div class="scroll"><table>
            <tr><th>Employee ID</th><th>Name</th><th>Designation</th><th>Department</th><th>Employment</th><th>Basic Salary</th><th>Status</th></tr>
            @forelse($staff as $person)
                <tr>
                    <td>{{ $person->employee_number }}</td>
                    <td>{{ $person->user->name }}</td>
                    <td>{{ $person->designation ?? '—' }}</td>
                    <td>{{ $person->department?->name ?? '—' }}</td>
                    <td>{{ str_replace('_',' ',$person->employment_type) }}</td>
                    <td>{{ number_format((float) ($person->basic_salary ?? 0), 2) }}</td>
                    <td>{{ ucfirst($person->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No staff profiles created yet.</td></tr>
            @endforelse
        </table></div>
    </section>

    <section class="card">
        <h2>Record daily attendance</h2>
        <form method="POST" action="{{ route('tenant.hr.attendance.store') }}">
            @csrf
            <div class="grid">
                <div><label>Staff member</label><select name="staff_profile_id" required>
                    @foreach($staff as $person)
                        <option value="{{ $person->id }}">{{ $person->user->name }} — {{ $person->employee_number }}</option>
                    @endforeach
                </select></div>
                <div><label>Date</label><input type="date" name="attendance_date" value="{{ date('Y-m-d') }}" required></div>
                <div><label>Shift</label><select name="shift"><option value="day">Day</option><option value="evening">Evening</option><option value="night">Night</option></select></div>
                <div><label>Status</label><select name="status">
                    <option value="present">Present</option><option value="absent">Absent</option>
                    <option value="late">Late</option><option value="half_day">Half day</option>
                    <option value="leave">Leave</option><option value="holiday">Holiday</option>
                </select></div>
                <div><label>Check-in</label><input type="time" name="check_in"></div>
                <div><label>Check-out</label><input type="time" name="check_out"></div>
            </div>
            <p><label>Remarks</label><textarea name="remarks" rows="2"></textarea></p>
            <button>Save attendance</button>
        </form>
    </section>

    <section class="card">
        <h2>Today's attendance</h2>
        <div class="scroll"><table>
            <tr><th>Staff</th><th>Employee number</th><th>Shift</th><th>Status</th><th>Check-in</th><th>Check-out</th></tr>
            @forelse($attendances as $item)
                <tr><td>{{ $item->staff->user->name }}</td><td>{{ $item->staff->employee_number }}</td><td>{{ $item->shift }}</td><td>{{ ucfirst(str_replace('_',' ',$item->status)) }}</td><td>{{ $item->check_in ?? '—' }}</td><td>{{ $item->check_out ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="6">No attendance recorded today.</td></tr>
            @endforelse
        </table></div>
    </section>

    <section class="card">
        <h2>Leave requests</h2>
        <div class="scroll"><table>
            <tr><th>Staff</th><th>Leave type</th><th>Dates</th><th>Days</th><th>Reason</th><th>Status / action</th></tr>
            @forelse($leaveRequests as $leave)
                <tr>
                    <td>{{ $leave->staff->user->name }}</td>
                    <td>{{ $leave->leaveType->name }}</td>
                    <td>{{ $leave->from_date->format('d M Y') }} – {{ $leave->to_date->format('d M Y') }}</td>
                    <td>{{ $leave->days }}</td>
                    <td>{{ $leave->reason }}</td>
                    <td>
                        {{ ucfirst($leave->status) }}
                        @if($leave->status === 'pending')
                            <form method="POST" action="{{ route('tenant.hr.leave.review', $leave) }}">
                                @csrf
                                <input name="review_note" placeholder="Review note (optional)">
                                <button name="decision" value="approved">Approve</button>
                                <button name="decision" value="rejected">Reject</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No leave requests found.</td></tr>
            @endforelse
        </table></div>
    </section>
</main>
</body>
</html>
