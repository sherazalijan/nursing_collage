<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AcademicClassAttendanceController extends Controller
{
    public function index(int|string $classId)
    {
        abort_unless(is_numeric($classId), 404);
        $classId = (int) $classId;
        $class = DB::connection('tenant')->table('academic_classes as c')
            ->join('programs as p', 'p.id', '=', 'c.program_id')
            ->join('academic_terms as t', 't.id', '=', 'c.academic_term_id')
            ->where('c.id', $classId)
            ->select('c.*', 'p.name as program_name', DB::raw("CONCAT('Semester ', t.semester_number) as term_name"))
            ->first();

        abort_unless($class, 404);

        $offerings = DB::connection('tenant')
            ->table('academic_class_offerings as a')
            ->join('course_offerings as co', 'co.id', '=', 'a.course_offering_id')
            ->join('subjects as s', 's.id', '=', 'co.subject_id')
            ->where('a.academic_class_id', $classId)
            ->select('co.id', 's.name as subject_name')
            ->orderBy('s.name')->get();

        $sessions = AttendanceSession::with('offering.subject')
            ->where('academic_class_id', $classId)
            ->orderByDesc('attendance_date')
            ->orderByDesc('starts_at')
            ->paginate(20);

        $studentCount = DB::connection('tenant')
            ->table('academic_class_memberships')
            ->where('academic_class_id', $classId)
            ->where('status', 'active')->count();

        return view('admin.academics.class-attendance', compact(
            'class', 'offerings', 'sessions', 'studentCount'
        ));
    }

    public function store(Request $request, int|string $classId)
    {
        abort_unless(is_numeric($classId), 404);
        $classId = (int) $classId;
        $class = DB::connection('tenant')->table('academic_classes')
            ->where('id', $classId)->first();

        abort_unless($class, 404);

        $data = $request->validate([
            'course_offering_id' => ['required', 'integer', 'exists:tenant.course_offerings,id'],
            'title' => ['required', 'string', 'max:190'],
            'session_type' => ['required', 'in:lecture,practical,clinical,lab,other'],
            'attendance_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'late_after_minutes' => ['required', 'integer', 'min:0', 'max:180'],
        ]);

        $linked = DB::connection('tenant')
            ->table('academic_class_offerings')
            ->where('academic_class_id', $classId)
            ->where('course_offering_id', $data['course_offering_id'])
            ->exists();

        abort_unless($linked, 422, 'Select a subject assigned to this class.');

        $count = DB::connection('tenant')
            ->table('academic_class_memberships')
            ->where('academic_class_id', $classId)
            ->where('status', 'active')->count();

        abort_if($count === 0, 422, 'Add students to this class first.');

        AttendanceSession::create([
            ...$data,
            'academic_class_id' => $classId,
            'cohort_id' => $class->cohort_id,
            'status' => 'open',
            'created_by' => Auth::guard('tenant')->id(),
        ]);

        return redirect()
            ->route('tenant.admin.academics.classes.attendance.index', $classId)
            ->with('status', 'Class attendance session created.');
    }

    public function printRegister(int|string $classId, int|string $sessionId)
    {
        abort_unless(is_numeric($classId) && is_numeric($sessionId), 404);
        $classId = (int) $classId;
        $sessionId = (int) $sessionId;
        $class = DB::connection('tenant')->table('academic_classes as c')
            ->join('programs as p', 'p.id', '=', 'c.program_id')
            ->where('c.id', $classId)
            ->select('c.*', 'p.name as program_name')
            ->first();

        abort_unless($class, 404);

        $session = AttendanceSession::with('offering.subject')
            ->where('academic_class_id', $classId)
            ->findOrFail($sessionId);

        $students = DB::connection('tenant')
            ->table('academic_class_memberships as m')
            ->join('students as st', 'st.id', '=', 'm.student_id')
            ->leftJoin('users as u', 'u.id', '=', 'st.user_id')
            ->where('m.academic_class_id', $classId)
            ->where('m.status', 'active')
            ->select('st.id', 'st.admission_number', 'u.name')
            ->orderBy('u.name')->get();

        $records = AttendanceRecord::where('attendance_session_id', $sessionId)
            ->get()->keyBy('student_id');

        return view('admin.academics.attendance-register-print', compact(
            'class', 'session', 'students', 'records'
        ));
    }
}
