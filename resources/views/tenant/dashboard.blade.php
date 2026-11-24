<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>NEXUS | {{ $college->name ?? 'College Dashboard' }}</title>
    <style>
        :root {
            --navy:#14243d;
            --navy2:#1b3152;
            --blue:#2875df;
            --blue-soft:#eaf2ff;
            --green:#15966b;
            --orange:#d98b28;
            --purple:#805ad5;
            --ink:#1c2a3d;
            --muted:#7b8798;
            --line:#e8edf3;
            --surface:#ffffff;
            --canvas:#f4f6fa;
        }
        *{box-sizing:border-box}
        body{margin:0;background:var(--canvas);color:var(--ink);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        a{text-decoration:none;color:inherit}
        .layout{min-height:100vh;display:flex}
        .sidebar{width:255px;flex:0 0 255px;min-height:100vh;background:var(--navy);color:#d4deeb;padding:22px 15px;display:flex;flex-direction:column}
        .brand{display:flex;align-items:center;gap:11px;padding:4px 10px 25px;border-bottom:1px solid rgba(255,255,255,.1)}
        .brand-mark{width:38px;height:38px;border-radius:11px;background:#2875df;display:grid;place-items:center;color:white;font-weight:900;font-size:18px}
        .brand-name{font-size:18px;font-weight:800;letter-spacing:1.4px;color:white}
        .brand-sub{font-size:10px;color:#a8bad1;letter-spacing:1.2px;margin-top:3px}
        .college-label{padding:17px 11px 13px;color:#9db0ca;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase}
        .nav-section{margin:12px 10px 7px;color:#8499b6;font-size:10px;font-weight:800;letter-spacing:1.3px;text-transform:uppercase}
        .nav-link{display:flex;align-items:center;gap:12px;margin:3px 0;padding:10px 12px;border-radius:8px;font-size:13px;font-weight:550;color:#c3d0e1;transition:.15s}
        .nav-link:hover{background:rgba(255,255,255,.08);color:white}
        .nav-link.active{background:var(--blue);color:white;box-shadow:0 5px 14px rgba(0,0,0,.15)}
        .nav-icon{width:20px;text-align:center;font-size:16px}
        .sidebar-bottom{margin-top:auto;border-top:1px solid rgba(255,255,255,.1);padding:17px 9px 2px}
        .user-mini{display:flex;align-items:center;gap:10px}
        .avatar{width:36px;height:36px;border-radius:50%;background:#e4edfc;color:#1b4d91;display:grid;place-items:center;font-weight:800}
        .user-mini strong{display:block;color:#fff;font-size:12px}
        .user-mini small{display:block;color:#9eb0c8;font-size:10px;margin-top:3px}
        .main{min-width:0;flex:1}
        .topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 34px;gap:20px}
        .crumb{font-size:12px;color:var(--muted)}
        .crumb strong{color:var(--ink);font-weight:700}
        .top-actions{display:flex;align-items:center;gap:18px}
        .date{font-size:12px;color:var(--muted)}
        .top-user{display:flex;align-items:center;gap:10px}
        .top-user strong{font-size:12px;display:block}
        .top-user small{font-size:10px;color:var(--muted)}
        .logout{border:1px solid var(--line);background:#fff;padding:8px 12px;border-radius:7px;color:#536176;font-size:12px;cursor:pointer}
        .content{padding:30px 34px 45px;max-width:1600px;margin:auto}
        .welcome{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:25px}
        .eyebrow{font-size:11px;color:var(--blue);font-weight:800;letter-spacing:1.2px;text-transform:uppercase;margin-bottom:8px}
        h1{font-size:25px;letter-spacing:-.5px;margin:0;color:#192a42}
        .subtitle{font-size:13px;color:var(--muted);margin:8px 0 0;line-height:1.6}
        .welcome-date{background:white;border:1px solid var(--line);border-radius:9px;padding:11px 15px;font-size:12px;color:#66758a;white-space:nowrap}
        .section-heading{display:flex;justify-content:space-between;align-items:center;margin:25px 0 13px}
        .section-heading h2{font-size:15px;margin:0;font-weight:750}
        .section-heading span{font-size:11px;color:var(--muted)}
        .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
        .stat{background:white;border:1px solid var(--line);border-radius:11px;padding:17px 17px 16px;min-width:0;box-shadow:0 2px 5px rgba(22,43,74,.02)}
        .stat-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:13px}
        .stat-label{font-size:11px;color:#77859a;font-weight:650}
        .stat-icon{height:34px;width:34px;border-radius:9px;display:grid;place-items:center;font-size:17px;background:var(--blue-soft)}
        .stat-icon.green{background:#e7f7f0}.stat-icon.orange{background:#fff4e6}.stat-icon.purple{background:#f1edff}
        .stat-value{font-size:25px;font-weight:800;letter-spacing:-.5px;color:#1b2e49;overflow-wrap:anywhere}
        .stat-detail{font-size:10px;color:#929dad;margin-top:7px;line-height:1.4}
        .columns{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(280px,.85fr);gap:16px;margin-top:18px}
        .panel{background:white;border:1px solid var(--line);border-radius:11px;padding:19px;min-width:0}
        .panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:18px}
        .panel-head h3{font-size:14px;margin:0}
        .panel-head p{font-size:10px;color:var(--muted);margin:5px 0 0}
        .period{font-size:10px;color:#77859a;border:1px solid var(--line);border-radius:6px;padding:6px 9px;white-space:nowrap}
        .collection-row{display:grid;grid-template-columns:62px 1fr 115px;gap:12px;align-items:center;margin:13px 0}
        .collection-month{font-size:11px;color:#758298}
        .bar-track{height:9px;border-radius:20px;background:#f0f3f8;overflow:hidden}
        .bar-fill{height:100%;border-radius:20px;background:#3982e4;min-width:0}
        .collection-amount{text-align:right;font-size:11px;font-weight:700;color:#34455e}
        .quick-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
        .quick-link{display:flex;align-items:center;gap:10px;border:1px solid var(--line);border-radius:9px;padding:12px 10px;font-size:11px;font-weight:650;color:#35445a;transition:.15s}
        .quick-link:hover{border-color:#a9c9f5;background:#f7faff;color:#1c61b9}
        .quick-icon{width:31px;height:31px;border-radius:8px;background:#eef4fd;display:grid;place-items:center;font-size:16px;flex:0 0 auto}
        .role-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
        .role-card{background:white;border:1px solid var(--line);border-radius:10px;padding:16px}
        .role-card .label{font-size:11px;color:var(--muted)}
        .role-card .value{font-size:23px;font-weight:800;margin-top:7px}
        .roles{display:flex;gap:7px;flex-wrap:wrap;margin-top:15px}
        .role-pill{font-size:10px;font-weight:700;border-radius:30px;background:#edf3fc;color:#315a91;padding:6px 10px}
        .notice{padding:12px 15px;border-radius:8px;background:#e8f7ef;color:#19734d;font-size:12px;margin-bottom:18px}
        .footer{text-align:center;color:#9aa5b4;font-size:10px;margin-top:32px}
        @media(max-width:1100px){.stats{grid-template-columns:repeat(3,minmax(0,1fr))}.role-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:850px){.sidebar{width:215px;flex-basis:215px}.content{padding:24px 20px}.topbar{padding:0 20px}.columns{grid-template-columns:1fr}}
        @media(max-width:650px){
            .layout{display:block}.sidebar{width:100%;min-height:0;padding:12px 13px}
            .brand{padding:3px 5px 12px}.college-label,.nav-section,.sidebar-bottom{display:none}
            .sidebar nav{display:flex;overflow-x:auto;gap:5px;padding-top:10px}
            .nav-link{white-space:nowrap;margin:0;padding:9px 11px;font-size:11px}
            .nav-icon{width:auto}.topbar{height:58px;padding:0 15px}
            .date,.top-user small{display:none}.content{padding:22px 14px}
            .welcome{display:block}.welcome-date{display:inline-block;margin-top:13px}
            .stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
            .stat{padding:13px}.stat-value{font-size:20px}
            .collection-row{grid-template-columns:48px 1fr 90px;gap:8px}
            .quick-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
    </style>
</head>
<body>
@php
    $hasRole = fn ($role) => in_array($role, $roles, true);
    $isCollegeAdmin = $hasRole('college_admin');
    $initials = collect(preg_split('/\s+/', trim($user->name)))
        ->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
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

        <div class="college-label">{{ $college->name ?? 'College workspace' }}</div>

        <nav>
            <div class="nav-section">Workspace</div>
            <a class="nav-link active" href="{{ route('tenant.dashboard') }}">
                <span class="nav-icon">◫</span> Overview
            </a>

            @if($isCollegeAdmin)
                <div class="nav-section">Administration</div>
                <a class="nav-link" href="{{ route('tenant.admin.users.index') }}"><span class="nav-icon">👥</span> Users & admissions</a>
                <a class="nav-link" href="{{ route('tenant.admin.academics.index') }}"><span class="nav-icon">📚</span> Academics</a>
                <a class="nav-link" href="{{ route('tenant.admin.parents.index') }}"><span class="nav-icon">👨‍👩‍👧</span> Parent access</a>
                <a class="nav-link" href="{{ route('tenant.hr.index') }}"><span class="nav-icon">🧑‍💼</span> HR & staff</a>
                <a class="nav-link" href="{{ route('tenant.timetable.index') }}"><span class="nav-icon">🗓️</span> Timetable</a>
            @endif

            @if($isCollegeAdmin || $hasRole('examination_controller') || $hasRole('teacher'))
                <div class="nav-section">Academic operations</div>
                <a class="nav-link" href="{{ route('tenant.exams.index') }}"><span class="nav-icon">🏆</span> Examinations</a>
            @endif

            @if($isCollegeAdmin || $hasRole('accountant'))
                <div class="nav-section">Finance</div>
                <a class="nav-link" href="{{ route('tenant.finance.index') }}"><span class="nav-icon">💳</span> Finance & fees</a>
            @endif

            @if($isCollegeAdmin || $hasRole('teacher') || $hasRole('clinical_instructor'))
                <div class="nav-section">Operations</div>
                <a class="nav-link" href="{{ route('tenant.attendance.index') }}"><span class="nav-icon">📋</span> Attendance</a>
            @endif

            @if($isCollegeAdmin || $hasRole('clinical_instructor'))
                <a class="nav-link" href="{{ route('tenant.clinical.index') }}"><span class="nav-icon">🏥</span> Clinical placements</a>
            @endif

            @if($isCollegeAdmin || $hasRole('librarian'))
                <a class="nav-link" href="{{ route('tenant.library.index') }}"><span class="nav-icon">📖</span> Library</a>
            @endif

            @if($hasRole('student'))
                <div class="nav-section">Student portal</div>
                <a class="nav-link" href="{{ route('tenant.student.results') }}"><span class="nav-icon">🏆</span> My results</a>
                <a class="nav-link" href="{{ route('tenant.student.finance') }}"><span class="nav-icon">💰</span> My fees</a>
                <a class="nav-link" href="{{ route('tenant.student.attendance') }}"><span class="nav-icon">📋</span> Attendance history</a>
                <a class="nav-link" href="{{ route('tenant.clinical.logbook') }}"><span class="nav-icon">🏥</span> Clinical logbook</a>
            @endif

            @if($hasRole('parent'))
                <div class="nav-section">Parent portal</div>
                <a class="nav-link" href="{{ route('tenant.parent.results') }}"><span class="nav-icon">👨‍👩‍👧</span> Children's results</a>
            @endif

            @if($hasStaffProfile)
                <div class="nav-section">My workspace</div>
                <a class="nav-link" href="{{ route('tenant.staff.leave.index') }}"><span class="nav-icon">🗓️</span> My leave requests</a>
            @endif
        </nav>

        <div class="sidebar-bottom">
            <div class="user-mini">
                <div class="avatar">{{ $initials }}</div>
                <div>
                    <strong>{{ $user->name }}</strong>
                    <small>{{ $college->name ?? 'NEXUS user' }}</small>
                </div>
            </div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="crumb">NEXUS <span style="padding:0 7px;color:#b5bfcc">/</span> <strong>{{ $isAdmin ? 'College overview' : 'My workspace' }}</strong></div>
            <div class="top-actions">
                <div class="date">{{ now()->format('l, d F Y') }}</div>
                <div class="top-user">
                    <div class="avatar" style="width:32px;height:32px">{{ $initials }}</div>
                    <div>
                        <strong>{{ $user->name }}</strong>
                        <small>{{ ucfirst(str_replace('_', ' ', $roles[0] ?? 'User')) }}</small>
                    </div>
                </div>
                <form method="POST" action="{{ route('tenant.logout') }}">
                    @csrf
                    <button class="logout" type="submit">Sign out</button>
                </form>
            </div>
        </header>

        <main class="content">
            @if(session('status'))
                <div class="notice">{{ session('status') }}</div>
            @endif

            <section class="welcome">
                <div>
                    <div class="eyebrow">{{ $isAdmin ? 'Administration overview' : 'Personal workspace' }}</div>
                    <h1>{{ $isAdmin ? 'Welcome back, ' . $user->name : 'Welcome, ' . $user->name }}</h1>
                    <p class="subtitle">
                        {{ $college->name ?? 'Your college' }} ·
                        {{ $isAdmin ? 'Here is the latest overview of your college operations.' : 'Your role-based workspace and quick access to your modules.' }}
                    </p>
                </div>
                <div class="welcome-date">{{ now()->format('D, d M Y') }}</div>
            </section>

            @if($isAdmin)
                <div class="section-heading">
                    <h2>College performance</h2>
                    <span>Live tenant database statistics</span>
                </div>

                <section class="stats">
                    @foreach($metrics as $metric)
                        <article class="stat">
                            <div class="stat-top">
                                <div class="stat-label">{{ $metric['label'] }}</div>
                                <div class="stat-icon {{ $metric['tone'] }}">{{ $metric['icon'] }}</div>
                            </div>
                            <div class="stat-value">{{ $metric['value'] }}</div>
                            <div class="stat-detail">{{ $metric['detail'] }}</div>
                        </article>
                    @endforeach
                </section>

                <section class="columns">
                    <article class="panel">
                        <div class="panel-head">
                            <div>
                                <h3>Monthly fee collections</h3>
                                <p>Net collections after approved refunds · last six months</p>
                            </div>
                            <span class="period">6 months</span>
                        </div>

                        @foreach($monthlyCollections as $month)
                            <div class="collection-row">
                                <div class="collection-month">{{ $month['month'] }}</div>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width:{{ min(100, abs($month['amount']) / $maxMonthlyCollection * 100) }}%"></div>
                                </div>
                                <div class="collection-amount">PKR {{ number_format($month['amount'], 0) }}</div>
                            </div>
                        @endforeach
                    </article>

                    <article class="panel">
                        <div class="panel-head">
                            <div>
                                <h3>Quick actions</h3>
                                <p>Jump directly into college operations</p>
                            </div>
                        </div>
                        <div class="quick-grid">
                            <a class="quick-link" href="{{ route('tenant.admin.users.index') }}"><span class="quick-icon">👥</span>Manage users</a>
                            <a class="quick-link" href="{{ route('tenant.admin.academics.index') }}"><span class="quick-icon">📚</span>Academic setup</a>
                            <a class="quick-link" href="{{ route('tenant.finance.index') }}"><span class="quick-icon">💳</span>Fee management</a>
                            <a class="quick-link" href="{{ route('tenant.exams.index') }}"><span class="quick-icon">🏆</span>Examinations</a>
                            <a class="quick-link" href="{{ route('tenant.attendance.index') }}"><span class="quick-icon">📋</span>Attendance</a>
                            <a class="quick-link" href="{{ route('tenant.clinical.index') }}"><span class="quick-icon">🏥</span>Clinical system</a>
                            <a class="quick-link" href="{{ route('tenant.hr.index') }}"><span class="quick-icon">🧑‍💼</span>Staff & HR</a>
                            <a class="quick-link" href="{{ route('tenant.library.index') }}"><span class="quick-icon">📖</span>Library system</a>
                        </div>
                    </article>
                </section>
            @else
                <div class="section-heading">
                    <h2>Your activity</h2>
                    <span>Information associated with your account</span>
                </div>

                @if(count($roleMetrics))
                    <section class="role-grid">
                        @foreach($roleMetrics as $metric)
                            <article class="role-card">
                                <div style="font-size:19px">{{ $metric['icon'] }}</div>
                                <div class="label">{{ $metric['label'] }}</div>
                                <div class="value">{{ $metric['value'] }}</div>
                            </article>
                        @endforeach
                    </section>
                @else
                    <article class="panel">
                        <h3>Your workspace is ready</h3>
                        <p class="subtitle">Your account currently has no additional activity statistics to display.</p>
                    </article>
                @endif
            @endif

            <div class="section-heading">
                <h2>Account access</h2>
                <span>Your active NEXUS roles</span>
            </div>
            <div class="roles">
                @foreach($user->roles as $role)
                    <span class="role-pill">{{ $role->name }}</span>
                @endforeach
            </div>

            <div class="footer">NEXUS College Management System · Secure college workspace</div>
        </main>
    </div>
</div>
</body>
</html>
