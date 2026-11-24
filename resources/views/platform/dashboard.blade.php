<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NEXUS Platform Dashboard</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:Arial,sans-serif}.nav{background:#172033;color:white;padding:18px 5%;display:flex;justify-content:space-between;align-items:center}.nav a{color:white;text-decoration:none;margin-right:18px}.wrap{max-width:1200px;margin:35px auto;padding:0 20px}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px}.card{background:white;padding:22px;border-radius:12px;border:1px solid #e7eaf0}.number{font-size:30px;font-weight:800;margin-top:12px}.muted{color:#718096;font-size:13px}table{width:100%;border-collapse:collapse;background:white;border-radius:10px;overflow:hidden}th,td{text-align:left;padding:13px;border-bottom:1px solid #edf0f4;font-size:14px}th{background:#f8fafc}.section{margin-top:30px}.btn{border:0;border-radius:7px;padding:9px 13px;background:#2563eb;color:white;cursor:pointer}.logout{background:transparent;border:1px solid #64748b;color:white;padding:8px 12px;border-radius:7px}a{color:#2563eb}.success{padding:12px;background:#dcfce7;color:#166534;border-radius:8px;margin-bottom:15px}
</style>
</head>
<body>
<header class="nav">
    <strong>NEXUS / PLATFORM</strong>
    <div>
        <a href="{{ route('platform.dashboard') }}">Dashboard</a>
        <a href="{{ route('platform.colleges') }}">Colleges</a>
        <form method="POST" action="{{ route('platform.logout') }}" style="display:inline">
            @csrf<button class="logout">Logout</button>
        </form>
    </div>
</header>
<main class="wrap">
    <h1>Platform Overview</h1>
    <p class="muted">Welcome, {{ auth('platform')->user()->name }}.</p>
    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    <div class="cards">
        <div class="card">Total colleges<div class="number">{{ $totalColleges }}</div></div>
        <div class="card">Active<div class="number">{{ $activeColleges }}</div></div>
        <div class="card">Pending<div class="number">{{ $pendingColleges }}</div></div>
        <div class="card">Suspended<div class="number">{{ $suspendedColleges }}</div></div>
        <div class="card">Demo colleges<div class="number">{{ $demoColleges }}</div></div>
    </div>

    <section class="section">
        <h2>Recently registered colleges</h2>
        <table>
            <thead><tr><th>College</th><th>Status</th><th>Database</th><th>Domains</th></tr></thead>
            <tbody>
            @forelse($recentColleges as $college)
                <tr>
                    <td>{{ $college->name }}<br><span class="muted">{{ $college->slug }}</span></td>
                    <td>{{ ucfirst($college->status) }}</td>
                    <td>{{ $college->database?->status ?? 'Not configured' }}</td>
                    <td>{{ $college->domains->count() }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No colleges registered yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p><a href="{{ route('platform.colleges') }}">Manage all colleges →</a></p>
    </section>

    <section class="section">
        <h2>Recent platform activity</h2>
        <table>
            <thead><tr><th>Action</th><th>Actor</th><th>IP address</th><th>Date</th></tr></thead>
            <tbody>
            @forelse($recentLogs as $log)
                <tr>
                    <td>{{ $log->action }}</td>
                    <td>{{ $log->actor_type ?? 'System' }} #{{ $log->actor_id ?? '—' }}</td>
                    <td>{{ $log->ip_address ?? '—' }}</td>
                    <td>{{ $log->created_at }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No activity recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
