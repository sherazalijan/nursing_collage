<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\BiometricDevice;
use App\Models\BiometricPunchLog;
use App\Models\CourseOffering;
use App\Models\StudentEnrollment;
use App\Models\Student;
use App\Models\Cohort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('tenant')->user();
        $admin = $user->hasRole('college_admin');
        $selectedTermId = $request->integer('academic_term_id') ?: null;

        $terms = AcademicTerm::with(['program', 'session'])
            ->orderBy('program_id')
            ->orderBy('semester_number')
            ->get();

        $offerings = CourseOffering::with(['subject', 'term.program'])
            ->when(! $admin, fn ($q) => $q->whereHas('teachers', fn ($t) =>
                $t->where('users.id', $user->id)
            ))
            ->when($selectedTermId, fn ($q) => $q->where('academic_term_id', $selectedTermId))
            ->get();

        $sessions = AttendanceSession::with([
            'offering.subject',
            'offering.term.program',
            'offering.term.session',
            'cohort',
        ])
            ->withCount('records')
            ->when(! $admin, fn ($q) => $q->whereHas('offering.teachers', fn ($t) =>
                $t->where('users.id', $user->id)
            ))
            ->when($selectedTermId, fn ($q) => $q->whereHas('offering', fn ($oq) =>
                $oq->where('academic_term_id', $selectedTermId)
            ))
            ->latest('attendance_date')
            ->latest('id')
            ->limit(100)
            ->get();

        $sessionsBySemester = $sessions->groupBy(function ($session) {
            $term = $session->offering?->term;
            if (! $term) {
                return 'Other / General';
            }
            $prog = $term->program?->code ?? $term->program?->name ?? 'Program';
            $sessName = $term->session?->name ? " ({$term->session->name})" : '';

            return "{$prog} · Semester {$term->semester_number}{$sessName}";
        });

        return view('admin.attendance.index', compact(
            'offerings',
            'sessions',
            'sessionsBySemester',
            'terms',
            'selectedTermId'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_offering_id' => ['required', 'exists:tenant.course_offerings,id'],
            'academic_class_id' => ['nullable', 'integer', 'exists:tenant.academic_classes,id'],
            'cohort_id' => ['nullable', 'exists:tenant.cohorts,id'],
            'title' => ['nullable', 'string', 'max:190'],
            'session_type' => ['nullable', 'in:lecture,practical,clinical,lab,other'],
            'attendance_date' => ['nullable', 'date'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'ends_at' => ['nullable', 'date_format:H:i'],
            'late_after_minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
        ]);

        $offering = CourseOffering::with(['term', 'subject'])->findOrFail($data['course_offering_id']);
        $this->authorizeOffering($offering);

        if (! empty($data['cohort_id'])) {
            $cohort = Cohort::findOrFail($data['cohort_id']);
            abort_unless((int) $cohort->program_id === (int) $offering->term->program_id, 422);
        }

        $date = $data['attendance_date'] ?? now()->toDateString();
        $startsAt = ! empty($data['starts_at']) ? $data['starts_at'] : now()->format('H:i');
        if (! empty($data['ends_at'])) {
            $endsAt = $data['ends_at'];
            abort_if($endsAt <= $startsAt, 422, 'End time must be after start time.');
        } else {
            $plusHour = now()->addHour();
            $endsAt = $plusHour->isSameDay(now()) ? $plusHour->format('H:i') : '23:59';
            if ($endsAt <= $startsAt) {
                $startsAt = '22:00';
                $endsAt = '23:00';
            }
        }

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            $title = ($offering->subject?->name ?? 'Class') . ' — ' . \Carbon\Carbon::parse($date)->format('d M');
        }

        $session = AttendanceSession::create([
            'course_offering_id' => $offering->id,
            'academic_class_id' => $data['academic_class_id'] ?? null,
            'cohort_id' => $data['cohort_id'] ?? null,
            'title' => $title,
            'session_type' => $data['session_type'] ?? 'lecture',
            'attendance_date' => $date,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'late_after_minutes' => $data['late_after_minutes'] ?? 15,
            'status' => 'open',
            'created_by' => Auth::guard('tenant')->id(),
        ]);

        $bioSynced = BiometricAttendanceController::syncSessionFromBiometricLogs($session);

        $msg = 'Attendance ready — tap P / A switches, use QR code, or sync biometric punches.';
        if ($bioSynced > 0) {
            $msg = "Attendance started — auto-synced {$bioSynced} student(s) from biometric gate punches.";
        }

        return redirect()
            ->route('tenant.attendance.show', $session->id)
            ->with('status', $msg);
    }

    public function show(int $id)
    {
        $session = AttendanceSession::with(['offering.subject', 'offering.term'])
            ->findOrFail($id);

        $this->authorizeOffering($session->offering);

        $students = $this->enrolledStudents($session);
        $records = $session->records()->with('student.user')->get()->keyBy('student_id');

        return view('admin.attendance.show', [
            'attendanceSession' => $session,
            'students' => $students,
            'records' => $records,
        ]);
    }

    public function rotateQr(int $id)
    {
        $session = AttendanceSession::with('offering')->findOrFail($id);
        $this->authorizeOffering($session->offering);

        abort_if($session->status !== 'open', 409, 'Attendance is closed.');

        $token = Str::random(64);

        $session->update([
            'qr_token_hash' => hash('sha256', $token),
            'qr_expires_at' => now()->addSeconds(15),
            'qr_version' => $session->qr_version + 1,
        ]);

        return response()->json([
            'scan_url' => route('tenant.attendance.scan', [
                'attendanceSession' => $session->id,
                'token' => $token,
            ]),
            'valid_for_seconds' => 15,
        ]);
    }

    public function manual(Request $request, int $id)
    {
        $session = AttendanceSession::with('offering')->findOrFail($id);
        $this->authorizeOffering($session->offering);

        abort_if($session->status !== 'open', 409);

        $data = $request->validate([
            'records' => ['required', 'array'],
            'records.*' => ['required', 'in:present,late,absent,excused'],
            'remarks' => ['nullable', 'array'],
            'remarks.*' => ['nullable', 'string', 'max:1000'],
            'after_save' => ['nullable', 'in:stay,close'],
        ]);

        $students = $this->enrolledStudents($session);
        $expected = $students->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
        $provided = collect(array_keys($data['records']))
            ->map(fn ($id) => (string) $id)->sort()->values()->all();

        if ($expected !== $provided) {
            throw ValidationException::withMessages([
                'records' => 'Student list does not match course enrollment.',
            ]);
        }

        DB::connection('tenant')->transaction(function () use ($data, $session) {
            // Recheck and lock current enrollment before recording attendance.
            if ($session->academic_class_id) {
                $currentStudentIds = DB::connection('tenant')
                    ->table('academic_class_memberships')
                    ->where('academic_class_id', $session->academic_class_id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->pluck('student_id')
                    ->map(fn ($id) => (string) $id)
                    ->sort()->values()->all();
            } else {
                $enrollmentQuery = DB::connection('tenant')
                    ->table('student_enrollments')
                    ->where('academic_term_id', $session->offering->academic_term_id)
                    ->whereIn('status', ['enrolled', 'active']);

                $cohortId = $session->cohort_id ?: $session->offering->cohort_id;

                if ($cohortId) {
                    $enrollmentQuery->whereIn(
                        'student_id',
                        DB::connection('tenant')->table('students')
                            ->select('id')->where('cohort_id', $cohortId)
                    );
                }

                $currentStudentIds = $enrollmentQuery->lockForUpdate()
                    ->pluck('student_id')
                    ->map(fn ($id) => (string) $id)
                    ->sort()->values()->all();
            }

            $submittedStudentIds = collect(array_keys($data['records']))
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            abort_unless(
                $currentStudentIds === $submittedStudentIds,
                409,
                'Course enrollment changed. Reload attendance before submitting.'
            );

            foreach ($data['records'] as $studentId => $status) {
                $existing = AttendanceRecord::query()
                    ->where('attendance_session_id', $session->id)
                    ->where('student_id', $studentId)
                    ->first();

                $preserveMethod = $existing
                    && $existing->status === $status
                    && in_array($existing->method, ['qr', 'biometric'], true);

                AttendanceRecord::updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'status' => $status,
                        'method' => $preserveMethod ? $existing->method : 'manual',
                        'biometric_device_id' => $preserveMethod ? $existing->biometric_device_id : null,
                        'recorded_by' => Auth::guard('tenant')->id(),
                        'check_in_at' => $preserveMethod
                            ? $existing->check_in_at
                            : (in_array($status, ['present', 'late']) ? now() : null),
                        'remarks' => $data['remarks'][$studentId] ?? ($preserveMethod ? $existing->remarks : null),
                    ]
                );
            }

            if (($data['after_save'] ?? 'stay') === 'close') {
                $session->update([
                    'status' => 'closed',
                    'qr_token_hash' => null,
                    'qr_expires_at' => null,
                ]);
            }
        });

        $counts = collect($data['records'])->countBy();
        $pCount = $counts->get('present', 0);
        $lCount = $counts->get('late', 0);
        $aCount = $counts->get('absent', 0);

        $closedNote = ($data['after_save'] ?? 'stay') === 'close' ? ' Session closed.' : '';

        return back()->with(
            'status',
            "Attendance saved & uploaded directly ({$pCount} Present, {$lCount} Late, {$aCount} Absent) — live in semester reports.{$closedNote}"
        );
    }

    public function syncBiometric(int $id)
    {
        $session = AttendanceSession::with('offering')->findOrFail($id);
        $this->authorizeOffering($session->offering);

        abort_if($session->status !== 'open', 409, 'Attendance session is closed.');

        $synced = BiometricAttendanceController::syncSessionFromBiometricLogs($session);

        return back()->with(
            'status',
            $synced > 0
                ? "Synced {$synced} student(s) from biometric device punches."
                : 'No new student biometric punches found for this session date.'
        );
    }

    public function biometric(Request $request)
    {
        $devices = BiometricDevice::withCount('punchLogs')->latest()->get();
        $recentStudentPunches = BiometricPunchLog::with(['student.user', 'student.identifiers', 'device'])
            ->where(fn ($q) => $q->whereNotNull('student_id')->orWhereNull('staff_profile_id'))
            ->latest('punched_at')
            ->take(50)
            ->get();

        $studentsWithoutBiometric = Student::with(['user', 'identifiers', 'cohort'])
            ->whereNull('biometric_id')
            ->where('academic_status', 'active')
            ->orderBy('id')
            ->get();

        $studentsWithBiometric = Student::with(['user', 'identifiers', 'cohort'])
            ->whereNotNull('biometric_id')
            ->where('academic_status', 'active')
            ->orderBy('biometric_id')
            ->get();

        return view('admin.attendance.biometric', [
            'college' => $request->attributes->get('tenant'),
            'devices' => $devices,
            'recentStudentPunches' => $recentStudentPunches,
            'studentsWithoutBiometric' => $studentsWithoutBiometric,
            'studentsWithBiometric' => $studentsWithBiometric,
        ]);
    }

    public function close(int $id)
    {
        $session = AttendanceSession::with('offering')->findOrFail($id);
        $this->authorizeOffering($session->offering);

        $session->update([
            'status' => 'closed',
            'qr_token_hash' => null,
            'qr_expires_at' => null,
        ]);

        return back()->with('status', 'Attendance session closed.');
    }

    private function authorizeOffering(CourseOffering $offering): void
    {
        $user = Auth::guard('tenant')->user();

        if ($user->hasRole('college_admin')) {
            return;
        }

        $assigned = DB::connection('tenant')->table('teacher_assignments')
            ->where('course_offering_id', $offering->id)
            ->where('teacher_user_id', $user->id)
            ->exists();

        abort_unless($assigned, 403, 'You are not assigned to this course.');
    }

    public static function enrolledStudentsForSession(AttendanceSession $session)
    {
        if ($session->academic_class_id) {
            $ids = DB::connection('tenant')
                ->table('academic_class_memberships')
                ->where('academic_class_id', $session->academic_class_id)
                ->where('status', 'active')
                ->pluck('student_id');

            return Student::with(['user', 'identifiers'])->whereIn('id', $ids)->get();
        }

        $query = StudentEnrollment::with(['student.user', 'student.identifiers'])
            ->where('academic_term_id', $session->offering->academic_term_id)
            ->whereIn('status', ['enrolled', 'active']);

        $cohortId = $session->cohort_id ?? $session->offering->cohort_id;

        if ($cohortId) {
            $query->whereHas('student', fn ($q) =>
                $q->where('cohort_id', $cohortId)
            );
        }

        return $query->get()->pluck('student')->filter()->values();
    }

    private function enrolledStudents(AttendanceSession $session)
    {
        return self::enrolledStudentsForSession($session);
    }
}
