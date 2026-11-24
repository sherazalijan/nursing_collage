<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NEXUS College Registry</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:Arial,sans-serif}.nav{background:#172033;color:white;padding:18px 5%;display:flex;justify-content:space-between}.nav a{color:white;text-decoration:none;margin-right:18px}.wrap{max-width:1200px;margin:35px auto;padding:0 20px}form.search{display:flex;gap:10px;margin:20px 0;flex-wrap:wrap}input,select{padding:11px;border:1px solid #d9e0e9;border-radius:7px}button{padding:10px 13px;border:0;border-radius:7px;background:#2563eb;color:white;cursor:pointer}table{width:100%;border-collapse:collapse;background:white}th,td{text-align:left;padding:13px;border-bottom:1px solid #edf0f4;font-size:13px}th{background:#f8fafc}.status{font-weight:bold}.muted{color:#718096;font-size:12px}.success{padding:12px;background:#dcfce7;color:#166534;border-radius:8px;margin:15px 0}.pagination{margin-top:20px}
</style>
</head>
<body>
<header class="nav">
    <strong>NEXUS / COLLEGE REGISTRY</strong>
    <div><a href="{{ route('platform.dashboard') }}">Dashboard</a><a href="{{ route('platform.colleges') }}">Colleges</a></div>
</header>
<main class="wrap">
    <h1>College Registry</h1>
    <p class="muted">Review registered tenants and manage their platform status.</p>
    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif

    <form class="search" method="GET">
        <input name="search" placeholder="Search college, slug or email" value="{{ request('search') }}">
        <select name="status">
            <option value="">All statuses</option>
            @foreach(['pending','active','suspended','read_only'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_',' ',$status)) }}</option>
            @endforeach
        </select>
        <button>Filter</button>
    </form>

    <table>
        <thead><tr><th>College</th><th>Email</th><th>Tenant DB</th><th>Domain</th><th>Status</th><th>Change status</th></tr></thead>
        <tbody>
        @forelse($colleges as $college)
            <tr>
                <td><strong>{{ $college->name }}</strong><br><span class="muted">{{ $college->slug }} · {{ $college->is_demo ? 'Demo' : 'Live' }}</span></td>
                <td>{{ $college->email ?? '—' }}</td>
                <td>{{ $college->database?->database_name ?? 'Not configured' }}<br><span class="muted">{{ $college->database?->status ?? '—' }}</span></td>
                <td>
                    @forelse($college->domains as $domain)
                        {{ $domain->hostname }}<br>
                    @empty
                        —
                    @endforelse
                </td>
                <td class="status">{{ ucfirst(str_replace('_',' ',$college->status)) }}</td>
                <td>
                    <form method="POST" action="{{ route('platform.colleges.status', $college) }}">
                        @csrf
                        <select name="status">
                            @foreach(['pending','active','suspended','read_only'] as $status)
                                <option value="{{ $status }}" @selected($college->status === $status)>{{ ucfirst(str_replace('_',' ',$status)) }}</option>
                            @endforeach
                        </select>
                        <button>Save</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No colleges found.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination">{{ $colleges->links() }}</div>
</main>
</body>
</html>
