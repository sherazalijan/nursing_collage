<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'NEXUS Platform Super Admin')</title>
    <style>
        :root {
            --dark-navy: #0f172a;
            --slate-800: #1e293b;
            --slate-700: #334155;
            --blue: #2563eb;
            --blue-hover: #1d4ed8;
            --green: #16a34a;
            --orange: #ea580c;
            --red: #dc2626;
            --purple: #7c3aed;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --bg: #f8fafc;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }
        a { text-decoration: none; color: inherit; }
        .topbar {
            background: var(--dark-navy);
            color: #ffffff;
            height: 64px;
            padding: 0 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
            font-size: 16px;
        }
        .brand-badge {
            background: var(--blue);
            color: #fff;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1px;
        }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .nav-link {
            color: #cbd5e1;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 6px;
            transition: 0.15s;
        }
        .nav-link:hover {
            color: #ffffff;
            background: rgba(255,255,255,0.08);
        }
        .nav-link.active {
            color: #ffffff;
            background: rgba(255,255,255,0.15);
        }
        .btn-add-college {
            background: var(--blue);
            color: #ffffff !important;
            padding: 8px 16px;
            border-radius: 7px;
            font-weight: 700;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 6px rgba(37,99,235,0.3);
            transition: 0.15s;
        }
        .btn-add-college:hover {
            background: var(--blue-hover);
        }
        .user-section {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .user-tag {
            font-size: 12px;
            color: #94a3b8;
        }
        .user-tag strong {
            color: #f1f5f9;
        }
        .btn-logout {
            background: transparent;
            border: 1px solid #475569;
            color: #cbd5e1;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.15s;
        }
        .btn-logout:hover {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }
        .container {
            max-width: 1280px;
            margin: 32px auto;
            padding: 0 24px;
        }
        .card {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 0;
            border-radius: 7px;
            padding: 9px 15px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            background: var(--blue);
            color: #fff;
            transition: 0.15s;
        }
        .btn:hover { opacity: 0.92; }
        .btn.sm { padding: 6px 10px; font-size: 12px; }
        .btn.gray { background: #64748b; color: #fff; }
        .btn.green { background: var(--green); color: #fff; }
        .btn.red { background: var(--red); color: #fff; }
        .btn.orange { background: var(--orange); color: #fff; }
        .btn.purple { background: var(--purple); color: #fff; }
        .notice {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        .notice.success {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }
        .notice.error {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .table-wrap {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th {
            text-align: left;
            background: #f8fafc;
            color: #475569;
            font-size: 11.5px;
            text-transform: uppercase;
            font-weight: 700;
            padding: 12px 14px;
            border-bottom: 1.5px solid var(--line);
        }
        td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--line);
            vertical-align: middle;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
        }
        .badge-active { background: #dcfce7; color: #15803d; }
        .badge-pending { background: #fef3c7; color: #b45309; }
        .badge-suspended { background: #fee2e2; color: #b91c1c; }
        .badge-read_only { background: #f1f5f9; color: #475569; }
        .badge-demo { background: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
        .badge-live { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .kpi-box {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 18px;
        }
        .kpi-title {
            font-size: 11.5px;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--muted);
            letter-spacing: 0.5px;
        }
        .kpi-num {
            font-size: 26px;
            font-weight: 800;
            margin-top: 6px;
            color: var(--ink);
        }
        .muted { color: var(--muted); font-size: 12.5px; }
    </style>
    @stack('styles')
</head>
<body>

<header class="topbar">
    <div style="display:flex; align-items:center; gap:28px;">
        <a href="{{ route('platform.dashboard') }}" class="brand">
            NEXUS <span class="brand-badge">SUPERADMIN</span>
        </a>
        <nav class="nav-links">
            <a href="{{ route('platform.dashboard') }}" class="nav-link {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}">
                ◫ Overview
            </a>
            <a href="{{ route('platform.colleges') }}" class="nav-link {{ request()->routeIs('platform.colleges*') && !request()->routeIs('platform.colleges.create') ? 'active' : '' }}">
                🏛️ Colleges & Domains
            </a>
            <a href="{{ route('platform.colleges.create') }}" class="btn-add-college">
                ➕ Add New College
            </a>
        </nav>
    </div>

    <div class="user-section">
        <div class="user-tag">
            Logged in as: <strong>{{ auth('platform')->user()->name ?? 'Super Admin' }}</strong>
            <span style="opacity:0.7;">({{ auth('platform')->user()->email ?? '' }})</span>
        </div>
        <form method="POST" action="{{ route('platform.logout') }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn-logout">Sign Out</button>
        </form>
    </div>
</header>

<main class="container">
    @if(session('success'))
        <div class="notice success">
            <strong>✓ Success:</strong> {{ session('success') }}
            @if(session('dns_name') && session('dns_token'))
                <div style="margin-top:8px; padding-top:8px; border-top:1px dashed #86efac; font-family:monospace; font-size:12px;">
                    DNS Verification TXT Record: Host: <strong>{{ session('dns_name') }}</strong> | Value: <strong>{{ session('dns_token') }}</strong>
                </div>
            @endif
        </div>
    @endif

    @if($errors->any())
        <div class="notice error">
            <strong>⚠️ Notice:</strong>
            <ul style="margin:6px 0 0 16px; padding:0;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

@stack('scripts')
</body>
</html>
