@extends('layouts.tenant')

@section('title', 'Students & Users Directory | ' . ($college->name ?? 'NEXUS'))
@section('crumb', 'Users & students directory')

@push('styles')
<style>
    .page-head{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:22px}
    .page-title{font-size:22px;font-weight:800;color:#18283e;margin:0 0 5px}
    .page-subtitle{font-size:12px;color:var(--muted);margin:0}
    .head-actions{display:flex;gap:10px;align-items:center}
    .stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:22px}
    .kpi-card{background:#fff;border:1px solid var(--line);border-radius:10px;padding:16px;text-decoration:none;color:inherit;transition:.15s;display:block;box-shadow:0 1px 3px rgba(0,0,0,.03)}
    .kpi-card:hover{transform:translateY(-1px);border-color:#b9d2f5}
    .kpi-label{font-size:11px;color:#6b7280;font-weight:600;text-transform:uppercase;letter-spacing:.5px}
    .kpi-val{font-size:24px;font-weight:800;color:#111827;margin:6px 0 2px}
    .kpi-sub{font-size:11px;color:#9ca3af}
    .tab-bar{display:flex;gap:6px;border-bottom:1px solid var(--line);margin-bottom:18px;overflow-x:auto;padding-bottom:1px}
    .tab-item{padding:9px 15px;font-size:12px;font-weight:700;color:#64748b;text-decoration:none;border-radius:6px 6px 0 0;white-space:nowrap}
    .tab-item:hover{color:#1d4ed8;background:#f8fafc}
    .tab-item.active{color:#1d4ed8;border-bottom:2px solid #2563eb;background:#eff6ff}
    .filter-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:10px;align-items:center;margin-bottom:16px}
    .search-input{width:100%;padding:10px 14px;border:1px solid #d1d5db;border-radius:7px;font-size:13px;background:#fff}
    .filter-select{width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:7px;font-size:13px;background:#fff}
    .roll-badge{font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;background:#f1f5f9;color:#334155;padding:3px 7px;border-radius:5px;font-size:12px;font-weight:700}
    .tag{display:inline-block;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700;margin:1px}
    .tag-student{background:#eff6ff;color:#1d4ed8}
    .tag-teacher{background:#f5f3ff;color:#6d28d9}
    .tag-parent{background:#ecfdf5;color:#047857}
    .tag-admin{background:#fffbeb;color:#b45309}
    .wa-btn{display:inline-flex;align-items:center;gap:3px;color:#16a34a;font-weight:700;font-size:11px;text-decoration:none;margin-top:2px}
    .wa-btn:hover{text-decoration:underline}
    .create-card{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:18px;margin-bottom:20px}
    .form-grid{display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:12px;margin:14px 0}
    .form-group label{font-size:11px;font-weight:700;display:block;margin-bottom:5px;color:#475569;text-transform:uppercase}
    .form-group input, .form-group select, .form-group textarea{width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;background:#fff}
    @media(max-width:900px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.filter-grid{grid-template-columns:1fr 1fr}}
</style>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Students & Users Directory</h1>
            <p class="page-subtitle">{{ $college->name ?? 'College' }} · {{ number_format($totalUserCount) }} total registered accounts across all roles</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('tenant.admin.users.import') }}" class="btn gray sm">⚡ Bulk Student Import (CSV)</a>
            <button type="button" class="btn sm" onclick="document.getElementById('createSection').toggleAttribute('open')">➕ Add Account</button>
        </div>
    </div>

    @if($errors->any())
        <div class="notice err" style="margin-bottom:18px">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    @if(session('status'))
        <div class="notice" style="margin-bottom:18px">{{ session('status') }}</div>
    @endif

    @if(session('temporary_password'))
        <div class="notice" style="background:#ecfdf5;border:1.5px solid #16a34a;color:#065f46;margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
            <div>
                <strong>✓ Account Ready:</strong> Login Email / Username <code>{{ session('created_username') }}</code><br>
                Starter Password: <strong style="font-size:15px;color:#b91c1c">{{ session('temporary_password') }}</strong>
                <small style="display:block;margin-top:4px">They will automatically be required to change this starter password immediately upon first login.</small>
            </div>
            <button type="button" class="btn green sm" onclick="navigator.clipboard.writeText('Portal Login\nEmail / Username: {{ session('created_username') }}\nStarter Password: {{ session('temporary_password') }}\nNote: You will be asked to set your new password when you first log in.'); this.textContent='✓ Copied!';">
                📋 Copy Login Details
            </button>
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="stats-grid">
        <a href="{{ route('tenant.admin.users.index', ['role' => 'student']) }}" class="kpi-card">
            <div class="kpi-label">Registered Students</div>
            <div class="kpi-val" style="color:#2563eb">{{ number_format($studentCount) }}</div>
            <div class="kpi-sub">Enrolled nursing students</div>
        </a>
        <a href="{{ route('tenant.admin.users.index', ['role' => 'teacher']) }}" class="kpi-card">
            <div class="kpi-label">Faculty & Staff</div>
            <div class="kpi-val" style="color:#7c3aed">{{ number_format($staffCount) }}</div>
            <div class="kpi-sub">Teachers & instructors</div>
        </a>
        <a href="{{ route('tenant.admin.parents.index') }}" class="kpi-card">
            <div class="kpi-label">Parent Accounts</div>
            <div class="kpi-val" style="color:#059669">{{ number_format($parentCount) }}</div>
            <div class="kpi-sub">Auto-linked portal access ↗</div>
        </a>
        <a href="{{ route('tenant.admin.users.index') }}" class="kpi-card">
            <div class="kpi-label">Total Users</div>
            <div class="kpi-val">{{ number_format($totalUserCount) }}</div>
            <div class="kpi-sub">All active college accounts</div>
        </a>
    </div>

    <!-- Collapsible Account Creation Form -->
    <details id="createSection" class="create-card" @if($errors->any()) open @endif>
        <summary style="font-weight:700;font-size:13px;cursor:pointer;color:#334155">
            ➕ Create New Student, Teacher, HR, or Admin Account (Email = Username · Starter Password: <code>12345678</code>)
        </summary>
        <form method="POST" action="{{ route('tenant.admin.users.store') }}" style="margin-top:14px">
            @csrf
            <div class="form-grid">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input name="name" value="{{ old('name') }}" placeholder="e.g. Ayesha Khattak" required>
                </div>
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" id="userRole" required>
                        <option value="">Choose role...</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->slug }}" @selected(old('role', 'student') === $role->slug)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Login Email Address (Used as Username) *</label>
                    <input type="email" name="email" id="userEmail" value="{{ old('email') }}" placeholder="name@college.edu" oninput="document.getElementById('userUsername').value=this.value">
                </div>
                <div class="form-group">
                    <label>Roll / Identifier (Students Only)</label>
                    <input name="identifier" id="userIdentifier" value="{{ old('identifier') }}" placeholder="e.g. BSN-2025-001">
                </div>
                <div class="form-group">
                    <label>Identifier Type</label>
                    <select name="identifier_type">
                        <option value="roll_number">Roll Number</option>
                        <option value="file_number">File Number</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Username Override (Auto = Email)</label>
                    <input name="username" id="userUsername" value="{{ old('username') }}" placeholder="Auto-set to Email">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input name="phone" value="{{ old('phone') }}" placeholder="03001234567">
                </div>
                <div class="form-group">
                    <label>Father's Name</label>
                    <input name="father_name" value="{{ old('father_name') }}" placeholder="Father / Guardian Name">
                </div>
                <div class="form-group">
                    <label>Father's Phone (Auto Parent Link)</label>
                    <input name="father_phone" value="{{ old('father_phone') }}" placeholder="03007654321">
                </div>
                <div class="form-group">
                    <label>Program</label>
                    <input name="program_name" list="programSuggestions" value="{{ old('program_name') }}" placeholder="Bachelor of Science in Nursing">
                    <datalist id="programSuggestions">
                        @foreach($programs as $p)
                            <option value="{{ $p->name }}">{{ $p->code }}</option>
                        @endforeach
                    </datalist>
                </div>
                <div class="form-group">
                    <label>Batch / Cohort</label>
                    <input name="cohort_name" list="cohortSuggestions" value="{{ old('cohort_name') }}" placeholder="BSN Batch 2025">
                    <datalist id="cohortSuggestions">
                        @foreach($cohorts as $c)
                            <option value="{{ $c->name }}">{{ $c->code }}</option>
                        @endforeach
                    </datalist>
                </div>
                <div class="form-group">
                    <label>Admission Number</label>
                    <input name="admission_number" value="{{ old('admission_number') }}" placeholder="ADM-001">
                </div>
                <div class="form-group">
                    <label>Assign to Class &amp; Section (Optional)</label>
                    <select name="academic_class_id">
                        <option value="">-- Optional class / section --</option>
                        @foreach($academicClasses ?? [] as $cls)
                            <option value="{{ $cls->id }}" @selected(old('academic_class_id') == $cls->id)>
                                {{ $cls->name }} — Sec {{ $cls->section }} ({{ $cls->class_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:10px;align-items:center">
                <button type="submit" class="btn sm">Create Account & Auto-Link Parent</button>
                <small style="color:var(--muted)">For students, the roll number automatically becomes their login username.</small>
            </div>
        </form>
    </details>

    <!-- Role Filter Tabs -->
    @php
        $currentRole = request('role');
        $currentTermId = request('academic_term_id');
        $currentClassId = request('academic_class_id');
        $currentSection = request('section');
    @endphp
    <div class="tab-bar">
        <a href="{{ route('tenant.admin.users.index') }}" class="tab-item {{ empty($currentRole) && empty($currentClassId) && empty($currentSection) && empty($currentTermId) ? 'active' : '' }}">
            All Accounts ({{ number_format($totalUserCount) }})
        </a>
        <a href="{{ route('tenant.admin.users.index', ['role' => 'student']) }}" class="tab-item {{ $currentRole === 'student' && empty($currentClassId) && empty($currentTermId) ? 'active' : '' }}">
            🎓 All Students ({{ number_format($studentCount) }})
        </a>
        <a href="{{ route('tenant.admin.users.index', ['role' => 'teacher']) }}" class="tab-item {{ $currentRole === 'teacher' ? 'active' : '' }}">
            🧑‍🏫 Faculty ({{ number_format($staffCount) }})
        </a>
        <a href="{{ route('tenant.admin.users.index', ['role' => 'parent']) }}" class="tab-item {{ $currentRole === 'parent' ? 'active' : '' }}">
            👨‍👩‍👧 Parents ({{ number_format($parentCount) }})
        </a>
        <a href="{{ route('tenant.admin.users.index', ['role' => 'college_admin']) }}" class="tab-item {{ $currentRole === 'college_admin' ? 'active' : '' }}">
            🛡️ Administrators
        </a>
    </div>

    @if(($classesBySemester ?? collect())->isNotEmpty())
        <div class="panel" style="margin-bottom:14px;padding:12px 14px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                <div style="font-size:11px;font-weight:800;color:#475569;text-transform:uppercase;">
                    📚 Browse Semester-Wise &amp; Class-Wise (Click a Semester to open its Classes)
                </div>
                <a href="{{ route('tenant.admin.academics.lifecycle') }}" style="font-size:11.5px;font-weight:700;color:#15803d;text-decoration:none;">🔄 Change / Move Whole Semester →</a>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;">
                @foreach($classesBySemester as $semLabel => $semClasses)
                    @php
                        $semTermId = $semClasses->first()?->academic_term_id;
                        $semActiveSum = $semClasses->sum('active_students_count');
                        $semCompletedSum = $semClasses->sum('completed_students_count');
                        $isOpen = $loop->first || ((string)$currentTermId === (string)$semTermId) || $semClasses->contains('id', (int)$currentClassId);
                    @endphp
                    <details @if($isOpen) open @endif style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;">
                        <summary style="cursor:pointer;font-size:12.5px;font-weight:800;color:#0f172a;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                            <span>📂 {{ $semLabel }} <span style="font-weight:600;color:#64748b;">({{ $semClasses->count() }} class(es) · {{ $semActiveSum }} active{{ $semCompletedSum > 0 ? ", {$semCompletedSum} old record(s)" : '' }})</span></span>
                            @if($semTermId)
                                <a href="{{ route('tenant.admin.users.index', ['role' => 'student', 'academic_term_id' => $semTermId]) }}" style="font-size:11px;color:#2563eb;text-decoration:underline;">Show All in {{ $semLabel }} →</a>
                            @endif
                        </summary>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;">
                            @foreach($semClasses as $cls)
                                @php $clsCount = $cls->active_students_count > 0 ? $cls->active_students_count : $cls->completed_students_count; @endphp
                                <a href="{{ route('tenant.admin.users.index', ['role' => 'student', 'academic_class_id' => $cls->id]) }}"
                                   style="font-size:11px;font-weight:700;padding:4px 10px;border-radius:14px;text-decoration:none;border:1px solid {{ (string)$currentClassId === (string)$cls->id ? '#2563eb' : '#cbd5e1' }};background:{{ (string)$currentClassId === (string)$cls->id ? '#2563eb' : '#fff' }};color:{{ (string)$currentClassId === (string)$cls->id ? '#fff' : '#334155' }};">
                                    🏫 {{ $cls->name }} (Sec {{ $cls->section }}) · {{ $clsCount }}{{ $cls->active_students_count == 0 && $cls->completed_students_count > 0 ? ' old' : '' }}
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Search & Filter Form -->
    <div class="panel">
        <form method="GET" action="{{ route('tenant.admin.users.index') }}" class="filter-grid" style="grid-template-columns:2fr 1fr 1fr 1fr 1fr 1fr auto;">
            @if($currentRole)
                <input type="hidden" name="role" value="{{ $currentRole }}">
            @endif
            <div>
                <input type="text" name="search" class="search-input" value="{{ request('search') }}" placeholder="Search name, roll number, admission no, phone, father name...">
            </div>
            <div>
                <select name="academic_term_id" class="filter-select">
                    <option value="">All Semesters</option>
                    @foreach($academicTerms ?? [] as $term)
                        <option value="{{ $term->id }}" @selected((string)$currentTermId === (string)$term->id)>
                            {{ $term->program?->code ?? 'Prog' }} · Sem {{ $term->semester_number }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="academic_class_id" class="filter-select">
                    <option value="">All Classes</option>
                    @foreach($academicClasses ?? [] as $cls)
                        <option value="{{ $cls->id }}" @selected((string)$currentClassId === (string)$cls->id)>
                            {{ $cls->name }} — Sec {{ $cls->section }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="section" class="filter-select">
                    <option value="">All Sections</option>
                    @foreach($sections ?? [] as $sec)
                        <option value="{{ $sec }}" @selected($currentSection === $sec)>Section {{ $sec }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="program" class="filter-select">
                    <option value="">All Programs</option>
                    @foreach($programs as $p)
                        <option value="{{ $p->code }}" @selected(request('program') === $p->code || request('program') === $p->name)>{{ $p->name }} ({{ $p->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="status" class="filter-select">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="pending_activation" @selected(request('status') === 'pending_activation')>Pending</option>
                    <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
                </select>
            </div>
            <div style="display:flex;gap:6px">
                <button type="submit" class="btn sm">Search</button>
                @if(request()->hasAny(['search', 'program', 'cohort', 'status', 'academic_class_id', 'section']))
                    <a href="{{ route('tenant.admin.users.index', array_filter(['role' => $currentRole])) }}" class="btn gray sm">Clear</a>
                @endif
            </div>
        </form>

        <div style="margin-bottom:12px;font-size:12px;color:var(--muted)">
            Showing <strong>{{ number_format($users->firstItem() ?? 0) }}–{{ number_format($users->lastItem() ?? 0) }}</strong> of <strong>{{ number_format($users->total()) }}</strong> accounts
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>User / Student</th>
                        <th>Roll / Username</th>
                        <th>Class, Section &amp; Batch</th>
                        <th>All-in-One: Attendance · Fees · Results</th>
                        <th>Father &amp; Parent Access</th>
                        <th>Roles &amp; Status</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        @php
                            $student = $user->student;
                            $primaryRoll = $student?->identifiers?->firstWhere('type', 'roll_number')?->value ?? $user->username;
                            $progName = $student?->program?->name ?? ($student?->program_name ?? '—');
                            $cohortName = $student?->cohort?->name ?? ($student?->cohort_name ?? '—');
                            $activeClass = $student?->classMemberships?->first()?->academicClass;
                            $fatherPhone = $student?->father_phone ?: ($user->phone ?: null);
                            $cleanPhone = \App\Support\WhatsAppHelper::cleanPhone($fatherPhone);
                            $approvedParentLink = $student?->parentLinks?->firstWhere('status', 'approved');

                            $attTotal = $student ? $student->attendanceRecords->count() : 0;
                            $attPresent = $student ? $student->attendanceRecords->whereIn('status', ['present', 'late'])->count() : 0;
                            $attRate = $attTotal > 0 ? round(($attPresent / $attTotal) * 100, 1) : null;

                            $feeBilled = $student ? (float) $student->feeInvoices->sum('total_amount') : 0.0;
                            $feePaid = $student ? (float) $student->feeInvoices->sum('paid_amount') : 0.0;
                            $feeBal = max(0, round($feeBilled - $feePaid, 2));

                            $resultsCount = $student ? $student->courseResults->count() : 0;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $user->name }}</strong><br>
                                <small style="color:var(--muted)">{{ $user->email ?? 'No email' }}</small>
                                @if($student?->admission_number)
                                    <br><small style="color:#64748b">Adm: <code>{{ $student->admission_number }}</code></small>
                                @endif
                            </td>
                            <td>
                                <span class="roll-badge">{{ $primaryRoll ?? '—' }}</span>
                                @if($student && $user->username && $user->username !== $primaryRoll)
                                    <br><small style="color:var(--muted)">User: {{ $user->username }}</small>
                                @endif
                            </td>
                            <td>
                                @if($activeClass)
                                    <span style="display:inline-block;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;padding:2px 7px;border-radius:10px;font-size:10.5px;font-weight:700;margin-bottom:3px;">
                                        🏫 {{ $activeClass->name }} · Sec {{ $activeClass->section }}
                                    </span><br>
                                @endif
                                <strong>{{ $progName }}</strong><br>
                                <small style="color:var(--muted)">{{ $cohortName }}</small>
                            </td>
                            <td style="font-size:11.5px;line-height:1.55;">
                                @if($student)
                                    <div>📋 Att: <strong>{{ $attRate !== null ? $attRate.'%' : '—' }}</strong> <small style="color:var(--muted)">({{ $attPresent }}/{{ $attTotal }})</small></div>
                                    <div>💳 Fee:
                                        @if($feeBilled > 0)
                                            <strong style="color:{{ $feeBal > 0 ? '#dc2626' : '#059669' }};">{{ $feeBal > 0 ? 'Due PKR '.number_format($feeBal, 0) : 'Paid (PKR '.number_format($feePaid, 0).')' }}</strong>
                                        @else
                                            <span style="color:var(--muted)">No invoice</span>
                                        @endif
                                    </div>
                                    <div>🏆 Results: <strong>{{ $resultsCount }}</strong> published</div>
                                @else
                                    <span style="color:var(--muted)">Staff / Non-Student</span>
                                @endif
                            </td>
                            <td>
                                @if($student?->father_name)
                                    <span>{{ $student->father_name }}</span><br>
                                @endif
                                @if($approvedParentLink?->parent)
                                    <small style="color:#047857;font-weight:700;">👨‍👩‍👧 {{ $approvedParentLink->parent->username }}</small><br>
                                @endif
                                @if($fatherPhone)
                                    <small style="color:#475569">{{ $fatherPhone }}</small>
                                    @if($cleanPhone)
                                        · <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Assalam-o-Alaikum, updates regarding ' . $user->name . ' (' . ($primaryRoll ?? '') . ') from ' . ($college->name ?? 'College') . '.') }}" target="_blank" class="wa-btn">
                                            📲 WhatsApp
                                        </a>
                                    @endif
                                @elseif(!$student?->father_name && !$approvedParentLink)
                                    <span style="color:var(--muted)">—</span>
                                @endif
                            </td>
                            <td>
                                @foreach($user->roles as $role)
                                    @php
                                        $tagClass = match($role->slug) {
                                            'student' => 'tag-student',
                                            'teacher', 'clinical_instructor' => 'tag-teacher',
                                            'parent' => 'tag-parent',
                                            default => 'tag-admin'
                                        };
                                    @endphp
                                    <span class="tag {{ $tagClass }}">{{ $role->name }}</span>
                                @endforeach
                                <div style="margin-top:4px;">
                                    @if($user->status === 'active')
                                        <span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:10.5px;font-weight:700;background:#ecfdf5;color:#047857">Active</span>
                                    @elseif($user->status === 'pending_activation')
                                        <span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:10.5px;font-weight:700;background:#fffbeb;color:#b45309">Pending</span>
                                    @else
                                        <span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:10.5px;font-weight:700;background:#fef2f2;color:#b91c1c">{{ ucfirst($user->status) }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align:right;white-space:nowrap">
                                <div style="display:flex;gap:5px;justify-content:flex-end;flex-wrap:wrap">
                                    @if($student)
                                        <a href="{{ route('tenant.admin.students.show', $student->id) }}" class="btn sm" style="padding:4px 9px;font-size:11px">All Data →</a>
                                        <a href="{{ route('tenant.admin.students.id-card', $student->id) }}" target="_blank" class="btn gray sm" style="padding:4px 9px;font-size:11px">🪪 ID Card</a>
                                    @endif
                                    <form method="POST" action="{{ route('tenant.admin.users.reset-password', $user->id) }}" style="display:inline" onsubmit="return confirm('Reset password for {{ addslashes($user->name) }} to starter password 12345678 and require password change on next login?');">
                                        @csrf
                                        <button type="submit" class="btn gray sm" style="padding:4px 9px;font-size:11px" title="Reset starter password to 12345678 & force change on login">🔑 Reset Pwd</button>
                                    </form>
                                </div>
                                <details style="margin-top:6px;text-align:left">
                                    <summary style="cursor:pointer;font-size:11px;font-weight:700;color:#2563eb;list-style:none">⚙ Edit / Change User</summary>
                                    <form method="POST" action="{{ route('tenant.admin.users.update', $user->id) }}" style="margin-top:6px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:10px;min-width:250px;display:grid;gap:6px">
                                        @csrf
                                        <input name="name" value="{{ $user->name }}" placeholder="Full name" required style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:5px;font-size:11.5px">
                                        <input type="email" name="email" value="{{ $user->email }}" placeholder="Email (becomes username)" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:5px;font-size:11.5px">
                                        @php $primaryRoleSlug = $user->roles->first()?->slug ?? 'student'; @endphp
                                        <select name="role" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:5px;font-size:11.5px;background:#fff">
                                            @foreach($roles as $r)
                                                <option value="{{ $r->slug }}" @selected($primaryRoleSlug === $r->slug)>{{ $r->name }}</option>
                                            @endforeach
                                        </select>
                                        <select name="status" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:5px;font-size:11.5px;background:#fff">
                                            <option value="active" @selected($user->status === 'active')>Active</option>
                                            <option value="suspended" @selected($user->status === 'suspended')>Suspended</option>
                                            <option value="pending_activation" @selected($user->status === 'pending_activation')>Pending</option>
                                        </select>
                                        <label style="font-size:11px;display:flex;align-items:center;gap:5px;color:#475569">
                                            <input type="checkbox" name="sync_username_to_email" value="1" checked style="width:auto"> Sync username = email
                                        </label>
                                        <button type="submit" class="btn sm" style="padding:5px 9px;font-size:11px">Save Changes</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:36px;color:var(--muted)">
                                No matching student or staff accounts found. Try adjusting your search filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px">
            {{ $users->links() }}
        </div>
    </div>
@endsection
