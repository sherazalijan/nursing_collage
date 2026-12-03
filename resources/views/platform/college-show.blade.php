@extends('layouts.platform')

@section('title', "Manage {$college->name} | NEXUS SuperAdmin")

@section('content')
@php
    $primaryDomain = $college->domains->firstWhere('is_primary', true) ?? $college->domains->first();
@endphp

<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; flex-wrap:wrap; gap:16px;">
    <div>
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:6px;">
            <a href="{{ route('platform.colleges') }}" class="muted" style="font-size:13px;">← Back to Colleges</a>
            <span class="muted">&bull;</span>
            <span class="badge badge-{{ $college->status }}">{{ strtoupper(str_replace('_', ' ', $college->status)) }}</span>
            @if($college->is_demo)
                <span class="badge badge-demo">DEMO COLLEGE</span>
            @else
                <span class="badge badge-live">PRODUCTION</span>
            @endif
        </div>
        <h1 style="font-size:24px; font-weight:800; color:var(--ink); margin:0;">
            {{ $college->name }}
        </h1>
        <p class="muted" style="margin:4px 0 0 0;">
            Slug: <code>{{ $college->slug }}</code> &bull; UUID: <code>{{ $college->tenant_uuid }}</code> &bull; Created: {{ $college->created_at->format('d M Y') }}
        </p>
    </div>

    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        @if($primaryDomain && $college->status === 'active')
            <a href="http://{{ $primaryDomain->hostname }}:8000/login" target="_blank" class="btn green" style="font-weight:700;">
                Visit College Portal ↗
            </a>
        @endif

        <form method="POST" action="{{ route('platform.colleges.seed-demo', $college) }}" onsubmit="return confirm('Seed ~1,000 mock students, faculty, fee challans, and timetables into {{ $college->name }}?');">
            @csrf
            <button type="submit" class="btn purple">
                ⚡ Seed Mock Data (1,000 Users)
            </button>
        </form>
    </div>
</div>

@if(session('created_admin_username') && session('created_admin_password'))
    <div class="card" style="background:#ecfdf5; border:2px solid #16a34a; margin-bottom:24px;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
            <div>
                <div style="font-size:15px; font-weight:800; color:#065f46; margin-bottom:4px;">
                    🔑 College Admin Login &amp; Password Ready
                </div>
                <div style="font-size:12.5px; color:#047857; margin-bottom:12px;">
                    Save or copy these details now to log into <strong>{{ $college->name }}</strong>.
                </div>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px;">
                    <div style="background:#ffffff; border:1px solid #a7f3d0; border-radius:8px; padding:10px 12px;">
                        <div class="muted" style="font-size:10.5px; font-weight:700; text-transform:uppercase;">Portal Login URL</div>
                        <a href="{{ session('created_login_url') }}" target="_blank" style="font-family:monospace; font-size:13px; font-weight:700; color:#1d4ed8;">{{ session('created_login_url') }} ↗</a>
                    </div>
                    <div style="background:#ffffff; border:1px solid #a7f3d0; border-radius:8px; padding:10px 12px;">
                        <div class="muted" style="font-size:10.5px; font-weight:700; text-transform:uppercase;">Admin Username</div>
                        <code style="font-size:14px; font-weight:800; color:#0f172a;">{{ session('created_admin_username') }}</code>
                    </div>
                    <div style="background:#ffffff; border:1px solid #a7f3d0; border-radius:8px; padding:10px 12px;">
                        <div class="muted" style="font-size:10.5px; font-weight:700; text-transform:uppercase;">Admin Password</div>
                        <code style="font-size:14px; font-weight:800; color:#b91c1c;">{{ session('created_admin_password') }}</code>
                    </div>
                </div>
            </div>
            <button type="button" class="btn green" onclick="navigator.clipboard.writeText('NEXUS College Portal\nCollege: {{ addslashes($college->name) }}\nURL: {{ session('created_login_url') }}\nUsername: {{ session('created_admin_username') }}\nPassword: {{ session('created_admin_password') }}'); this.textContent='✓ Copied for WhatsApp!';">
                📋 Copy for WhatsApp
            </button>
        </div>
    </div>
@endif

<div style="display:grid; grid-template-columns: 2fr 1fr; gap:24px; align-items:flex-start;">
    <!-- LEFT COLUMN: Domain Management & Database -->
    <div>
        <!-- DOMAIN MANAGER CARD -->
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid var(--line); padding-bottom:12px;">
                <div>
                    <h2 style="font-size:16px; font-weight:700; margin:0; color:var(--ink);">Assigned Domains & Routing</h2>
                    <div class="muted">Manage the subdomains and custom domains linked to this college tenant.</div>
                </div>
            </div>

            <!-- Existing Domains Table -->
            <div class="table-wrap" style="margin-bottom:24px;">
                <table>
                    <thead>
                        <tr>
                            <th>Hostname / Domain</th>
                            <th>Type</th>
                            <th>Role</th>
                            <th>Verification Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($college->domains as $domain)
                        <tr>
                            <td>
                                <strong style="font-size:13.5px; color:var(--ink);">{{ $domain->hostname }}</strong>
                                @if($domain->verified_at)
                                    <div class="muted" style="font-size:11px;">
                                        <a href="http://{{ $domain->hostname }}:8000/login" target="_blank" style="color:var(--blue);">http://{{ $domain->hostname }}:8000/login ↗</a>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge" style="background:#f1f5f9; color:#475569;">{{ ucfirst(str_replace('_', ' ', $domain->type)) }}</span>
                            </td>
                            <td>
                                @if($domain->is_primary)
                                    <span class="badge" style="background:#dbeafe; color:#1d4ed8;">PRIMARY</span>
                                @else
                                    <form method="POST" action="{{ route('platform.colleges.domains.primary', [$college, $domain]) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn sm gray" style="padding:2px 6px; font-size:10px;">Set as Primary</button>
                                    </form>
                                @endif
                            </td>
                            <td>
                                @if($domain->verified_at)
                                    <span class="badge badge-active">✓ Verified</span>
                                    <div class="muted" style="font-size:10.5px; margin-top:2px;">{{ $domain->verified_at->format('d M Y') }}</div>
                                @else
                                    <span class="badge badge-pending">Pending Verification</span>
                                    <div style="margin-top:4px;">
                                        <form method="POST" action="{{ route('platform.colleges.domains.quick-verify', [$college, $domain]) }}" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn sm green" style="padding:2px 7px; font-size:10px;">1-Click Verify</button>
                                        </form>
                                    </div>
                                    <details style="margin-top:6px; font-size:11px; color:var(--muted);">
                                        <summary style="cursor:pointer; color:var(--blue);">DNS TXT Instructions</summary>
                                        <div style="background:#f8fafc; border:1px solid #e2e8f0; padding:8px; border-radius:4px; margin-top:4px; font-family:monospace; font-size:11px;">
                                            Host: <strong>_nexus-verification.{{ $domain->hostname }}</strong><br>
                                            Value: <strong>nexus-verification={{ $domain->verification_token }}</strong>
                                        </div>
                                    </details>
                                @endif
                            </td>
                            <td>
                                @if($college->domains->count() > 1)
                                    <form method="POST" action="{{ route('platform.colleges.domains.destroy', [$college, $domain]) }}" onsubmit="return confirm('Remove domain {{ $domain->hostname }} from this college?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn sm red" style="padding:3px 7px; font-size:11px;">Remove</button>
                                    </form>
                                @else
                                    <span class="muted" style="font-size:11px;" title="Cannot delete the sole domain of an institution">—</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" style="text-align:center; padding:20px; color:var(--muted);">No domains linked yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- ADD NEW DOMAIN FORM -->
            <div style="background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:18px;">
                <h3 style="font-size:14px; font-weight:700; margin:0 0 4px 0; color:var(--ink);">➕ Add New Domain to this College</h3>
                <p class="muted" style="margin:0 0 14px 0;">Add a local test hostname (e.g., <code>kcn.localhost</code>) or a production custom domain (e.g., <code>portal.kcn.edu.pk</code>).</p>

                <form method="POST" action="{{ route('platform.colleges.domains.store', $college) }}">
                    @csrf
                    <div style="display:grid; grid-template-columns: 2fr 1fr; gap:12px; margin-bottom:12px;">
                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Domain Hostname <span style="color:var(--red);">*</span></label>
                            <input name="hostname" placeholder="e.g. kcn.localhost or portal.kcn.edu.pk" required style="width:100%; padding:9px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px; outline:none; background:#fff;">
                        </div>
                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Domain Type</label>
                            <select name="type" style="width:100%; padding:9px 12px; border:1px solid var(--line); border-radius:6px; font-size:13px; outline:none; background:#fff;">
                                <option value="subdomain">Subdomain (*.localhost / *.nexus.pk)</option>
                                <option value="custom_domain">Custom Domain (College's own domain)</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:flex; gap:20px; align-items:center; margin-bottom:16px;">
                        <label style="display:inline-flex; align-items:center; gap:6px; font-size:12.5px; cursor:pointer;">
                            <input type="checkbox" name="is_primary" value="1" style="width:auto;"> Set as Primary Domain
                        </label>
                        <label style="display:inline-flex; align-items:center; gap:6px; font-size:12.5px; cursor:pointer;">
                            <input type="checkbox" name="verify_now" value="1" checked style="width:auto;"> Approve & Verify Immediately
                        </label>
                    </div>

                    <button type="submit" class="btn" style="background:var(--blue);">Save & Attach Domain</button>
                </form>
            </div>
        </div>

        <!-- DATABASE DETAILS CARD -->
        <div class="card">
            <h2 style="font-size:16px; font-weight:700; margin:0 0 4px 0; color:var(--ink);">Tenant Database Isolation</h2>
            <div class="muted" style="margin-bottom:16px;">PostgreSQL dedicated database and credentials assigned to this tenant.</div>

            @if($college->database)
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
                    <div style="background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:12px;">
                        <div class="muted" style="font-size:11px; text-transform:uppercase; font-weight:700;">Database Name</div>
                        <strong style="font-size:13px; font-family:monospace; color:var(--ink);">{{ $college->database->database_name }}</strong>
                    </div>
                    <div style="background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:12px;">
                        <div class="muted" style="font-size:11px; text-transform:uppercase; font-weight:700;">Database Role</div>
                        <strong style="font-size:13px; font-family:monospace; color:var(--ink);">{{ $college->database->role_name }}</strong>
                    </div>
                    <div style="background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:12px;">
                        <div class="muted" style="font-size:11px; text-transform:uppercase; font-weight:700;">Status & Health</div>
                        <span class="badge badge-active">{{ strtoupper($college->database->status) }}</span>
                    </div>
                </div>
            @else
                <div class="notice error">No isolated tenant database has been provisioned yet for this college.</div>
            @endif
        </div>
    </div>

    <!-- RIGHT COLUMN: Admin Credentials, Status Control & Actions -->
    <div>
        <!-- COLLEGE ADMIN LOGIN & PASSWORD CARD -->
        <div class="card" style="border-color:#bfdbfe;">
            <h3 style="font-size:14.5px; font-weight:800; margin:0 0 4px 0; color:#1e3a8a;">🔐 College Admin Credentials</h3>
            <div class="muted" style="margin-bottom:12px; font-size:12px;">
                Users in DB: <strong>{{ $totalUsersCount ?? 0 }}</strong> &bull; Students: <strong>{{ $studentCount ?? 0 }}</strong>
            </div>

            @if(isset($collegeAdmins) && $collegeAdmins->isNotEmpty())
                <div style="background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:10px 12px; margin-bottom:14px;">
                    <div class="muted" style="font-size:10.5px; text-transform:uppercase; font-weight:700; margin-bottom:6px;">Existing Admin Usernames</div>
                    @foreach($collegeAdmins as $adm)
                        <div style="display:flex; justify-content:space-between; align-items:center; font-size:12.5px; padding:4px 0; border-bottom:1px dashed #e2e8f0;">
                            <code><strong>{{ $adm->username }}</strong></code>
                            <span class="muted">{{ $adm->name }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; border-radius:8px; padding:10px 12px; font-size:12px; margin-bottom:14px;">
                    <strong>No College Admin account exists yet.</strong> Create or generate one below to log in.
                </div>
            @endif

            <form method="POST" action="{{ route('platform.colleges.admin-credentials', $college) }}">
                @csrf
                <div style="margin-bottom:10px;">
                    <label style="display:block; font-size:11.5px; font-weight:700; margin-bottom:3px;">Admin Username</label>
                    <input name="username" value="{{ $collegeAdmins->first()?->username ?? 'admin' }}" placeholder="admin" style="width:100%; padding:8px 10px; border:1px solid var(--line); border-radius:6px; font-size:13px; font-family:monospace;">
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:11.5px; font-weight:700; margin-bottom:3px;">New Password (optional)</label>
                    <input name="password" type="text" placeholder="Leave blank to auto-generate & show" style="width:100%; padding:8px 10px; border:1px solid var(--line); border-radius:6px; font-size:13px; font-family:monospace;">
                </div>
                <button type="submit" class="btn green" style="width:100%; justify-content:center; font-weight:700;">
                    {{ isset($collegeAdmins) && $collegeAdmins->isNotEmpty() ? '🔑 Reset & Show Admin Password' : '➕ Create & Show Admin Login' }}
                </button>
            </form>
        </div>

        <!-- STATUS CONTROL CARD -->
        <div class="card">
            <h3 style="font-size:14px; font-weight:700; margin:0 0 6px 0; color:var(--ink);">Tenant Status & Access</h3>
            <div class="muted" style="margin-bottom:14px;">Toggle operational status for this institution.</div>

            <form method="POST" action="{{ route('platform.colleges.status', $college) }}">
                @csrf
                <div style="margin-bottom:14px;">
                    <select name="status" style="width:100%; padding:10px 12px; border:1px solid var(--line); border-radius:7px; font-size:13px; background:#fff;">
                        <option value="active" @selected($college->status === 'active')>Active (Full access)</option>
                        <option value="pending" @selected($college->status === 'pending')>Pending (Under provisioning)</option>
                        <option value="read_only" @selected($college->status === 'read_only')>Read-Only (No edits allowed)</option>
                        <option value="suspended" @selected($college->status === 'suspended')>Suspended (Blocked)</option>
                    </select>
                </div>
                <button type="submit" class="btn" style="width:100%; justify-content:center;">Update College Status</button>
            </form>
        </div>

        <!-- QUICK INFO CARD -->
        <div class="card" style="background:#f8fafc;">
            <h3 style="font-size:13.5px; font-weight:700; margin:0 0 10px 0; color:var(--ink);">Quick Reference</h3>
            <ul style="margin:0; padding-left:18px; font-size:12px; color:var(--muted); line-height:1.6;">
                <li>Every college has a completely independent PostgreSQL database.</li>
                <li>Multiple subdomains & custom domains can map to the same college.</li>
                <li>Seeding demo data populates 950 students, 35 faculty, timetables, and fee challans.</li>
            </ul>
        </div>
    </div>
</div>
@endsection
