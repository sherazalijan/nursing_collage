<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>College Dashboard</title>
</head>
<body style="font-family:Arial;background:#f4f5f7;margin:0;color:#20242b">
<header style="background:#20242b;color:white;padding:22px 5%;display:flex;justify-content:space-between;align-items:center">
    <div><strong>NEXUS</strong> &nbsp; {{ $college->name }}</div>
    <form method="POST" action="{{ route('tenant.logout') }}">
        @csrf
        <button type="submit">Sign out</button>
    </form>
</header>
<main style="max-width:1000px;margin:45px auto;padding:0 20px">
    <h1>Welcome, {{ $user->name }}</h1>
    <p>Your college workspace is ready.</p>
    @if ($user->hasRole('college_admin'))
        <p><a href="{{ route('tenant.admin.users.index') }}">Manage college users</a></p>
    @endif
    @if ($user->hasRole('college_admin'))
        <p><a href="{{ route('tenant.admin.academics.index') }}">Academic Management</a></p>
    @endif
    @if ($user->hasRole('college_admin') || $user->hasRole('examination_controller'))
        <p><a href="{{ route('tenant.exams.index') }}">Examination Management</a></p>
    @endif


    @if ($user->hasRole('student'))
        <p><a href="{{ route('tenant.student.results') }}">My examination results</a></p>
    @endif
    @if ($user->hasRole('student'))
        <p><a href="{{ route('tenant.student.finance') }}">My fee account</a></p>
    @endif
    @if ($user->hasRole('college_admin') || $user->hasRole('accountant'))
        <p><a href="{{ route('tenant.finance.index') }}">Finance Management</a></p>
    @endif

    @if ($user->hasRole('parent'))
        <p><a href="{{ route('tenant.parent.results') }}">My children's results</a></p>
    @endif

    @if ($user->hasRole('college_admin'))
        <p><a href="{{ route('tenant.admin.parents.index') }}">Parent access management</a></p>
    @endif


    @if ($user->hasRole('college_admin') || $user->hasRole('hr'))
        <p><a href="{{ route('tenant.hr.index') }}">HR and Staff Management</a></p>
    @endif

    @if ($user->staffProfile)
        <p><a href="{{ route('tenant.staff.leave.index') }}">My leave requests</a></p>
    @endif


    @if ($user->hasRole('college_admin') || $user->hasRole('teacher') || $user->hasRole('clinical_instructor'))
        <p><a href="{{ route('tenant.attendance.index') }}">Attendance Management</a></p>
    @endif

    @if ($user->hasRole('student'))
        <p><a href="{{ route('tenant.student.attendance') }}">My attendance history</a></p>
    @endif


    @if ($user->hasRole('college_admin'))
        <p><a href="{{ route('tenant.timetable.index') }}">Timetable Management</a></p>
    @endif


    @if ($user->hasRole('college_admin') || $user->hasRole('clinical_instructor') || $user->hasRole('hospital_coordinator'))
        <p><a href="{{ route('tenant.clinical.index') }}">Clinical Placements and Rotations</a></p>
    @endif
    @if ($user->hasRole('student'))
        <p><a href="{{ route('tenant.clinical.logbook') }}">My Clinical Logbook</a></p>
    @endif

    <h3>Your access roles</h3>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        @foreach ($user->roles as $role)
            <span style="background:white;border:1px solid #ddd;border-radius:20px;padding:9px 15px">{{ $role->name }}</span>
        @endforeach
    </div>
    @if (session('status'))
        <p>{{ session('status') }}</p>
    @endif
</main>
</body>
</html>
