<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Management | NEXUS</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif}
        header{background:#20242b;color:white;padding:20px 5%;display:flex;justify-content:space-between}
        main{max-width:1200px;margin:35px auto;padding:0 20px}
        .card{background:white;border:1px solid #e5e7eb;border-radius:12px;padding:24px;margin-bottom:25px}
        h1{font-size:26px}h2{font-size:19px}.muted{color:#697386}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}
        label{font-weight:600;font-size:13px;display:block;margin-bottom:7px}
        input,select,textarea{width:100%;padding:12px;border:1px solid #d1d5db;border-radius:7px;background:white}
        button,.button{display:inline-block;padding:12px 18px;background:#20242b;color:white;border:0;border-radius:7px;cursor:pointer;text-decoration:none}
        table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:13px 10px;border-bottom:1px solid #eee}
        .success{background:#eef8f0;border:1px solid #b7dfc0;padding:16px;border-radius:8px;margin-bottom:20px;overflow-wrap:anywhere}
        .error{color:#b42318}.tag{display:inline-block;background:#eef0f3;padding:5px 9px;border-radius:20px;font-size:12px;margin:2px}
        .table-wrap{overflow-x:auto}
        .filters{display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:10px;margin:18px 0}
        .filters button{height:43px}
        .table-wrap table{min-width:1050px}
        th{background:#f8fafc;color:#475467;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
        td{vertical-align:middle}
        .status{display:inline-block;padding:5px 9px;border-radius:20px;background:#ecfdf3;color:#027a48;font-size:12px}
        @media(max-width:850px){.filters{grid-template-columns:1fr 1fr}}
        @media(max-width:650px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header>
    <strong>NEXUS — {{ $college->name }}</strong>
    <a href="{{ route('tenant.dashboard') }}" style="color:white">Dashboard</a>
</header>
<main>
    <h1>Student and User Management</h1>
    <p class="muted">Create student accounts directly from their admission information.</p>
    <p><a class="button" href="{{ route('tenant.admin.users.import') }}">Bulk import admission records (CSV)</a></p>

    @if(session('temporary_password'))
        <div class="success">
            <strong>Student account created.</strong>
            <p>Username / roll number: <strong>{{ session('created_username') }}</strong></p>
            <p>Temporary password (show this to the student securely):</p>
            <input id="temporaryPassword" readonly value="{{ session('temporary_password') }}">
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('temporaryPassword').value)">Copy temporary password</button>
            <p>The student must change this password immediately after their first login. Do not share it with anyone else.</p>
        </div>
    @elseif(session('activation_url'))
        <div class="success">
            <strong>Account created.</strong>
            <p>Username: {{ session('created_username') }}</p>
            <p>One-time activation link:</p>
            <input id="activationLink" readonly value="{{ session('activation_url') }}">
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('activationLink').value)">Copy activation link</button>
        </div>
    @endif

    @if($errors->any())
        <div class="error">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="card">
        <h2>Create account from admission details</h2>
        <form method="POST" action="{{ route('tenant.admin.users.store') }}">
            @csrf
            <div class="grid">
                <div><label>Full student / staff name</label><input name="name" value="{{ old('name') }}" required></div>
                <div>
                    <label>Account role</label>
                    <select name="role" id="role" required>
                        <option value="">Choose role</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->slug }}" @selected(old('role') === $role->slug)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label>Roll number / file number (student)</label><input name="identifier" id="identifier" value="{{ old('identifier') }}"></div>
                <div>
                    <label>Identifier type</label>
                    <select name="identifier_type">
                        <option value="roll_number">Roll number</option>
                        <option value="file_number">File number</option>
                    </select>
                </div>
                <div><label>Username (staff only; students use roll number)</label><input name="username" value="{{ old('username') }}"></div>
                <div><label>Student phone number</label><input name="phone" value="{{ old('phone') }}"></div>
                <div><label>Father's name</label><input name="father_name" value="{{ old('father_name') }}"></div>
                <div><label>Father's phone number</label><input name="father_phone" value="{{ old('father_phone') }}"></div>
                <div><label>Email address</label><input type="email" name="email" value="{{ old('email') }}"></div>
                <div><label>Date of birth</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"></div>
                <div><label>Gender</label>
                    <select name="gender">
                        <option value="">Select</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option>
                    </select>
                </div>
                <div><label>Admission date</label><input type="date" name="admission_date" value="{{ old('admission_date') }}"></div>
                <div><label>Admission number</label><input name="admission_number" value="{{ old('admission_number') }}"></div>
                <div><label>Program</label><input name="program_name" value="{{ old('program_name') }}" placeholder="BS Nursing"></div>
                <div><label>Batch / cohort</label><input name="cohort_name" value="{{ old('cohort_name') }}" placeholder="2026-2030"></div>
            </div>
            <p><label>Address</label><textarea name="address" rows="2">{{ old('address') }}</textarea></p>
            <p class="muted">For students, the roll number automatically becomes the username. NEXUS generates a temporary password; the student must change it on first login.</p>
            <button type="submit">Create account</button>
        </form>
    </section>

    <section class="card">
        <h2>Student and staff directory</h2>
        <p class="muted">{{ number_format($users->total()) }} matching accounts</p>

        <form method="GET" action="{{ route('tenant.admin.users.index') }}" class="filters">
            <input name="search" value="{{ request('search') }}" placeholder="Search name, roll number, phone or email">
            <select name="role">
                <option value="">All roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>{{ $role->name }}</option>
                @endforeach
            </select>
            <select name="status">
                <option value="">All account statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="pending_activation" @selected(request('status') === 'pending_activation')>Pending activation</option>
                <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
            </select>
            <input name="program" value="{{ request('program') }}" placeholder="Program">
            <button type="submit">Search</button>
        </form>

        <p><a href="{{ route('tenant.admin.users.index') }}">Clear filters</a></p>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Name</th><th>Roll / Username</th><th>Father</th><th>Phone</th><th>Program</th><th>Batch</th><th>Admission No.</th><th>Role</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <strong>{{ $user->name }}</strong><br>
                            <small class="muted">{{ $user->email ?? '' }}</small>
                            @if($user->student)
                                <br><a href="{{ route('tenant.admin.students.show', $user->student->id) }}">View student profile →</a>
                            @endif
                        </td>
                        <td>
                            {{ $user->username ?? '—' }}
                            @foreach($user->student?->identifiers ?? [] as $identifier)
                                <br><small class="muted">{{ ucfirst(str_replace('_', ' ', $identifier->type)) }}: {{ $identifier->value }}</small>
                            @endforeach
                        </td>
                        <td>{{ $user->student?->father_name ?? '—' }}</td>
                        <td>
                            @php
                                $displayPhone = $user->phone ?: ($user->student?->father_phone ?: null);
                                $cleanPhone = \App\Support\WhatsAppHelper::cleanPhone($displayPhone);
                            @endphp
                            @if($displayPhone)
                                <span>{{ $displayPhone }}</span>
                                @if($cleanPhone)
                                    <br><a href="https://wa.me/{{ $cleanPhone }}" target="_blank" style="display:inline-flex; align-items:center; gap:2px; font-size:11px; color:#16a34a; font-weight:700; text-decoration:none;">
                                        📲 WhatsApp
                                    </a>
                                @endif
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>{{ $user->student?->program_name ?? '—' }}</td>
                        <td>{{ $user->student?->cohort_name ?? '—' }}</td>
                        <td>{{ $user->student?->admission_number ?? '—' }}</td>
                        <td>@foreach($user->roles as $role)<span class="tag">{{ $role->name }}</span>@endforeach</td>
                        <td><span class="status">{{ str_replace('_', ' ', ucfirst($user->status)) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9">No matching accounts found. Try changing your search filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $users->links() }}</div>
    </section>
</main>
<script>
const role = document.getElementById('role');
const identifier = document.getElementById('identifier');
role.addEventListener('change', () => {
    identifier.required = role.value === 'student';
});
identifier.required = role.value === 'student';
</script>
</body>
</html>
