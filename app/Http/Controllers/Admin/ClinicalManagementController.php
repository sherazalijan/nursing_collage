<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicalAttendanceRecord;
use App\Models\ClinicalCompetency;
use App\Models\ClinicalLogEntry;
use App\Models\ClinicalRotation;
use App\Models\ClinicalRotationSession;
use App\Models\Cohort;
use App\Models\CourseOffering;
use App\Models\HospitalPreceptor;
use App\Models\HospitalSite;
use App\Models\HospitalWard;
use App\Models\Student;
use App\Models\StudentCompetencyAssessment;
use App\Models\StudentEnrollment;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalManagementController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('tenant')->user();
        $selectedTermId = $request->integer('academic_term_id') ?: null;
        $academicTerms = \App\Models\AcademicTerm::with(['program', 'session'])
            ->orderBy('program_id')
            ->orderBy('semester_number')
            ->get();

        $groupRotationsBySemester = function ($rotations) {
            return $rotations
                ->sortBy(fn ($r) => sprintf(
                    '%05d-%05d-%s',
                    (int) ($r->offering?->term?->program_id ?? 0),
                    (int) ($r->offering?->term?->semester_number ?? 9999),
                    (string) ($r->code ?? '')
                ))
                ->groupBy(fn ($r) => (string) ($r->offering?->academic_term_id ?? '0'))
                ->map(function ($group) {
                    $first = $group->first();
                    $term = $first?->offering?->term;
                    $label = $term
                        ? (($term->program?->code ?? $term->program?->name ?? 'Program').' · Semester '.$term->semester_number.($term->session ? ' ('.$term->session->name.')' : ''))
                        : 'General / Unassigned Semester';

                    return [
                        'term' => $term,
                        'label' => $label,
                        'rotations' => $group->values(),
                    ];
                })
                ->values();
        };

        // College administrators and clinical/hospital coordinators manage college-wide placements.
        if ($user->hasRole('college_admin') || $user->hasRole('hospital_coordinator')) {
            $rotationsQuery = ClinicalRotation::with([
                'site', 'ward', 'cohort', 'offering.subject', 'offering.term.program', 'offering.term.session',
                'students.user', 'sessions',
            ])->latest();

            if ($selectedTermId) {
                $rotationsQuery->whereHas('offering', fn ($q) => $q->where('academic_term_id', $selectedTermId));
            }

            $rotations = $rotationsQuery->get();

            return view('admin.clinical.index', [
                'sites' => HospitalSite::with('wards')->orderBy('name')->get(),
                'wards' => HospitalWard::with('site')->orderBy('name')->get(),
                'preceptors' => HospitalPreceptor::with('site', 'ward')->get(),
                'rotations' => $rotations,
                'rotationsBySemester' => $groupRotationsBySemester($rotations),
                'academicTerms' => $academicTerms,
                'selectedTermId' => $selectedTermId,
                'offerings' => CourseOffering::with('subject', 'term.program')->get(),
                'cohorts' => Cohort::with('program')->get(),
                'students' => Student::with('user', 'cohort')->get(),
                'instructors' => TenantUser::where('status', 'active')
                    ->whereHas('roles', fn ($q) => $q->whereIn('slug', [
                        'clinical_instructor', 'teacher',
                    ]))->get(),
                'competencies' => ClinicalCompetency::orderBy('category')
                    ->orderBy('name')->get(),
                'logs' => ClinicalLogEntry::with([
                    'student.user', 'rotation', 'session',
                ])->latest()->limit(50)->get(),
            ]);
        }

        // A clinical instructor only sees rotations with sessions
        // explicitly assigned to their authenticated user account.
        abort_unless(
            $user->hasRole('clinical_instructor'),
            403,
            'Clinical access requires an explicit instructor assignment.'
        );

        $rotationIds = ClinicalRotationSession::query()
            ->where('instructor_user_id', $user->id)
            ->select('clinical_rotation_id')
            ->distinct()
            ->pluck('clinical_rotation_id');

        $rotationsQuery = ClinicalRotation::with([
            'site',
            'ward',
            'cohort',
            'offering.subject',
            'offering.term.program',
            'offering.term.session',
            'students.user',
            'sessions' => fn ($query) => $query->where('instructor_user_id', $user->id),
        ])
            ->whereIn('id', $rotationIds)
            ->latest();

        if ($selectedTermId) {
            $rotationsQuery->whereHas('offering', fn ($q) => $q->where('academic_term_id', $selectedTermId));
        }

        $rotations = $rotationsQuery->get();

        $siteIds = $rotations->pluck('hospital_site_id')->unique()->values();
        $wardIds = $rotations->pluck('hospital_ward_id')->unique()->values();

        $studentIds = DB::connection('tenant')
            ->table('clinical_rotation_students')
            ->whereIn('clinical_rotation_id', $rotationIds)
            ->where('status', 'active')
            ->pluck('student_id')
            ->unique()
            ->values();

        return view('admin.clinical.index', [
            'sites' => HospitalSite::with([
                'wards' => fn ($query) => $query->whereIn('id', $wardIds),
            ])->whereIn('id', $siteIds)->orderBy('name')->get(),

            'wards' => HospitalWard::with('site')
                ->whereIn('id', $wardIds)->orderBy('name')->get(),

            'preceptors' => HospitalPreceptor::with('site', 'ward')
                ->whereIn('hospital_site_id', $siteIds)
                ->where(function ($query) use ($wardIds) {
                    $query->whereNull('hospital_ward_id')
                        ->orWhereIn('hospital_ward_id', $wardIds);
                })->get(),

            'rotations' => $rotations,
            'rotationsBySemester' => $groupRotationsBySemester($rotations),
            'academicTerms' => $academicTerms,
            'selectedTermId' => $selectedTermId,

            'offerings' => CourseOffering::with('subject', 'term.program')
                ->whereIn('id', $rotations->pluck('course_offering_id'))
                ->get(),

            'cohorts' => Cohort::with('program')
                ->whereIn('id', $rotations->pluck('cohort_id'))
                ->get(),

            'students' => Student::with('user', 'cohort')
                ->whereIn('id', $studentIds)->get(),

            'instructors' => TenantUser::whereKey($user->id)->get(),

            'competencies' => ClinicalCompetency::where('status', 'active')
                ->orderBy('category')->orderBy('name')->get(),

            'logs' => ClinicalLogEntry::with([
                'student.user', 'rotation', 'session',
            ])->whereIn('clinical_rotation_id', $rotationIds)
                ->latest()->limit(50)->get(),
        ]);
    }

    public function storeSite(Request $request)
    {
        $this->authorizeClinicalAdmin();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:tenant.hospital_sites,code'],
            'name' => ['required', 'string', 'max:190'],
            'address' => ['nullable', 'string', 'max:2000'],
            'contact_person' => ['nullable', 'string', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        HospitalSite::create($data);

        return back()->with('status', 'Hospital affiliation added.');
    }

    public function storeWard(Request $request)
    {
        $this->authorizeClinicalAdmin();

        $data = $request->validate([
            'hospital_site_id' => ['required', 'exists:tenant.hospital_sites,id'],
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:190'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'specialty' => ['nullable', 'string', 'max:150'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));

        HospitalWard::create($data);

        return back()->with('status', 'Hospital ward added.');
    }

    public function storePreceptor(Request $request)
    {
        $this->authorizeClinicalAdmin();

        $data = $request->validate([
            'hospital_site_id' => ['required', 'exists:tenant.hospital_sites,id'],
            'hospital_ward_id' => ['nullable', 'exists:tenant.hospital_wards,id'],
            'name' => ['required', 'string', 'max:190'],
            'designation' => ['nullable', 'string', 'max:150'],
            'qualification' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'registration_number' => ['nullable', 'string', 'max:100'],
        ]);

        if (! empty($data['hospital_ward_id'])) {
            $ward = HospitalWard::findOrFail($data['hospital_ward_id']);
            if ((int) $ward->hospital_site_id !== (int) $data['hospital_site_id']) {
                throw ValidationException::withMessages([
                    'hospital_ward_id' => 'Selected ward belongs to another hospital.',
                ]);
            }
        }

        HospitalPreceptor::create($data);

        return back()->with('status', 'Clinical preceptor registered.');
    }

    public function storeRotation(Request $request)
    {
        $this->authorizeClinicalAdmin();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:tenant.clinical_rotations,code'],
            'course_offering_id' => ['required', 'exists:tenant.course_offerings,id'],
            'cohort_id' => ['required', 'exists:tenant.cohorts,id'],
            'hospital_site_id' => ['required', 'exists:tenant.hospital_sites,id'],
            'hospital_ward_id' => ['required', 'exists:tenant.hospital_wards,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'max_students' => ['required', 'integer', 'min:1'],
            'required_hours' => ['required', 'numeric', 'min:0', 'max:10000'],
            'objectives' => ['nullable', 'string', 'max:2000'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'distinct', 'exists:tenant.students,id'],
        ]);

        $offering = CourseOffering::with('term')->findOrFail($data['course_offering_id']);
        $cohort = Cohort::findOrFail($data['cohort_id']);
        $site = HospitalSite::findOrFail($data['hospital_site_id']);
        $ward = HospitalWard::findOrFail($data['hospital_ward_id']);

        if ($offering->term->program_id !== $cohort->program_id) {
            throw ValidationException::withMessages([
                'cohort_id' => 'Cohort and course program do not match.',
            ]);
        }

        if ((int) $ward->hospital_site_id !== (int) $site->id) {
            throw ValidationException::withMessages([
                'hospital_ward_id' => 'Selected ward belongs to another hospital.',
            ]);
        }

        if ($site->status !== 'active' || $ward->status !== 'active') {
            throw ValidationException::withMessages([
                'hospital_site_id' => 'Hospital and ward must both be active.',
            ]);
        }

        if (count($data['student_ids']) > $ward->capacity ||
            count($data['student_ids']) > $data['max_students']) {
            throw ValidationException::withMessages([
                'student_ids' => 'Student count exceeds the available placement capacity.',
            ]);
        }

        foreach ($data['student_ids'] as $studentId) {
            $student = Student::findOrFail($studentId);

            if ((int) $student->cohort_id !== (int) $cohort->id) {
                throw ValidationException::withMessages([
                    'student_ids' => "Student {$student->user->name} does not belong to this cohort.",
                ]);
            }

            $enrolled = StudentEnrollment::where(
                'student_id', $studentId
            )->where('academic_term_id', $offering->academic_term_id)
                ->where('status', 'enrolled')->exists();

            if (! $enrolled) {
                throw ValidationException::withMessages([
                    'student_ids' => "Student {$student->user->name} is not enrolled in this academic term.",
                ]);
            }

            $overlap = DB::connection('tenant')
                ->table('clinical_rotation_students as existing')
                ->join('clinical_rotations as rotations',
                    'rotations.id', '=', 'existing.clinical_rotation_id')
                ->where('existing.student_id', $studentId)
                ->whereIn('rotations.status', ['planned', 'active'])
                ->whereDate('rotations.starts_on', '<=', $data['ends_on'])
                ->whereDate('rotations.ends_on', '>=', $data['starts_on'])
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'student_ids' => "Student {$student->user->name} already has an overlapping clinical rotation.",
                ]);
            }
        }

        DB::connection('tenant')->transaction(function () use ($data) {
            $rotation = ClinicalRotation::create([
                'code' => strtoupper(trim($data['code'])),
                'course_offering_id' => $data['course_offering_id'],
                'cohort_id' => $data['cohort_id'],
                'hospital_site_id' => $data['hospital_site_id'],
                'hospital_ward_id' => $data['hospital_ward_id'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'max_students' => $data['max_students'],
                'required_hours' => $data['required_hours'],
                'objectives' => $data['objectives'] ?? null,
                'status' => 'planned',
            ]);

            foreach ($data['student_ids'] as $studentId) {
                $rotation->students()->attach($studentId, [
                    'assigned_at' => now(),
                    'status' => 'active',
                ]);
            }
        });

        return back()->with('status', 'Clinical rotation created and students allocated.');
    }

    public function storeSession(Request $request)
    {
        $this->authorizeClinicalAdmin();

        $data = $request->validate([
            'clinical_rotation_id' => ['required', 'exists:tenant.clinical_rotations,id'],
            'session_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'instructor_user_id' => ['nullable', 'exists:tenant.users,id'],
            'preceptor_id' => ['nullable', 'exists:tenant.hospital_preceptors,id'],
        ]);

        $rotation = ClinicalRotation::findOrFail($data['clinical_rotation_id']);

        if ($data['session_date'] < $rotation->starts_on->format('Y-m-d') ||
            $data['session_date'] > $rotation->ends_on->format('Y-m-d')) {
            throw ValidationException::withMessages([
                'session_date' => 'Session date must fall within the rotation period.',
            ]);
        }

        if (! empty($data['instructor_user_id'])) {
            $instructor = TenantUser::whereKey($data['instructor_user_id'])
                ->where('status', 'active')
                ->whereHas('roles', fn ($q) => $q->whereIn('slug', [
                    'teacher', 'clinical_instructor',
                ]))->first();

            if (! $instructor) {
                throw ValidationException::withMessages([
                    'instructor_user_id' => 'Select a valid clinical instructor.',
                ]);
            }
        }

        if (! empty($data['preceptor_id'])) {
            $preceptor = HospitalPreceptor::findOrFail($data['preceptor_id']);
            if ((int) $preceptor->hospital_site_id !== (int) $rotation->hospital_site_id) {
                throw ValidationException::withMessages([
                    'preceptor_id' => 'Preceptor does not belong to this hospital.',
                ]);
            }
        }

        $conflict = ClinicalRotationSession::query()
            ->whereDate('session_date', $data['session_date'])
            ->where('starts_at', '<', $data['ends_at'])
            ->where('ends_at', '>', $data['starts_at'])
            ->whereHas('rotation', function ($q) use ($rotation, $data) {
                $q->where(function ($inner) use ($rotation, $data) {
                    $inner->where('hospital_ward_id', $rotation->hospital_ward_id);

                    if (! empty($data['instructor_user_id'])) {
                        $inner->orWhereHas('sessions', fn ($s) => $s->where('instructor_user_id', $data['instructor_user_id'])
                        );
                    }
                });
            })->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'session_date' => 'Ward or instructor has a scheduling conflict.',
            ]);
        }

        ClinicalRotationSession::create([
            ...$data,
            'status' => 'scheduled',
        ]);

        $rotation->update(['status' => 'active']);

        return back()->with('status', 'Clinical shift scheduled.');
    }

    public function storeCompetency(Request $request)
    {
        $this->authorizeClinicalAdmin();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:tenant.clinical_competencies,code'],
            'name' => ['required', 'string', 'max:190'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        ClinicalCompetency::create([
            ...$data,
            'code' => strtoupper(trim($data['code'])),
        ]);

        return back()->with('status', 'Clinical competency created.');
    }

    public function assessCompetency(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:tenant.students,id'],
            'clinical_rotation_id' => ['required', 'exists:tenant.clinical_rotations,id'],
            'competency_id' => ['required', 'exists:tenant.clinical_competencies,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'evidence_summary' => ['required', 'string', 'max:2000'],
            'status' => ['required', 'in:needs_practice,competent'],
        ]);

        $rotation = ClinicalRotation::findOrFail($data['clinical_rotation_id']);

        $this->authorizeClinicalRotation($rotation);

        abort_unless(
            $rotation->students()
                ->where('students.id', $data['student_id'])
                ->wherePivot('status', 'active')
                ->exists(),
            403,
            'Student is not actively assigned to this rotation.'
        );

        $user = Auth::guard('tenant')->user();

        StudentCompetencyAssessment::create([
            ...$data,
            'assessor_user_id' => $user->id,
            'signed_off_by' => $data['status'] === 'competent' ? $user->id : null,
            'signed_off_at' => $data['status'] === 'competent' ? now() : null,
        ]);

        return back()->with('status', 'Competency assessment saved.');
    }

    public function attendance(Request $request, int $sessionId)
    {
        $session = ClinicalRotationSession::with([
            'rotation.students.user',
        ])->findOrFail($sessionId);

        $user = Auth::guard('tenant')->user();

        $this->authorizeClinicalSession($session);

        return view('admin.clinical.attendance', compact('session'));
    }

    public function saveAttendance(Request $request, int $sessionId)
    {
        $session = ClinicalRotationSession::with('rotation')->findOrFail($sessionId);
        $user = Auth::guard('tenant')->user();

        $this->authorizeClinicalSession($session);

        $data = $request->validate([
            'records' => ['required', 'array'],
            'records.*' => ['required', 'in:present,late,absent,excused'],
        ]);

        $expected = $session->rotation->students()
            ->wherePivot('status', 'active')
            ->pluck('students.id')
            ->map(fn ($id) => (string) $id)->sort()->values()->all();

        $provided = collect(array_keys($data['records']))
            ->map(fn ($id) => (string) $id)->sort()->values()->all();

        if ($expected !== $provided) {
            throw ValidationException::withMessages([
                'records' => 'Attendance list does not match rotation assignments.',
            ]);
        }

        DB::connection('tenant')->transaction(function () use ($data, $session, $user) {
            // Recheck active rotation assignments while locking their rows.
            $currentStudentIds = DB::connection('tenant')
                ->table('clinical_rotation_students')
                ->where('clinical_rotation_id', $session->clinical_rotation_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->pluck('student_id')
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            $submittedStudentIds = collect(array_keys($data['records']))
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            if ($currentStudentIds !== $submittedStudentIds) {
                throw ValidationException::withMessages([
                    'records' => 'Clinical rotation assignments changed. Reload attendance before submitting.',
                ]);
            }

            foreach ($data['records'] as $studentId => $status) {
                ClinicalAttendanceRecord::updateOrCreate(
                    [
                        'clinical_rotation_session_id' => $session->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'status' => $status,
                        'check_in' => in_array($status, ['present', 'late']) ? now()->format('H:i:s') : null,
                        'recorded_by' => $user->id,
                    ]
                );
            }
        });

        return back()->with('status', 'Clinical attendance saved.');
    }

    public function reviewLog(Request $request, int $logId)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'supervisor_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $log = ClinicalLogEntry::findOrFail($logId);
        $user = Auth::guard('tenant')->user();

        $rotation = ClinicalRotation::findOrFail($log->clinical_rotation_id);
        $this->authorizeClinicalRotation($rotation);

        // When a log references a specific session, its instructor must
        // also be the authenticated instructor reviewing that log.
        if ($log->clinical_rotation_session_id) {
            $session = ClinicalRotationSession::query()
                ->whereKey($log->clinical_rotation_session_id)
                ->where('clinical_rotation_id', $rotation->id)
                ->firstOrFail();

            $this->authorizeClinicalSession($session);
        }

        $log->update([
            'status' => $data['decision'],
            'supervisor_feedback' => $data['supervisor_feedback'] ?? null,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('status', 'Clinical log reviewed.');
    }

    private function authorizeClinicalAdmin(): void
    {
        $user = Auth::guard('tenant')->user();

        abort_unless(
            $user && ($user->hasRole('college_admin') || $user->hasRole('hospital_coordinator')),
            403,
            'Only a college administrator or hospital coordinator can manage clinical infrastructure.'
        );
    }

    private function authorizeClinicalRotation(ClinicalRotation $rotation): void
    {
        $user = Auth::guard('tenant')->user();

        if ($user && ($user->hasRole('college_admin') || $user->hasRole('hospital_coordinator'))) {
            return;
        }

        abort_unless(
            $user && $user->hasRole('clinical_instructor'),
            403,
            'Clinical instructor access is required.'
        );

        $assigned = DB::connection('tenant')
            ->table('clinical_rotation_sessions')
            ->where('clinical_rotation_id', $rotation->id)
            ->where('instructor_user_id', $user->id)
            ->exists();

        abort_unless(
            $assigned,
            403,
            'You are not assigned to this clinical rotation.'
        );
    }

    private function authorizeClinicalSession(ClinicalRotationSession $session): void
    {
        $user = Auth::guard('tenant')->user();

        if ($user && ($user->hasRole('college_admin') || $user->hasRole('hospital_coordinator'))) {
            return;
        }

        abort_unless(
            $user &&
            $user->hasRole('clinical_instructor') &&
            (int) $session->instructor_user_id === (int) $user->id,
            403,
            'You are not assigned to this clinical session.'
        );
    }
}
