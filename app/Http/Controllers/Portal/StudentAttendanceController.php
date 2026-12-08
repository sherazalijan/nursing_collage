<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentAttendanceController extends Controller
{
    public function scan(Request $request, int $id, string $token)
    {
        $user = Auth::guard('tenant')->user();
        abort_unless($user->hasRole('student'), 403);

        $session = AttendanceSession::with('offering')->findOrFail($id);

        $this->verifyToken($session, $token);

        $student = Student::where('user_id', $user->id)->firstOrFail();
        $this->verifyEnrollment($session, $student);

        $existing = AttendanceRecord::where('attendance_session_id', $id)
            ->where('student_id', $student->id)->exists();

        $request->session()->put('qr_attendance_authorization', [
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'tenant_uuid' => $request->session()->get('tenant_uuid'),
            'token_hash' => hash('sha256', $token),
            'qr_version' => $session->qr_version,
            'expires_at' => now()->addMinutes(2)->timestamp,
        ]);

        return view('portal.attendance.scan', compact(
            'session', 'student', 'existing'
        ));
    }

    public function confirm(Request $request, int $id)
    {
        $user = Auth::guard('tenant')->user();
        abort_unless($user->hasRole('student'), 403);

        $session = AttendanceSession::with('offering')->findOrFail($id);
        $student = Student::where('user_id', $user->id)->firstOrFail();
        $authorization = $request->session()->get('qr_attendance_authorization');

        abort_unless(
            $authorization &&
            (int) $authorization['attendance_session_id'] === $id &&
            (int) $authorization['student_id'] === $student->id &&
            hash_equals(
                (string) $authorization['tenant_uuid'],
                (string) $request->session()->get('tenant_uuid')
            ) &&
            (int) $authorization['expires_at'] >= now()->timestamp &&
            $session->qr_expires_at &&
            $session->qr_expires_at->isFuture() &&
            hash_equals(
                $session->qr_token_hash ?? '',
                $authorization['token_hash']
            ) &&
            (int) $session->qr_version === (int) $authorization['qr_version'],
            403,
            'QR authorization expired. Scan the latest code again.'
        );

        abort_if($session->status !== 'open', 410);
        $this->verifyEnrollment($session, $student);

        if (AttendanceRecord::where('attendance_session_id', $id)
            ->where('student_id', $student->id)->exists()) {
            $request->session()->forget('qr_attendance_authorization');

            return redirect()->route('tenant.student.attendance')
                ->with('status', 'Your attendance was already recorded.');
        }

        $start = Carbon::parse(
            $session->attendance_date->format('Y-m-d').' '.$session->starts_at
        );

        $end = Carbon::parse(
            $session->attendance_date->format('Y-m-d').' '.$session->ends_at
        );

        abort_if(
            now()->lt($start->copy()->subMinutes(30)) || now()->gt($end),
            403,
            'Attendance check-in is outside the session time window.'
        );

        $status = now()->gt(
            $start->copy()->addMinutes($session->late_after_minutes)
        ) ? 'late' : 'present';

        DB::connection('tenant')->transaction(function () use (
            $session, $student, $status
        ) {
            AttendanceRecord::firstOrCreate(
                [
                    'attendance_session_id' => $session->id,
                    'student_id' => $student->id,
                ],
                [
                    'status' => $status,
                    'method' => 'qr',
                    'check_in_at' => now(),
                ]
            );
        });

        $request->session()->forget('qr_attendance_authorization');

        return redirect()->route('tenant.student.attendance')
            ->with('status', "Attendance recorded as {$status}.");
    }

    public function history(Request $request)
    {
        $user = Auth::guard('tenant')->user();
        $student = Student::where('user_id', $user->id)->firstOrFail();
        $selectedTermId = $request->integer('academic_term_id') ?: null;

        $semesterSummary = DB::connection('tenant')
            ->table('attendance_records as ar')
            ->join('attendance_sessions as ats', 'ats.id', '=', 'ar.attendance_session_id')
            ->join('course_offerings as co', 'co.id', '=', 'ats.course_offering_id')
            ->join('academic_terms as at', 'at.id', '=', 'co.academic_term_id')
            ->leftJoin('programs as prog', 'prog.id', '=', 'at.program_id')
            ->where('ar.student_id', $student->id)
            ->select(
                'at.id as term_id',
                'at.semester_number',
                'prog.code as program_code',
                'prog.name as program_name'
            )
            ->selectRaw('COUNT(ar.id) as total')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) as attended")
            ->selectRaw("SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) as absent")
            ->selectRaw("SUM(CASE WHEN ar.status = 'late' THEN 1 ELSE 0 END) as late")
            ->groupBy('at.id', 'at.semester_number', 'prog.code', 'prog.name')
            ->orderBy('at.semester_number')
            ->get()
            ->map(function ($row) {
                $row->total = (int) $row->total;
                $row->attended = (int) $row->attended;
                $row->absent = (int) $row->absent;
                $row->late = (int) $row->late;
                $row->rate = $row->total > 0 ? round(($row->attended / $row->total) * 100, 1) : 0;

                return $row;
            });

        $records = AttendanceRecord::with([
            'session.offering.subject',
            'session.offering.term.program',
        ])->where('student_id', $student->id)
            ->when($selectedTermId, fn ($q) => $q->whereHas('session.offering', fn ($oq) =>
                $oq->where('academic_term_id', $selectedTermId)
            ))
            ->latest()->paginate(30)->withQueryString();

        return view('portal.attendance.history', compact('student', 'records', 'semesterSummary', 'selectedTermId'));
    }

    private function verifyToken(AttendanceSession $session, string $token): void
    {
        abort_unless(
            $session->status === 'open' &&
            preg_match('/^[A-Za-z0-9]{64}$/', $token) &&
            $session->qr_token_hash &&
            $session->qr_expires_at &&
            $session->qr_expires_at->isFuture() &&
            hash_equals($session->qr_token_hash, hash('sha256', $token)),
            403,
            'QR code expired. Scan the latest code.'
        );
    }

    private function verifyEnrollment(
        AttendanceSession $session,
        Student $student
    ): void {
        if ($session->academic_class_id) {
            $enrolledInClass = DB::connection('tenant')
                ->table('academic_class_memberships')
                ->where('academic_class_id', $session->academic_class_id)
                ->where('student_id', $student->id)
                ->where('status', 'active')
                ->exists();

            abort_unless($enrolledInClass, 403, 'You are not enrolled in this class.');

            return;
        }

        $query = StudentEnrollment::where(
            'academic_term_id',
            $session->offering->academic_term_id
        )->where('student_id', $student->id)
            ->whereIn('status', ['enrolled', 'active']);

        $cohortId = $session->cohort_id ?? $session->offering->cohort_id;

        if ($cohortId) {
            $query->whereHas('student', fn ($q) => $q->where('cohort_id', $cohortId)
            );
        }

        abort_unless($query->exists(), 403, 'You are not enrolled in this class.');
    }
}
