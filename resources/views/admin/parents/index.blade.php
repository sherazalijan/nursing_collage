@extends('layouts.tenant')

@section('title', 'Parent Access Management | ' . ($college->name ?? 'NEXUS'))
@section('crumb', 'Parent portal access')

@push('styles')
<style>
    .page-head{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:22px}
    .page-title{font-size:22px;font-weight:800;color:#18283e;margin:0 0 5px}
    .page-subtitle{font-size:12px;color:var(--muted);margin:0}
    .head-actions{display:flex;gap:10px;align-items:center}
    .banner{background:linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);border:1px solid #bfdbfe;border-radius:12px;padding:18px 20px;margin-bottom:22px;display:flex;justify-content:space-between;align-items:center;gap:16px}
    .banner-title{font-size:14px;font-weight:750;color:#1e40af;margin-bottom:4px}
    .banner-desc{font-size:12px;color:#3b82f6;margin:0;line-height:1.5}
    .stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:22px}
    .kpi-card{background:#fff;border:1px solid var(--line);border-radius:10px;padding:16px;box-shadow:0 1px 3px rgba(0,0,0,.03)}
    .kpi-label{font-size:11px;color:#6b7280;font-weight:600;text-transform:uppercase;letter-spacing:.5px}
    .kpi-val{font-size:24px;font-weight:800;color:#111827;margin:6px 0 2px}
    .kpi-sub{font-size:11px;color:#9ca3af}
    .filter-bar{display:flex;gap:12px;align-items:center;margin-bottom:18px;flex-wrap:wrap}
    .search-input{flex:1;min-width:240px;padding:10px 14px;border:1px solid #d1d5db;border-radius:7px;font-size:13px}
    .filter-select{padding:10px 12px;border:1px solid #d1d5db;border-radius:7px;font-size:13px;background:#fff}
    .btn-auto{background:#2563eb;color:#fff;border:0;border-radius:7px;padding:10px 18px;font-size:13px;font-weight:700;display:inline-flex;align-items:center;gap:6px;cursor:pointer;transition:.15s;text-decoration:none}
    .btn-auto:hover{background:#1d4ed8}
    .tag-rel{display:inline-block;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700;background:#f3f4f6;color:#374151}
    .badge-approved{display:inline-block;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700;background:#ecfdf5;color:#047857}
    .badge-revoked{display:inline-block;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700;background:#fef2f2;color:#b91c1c}
    .wa-link{display:inline-flex;align-items:center;gap:3px;font-size:11px;color:#16a34a;font-weight:700;text-decoration:none;margin-top:3px}
    .wa-link:hover{text-decoration:underline}
    .manual-toggle{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;margin-bottom:20px}
    @media(max-width:850px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.banner{flex-direction:column;align-items:flex-start}}
</style>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Parent Access Management</h1>
            <p class="page-subtitle">Automatic parent accounts, real-time portal linking, and 1-click WhatsApp alerts for {{ $college->name ?? 'College' }}</p>
        </div>
        <div class="head-actions">
            <form method="POST" action="{{ route('tenant.admin.parents.auto-link') }}" onsubmit="return confirm('Auto-generate parent accounts and approved links for all unlinked students?')">
                @csrf
                <button type="submit" class="btn-auto">⚡ Auto-Link All Students</button>
            </form>
        </div>
    </div>

    @if(session('status'))
        <div class="notice" style="margin-bottom:18px">{{ session('status') }}</div>
    @endif

    <div class="stats-grid">
        <div class="kpi-card">
            <div class="kpi-label">Total Students</div>
            <div class="kpi-val">{{ number_format($totalStudents) }}</div>
            <div class="kpi-sub">Enrolled student population</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Students with Parent Link</div>
            <div class="kpi-val" style="color:#059669">{{ number_format($linkedCount) }}</div>
            <div class="kpi-sub">{{ $totalStudents > 0 ? round(($linkedCount / $totalStudents) * 100) : 0 }}% coverage</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Unlinked Students</div>
            <div class="kpi-val" style="color:{{ $unlinkedCount > 0 ? '#d97706' : '#059669' }}">{{ number_format($unlinkedCount) }}</div>
            <div class="kpi-sub">{{ $unlinkedCount === 0 ? 'All students linked' : 'Need parent portal access' }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Active Parent Users</div>
            <div class="kpi-val" style="color:#2563eb">{{ number_format($totalParents) }}</div>
            <div class="kpi-sub">Registered parent accounts</div>
        </div>
    </div>

    @if($unlinkedCount > 0)
        <div class="banner">
            <div>
                <div class="banner-title">⚡ Automatic Parent Provisioning Available</div>
                <p class="banner-desc">There are <strong>{{ number_format($unlinkedCount) }} students</strong> without an approved parent portal link. NEXUS can automatically create parent accounts using their father/guardian details and link them immediately.</p>
            </div>
            <form method="POST" action="{{ route('tenant.admin.parents.auto-link') }}">
                @csrf
                <button type="submit" class="btn-auto" style="white-space:nowrap">
                    Provision {{ number_format($unlinkedCount) }} Parents Now →
                </button>
            </form>
        </div>
    @endif

    <!-- Search & Filters -->
    <div class="panel" style="margin-bottom:20px">
        <form method="GET" action="{{ route('tenant.admin.parents.index') }}" class="filter-bar">
            <input type="text" name="search" class="search-input" value="{{ request('search') }}" placeholder="Search parent name, phone, username, student name, or roll number...">
            <select name="status" class="filter-select">
                <option value="">All statuses</option>
                <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                <option value="revoked" @selected(request('status') === 'revoked')>Revoked</option>
            </select>
            <button type="submit" class="btn sm">Filter</button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('tenant.admin.parents.index') }}" class="btn gray sm">Clear</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Parent Account</th>
                        <th>Parent Phone / WhatsApp</th>
                        <th>Linked Student</th>
                        <th>Roll / Program</th>
                        <th>Relation</th>
                        <th>Status</th>
                        <th>Approved By</th>
                        <th style="text-align:right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($links as $link)
                        @php
                            $parent = $link->parent;
                            $student = $link->student;
                            $studentUser = $student?->user;
                            $roll = $student?->identifiers?->firstWhere('type', 'roll_number')?->value ?? ($studentUser?->username ?? '—');
                            $parentPhone = $parent?->phone ?: ($student?->father_phone ?: null);
                            $cleanPhone = \App\Support\WhatsAppHelper::cleanPhone($parentPhone);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $parent?->name ?? '—' }}</strong><br>
                                <small style="color:var(--muted)">Username: <code>{{ $parent?->username ?? '—' }}</code></small>
                            </td>
                            <td>
                                @if($parentPhone)
                                    <span>{{ $parentPhone }}</span><br>
                                    @if($cleanPhone)
                                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Assalam-o-Alaikum ' . ($parent?->name ?? 'Respected Parent') . ', Greetings from ' . ($college->name ?? 'NEXUS College') . '. Your parent portal username is: ' . ($parent?->username ?? '') . ' to view attendance, fee challans and results.') }}" target="_blank" class="wa-link">
                                            📲 WhatsApp
                                        </a>
                                    @endif
                                @else
                                    <span style="color:var(--muted)">—</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $studentUser?->name ?? '—' }}</strong><br>
                                @if($student)
                                    <a href="{{ route('tenant.admin.students.show', $student->id) }}" style="font-size:11px;color:var(--blue)">
                                        View Profile →
                                    </a>
                                @endif
                            </td>
                            <td>
                                <code>{{ $roll }}</code><br>
                                <small style="color:var(--muted)">{{ $student?->program?->name ?? ($student?->program_name ?? 'BS Nursing') }}</small>
                            </td>
                            <td>
                                <span class="tag-rel">{{ $link->relationship ?: 'Father' }}</span>
                            </td>
                            <td>
                                @if($link->status === 'approved')
                                    <span class="badge-approved">✓ Active</span>
                                @else
                                    <span class="badge-revoked">{{ ucfirst($link->status) }}</span>
                                @endif
                            </td>
                            <td>
                                <small>{{ $link->approver?->name ?? 'Auto-Provisioned' }}</small><br>
                                <small style="color:var(--muted)">{{ $link->approved_at?->format('d M Y') ?? '—' }}</small>
                            </td>
                            <td style="text-align:right">
                                @if($link->status === 'approved')
                                    <form method="POST" action="{{ route('tenant.admin.parents.revoke', $link) }}" style="display:inline" onsubmit="return confirm('Revoke parent access for this student?')">
                                        @csrf
                                        <button type="submit" class="btn red sm" style="padding:4px 8px;font-size:11px">Revoke</button>
                                    </form>
                                @else
                                    <span style="color:var(--muted);font-size:11px">Revoked</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:32px;color:var(--muted)">
                                No parent–student links found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px">
            {{ $links->links() }}
        </div>
    </div>

    <!-- Manual Link Section (Collapsible) -->
    <details class="manual-toggle">
        <summary style="font-weight:700;font-size:13px;cursor:pointer;color:#475569">
            ➕ Manual Parent–Student Assignment (Advanced)
        </summary>
        <div style="margin-top:16px">
            <form method="POST" action="{{ route('tenant.admin.parents.store') }}">
                @csrf
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:12px;margin-bottom:12px">
                    <div>
                        <label style="font-size:12px;font-weight:600;display:block;margin-bottom:5px">Parent Account</label>
                        <select name="parent_user_id" class="filter-select" style="width:100%" required>
                            <option value="">Select parent</option>
                            @foreach($parents as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->username }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;display:block;margin-bottom:5px">Student</label>
                        <select name="student_id" class="filter-select" style="width:100%" required>
                            <option value="">Select student</option>
                            @foreach($students as $s)
                                <option value="{{ $s->id }}">{{ $s->user?->name }} ({{ $s->user?->username }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;display:block;margin-bottom:5px">Relationship</label>
                        <select name="relationship" class="filter-select" style="width:100%" required>
                            <option value="Father">Father</option>
                            <option value="Mother">Mother</option>
                            <option value="Guardian">Guardian</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn sm">Approve Link</button>
            </form>
        </div>
    </details>
@endsection
