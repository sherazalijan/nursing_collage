@extends('layouts.platform')

@section('title', 'College Registry | NEXUS SuperAdmin')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px; flex-wrap:wrap; gap:16px;">
    <div>
        <h1 style="font-size:24px; font-weight:800; color:var(--ink); margin:0 0 4px 0;">College Registry & Tenants</h1>
        <p class="muted" style="margin:0;">
            Manage college accounts, tenant database bindings, domain mappings, and operational status.
        </p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="{{ route('platform.colleges.create') }}" class="btn" style="background:var(--blue); padding:10px 18px; font-size:13.5px; font-weight:700;">
            ➕ Provision New College
        </a>
    </div>
</div>

<!-- Search & Status Filter Form -->
<div class="card" style="padding:16px 20px; margin-bottom:20px;">
    <form method="GET" action="{{ route('platform.colleges') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
        <div style="flex:2; min-width:240px;">
            <input name="search" placeholder="Search by college name, slug, or email..." value="{{ request('search') }}" style="width:100%; padding:10px 14px; border:1px solid var(--line); border-radius:7px; font-size:13px; outline:none;">
        </div>
        <div style="flex:1; min-width:180px;">
            <select name="status" style="width:100%; padding:10px 14px; border:1px solid var(--line); border-radius:7px; font-size:13px; outline:none; background:#fff;">
                <option value="">All statuses</option>
                @foreach(['pending','active','suspended','read_only'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>
                        {{ ucfirst(str_replace('_', ' ', $status)) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn sm" style="height:38px; padding:0 16px;">Filter Registry</button>
            <a href="{{ route('platform.colleges') }}" class="btn gray sm" style="height:38px; padding:0 14px; display:inline-flex; align-items:center;">Clear</a>
        </div>
    </form>
</div>

<!-- Colleges Table -->
<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>College Profile</th>
                    <th>Official Contact</th>
                    <th>Tenant Database</th>
                    <th>Domains & Hostnames</th>
                    <th>Status</th>
                    <th>Manage & Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($colleges as $college)
                @php
                    $primaryDomain = $college->domains->firstWhere('is_primary', true) ?? $college->domains->first();
                @endphp
                <tr>
                    <td>
                        <a href="{{ route('platform.colleges.show', $college) }}" style="color:var(--blue); font-weight:800; font-size:14.5px;">
                            {{ $college->name }}
                        </a>
                        <div class="muted" style="margin-top:2px;">
                            Slug: <code>{{ $college->slug }}</code> &bull;
                            @if($college->is_demo)
                                <span class="badge badge-demo">DEMO</span>
                            @else
                                <span class="badge badge-live">PRODUCTION</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        {{ $college->email ?? '—' }}
                        <div class="muted">Added: {{ $college->created_at->format('d M Y') }}</div>
                    </td>
                    <td>
                        @if($college->database)
                            <strong style="font-size:12px; color:var(--ink);">{{ $college->database->database_name }}</strong>
                            <div class="muted">Status: <span class="badge badge-active" style="font-size:10px;">{{ strtoupper($college->database->status) }}</span></div>
                        @else
                            <span class="badge badge-pending">Database Not Assigned</span>
                        @endif
                    </td>
                    <td>
                        @forelse($college->domains as $domain)
                            <div style="display:flex; align-items:center; gap:6px; margin-bottom:4px;">
                                <strong style="font-size:12px; color:var(--ink);">{{ $domain->hostname }}</strong>
                                @if($domain->is_primary)
                                    <span style="font-size:9.5px; background:#e2e8f0; padding:1px 4px; border-radius:3px; font-weight:700;">PRIMARY</span>
                                @endif
                                @if($domain->verified_at)
                                    <span style="color:var(--green); font-size:11px;" title="Verified on {{ $domain->verified_at }}">✓ Verified</span>
                                @else
                                    <form method="POST" action="{{ route('platform.colleges.domains.quick-verify', [$college, $domain]) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn sm orange" style="padding:1px 6px; font-size:10px;" title="Click to verify now">Verify Now</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <span class="muted" style="color:var(--red);">No domain assigned</span>
                        @endforelse
                    </td>
                    <td>
                        <form method="POST" action="{{ route('platform.colleges.status', $college) }}" style="display:flex; gap:4px; align-items:center;">
                            @csrf
                            <select name="status" style="padding:6px 8px; border:1px solid var(--line); border-radius:5px; font-size:11.5px; background:#fff;">
                                @foreach(['pending','active','suspended','read_only'] as $st)
                                    <option value="{{ $st }}" @selected($college->status === $st)>
                                        {{ ucfirst(str_replace('_', ' ', $st)) }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn sm gray" style="padding:5px 8px; font-size:11px;">Save</button>
                        </form>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                            <a href="{{ route('platform.colleges.show', $college) }}" class="btn sm" style="background:#0f172a; padding:6px 10px; font-size:12px;">
                                ⚙️ Manage & Add Domain
                            </a>
                            @if($primaryDomain && $college->status === 'active')
                                <a href="http://{{ $primaryDomain->hostname }}:8000/login" target="_blank" class="btn sm green" style="padding:6px 10px; font-size:12px;">
                                    Visit Portal ↗
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center; padding:35px; color:var(--muted);">
                        No colleges found matching the selected filter criteria.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:18px;">
        {{ $colleges->links() }}
    </div>
</div>
@endsection
