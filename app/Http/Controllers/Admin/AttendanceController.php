<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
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
    public function index()
    {
        $user = Auth::guard('tenant')->user();
        $admin = $user->hasRole('college_admin');

        $offerings = CourseOffering::with(['subject', 'term.program'])
            ->when(!$admin, fn ($q) => $q->whereHas('teachers', fn ($t) =>
                $t->where('users.id', $user->id)
            ))->get();

        $sessions = AttendanceSession::with(['offering.subject', 'cohort'])
            ->when(!$admin, fn ($q) => $q->whereHas('offering.teachers', fn ($t) =>
                $t->where('users.id', $user->id)
            ))->latest()->limit(50)->get();

        return view('admin.attendance.index', compact('offerings', 'sessions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_offering_id' => ['required', 'exists:tenant.course_offerings,id'],
            'cohort_id' => ['nullable', 'exists:tenant.cohorts,id'],
            'title' => ['required', 'string', 'max:190'],
            'session_type' => ['required', 'in:lecture,practical,clinical,lab,other'],
            'attendance_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'late_after_minutes' => ['required', 'integer', 'min:0', 'max:180'],
        ]);

        $offering = CourseOffering::with('term')->findOrFail($data['course_offering_id']);
        $this->authorizeOffering($offering);

        if (!empty($data['cohort_id'])) {
            $cohort = Cohort::findOrFail($data['cohort_id']);
            abort_unless((int) $cohort->program_id === (int) $offering->term->program_id, 422);
        }

        AttendanceSession::create([
            ...$data,
            'status' => 'open',
            'created_by' => Auth::guard('tenant')->id(),
        ]);

        return back()->with('status', 'Attendance session created.');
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
                    ->where('status', 'enrolled');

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
                AttendanceRecord::updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'status' => $status,
                        'method' => 'manual',
                        'recorded_by' => Auth::guard('tenant')->id(),
                        'check_in_at' => in_array($status, ['present', 'late']) ? now() : null,
                        'remarks' => $data['remarks'][$studentId] ?? null,
                    ]
                );
            }
        });

        return back()->with('status', 'Manual attendance saved.');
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

    private function enrolledStudents(AttendanceSession $session)
    {
        if ($session->academic_class_id) {
            $ids = DB::connection('tenant')
                ->table('academic_class_memberships')
                ->where('academic_class_id', $session->academic_class_id)
                ->where('status', 'active')
                ->pluck('student_id');

            return Student::with('user')->whereIn('id', $ids)->get();
        }

        $query = StudentEnrollment::with(['student.user'])
            ->where('academic_term_id', $session->offering->academic_term_id)
            ->where('status', 'enrolled');

        $cohortId = $session->cohort_id ?? $session->offering->cohort_id;

        if ($cohortId) {
            $query->whereHas('student', fn ($q) =>
                $q->where('cohort_id', $cohortId)
            );
        }

        return $query->get()->pluck('student')->filter()->values();
    }
}
