@extends('layouts.platform')

@section('title', 'Platform Overview | NEXUS SuperAdmin')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; flex-wrap:wrap; gap:16px;">
    <div>
        <h1 style="font-size:24px; font-weight:800; color:var(--ink); margin:0 0 4px 0;">Platform Overview & Network</h1>
        <p class="muted" style="margin:0;">
            Central management of isolated nursing college tenants, PostgreSQL databases, and custom domain routing.
        </p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="{{ route('platform.colleges.create') }}" class="btn" style="background:var(--blue); padding:10px 18px; font-size:13.5px; font-weight:700;">
            ➕ Provision New College
        </a>
    </div>
</div>

<!-- KPI Cards -->
<div class="kpi-grid">
    <div class="kpi-box" style="border-left:4px solid var(--blue);">
        <div class="kpi-title">Total Colleges</div>
        <div class="kpi-num">{{ $totalColleges }}</div>
        <div class="muted">Provisioned institutions</div>
    </div>
    <div class="kpi-box" style="border-left:4px solid var(--green);">
        <div class="kpi-title">Active Colleges</div>
        <div class="kpi-num" style="color:var(--green);">{{ $activeColleges }}</div>
        <div class="muted">Live & accessible</div>
    </div>
    <div class="kpi-box" style="border-left:4px solid var(--orange);">
        <div class="kpi-title">Pending / In-Progress</div>
        <div class="kpi-num" style="color:var(--orange);">{{ $pendingColleges }}</div>
        <div class="muted">Awaiting domain or review</div>
    </div>
    <div class="kpi-box" style="border-left:4px solid var(--red);">
        <div class="kpi-title">Suspended</div>
        <div class="kpi-num" style="color:var(--red);">{{ $suspendedColleges }}</div>
        <div class="muted">Access blocked</div>
    </div>
    <div class="kpi-box" style="border-left:4px solid var(--purple);">
        <div class="kpi-title">Demo Instances</div>
        <div class="kpi-num" style="color:var(--purple);">{{ $demoColleges }}</div>
        <div class="muted">Pre-seeded mock colleges</div>
    </div>
</div>

<!-- Recently Registered Colleges -->
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <div>
            <h2 style="font-size:16px; font-weight:700; margin:0; color:var(--ink);">Recently Registered Colleges</h2>
            <div class="muted">Each college runs with its own isolated PostgreSQL schema and tenant credentials.</div>
        </div>
        <a href="{{ route('platform.colleges') }}" class="btn sm gray">View All Registry →</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>College Name</th>
                    <th>Slug & Mode</th>
                    <th>Database Status</th>
                    <th>Domains & Hostnames</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentColleges as $college)
                @php
                    $primaryDomain = $college->domains->firstWhere('is_primary', true) ?? $college->domains->first();
                @endphp
                <tr>
                    <td>
                        <a href="{{ route('platform.colleges.show', $college) }}" style="color:var(--blue); font-weight:700; font-size:14px;">
                            {{ $college->name }}
                        </a>
                        <div class="muted">UUID: {{ substr($college->tenant_uuid, 0, 13) }}...</div>
                    </td>
                    <td>
                        <code>{{ $college->slug }}</code>
                        <div>
                            @if($college->is_demo)
                                <span class="badge badge-demo">DEMO</span>
                            @else
                                <span class="badge badge-live">PRODUCTION</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        @if($college->database && $college->database->status === 'ready')
                            <span class="badge badge-active">PostgreSQL Ready</span>
                            <div class="muted" style="font-family:monospace; font-size:11px;">{{ substr($college->database->database_name, 0, 18) }}...</div>
                        @else
                            <span class="badge badge-pending">Unconfigured</span>
                        @endif
                    </td>
                    <td>
                        @forelse($college->domains as $d)
                            <div style="display:flex; align-items:center; gap:6px; margin-bottom:2px;">
                                <strong style="font-size:12px;">{{ $d->hostname }}</strong>
                                @if($d->is_primary)
                                    <span style="font-size:9.5px; background:#e2e8f0; padding:1px 4px; border-radius:3px;">PRIMARY</span>
                                @endif
                                @if($d->verified_at)
                                    <span style="color:var(--green); font-size:11px;">✓</span>
                                @else
                                    <span style="color:var(--orange); font-size:10px;">(Pending)</span>
                                @endif
                            </div>
                        @empty
                            <span class="muted">No domain assigned</span>
                        @endforelse
                    </td>
                    <td>
                        <span class="badge badge-{{ $college->status }}">
                            {{ strtoupper(str_replace('_', ' ', $college->status)) }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px; align-items:center;">
                            <a href="{{ route('platform.colleges.show', $college) }}" class="btn sm" style="background:#0f172a; padding:5px 9px; font-size:11.5px;">
                                Manage & Domains ⚙️
                            </a>
                            @if($primaryDomain && $college->status === 'active')
                                <a href="http://{{ $primaryDomain->hostname }}:8000/login" target="_blank" class="btn sm green" style="padding:5px 9px; font-size:11.5px;" title="Visit College Portal">
                                    Visit Portal ↗
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center; padding:30px; color:var(--muted);">
                        No colleges provisioned yet. Click "Provision New College" to register your first college!
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Recent Platform Activity -->
<div class="card">
    <h2 style="font-size:16px; font-weight:700; margin:0 0 14px 0; color:var(--ink);">Recent Platform Audit Activity</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Action Event</th>
                    <th>Actor</th>
                    <th>IP Address</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                <tr>
                    <td><strong>{{ $log->action }}</strong></td>
                    <td>{{ $log->actor_type ?? 'Super Admin' }}</td>
                    <td><code>{{ $log->ip_address ?? '127.0.0.1' }}</code></td>
                    <td class="muted">{{ $log->created_at }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" style="text-align:center; padding:20px; color:var(--muted);">No audit events recorded yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
