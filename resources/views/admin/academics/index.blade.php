<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Academic Management | NEXUS</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:#f4f5f7;color:#20242b;font-family:Arial,sans-serif}
        header{background:#20242b;color:white;padding:20px 5%;display:flex;justify-content:space-between}
        main{max-width:1250px;margin:30px auto;padding:0 20px}
        .card{background:white;border:1px solid #e5e7eb;border-radius:12px;padding:22px;margin-bottom:20px}
        .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}
        .triple{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
        label{display:block;font-weight:600;font-size:13px;margin-bottom:6px}
        input,select,textarea{width:100%;padding:11px;border:1px solid #d1d5db;border-radius:7px;background:white}
        button,.link{display:inline-block;background:#20242b;color:white;padding:11px 17px;border:0;border-radius:7px;text-decoration:none;cursor:pointer}
        h1{margin-bottom:5px}h2{font-size:19px;margin-top:0}
        .muted{color:#697386;font-size:13px;line-height:1.5}
        .notice{background:#eef8f0;border:1px solid #b7dfc0;padding:12px;border-radius:8px;margin-bottom:20px}
        .error{color:#b42318}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse;font-size:13px}
        th,td{text-align:left;padding:11px;border-bottom:1px solid #eee;vertical-align:top}
        th{color:#697386}
        .tag{display:inline-block;background:#eef0f3;padding:4px 8px;border-radius:20px;margin:2px}
        nav{display:flex;gap:8px;flex-wrap:wrap;margin:22px 0}
        nav a{font-size:13px;padding:9px 12px;background:white;border:1px solid #ddd;color:#20242b;border-radius:20px;text-decoration:none}
        @media(max-width:700px){.grid,.triple{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header>
    <strong>NEXUS — {{ $college->name }}</strong>
    <a href="{{ route('tenant.dashboard') }}" style="color:white">Dashboard</a>
</header>
<main>
    <h1>Academic Management</h1>
    <p class="muted">Manage nursing programs, academic sessions, semesters, subjects, faculty and student enrollment.</p>

    @if(session('status'))
        <div class="notice">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="notice error">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <nav>
        <a href="#departments">Departments</a>
        <a href="#programs">Programs</a>
        <a href="#sessions">Sessions</a>
        <a href="#cohorts">Batches</a>
        <a href="#subjects">Subjects</a>
        <a href="#terms">Semesters</a>
        <a href="#offerings">Courses and teachers</a>
        <a href="#enrollment">Student enrollment</a>
        <a href="{{ route('tenant.admin.academics.classes') }}">Classes & sections →</a>
        <a href="{{ route('tenant.admin.academics.rosters.index') }}">Class rosters →</a>
        <a href="{{ route('tenant.admin.academics.section-transfers.index') }}">Section transfers →</a>
        <a href="{{ route('tenant.admin.academics.lifecycle') }}">Student lifecycle →</a>
        <a href="{{ route('tenant.admin.academics.reports') }}">Reports →</a>
    </nav>

    <section class="card" id="departments">
        <h2>1. Departments</h2>
        <form method="POST" action="{{ route('tenant.admin.academics.departments.store') }}">
            @csrf
            <div class="grid">
                <div><label>Department code</label><input name="code" placeholder="NURSING" required></div>
                <div><label>Department name</label><input name="name" placeholder="Department of Nursing" required></div>
            </div>
            <p><label>Description</label><textarea name="description" rows="2"></textarea></p>
            <button>Create department</button>
        </form>
        <div class="table-wrap"><table>
            <tr><th>Code</th><th>Department</th></tr>
            @foreach($departments as $item)
                <tr><td>{{ $item->code }}</td><td>{{ $item->name }}</td></tr>
            @endforeach
        </table></div>
    </section>

    <section class="card" id="programs">
        <h2>2. Nursing programs</h2>
        <form method="POST" action="{{ route('tenant.admin.academics.programs.store') }}">
            @csrf
            <div class="triple">
                <div><label>Program code</label><input name="code" placeholder="BSN" required></div>
                <div><label>Program name</label><input name="name" placeholder="BS Nursing" required></div>
                <div><label>Degree title</label><input name="award_title" placeholder="Bachelor of Science in Nursing"></div>
                <div><label>Department</label>
                    <select name="department_id"><option value="">No department</option>
                        @foreach($departments as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                    </select>
                </div>
                <div><label>Number of semesters</label><input type="number" name="duration_semesters" value="8" min="1" max="20" required></div>
            </div>
            <p><button>Create program</button></p>
        </form>
        <div class="table-wrap"><table>
            <tr><th>Code</th><th>Program</th><th>Department</th><th>Duration</th></tr>
            @foreach($programs as $item)
                <tr><td>{{ $item->code }}</td><td>{{ $item->name }}</td><td>{{ $item->department?->name ?? '—' }}</td><td>{{ $item->duration_semesters }} semesters</td></tr>
            @endforeach
        </table></div>
    </section>

    <section class="card" id="sessions">
        <h2>3. Academic sessions</h2>
        <form method="POST" action="{{ route('tenant.admin.academics.sessions.store') }}">
            @csrf
            <div class="triple">
                <div><label>Session name</label><input name="name" placeholder="2026–2027" required></div>
                <div><label>Start date</label><input type="date" name="starts_on" required></div>
                <div><label>End date</label><input type="date" name="ends_on" required></div>
            </div>
            <p><label><input type="checkbox" name="is_current" value="1" style="width:auto"> Set as current academic session</label></p>
            <button>Create session</button>
        </form>
        <div class="table-wrap"><table>
            <tr><th>Session</th><th>Dates</th><th>Status</th></tr>
            @foreach($sessions as $item)
                <tr><td>{{ $item->name }}</td><td>{{ $item->starts_on->format('d M Y') }} – {{ $item->ends_on->format('d M Y') }}</td><td>{{ $item->is_current ? 'Current' : $item->status }}</td></tr>
            @endforeach
        </table></div>
    </section>

    <section class="card" id="cohorts">
        <h2>4. Student batches / cohorts</h2>
        <form method="POST" action="{{ route('tenant.admin.academics.cohorts.store') }}">
            @csrf
            <div class="triple">
                <div><label>Program</label><select name="program_id" required>
                    <option value="">Select program</option>
                    @foreach($programs as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                </select></div>
                <div><label>Batch code</label><input name="code" placeholder="BSN-2026" required></div>
                <div><label>Batch name</label><input name="name" placeholder="BSN Batch 2026" required></div>
                <div><label>Starting year</label><input name="starting_year" type="number" value="2026" required></div>
                <div><label>Expected graduation year</label><input name="expected_graduation_year" type="number" placeholder="2030"></div>
            </div>
            <p><button>Create batch</button></p>
        </form>
        <div class="table-wrap"><table>
            <tr><th>Code</th><th>Batch</th><th>Program</th><th>Years</th></tr>
            @foreach($cohorts as $item)
                <tr><td>{{ $item->code }}</td><td>{{ $item->name }}</td><td>{{ $item->program->name }}</td><td>{{ $item->starting_year }} – {{ $item->expected_graduation_year ?? '—' }}</td></tr>
            @endforeach
        </table></div>
    </section>

    <section class="card" id="subjects">
        <h2>5. Subject catalogue</h2>
        <form method="POST" action="{{ route('tenant.admin.academics.subjects.store') }}">
            @csrf
            <div class="triple">
                <div><label>Subject code</label><input name="code" placeholder="ANAT-101" required></div>
                <div><label>Subject name</label><input name="name" placeholder="Anatomy and Physiology" required></div>
                <div><label>Credit hours</label><input type="number" step="0.01" name="credit_hours" value="3" required></div>
                <div><label>Theory hours</label><input type="number" step="0.5" name="theory_hours" value="3"></div>
                <div><label>Practical hours</label><input type="number" step="0.5" name="practical_hours" value="0"></div>
                <div><label>Clinical hours</label><input type="number" step="0.5" name="clinical_hours" value="0"></div>
                <div><label>Delivery type</label><select name="delivery_type">
                    <option value="theory">Theory</option><option value="practical">Practical</option><option value="clinical">Clinical</option><option value="mixed">Mixed</option>
                </select></div>
            </div>
            <p><label>Description</label><textarea name="description" rows="2"></textarea></p>
            <button>Create subject</button>
        </form>

        <h3>Assign a subject to a program semester</h3>
        <form method="POST" action="{{ route('tenant.admin.academics.subjects.map') }}">
            @csrf
            <div class="triple">
                <div><label>Program</label><select name="program_id" required>
                    @foreach($programs as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                </select></div>
                <div><label>Subject</label><select name="subject_id" required>
                    @foreach($subjects as $item)<option value="{{ $item->id }}">{{ $item->code }} — {{ $item->name }}</option>@endforeach
                </select></div>
                <div><label>Semester number</label><input type="number" name="semester_number" min="1" value="1" required></div>
            </div>
            <p><label><input type="checkbox" name="is_required" value="1" checked style="width:auto"> Required subject</label></p>
            <button>Assign subject</button>
        </form>

        <div class="table-wrap"><table>
            <tr><th>Code</th><th>Subject</th><th>Credit hours</th><th>Delivery</th></tr>
            @foreach($subjects as $item)
                <tr><td>{{ $item->code }}</td><td>{{ $item->name }}</td><td>{{ $item->credit_hours }}</td><td>{{ ucfirst($item->delivery_type) }}</td></tr>
            @endforeach
        </table></div>
    </section>

    <section class="card" id="terms">
        <h2>6. Create academic semester</h2>
        <form method="POST" action="{{ route('tenant.admin.academics.terms.store') }}">
            @csrf
            <div class="triple">
                <div><label>Program</label><select name="program_id" required>
                    @foreach($programs as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                </select></div>
                <div><label>Academic session</label><select name="academic_session_id" required>
                    @foreach($sessions as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                </select></div>
                <div><label>Semester number</label><input type="number" name="semester_number" min="1" value="1" required></div>
                <div><label>Semester start</label><input type="date" name="starts_on"></div>
                <div><label>Semester end</label><input type="date" name="ends_on"></div>
            </div>
            <p><button>Create semester</button></p>
        </form>
        <div class="table-wrap"><table>
            <tr><th>Program</th><th>Session</th><th>Semester</th><th>Status</th></tr>
            @foreach($terms as $item)
                <tr><td>{{ $item->program->name }}</td><td>{{ $item->session->name }}</td><td>{{ $item->semester_number }}</td><td>{{ $item->status }}</td></tr>
            @endforeach
        </table></div>
    </section>

    <section class="card" id="offerings">
        <h2>7. Course offerings and faculty assignments</h2>
        <form method="POST" action="{{ route('tenant.admin.academics.offerings.store') }}">
            @csrf
            <div class="triple">
                <div><label>Offering code</label><input name="offering_code" placeholder="BSN-2026-S1-ANAT" required></div>
                <div><label>Academic semester</label><select name="academic_term_id" required>
                    @foreach($terms as $item)<option value="{{ $item->id }}">{{ $item->program->name }} — {{ $item->session->name }} — Sem {{ $item->semester_number }}</option>@endforeach
                </select></div>
                <div><label>Subject</label><select name="subject_id" required>
                    @foreach($subjects as $item)<option value="{{ $item->id }}">{{ $item->code }} — {{ $item->name }}</option>@endforeach
                </select></div>
                <div><label>Cohort</label><select name="cohort_id">
                    <option value="">All eligible cohorts</option>
                    @foreach($cohorts as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                </select></div>
                <div><label>Section</label><input name="section" value="A" required></div>
                <div><label>Capacity</label><input type="number" name="capacity" min="1"></div>
            </div>
            <p><button>Create course offering</button></p>
        </form>

        <h3>Assign teacher to offering</h3>
        <form method="POST" action="{{ route('tenant.admin.academics.teachers.assign') }}">
            @csrf
            <div class="triple">
                <div><label>Course offering</label><select name="course_offering_id" required>
                    @foreach($offerings as $item)<option value="{{ $item->id }}">{{ $item->offering_code }} — {{ $item->subject->name }}</option>@endforeach
                </select></div>
                <div><label>Teacher</label><select name="teacher_user_id" required>
                    @foreach($teachers as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->username }})</option>@endforeach
                </select></div>
                <div><label>Assignment type</label><select name="assignment_role">
                    <option value="lead">Lead teacher</option><option value="assistant">Assistant</option><option value="clinical">Clinical instructor</option>
                </select></div>
            </div>
            <p><button>Assign teacher</button></p>
        </form>

        <div class="table-wrap"><table>
            <tr><th>Offering</th><th>Subject</th><th>Semester</th><th>Teachers</th></tr>
            @foreach($offerings as $item)
                <tr>
                    <td>{{ $item->offering_code }}</td>
                    <td>{{ $item->subject->name }}</td>
                    <td>{{ $item->term->program->name }} — Sem {{ $item->term->semester_number }}</td>
                    <td>@forelse($item->teachers as $teacher)<span class="tag">{{ $teacher->name }} ({{ $teacher->pivot->assignment_role }})</span>@empty—@endforelse</td>
                </tr>
            @endforeach
        </table></div>
    </section>

    <section class="card" id="enrollment">
        <h2>8. Enroll a student in a semester</h2>
        <form method="POST" action="{{ route('tenant.admin.academics.enrollments.store') }}">
            @csrf
            <div class="grid">
                <div><label>Student</label><select name="student_id" required>
                    @foreach($students as $item)<option value="{{ $item->id }}">{{ $item->user->name }} — {{ $item->user->username }}</option>@endforeach
                </select></div>
                <div><label>Academic semester</label><select name="academic_term_id" required>
                    @foreach($terms as $item)<option value="{{ $item->id }}">{{ $item->program->name }} — {{ $item->session->name }} — Sem {{ $item->semester_number }}</option>@endforeach
                </select></div>
                <div><label>Student cohort</label><select name="cohort_id" required>
                    @foreach($cohorts as $item)<option value="{{ $item->id }}">{{ $item->name }} — {{ $item->program->name }}</option>@endforeach
                </select></div>
            </div>
            <p class="muted">A student can have a separate enrollment record for every semester, preserving their academic history.</p>
            <button>Enroll student</button>
        </form>
    </section>
</main>
</body>
</html>
