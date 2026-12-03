<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\Cohort;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicManagementController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.academics.index', [
            'college' => $request->attributes->get('tenant'),
            'departments' => Department::orderBy('name')->get(),
            'programs' => Program::with('department')->orderBy('name')->get(),
            'sessions' => AcademicSession::orderByDesc('starts_on')->get(),
            'cohorts' => Cohort::with('program')->orderByDesc('starting_year')->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'terms' => AcademicTerm::with(['program', 'session'])
                ->orderByDesc('created_at')->get(),
            'classes' => AcademicClass::with(['program', 'cohort', 'term', 'classTeacher'])
                ->withCount(['memberships' => fn ($q) => $q->where('status', 'active')])
                ->orderBy('class_code')->get(),
            'offerings' => CourseOffering::with([
                'term.program', 'term.session', 'subject',
                'cohort', 'teachers',
            ])->latest()->get(),
            'teachers' => TenantUser::whereHas(
                'roles',
                fn ($query) => $query->whereIn('slug', [
                    'teacher', 'clinical_instructor',
                ])
            )->orderBy('name')->get(),
            'students' => Student::with(['user', 'cohort'])
                ->orderBy('id')->get(),
        ]);
    }

    public function department(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:tenant.departments,code'],
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        Department::create([
            ...$data,
            'code' => strtoupper(trim($data['code'])),
        ]);

        return $this->success('Department created.');
    }

    public function program(Request $request)
    {
        $data = $request->validate([
            'department_id' => ['nullable', 'exists:tenant.departments,id'],
            'code' => ['required', 'string', 'max:30', 'unique:tenant.programs,code'],
            'name' => ['required', 'string', 'max:190'],
            'award_title' => ['nullable', 'string', 'max:190'],
            'duration_semesters' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));

        Program::create($data);

        return $this->success('Program created.');
    }

    public function session(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:tenant.academic_sessions,name'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['nullable', 'boolean'],
        ]);

        DB::connection('tenant')->transaction(function () use ($data) {
            $current = (bool) ($data['is_current'] ?? false);

            if ($current) {
                AcademicSession::query()->update(['is_current' => false]);
            }

            AcademicSession::create([
                'name' => $data['name'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'status' => $current ? 'active' : 'planned',
                'is_current' => $current,
            ]);
        });

        return $this->success('Academic session created.');
    }

    public function cohort(Request $request)
    {
        $data = $request->validate([
            'program_id' => ['required', 'exists:tenant.programs,id'],
            'code' => ['required', 'string', 'max:50', 'unique:tenant.cohorts,code'],
            'name' => ['required', 'string', 'max:190'],
            'starting_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'expected_graduation_year' => [
                'nullable', 'integer',
                'gte:starting_year', 'max:2150',
            ],
        ]);

        $data['code'] = strtoupper(trim($data['code']));

        Cohort::create($data);

        return $this->success('Student cohort created.');
    }

    public function subject(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:tenant.subjects,code'],
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'credit_hours' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'theory_hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'practical_hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'clinical_hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'delivery_type' => ['required', 'in:theory,practical,clinical,mixed'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));

        Subject::create($data);

        return $this->success('Subject created.');
    }

    public function mapSubject(Request $request)
    {
        $data = $request->validate([
            'program_id' => ['required', 'exists:tenant.programs,id'],
            'subject_id' => ['required', 'exists:tenant.subjects,id'],
            'semester_number' => ['required', 'integer', 'min:1', 'max:20'],
            'is_required' => ['nullable', 'boolean'],
        ]);

        $program = Program::findOrFail($data['program_id']);

        if ($data['semester_number'] > $program->duration_semesters) {
            throw ValidationException::withMessages([
                'semester_number' => 'Semester exceeds the program duration.',
            ]);
        }

        $program->subjects()->syncWithoutDetaching([
            $data['subject_id'] => [
                'semester_number' => $data['semester_number'],
                'is_required' => $data['is_required'] ?? true,
            ],
        ]);

        $program->subjects()->updateExistingPivot($data['subject_id'], [
            'semester_number' => $data['semester_number'],
            'is_required' => $data['is_required'] ?? true,
        ]);

        return $this->success('Subject assigned to program semester.');
    }

    public function term(Request $request)
    {
        $data = $request->validate([
            'program_id' => ['required', 'exists:tenant.programs,id'],
            'academic_session_id' => [
                'required', 'exists:tenant.academic_sessions,id',
            ],
            'semester_number' => ['required', 'integer', 'min:1', 'max:20'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);

        $program = Program::findOrFail($data['program_id']);

        if ($data['semester_number'] > $program->duration_semesters) {
            throw ValidationException::withMessages([
                'semester_number' => 'Semester exceeds the program duration.',
            ]);
        }

        AcademicTerm::create([
            ...$data,
            'status' => 'planned',
        ]);

        return $this->success('Academic semester created.');
    }

    public function offering(Request $request)
    {
        $data = $request->validate([
            'offering_code' => [
                'required', 'string', 'max:60',
                'unique:tenant.course_offerings,offering_code',
            ],
            'academic_term_id' => [
                'required', 'exists:tenant.academic_terms,id',
            ],
            'subject_id' => ['required', 'exists:tenant.subjects,id'],
            'cohort_id' => ['nullable', 'exists:tenant.cohorts,id'],
            'section' => ['required', 'string', 'max:30'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $term = AcademicTerm::with('program')->findOrFail(
            $data['academic_term_id']
        );

        $subjectAssigned = DB::connection('tenant')
            ->table('program_subjects')
            ->where('program_id', $term->program_id)
            ->where('subject_id', $data['subject_id'])
            ->where('semester_number', $term->semester_number)
            ->exists();

        if (! $subjectAssigned) {
            throw ValidationException::withMessages([
                'subject_id' => 'This subject is not assigned to this program and semester.',
            ]);
        }

        if (! empty($data['cohort_id'])) {
            $cohort = Cohort::findOrFail($data['cohort_id']);

            if ((int) $cohort->program_id !== (int) $term->program_id) {
                throw ValidationException::withMessages([
                    'cohort_id' => 'The cohort does not belong to this program.',
                ]);
            }
        }

        $data['offering_code'] = strtoupper(trim($data['offering_code']));

        CourseOffering::create([
            ...$data,
            'status' => 'planned',
        ]);

        return $this->success('Course offering created.');
    }

    public function assignTeacher(Request $request)
    {
        $data = $request->validate([
            'course_offering_id' => [
                'required', 'exists:tenant.course_offerings,id',
            ],
            'teacher_user_id' => ['required', 'exists:tenant.users,id'],
            'assignment_role' => ['required', 'in:lead,assistant,clinical'],
        ]);

        $teacher = TenantUser::whereKey($data['teacher_user_id'])
            ->whereHas('roles', fn ($query) => $query->whereIn('slug', ['teacher', 'clinical_instructor'])
            )->first();

        if (! $teacher) {
            throw ValidationException::withMessages([
                'teacher_user_id' => 'Select an active teacher or clinical instructor.',
            ]);
        }

        TeacherAssignment::updateOrCreate(
            [
                'course_offering_id' => $data['course_offering_id'],
                'teacher_user_id' => $teacher->id,
            ],
            [
                'assignment_role' => $data['assignment_role'],
                'assigned_by' => auth('tenant')->id(),
            ]
        );

        return $this->success('Teacher assigned to course.');
    }

    public function enrollStudent(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:tenant.students,id'],
            'academic_term_id' => [
                'required', 'exists:tenant.academic_terms,id',
            ],
            'cohort_id' => ['required', 'exists:tenant.cohorts,id'],
        ]);

        DB::connection('tenant')->transaction(function () use ($data) {
            $student = Student::query()
                ->lockForUpdate()
                ->findOrFail($data['student_id']);

            $term = AcademicTerm::query()
                ->lockForUpdate()
                ->findOrFail($data['academic_term_id']);

            $cohort = Cohort::query()
                ->lockForUpdate()
                ->findOrFail($data['cohort_id']);

            if ((int) $cohort->program_id !== (int) $term->program_id) {
                throw ValidationException::withMessages([
                    'cohort_id' => 'The selected cohort does not belong to this semester program.',
                ]);
            }

            if ($student->program_id &&
                (int) $student->program_id !== (int) $term->program_id) {
                throw ValidationException::withMessages([
                    'student_id' => 'This student belongs to another program.',
                ]);
            }

            $existing = StudentEnrollment::query()
                ->where('student_id', $student->id)
                ->where('academic_term_id', $term->id)
                ->first();

            if ($existing && $existing->status !== 'enrolled') {
                throw ValidationException::withMessages([
                    'student_id' => 'This student already has an enrollment record for this semester with status: '.$existing->status.'.',
                ]);
            }

            $student->update([
                'program_id' => $term->program_id,
                'cohort_id' => $cohort->id,
                'program_name' => $term->program->name ?? $student->program_name,
                'cohort_name' => $cohort->name,
            ]);

            StudentEnrollment::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_term_id' => $term->id,
                ],
                [
                    'enrolled_at' => now()->toDateString(),
                    'status' => 'enrolled',
                ]
            );
        });

        return $this->success('Student enrolled in academic semester.');
    }

    public function quickSetup(Request $request)
    {
        $data = $request->validate([
            'program_code' => ['required', 'string', 'max:30'],
            'program_name' => ['required', 'string', 'max:190'],
            'duration_semesters' => ['required', 'integer', 'min:1', 'max:20'],
            'session_name' => ['required', 'string', 'max:100'],
            'starting_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester_number' => ['required', 'integer', 'min:1', 'max:20'],
            'sections' => ['required', 'string', 'max:60'],
            'class_capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $programCode = strtoupper(trim($data['program_code']));
        $year = (int) $data['starting_year'];
        $sem = (int) $data['semester_number'];
        $sections = collect(explode(',', $data['sections']))
            ->map(fn ($s) => strtoupper(trim($s)))
            ->filter()
            ->unique()
            ->values();

        if ($sections->isEmpty()) {
            $sections = collect(['A']);
        }

        $createdCount = 0;

        DB::connection('tenant')->transaction(function () use ($data, $programCode, $year, $sem, $sections, &$createdCount) {
            $dept = Department::firstOrCreate(
                ['code' => 'NURSING'],
                ['name' => 'Department of Nursing', 'status' => 'active']
            );

            $program = Program::firstOrCreate(
                ['code' => $programCode],
                [
                    'department_id' => $dept->id,
                    'name' => trim($data['program_name']),
                    'award_title' => trim($data['program_name']),
                    'duration_semesters' => (int) $data['duration_semesters'],
                    'status' => 'active',
                ]
            );

            $session = AcademicSession::where('name', trim($data['session_name']))->first();
            if (! $session) {
                AcademicSession::query()->update(['is_current' => false]);
                $session = AcademicSession::create([
                    'name' => trim($data['session_name']),
                    'starts_on' => "{$year}-01-01",
                    'ends_on' => ($year + 1) . '-12-31',
                    'status' => 'active',
                    'is_current' => true,
                ]);
            }

            $cohortCode = "{$programCode}-{$year}";
            $cohort = Cohort::firstOrCreate(
                ['code' => $cohortCode],
                [
                    'program_id' => $program->id,
                    'name' => "{$program->name} Batch {$year}",
                    'starting_year' => $year,
                    'expected_graduation_year' => $year + max(1, (int) ceil($data['duration_semesters'] / 2)),
                    'status' => 'active',
                ]
            );

            $term = AcademicTerm::firstOrCreate(
                [
                    'program_id' => $program->id,
                    'academic_session_id' => $session->id,
                    'semester_number' => $sem,
                ],
                [
                    'starts_on' => now()->toDateString(),
                    'ends_on' => now()->addMonths(6)->toDateString(),
                    'status' => 'active',
                ]
            );

            foreach ($sections as $section) {
                $classCode = "{$cohortCode}-S{$sem}-{$section}";
                $existing = AcademicClass::where('class_code', $classCode)->first();
                if (! $existing) {
                    AcademicClass::create([
                        'class_code' => $classCode,
                        'name' => "{$program->code} ({$year}) Sem {$sem} — Section {$section}",
                        'program_id' => $program->id,
                        'academic_term_id' => $term->id,
                        'cohort_id' => $cohort->id,
                        'section' => $section,
                        'capacity' => $data['class_capacity'] ?? 60,
                        'status' => 'active',
                        'created_by' => Auth::guard('tenant')->id(),
                    ]);
                    $createdCount++;
                }
            }
        });

        return $this->success("Express setup complete: {$programCode} ({$year}) Semester {$sem} with Section(s) " . $sections->implode(', ') . " is ready ({$createdCount} class(es) added).");
    }

    private function success(string $message)
    {
        return redirect()
            ->route('tenant.admin.academics.index')
            ->with('status', $message);
    }
}
