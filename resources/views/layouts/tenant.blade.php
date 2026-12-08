<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    @include('partials.mobile-lock')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NEXUS | ' . ($college->name ?? 'College Portal'))</title>
    <style>
        :root{
            --navy:#14243d;--navy2:#1b3152;--blue:#2875df;--blue-soft:#eaf2ff;
            --green:#15966b;--orange:#d98b28;--purple:#805ad5;--red:#c03935;
            --ink:#1c2a3d;--muted:#7b8798;--line:#e8edf3;--surface:#ffffff;--canvas:#f4f6fa;
        }
        *{box-sizing:border-box}
        body{margin:0;background:var(--canvas);color:var(--ink);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        a{text-decoration:none;color:inherit}
        .layout{min-height:100vh;display:flex}
        .sidebar{width:255px;flex:0 0 255px;min-height:100vh;background:var(--navy);color:#d4deeb;padding:22px 15px;display:flex;flex-direction:column}
        .brand{display:flex;align-items:center;gap:11px;padding:4px 10px 25px;border-bottom:1px solid rgba(255,255,255,.1)}
        .brand-mark{width:38px;height:38px;border-radius:11px;background:var(--blue);display:grid;place-items:center;color:#fff;font-weight:900;font-size:18px}
        .brand-name{font-size:18px;font-weight:800;letter-spacing:1.4px;color:#fff}
        .brand-sub{font-size:10px;color:#a8bad1;letter-spacing:1.2px;margin-top:3px}
        .college-label{padding:17px 11px 13px;color:#9db0ca;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase}
        .nav-section{margin:12px 10px 7px;color:#8499b6;font-size:10px;font-weight:800;letter-spacing:1.3px;text-transform:uppercase}
        .nav-link{display:flex;align-items:center;gap:12px;margin:3px 0;padding:10px 12px;border-radius:8px;font-size:13px;font-weight:550;color:#c3d0e1;transition:.15s}
        .nav-link:hover{background:rgba(255,255,255,.08);color:#fff}
        .nav-link.active{background:var(--blue);color:#fff;box-shadow:0 5px 14px rgba(0,0,0,.15)}
        .nav-icon{width:20px;text-align:center;font-size:16px}
        .sidebar-bottom{margin-top:auto;border-top:1px solid rgba(255,255,255,.1);padding:17px 9px 2px}
        .user-mini{display:flex;align-items:center;gap:10px}
        .avatar{width:36px;height:36px;border-radius:50%;background:#e4edfc;color:#1b4d91;display:grid;place-items:center;font-weight:800;flex:0 0 auto}
        .user-mini strong{display:block;color:#fff;font-size:12px}
        .user-mini small{display:block;color:#9eb0c8;font-size:10px;margin-top:3px}
        .main{min-width:0;flex:1;display:flex;flex-direction:column}
        .topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 34px;gap:20px}
        .crumb{font-size:12px;color:var(--muted);display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .crumb strong{color:var(--ink);font-weight:700}
        .ro-badge{font-size:10px;font-weight:700;background:#fff4e6;color:#9a5800;border:1px solid #f7d9aa;padding:4px 8px;border-radius:20px}
        .top-actions{display:flex;align-items:center;gap:18px}
        .date{font-size:12px;color:var(--muted)}
        .top-user{display:flex;align-items:center;gap:10px}
        .top-user strong{font-size:12px;display:block}
        .top-user small{font-size:10px;color:var(--muted)}
        .logout{border:1px solid var(--line);background:#fff;padding:8px 12px;border-radius:7px;color:#536176;font-size:12px;cursor:pointer}
        .content{padding:30px 34px 45px;max-width:1600px;width:100%;margin:0 auto}
        .notice{padding:12px 15px;border-radius:8px;background:#e8f7ef;color:#19734d;font-size:12px;margin-bottom:18px}
        .notice.warn{background:#fff8eb;color:#8a5200}
        .notice.err{background:#fff0ed;color:#a83225}
        .card,.panel{background:#fff;border:1px solid var(--line);border-radius:11px;padding:20px;margin-bottom:18px;box-shadow:0 2px 5px rgba(22,43,74,.02)}
        .btn{display:inline-block;border:0;border-radius:7px;background:var(--blue);color:#fff;padding:10px 15px;font-size:13px;font-weight:650;cursor:pointer}
        .btn.gray{background:#64748b}.btn.green{background:var(--green)}.btn.red{background:var(--red)}.btn.sm{padding:7px 10px;font-size:12px}
        .btn:disabled{opacity:.55;cursor:not-allowed}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse;font-size:13px}
        th{text-align:left;background:#f8fafc;color:#718096;font-size:11px;text-transform:uppercase}
        th,td{padding:12px 10px;border-bottom:1px solid #edf0f4;vertical-align:middle}
        .pa-group{display:inline-flex;border:1px solid #cbd5e1;border-radius:8px;overflow:hidden;background:#f8fafc}
        .pa-btn{border:0;background:transparent;padding:8px 14px;font-size:13px;font-weight:800;color:#64748b;cursor:pointer;transition:.12s;min-width:42px;text-align:center}
        .pa-btn+.pa-btn{border-left:1px solid #e2e8f0}
        .pa-btn.is-present{background:#16a34a;color:#fff}
        .pa-btn.is-absent{background:#dc2626;color:#fff}
        .pa-btn.is-late{background:#d97706;color:#fff}
        .pa-btn.is-leave{background:#2563eb;color:#fff}
        .footer{text-align:center;color:#9aa5b4;font-size:10px;margin-top:32px}
        @media(max-width:850px){.sidebar{width:215px;flex-basis:215px}.content{padding:24px 20px}.topbar{padding:0 20px}}
        @media(max-width:650px){
            .layout{display:block}.sidebar{width:100%;min-height:0;padding:12px 13px}
            .brand{padding:3px 5px 12px}.college-label,.nav-section,.sidebar-bottom{display:none}
            .sidebar nav{display:flex;overflow-x:auto;gap:5px;padding-top:10px}
            .nav-link{white-space:nowrap;margin:0;padding:9px 11px;font-size:11px}
            .nav-icon{width:auto}.topbar{height:58px;padding:0 15px}
            .date,.top-user small{display:none}.content{padding:22px 14px}
        }
        @media print{.sidebar,.topbar,.no-print{display:none!important}.content{padding:0;max-width:none}body{background:#fff}}
    </style>
    @stack('styles')
</head>
<body>
@php
    $layoutUser = $user ?? auth('tenant')->user();
    $layoutCollege = $college ?? request()->attributes->get('tenant');
    $layoutRoles = (isset($roles) && is_array($roles) && !empty($roles) && is_string($roles[0] ?? null))
        ? $roles
        : ($layoutUser ? $layoutUser->roles()->pluck('slug')->all() : []);
    $hasRole = fn (string $role): bool => in_array($role, $layoutRoles, true);
    $isCollegeAdmin = $hasRole('college_admin');
    $isOversight = $hasRole('principal') || $hasRole('hod') || $hasRole('inspector');
    $layoutHasStaff = $hasStaffProfile ?? (
        $layoutUser
        && \Illuminate\Support\Facades\Schema::connection('tenant')->hasTable('staff_profiles')
        && \Illuminate\Support\Facades\DB::connection('tenant')->table('staff_profiles')->where('user_id', $layoutUser->id)->exists()
    );
    $layoutFeeNotifications = collect();
    $layoutUnpaidFeeCount = 0;
    if ($layoutUser && $hasRole('student') && \Illuminate\Support\Facades\Schema::connection('tenant')->hasTable('students')) {
        $layoutStudent = \App\Models\Student::where('user_id', $layoutUser->id)->first();
        if ($layoutStudent) {
            $layoutFeeNotifications = \App\Models\FeeNotification::activeForStudent($layoutStudent);
            if (\Illuminate\Support\Facades\Schema::connection('tenant')->hasTable('fee_invoices')) {
                $layoutUnpaidFeeCount = \App\Models\FeeInvoice::where('student_id', $layoutStudent->id)
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->count();
            }
        }
    }
    $initials = $layoutUser
        ? collect(preg_split('/\s+/', trim($layoutUser->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('')
        : 'U';
@endphp

<div class="layout">
    <aside class="sidebar">
        <a href="{{ route('tenant.dashboard') }}" class="brand">
            <div class="brand-mark">N</div>
            <div>
                <div class="brand-name">NEXUS</div>
                <div class="brand-sub">COLLEGE MANAGEMENT</div>
            </div>
        </a>

        <div class="college-label">{{ $layoutCollege->name ?? 'College workspace' }}</div>

        <nav>
            <div class="nav-section">Workspace</div>
            <a class="nav-link {{ request()->routeIs('tenant.dashboard') ? 'active' : '' }}" href="{{ route('tenant.dashboard') }}">
                <span class="nav-icon">◫</span> Overview
            </a>
            <a class="nav-link {{ request()->routeIs('tenant.guide') ? 'active' : '' }}" href="{{ route('tenant.guide') }}">
                <span class="nav-icon">📖</span> Step-by-step guide
            </a>

            @if($isCollegeAdmin)
                <div class="nav-section">Administration</div>
                <a class="nav-link {{ request()->routeIs('tenant.admin.admissions.*') ? 'active' : '' }}" href="{{ route('tenant.admin.admissions.index') }}"><span class="nav-icon">📝</span> Admissions</a>
                <a class="nav-link {{ request()->routeIs('tenant.admin.users.index', 'tenant.admin.students.*') ? 'active' : '' }}" href="{{ route('tenant.admin.users.index') }}"><span class="nav-icon">👥</span> Users & students</a>
                <a class="nav-link {{ request()->routeIs('tenant.admin.users.import*') ? 'active' : '' }}" href="{{ route('tenant.admin.users.import') }}"><span class="nav-icon">⚡</span> Bulk student import</a>
                <a class="nav-link {{ request()->routeIs('tenant.admin.academics.index') ? 'active' : '' }}" href="{{ route('tenant.admin.academics.index') }}"><span class="nav-icon">📚</span> Academics</a>
                <a class="nav-link {{ request()->routeIs('tenant.admin.academics.classes*') ? 'active' : '' }}" href="{{ route('tenant.admin.academics.classes') }}"><span class="nav-icon">🏫</span> Classes & sections</a>
                <a class="nav-link {{ request()->routeIs('tenant.admin.academics.rosters.*') ? 'active' : '' }}" href="{{ route('tenant.admin.academics.rosters.index') }}"><span class="nav-icon">🧾</span> Class rosters</a>
                <a class="nav-link {{ request()->routeIs('tenant.admin.academics.lifecycle*') ? 'active' : '' }}" href="{{ route('tenant.admin.academics.lifecycle') }}"><span class="nav-icon">🎓</span> Student lifecycle</a>
                <a class="nav-link {{ request()->routeIs('tenant.admin.parents.*') ? 'active' : '' }}" href="{{ route('tenant.admin.parents.index') }}"><span class="nav-icon">👨‍👩‍👧</span> Parent access</a>
                <a class="nav-link {{ request()->routeIs('tenant.timetable.*') ? 'active' : '' }}" href="{{ route('tenant.timetable.index') }}"><span class="nav-icon">🗓️</span> Timetable</a>
            @endif

            @if($isCollegeAdmin || $isOversight)
                <div class="nav-section">Reports & oversight</div>
                <a class="nav-link {{ request()->routeIs('tenant.admin.academics.reports*') ? 'active' : '' }}" href="{{ route('tenant.admin.academics.reports') }}"><span class="nav-icon">📊</span> Academic reports</a>
                <a class="nav-link {{ request()->routeIs('tenant.admin.attendance.analytics.*') ? 'active' : '' }}" href="{{ route('tenant.admin.attendance.analytics.index') }}"><span class="nav-icon">📈</span> Attendance analytics</a>
            @endif

            @if($isCollegeAdmin || $hasRole('examination_controller') || $hasRole('teacher') || $hasRole('clinical_instructor') || $isOversight)
                <div class="nav-section">Academic operations</div>
                <a class="nav-link {{ request()->routeIs('tenant.exams.index', 'tenant.exams.marks*') ? 'active' : '' }}" href="{{ route('tenant.exams.index') }}">
                    <span class="nav-icon">{{ ($isCollegeAdmin || $hasRole('examination_controller') || $isOversight) ? '🏆' : '📝' }}</span>
                    {{ ($isCollegeAdmin || $hasRole('examination_controller') || $isOversight) ? 'Examinations' : 'Quizzes & assignments' }}
                </a>
                @if($isCollegeAdmin || $hasRole('examination_controller') || $isOversight)
                    <a class="nav-link {{ request()->routeIs('tenant.exams.analytics') ? 'active' : '' }}" href="{{ route('tenant.exams.analytics') }}"><span class="nav-icon">📊</span> Exam analytics</a>
                @endif
            @endif

            @if($isCollegeAdmin || $hasRole('accountant'))
                <div class="nav-section">Finance</div>
                <a class="nav-link {{ request()->routeIs('tenant.finance.*') ? 'active' : '' }}" href="{{ route('tenant.finance.index') }}"><span class="nav-icon">💳</span> Finance & fees</a>
                <a class="nav-link" href="{{ route('tenant.finance.index') }}#fines"><span class="nav-icon">⚖️</span> Student fines</a>
                <a class="nav-link" href="{{ route('tenant.finance.index') }}#quick-semester-fee"><span class="nav-icon">⚡</span> Quick semester fee</a>
            @endif

            @if($isCollegeAdmin || $hasRole('hr'))
                <div class="nav-section">Human resources</div>
                <a class="nav-link {{ request()->routeIs('tenant.hr.index') ? 'active' : '' }}" href="{{ route('tenant.hr.index') }}"><span class="nav-icon">🧑‍💼</span> HR & staff</a>
                <a class="nav-link {{ request()->routeIs('tenant.hr.payroll*') ? 'active' : '' }}" href="{{ route('tenant.hr.payroll') }}"><span class="nav-icon">💵</span> Payroll</a>
                <a class="nav-link {{ request()->routeIs('tenant.hr.biometric*') ? 'active' : '' }}" href="{{ route('tenant.hr.biometric') }}"><span class="nav-icon">📟</span> Biometric devices</a>
            @endif

            @if($isCollegeAdmin || $hasRole('teacher') || $hasRole('clinical_instructor') || $hasRole('hospital_coordinator') || $hasRole('librarian'))
                <div class="nav-section">Operations</div>
                @if($isCollegeAdmin || $hasRole('teacher') || $hasRole('clinical_instructor'))
                    <a class="nav-link {{ request()->routeIs('tenant.attendance.*') ? 'active' : '' }}" href="{{ route('tenant.attendance.index') }}"><span class="nav-icon">📋</span> Attendance</a>
                @endif
                @if($isCollegeAdmin || $hasRole('clinical_instructor') || $hasRole('hospital_coordinator'))
                    <a class="nav-link {{ request()->routeIs('tenant.clinical.*') ? 'active' : '' }}" href="{{ route('tenant.clinical.index') }}"><span class="nav-icon">🏥</span> Clinical placements</a>
                @endif
                @if($isCollegeAdmin || $hasRole('librarian'))
                    <a class="nav-link {{ request()->routeIs('tenant.library.*') ? 'active' : '' }}" href="{{ route('tenant.library.index') }}"><span class="nav-icon">📖</span> Library</a>
                @endif
            @endif

            @if($hasRole('student'))
                <div class="nav-section">Student portal</div>
                <a class="nav-link {{ request()->routeIs('tenant.student.profile') ? 'active' : '' }}" href="{{ route('tenant.student.profile') }}"><span class="nav-icon">🪪</span> My profile</a>
                <a class="nav-link {{ request()->routeIs('tenant.student.results') ? 'active' : '' }}" href="{{ route('tenant.student.results') }}"><span class="nav-icon">🏆</span> My results</a>
                <a class="nav-link {{ request()->routeIs('tenant.student.finance*') ? 'active' : '' }}" href="{{ route('tenant.student.finance') }}">
                    <span class="nav-icon">💰</span> My fees
                    @if($layoutFeeNotifications->isNotEmpty() || $layoutUnpaidFeeCount > 0)
                        <span style="margin-left:auto;background:#dc2626;color:#fff;font-size:10px;font-weight:800;padding:2px 7px;border-radius:12px;">{{ $layoutFeeNotifications->count() + $layoutUnpaidFeeCount }}</span>
                    @endif
                </a>
                <a class="nav-link {{ request()->routeIs('tenant.student.attendance') ? 'active' : '' }}" href="{{ route('tenant.student.attendance') }}"><span class="nav-icon">📋</span> Attendance history</a>
                <a class="nav-link {{ request()->routeIs('tenant.clinical.logbook') ? 'active' : '' }}" href="{{ route('tenant.clinical.logbook') }}"><span class="nav-icon">🏥</span> Clinical logbook</a>
            @endif

            @if($hasRole('parent'))
                <div class="nav-section">Parent portal</div>
                <a class="nav-link {{ request()->routeIs('tenant.parent.results') ? 'active' : '' }}" href="{{ route('tenant.parent.results') }}"><span class="nav-icon">👨‍👩‍👧</span> Children's results</a>
            @endif

            @if($layoutHasStaff)
                <div class="nav-section">My workspace</div>
                <a class="nav-link {{ request()->routeIs('tenant.staff.leave.*') ? 'active' : '' }}" href="{{ route('tenant.staff.leave.index') }}"><span class="nav-icon">🗓️</span> My leave requests</a>
            @endif
        </nav>

        <div class="sidebar-bottom">
            <div class="user-mini">
                <div class="avatar">{{ $initials }}</div>
                <div>
                    <strong>{{ $layoutUser?->name ?? 'NEXUS user' }}</strong>
                    <small>{{ $layoutCollege->name ?? 'NEXUS user' }}</small>
                </div>
            </div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="crumb">
                <span>NEXUS</span>
                <span style="color:#b5bfcc">/</span>
                <strong>@yield('crumb', 'Workspace')</strong>
                @if(($layoutCollege->status ?? null) === 'read_only')
                    <span class="ro-badge">Read-only mode</span>
                @endif
            </div>
            <div class="top-actions">
                <div class="date">{{ now()->format('l, d F Y') }}</div>
                @if($layoutUser)
                    <div class="top-user">
                        <div class="avatar" style="width:32px;height:32px">{{ $initials }}</div>
                        <div>
                            <strong>{{ $layoutUser->name }}</strong>
                            <small>{{ ucfirst(str_replace('_', ' ', $layoutRoles[0] ?? 'User')) }}</small>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('tenant.logout') }}">
                        @csrf
                        <button class="logout" type="submit">Sign out</button>
                    </form>
                @endif
            </div>
        </header>

        <main class="content">
            @if($hasRole('student') && $layoutFeeNotifications->isNotEmpty())
                <div class="no-print" style="margin-bottom:18px; display:flex; flex-direction:column; gap:10px;">
                    @foreach($layoutFeeNotifications as $feeNotice)
                        <div style="background:linear-gradient(90deg,#eff6ff 0%,#fffbeb 100%); border:1px solid #bfdbfe; border-left:5px solid #2563eb; border-radius:10px; padding:14px 16px; display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap;">
                            <div>
                                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                    <span style="background:#2563eb; color:#fff; font-size:10px; font-weight:800; padding:2px 8px; border-radius:999px; letter-spacing:.5px;">📢 FEE NOTICE</span>
                                    <strong style="font-size:14px; color:#0f172a;">{{ $feeNotice->title }}</strong>
                                    @if($feeNotice->due_date)
                                        <span style="font-size:11px; font-weight:700; color:#b91c1c; background:#fee2e2; padding:2px 8px; border-radius:999px;">Due: {{ $feeNotice->due_date->format('d M Y') }}</span>
                                    @endif
                                </div>
                                <div style="font-size:12.5px; color:#334155; margin-top:5px; line-height:1.5;">{{ $feeNotice->message }}</div>
                            </div>
                            @if(!request()->routeIs('tenant.student.finance*'))
                                <a href="{{ route('tenant.student.finance') }}" class="btn sm" style="background:#1e3a8a; white-space:nowrap;">💳 Pay / Upload Challan →</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
            @yield('content')
            <footer class="footer">NEXUS Nursing College Management System · {{ $layoutCollege->name ?? '' }}</footer>
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
