@extends('layouts.tenant')

@section('title', 'Step-by-Step Operations Guide | ' . ($college->name ?? 'NEXUS'))
@section('crumb', 'Step-by-step operations manual')

@push('styles')
<style>
    .guide-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:18px}
    .guide-head h1{margin:0 0 4px;font-size:22px;font-weight:800;color:var(--ink)}
    .guide-head p{margin:0;color:var(--muted);font-size:13px}
    .login-rule{background:linear-gradient(135deg,#0f172a,#1e3a8a);color:#fff;border-radius:12px;padding:18px 22px;margin-bottom:18px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}
    .rule-item small{display:block;color:#93c5fd;font-size:10.5px;font-weight:800;text-transform:uppercase;letter-spacing:.6px}
    .rule-item strong{font-size:14px;display:block;margin-top:3px}
    .rule-item code{background:rgba(255,255,255,.16);color:#fff;padding:2px 6px;border-radius:4px;font-weight:800}

    .sec-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
    .sec-btn{background:#fff;border:1px solid var(--line);color:#475569;padding:9px 14px;border-radius:8px;font-size:12.5px;font-weight:700;cursor:pointer}
    .sec-btn.active{background:var(--blue);border-color:var(--blue);color:#fff}

    .role-section{display:none;margin-bottom:20px}
    .role-section.active{display:block}
    .sec-banner{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;background:#f8fafc;border:1px solid var(--line);border-left:5px solid var(--blue);border-radius:10px;padding:14px 18px;margin-bottom:14px}
    .sec-banner h2{margin:0;font-size:17px;color:var(--ink)}
    .sec-banner p{margin:3px 0 0;font-size:12.5px;color:var(--muted)}

    .steps-list{display:grid;gap:12px}
    .step-card{background:#fff;border:1px solid var(--line);border-radius:10px;padding:16px 18px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
    .step-left{display:flex;gap:14px;align-items:flex-start;flex:1;min-width:260px}
    .step-badge{width:34px;height:34px;border-radius:50%;background:var(--blue-soft);color:#1d4ed8;font-weight:900;font-size:14px;display:grid;place-items:center;flex:0 0 auto;border:1.5px solid #93c5fd}
    .step-body h3{margin:0 0 4px;font-size:14.5px;font-weight:800;color:var(--ink)}
    .step-body p{margin:0;font-size:12.5px;color:#475569;line-height:1.5}
    .step-body ul{margin:6px 0 0;padding-left:18px;font-size:12.5px;color:#334155;line-height:1.55}
</style>
@endpush

@section('content')
@php
    $isAdmin = in_array('college_admin', $roles, true);
    $isHr = $isAdmin || in_array('hr', $roles, true);
    $isFaculty = $isAdmin || in_array('teacher', $roles, true) || in_array('clinical_instructor', $roles, true);
    $isFinance = $isAdmin || in_array('accountant', $roles, true);
    $isExam = $isAdmin || in_array('examination_controller', $roles, true);
    $isClinical = $isAdmin || in_array('clinical_instructor', $roles, true) || in_array('hospital_coordinator', $roles, true);
    $isLibrarian = $isAdmin || in_array('librarian', $roles, true);
    $isStudent = in_array('student', $roles, true);
    $isParent = in_array('parent', $roles, true);
@endphp

    <div class="guide-head">
        <div>
            <h1>NEXUS Complete Step-by-Step Portal Manual</h1>
            <p>{{ $college->name }} — Organized sequence for Admin, HR, Every Faculty Member, Accountant, Exam Controller, Students &amp; Parents.</p>
        </div>
        <button type="button" class="btn gray sm no-print" onclick="window.print()">🖨 Print / Save This Guide as PDF</button>
    </div>

    <!-- Universal Login & Password Security Rule -->
    <div class="login-rule">
        <div class="rule-item">
            <small>Rule 1 · Login Username = Email</small>
            <strong>Every User Logs In With Their Email</strong>
            <span>Example: <code>teacher@college.edu</code> (Students can also enter their Roll Number)</span>
        </div>
        <div class="rule-item">
            <small>Rule 2 · Starter Password</small>
            <strong>All New Accounts Start With <code>12345678</code></strong>
            <span>Applies to Admin, HR, Teachers, Faculty, Students &amp; Auto-Parents</span>
        </div>
        <div class="rule-item">
            <small>Rule 3 · Forced Password Change</small>
            <strong>Immediate Change on First Login</strong>
            <span>On very first login, NEXUS redirects the user to set their private personal password</span>
        </div>
    </div>

    <!-- Section Selector Tabs -->
    <div class="sec-tabs no-print">
        <button type="button" class="sec-btn" data-sec="all" onclick="showGuide('all')">📚 View All Sections</button>
        <button type="button" class="sec-btn" data-sec="admin" onclick="showGuide('admin')">🛡 1. College Admin (Master Setup)</button>
        <button type="button" class="sec-btn" data-sec="hr" onclick="showGuide('hr')">🧑‍💼 2. HR &amp; Payroll</button>
        <button type="button" class="sec-btn" data-sec="faculty" onclick="showGuide('faculty')">👩‍🏫 3. Faculty &amp; Teachers</button>
        <button type="button" class="sec-btn" data-sec="finance" onclick="showGuide('finance')">💳 4. Accountant &amp; Challans</button>
        <button type="button" class="sec-btn" data-sec="ops" onclick="showGuide('ops')">🏥 5. Exams, Clinical &amp; Library</button>
        <button type="button" class="sec-btn" data-sec="student_parent" onclick="showGuide('student_parent')">🎓 6. Student &amp; Auto-Parent</button>
    </div>

    <!-- SECTION 1: COLLEGE ADMIN MASTER PLAYBOOK -->
    <section class="role-section" id="sec-admin">
        <div class="sec-banner" style="border-left-color:#2563eb">
            <div>
                <h2>Section 1 — College Admin Master Sequence (Step 1 to Step 7)</h2>
                <p>Follow these exact steps in order whenever setting up a college, new semester, staff, or batch of students.</p>
            </div>
        </div>
        <div class="steps-list">
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">1</div>
                    <div class="step-body">
                        <h3>Set Up Programs, Sessions, Batches &amp; Sections (Academics)</h3>
                        <p>Start here first so classes &amp; sections exist before adding teachers or importing students. Use the <strong>Express 1-Click Setup</strong> tab to create a Program (<code>BSN</code>), Batch (<code>2026</code>), Semester, and Sections (<code>A, B</code>) together.</p>
                    </div>
                </div>
                @if($isAdmin)
                    <a href="{{ route('tenant.admin.academics.index') }}" class="btn sm">Open Academics Wizard →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">2</div>
                    <div class="step-body">
                        <h3>Add HR Manager, Accountant, Principal &amp; Exam Controller</h3>
                        <p>Go to <strong>Users &amp; Students → Add Account</strong>. Enter their Name, select their Role (<code>hr</code>, <code>accountant</code>, etc.), and enter their <strong>Email Address</strong> (automatically used as their Username). Their starter password is <code>12345678</code>, and they must change it on first login.</p>
                    </div>
                </div>
                @if($isAdmin)
                    <a href="{{ route('tenant.admin.users.index', ['role' => 'hr']) }}" class="btn sm">Add Staff Roles →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">3</div>
                    <div class="step-body">
                        <h3>Add Every Faculty Member / Teacher &amp; Assign Subjects</h3>
                        <p>Create each faculty account with their <strong>email</strong> and Role <code>Teacher</code> (starter password <code>12345678</code>). Then assign teachers to Semester Course Offerings in Academics and set Class Teachers in Classes &amp; Sections.</p>
                    </div>
                </div>
                @if($isAdmin)
                    <a href="{{ route('tenant.admin.users.index', ['role' => 'teacher']) }}" class="btn sm">Add Teachers →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">4</div>
                    <div class="step-body">
                        <h3>Add Single or Bulk Students Directly Into Classes &amp; Sections</h3>
                        <p>Use <strong>Bulk Student Import (CSV)</strong> to upload hundreds of students at once: select the <strong>Default Target Class &amp; Section</strong> (or include a <code>class_code</code> column in CSV). Every student gets an email username, Roll Number login, starter password <code>12345678</code>, and an <strong>Auto-Created Parent Account</strong>.</p>
                    </div>
                </div>
                @if($isAdmin)
                    <a href="{{ route('tenant.admin.users.import') }}" class="btn green sm">Bulk Import Students →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">5</div>
                    <div class="step-body">
                        <h3>How to Change a User (Edit Role, Email, Status) or Reset Password</h3>
                        <p>Inside <strong>Users &amp; Students</strong>, find any person (filter by Student / Teacher / Class / Section), then click <strong>⚙ Edit / Change User</strong> under Actions to update their Name, Email (synced to Username), Role, or Active/Suspended status. Click <strong>🔑 Reset Pwd</strong> to reset their password to <code>12345678</code> and require a fresh change on next login.</p>
                    </div>
                </div>
                @if($isAdmin)
                    <a href="{{ route('tenant.admin.users.index') }}" class="btn gray sm">Manage Users →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">6</div>
                    <div class="step-body">
                        <h3>Verify Auto-Parent Links &amp; All-in-One Student Profiles</h3>
                        <p>Check any student in the directory to see Class/Section, Attendance %, Fee Balance, Results Count, Parent username, and 1-click WhatsApp button in one screen. Click <strong>All Data →</strong> to view the full student dossier.</p>
                    </div>
                </div>
                @if($isAdmin)
                    <a href="{{ route('tenant.admin.parents.index') }}" class="btn gray sm">Parent Access Hub →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">7</div>
                    <div class="step-body">
                        <h3>Build Weekly Timetable &amp; Configure Bank Challan Defaults</h3>
                        <p>Schedule classes in Timetable (with room capacity checks &amp; draft/publish) and set your college's Bank Name, Account Number, Branch Code, and Challan Types in Finance.</p>
                    </div>
                </div>
                @if($isAdmin)
                    <a href="{{ route('tenant.timetable.index') }}" class="btn gray sm">Open Timetable →</a>
                @endif
            </div>
        </div>
    </section>

    <!-- SECTION 2: HR MANAGER PLAYBOOK -->
    <section class="role-section" id="sec-hr">
        <div class="sec-banner" style="border-left-color:#7c3aed">
            <div>
                <h2>Section 2 — HR &amp; Payroll Department Step-by-Step Guide</h2>
                <p>For the HR Manager handling faculty records, biometric attendance machines, leaves, and monthly salaries.</p>
            </div>
        </div>
        <div class="steps-list">
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">1</div>
                    <div class="step-body">
                        <h3>Create Staff Profiles &amp; Salary Structure</h3>
                        <p>Once Admin creates a Teacher/Staff login email, open <strong>HR &amp; Staff</strong>, select the user, and fill in Employee Number, Department, Designation, Basic Salary, Allowances, and Deductions.</p>
                    </div>
                </div>
                @if($isHr)
                    <a href="{{ route('tenant.hr.index') }}" class="btn sm">Open HR &amp; Staff →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">2</div>
                    <div class="step-body">
                        <h3>Link ZKTeco / Biometric Hardware &amp; Map Staff Machine IDs</h3>
                        <p>Open <strong>Biometric Devices</strong>, register your reception thumb-scanner IP/API Key, and map each faculty member's biometric device ID so daily check-in and check-out logs sync automatically.</p>
                    </div>
                </div>
                @if($isHr)
                    <a href="{{ route('tenant.hr.biometric') }}" class="btn sm">Biometric Devices →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">3</div>
                    <div class="step-body">
                        <h3>Mark / Review Daily Staff Attendance &amp; Approve Leave Requests</h3>
                        <p>Review incoming teacher leave applications inside <strong>HR &amp; Staff</strong> and approve/reject with remarks.</p>
                    </div>
                </div>
                @if($isHr)
                    <a href="{{ route('tenant.hr.index') }}" class="btn gray sm">Review Leaves →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">4</div>
                    <div class="step-body">
                        <h3>Process Monthly Payroll &amp; Generate Salary Payslip PDFs</h3>
                        <p>Open <strong>Payroll</strong>, choose Month/Year, click Process Payroll to compute net salaries across active staff, and download PDF payslips for each faculty member.</p>
                    </div>
                </div>
                @if($isHr)
                    <a href="{{ route('tenant.hr.payroll') }}" class="btn green sm">Open Payroll →</a>
                @endif
            </div>
        </div>
    </section>

    <!-- SECTION 3: EVERY FACULTY MEMBER / TEACHER PLAYBOOK -->
    <section class="role-section" id="sec-faculty">
        <div class="sec-banner" style="border-left-color:#059669">
            <div>
                <h2>Section 3 — Every Faculty Member &amp; Teacher Step-by-Step Guide</h2>
                <p>Daily checklist for Teachers, Lecturers, and Clinical Instructors.</p>
            </div>
        </div>
        <div class="steps-list">
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">1</div>
                    <div class="step-body">
                        <h3>First Login With Your Email &amp; Change Starter Password</h3>
                        <p>Open the college portal login URL, sign in using your <strong>Email Address</strong> and starter password <code>12345678</code>. You will immediately see the <strong>Change Your Password</strong> page — enter your new personal password (min 8 chars) to unlock your dashboard.</p>
                    </div>
                </div>
                <a href="{{ route('tenant.password.change') }}" class="btn gray sm">Change Password Page</a>
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">2</div>
                    <div class="step-body">
                        <h3>Mark Class Attendance After Every Lecture</h3>
                        <p>Open <strong>Attendance</strong> from the sidebar, select your course offering &amp; date, mark Present / Absent / Late (or print blank register), and save.</p>
                    </div>
                </div>
                @if($isFaculty)
                    <a href="{{ route('tenant.attendance.index') }}" class="btn sm">Mark Attendance →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">3</div>
                    <div class="step-body">
                        <h3>Enter Quiz, Midterm &amp; Sessional Marks</h3>
                        <p>Open <strong>Examinations</strong>, choose your assigned course assessment component, enter marks for all students, and submit to the Exam Controller.</p>
                    </div>
                </div>
                @if($isFaculty)
                    <a href="{{ route('tenant.exams.index') }}" class="btn sm">Open Examinations →</a>
                @endif
            </div>

            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">4</div>
                    <div class="step-body">
                        <h3>Check Personal Leave Balances &amp; Submit Leave Requests</h3>
                        <p>Open <strong>My Leaves</strong> from the sidebar to submit casual, medical, or earned leave requests directly to HR.</p>
                    </div>
                </div>
                @if($hasStaffProfile ?? false)
                    <a href="{{ route('tenant.staff.leave.index') }}" class="btn gray sm">Open My Leaves →</a>
                @endif
            </div>
        </div>
    </section>

    <!-- SECTION 4: ACCOUNTANT / FINANCE PLAYBOOK -->
    <section class="role-section" id="sec-finance">
        <div class="sec-banner" style="border-left-color:#ea580c">
            <div>
                <h2>Section 4 — Accountant &amp; Fee Challan Step-by-Step Guide</h2>
                <p>Customize bank details, fee structures, challan types, and print 3-copy PDF vouchers.</p>
            </div>
        </div>
        <div class="steps-list">
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">1</div>
                    <div class="step-body">
                        <h3>Set Bank Name, Account Number, Branch Code &amp; Default Challan Type</h3>
                        <p>Open <strong>Finance &amp; Fees → Bank &amp; Challan Settings</strong> and save your bank details, IBAN, late fee amount, and payment instructions.</p>
                    </div>
                </div>
                @if($isFinance)
                    <a href="{{ route('tenant.finance.index') }}#challan-settings" class="btn sm">Bank &amp; Challan Settings →</a>
                @endif
            </div>
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">2</div>
                    <div class="step-body">
                        <h3>Generate Student / Batch Fee Challans &amp; Edit Per-Challan Type or Account</h3>
                        <p>Assign fee structures to an individual student or an entire batch with your chosen Challan Type (Tuition Fee, Hostel Fee, Clinical Fee, Admission Fee). Need a special bank account on one voucher? Click <strong>Edit Challan Type / Bank A/C</strong> right on any invoice row.</p>
                    </div>
                </div>
                @if($isFinance)
                    <a href="{{ route('tenant.finance.index') }}" class="btn green sm">Open Finance Dashboard →</a>
                @endif
            </div>
        </div>
    </section>

    <!-- SECTION 5: EXAMS, CLINICAL & LIBRARY -->
    <section class="role-section" id="sec-ops">
        <div class="sec-banner" style="border-left-color:#0f172a">
            <div>
                <h2>Section 5 — Exam Controller, Clinical Lead &amp; Librarian Guides</h2>
                <p>Specialized nursing academic operations.</p>
            </div>
        </div>
        <div class="steps-list">
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">A</div>
                    <div class="step-body">
                        <h3>Exam Controller: Grading Rules, Publication &amp; Analytics</h3>
                        <p>Set GPA grading scales in <strong>Examinations</strong>, verify submitted teacher marks, publish results to student/parent portals, and review pass/fail reports in <strong>Exam Analytics</strong>.</p>
                    </div>
                </div>
                @if($isExam || $isFaculty)
                    <a href="{{ route('tenant.exams.index') }}" class="btn sm">Examinations →</a>
                @endif
            </div>
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">B</div>
                    <div class="step-body">
                        <h3>Clinical Coordinator: Teaching Hospitals, Wards &amp; Student Logbooks</h3>
                        <p>Assign student batches to Hospital Sites &amp; Wards (ICU, Surgical, Pediatrics) and verify clinical procedures logged by students.</p>
                    </div>
                </div>
                @if($isClinical)
                    <a href="{{ route('tenant.clinical.index') }}" class="btn sm">Clinical Placements →</a>
                @endif
            </div>
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">C</div>
                    <div class="step-body">
                        <h3>Chief Librarian: Books Catalog &amp; Loans</h3>
                        <p>Register nursing textbooks with ISBNs/copies and issue/return books to students or faculty.</p>
                    </div>
                </div>
                @if($isLibrarian)
                    <a href="{{ route('tenant.library.index') }}" class="btn sm">Library →</a>
                @endif
            </div>
        </div>
    </section>

    <!-- SECTION 6: STUDENT & AUTO-PARENT -->
    <section class="role-section" id="sec-student_parent">
        <div class="sec-banner" style="border-left-color:#16a34a">
            <div>
                <h2>Section 6 — Student &amp; Auto-Parent Portal Guide</h2>
                <p>Self-service access for enrolled students and their parents/guardians.</p>
            </div>
        </div>
        <div class="steps-list">
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">1</div>
                    <div class="step-body">
                        <h3>First-Time Login &amp; Password Update</h3>
                        <p>Log in with your <strong>Email Address</strong> (or Student Roll Number / Parent Username) and starter password <code>12345678</code>. Set your private password when prompted.</p>
                    </div>
                </div>
            </div>
            <div class="step-card">
                <div class="step-left">
                    <div class="step-badge">2</div>
                    <div class="step-body">
                        <h3>Download 3-Copy Bank Fee Challan PDFs, View Attendance &amp; Check Exam Results</h3>
                        <p>Students can inspect attendance percentage, clinical logs, published GPA grades, and download 3-copy PDF bank challans. Linked parents automatically see their child's results, fees, and attendance.</p>
                    </div>
                </div>
                @if($isStudent)
                    <a href="{{ route('tenant.student.finance') }}" class="btn sm">My Fee Challans →</a>
                @elseif($isParent)
                    <a href="{{ route('tenant.parent.results') }}" class="btn sm">Child Results →</a>
                @endif
            </div>
        </div>
    </section>

    <script>
        function showGuide(sec) {
            document.querySelectorAll('.sec-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.sec === sec);
            });
            document.querySelectorAll('.role-section').forEach(el => {
                el.classList.toggle('active', sec === 'all' || el.id === 'sec-' + sec);
            });
        }
        showGuide(@json($defaultSection ?: 'all'));
    </script>
@endsection
