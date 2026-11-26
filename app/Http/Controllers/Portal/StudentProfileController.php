<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\FeeInvoice;
use App\Models\Student;
use App\Support\FinanceAmounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = Auth::guard('tenant')->user();

        $student = Student::query()
            ->with([
                'user.roles',
                'identifiers',
                'documents',
                'program',
                'cohort',
                'clinicalRotations' => fn ($query) => $query
                    ->with(['site', 'ward', 'offering.subject'])
                    ->orderByDesc('starts_on'),
                'statusHistories.changer',
            ])
            ->where('user_id', $user->id)
            ->firstOrFail();

        $attendanceTotal = AttendanceRecord::query()
            ->where('student_id', $student->id)
            ->count();
        $attendancePresent = AttendanceRecord::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['present', 'late'])
            ->count();

        $invoices = FeeInvoice::with([
            'payments' => fn ($query) => $query->where('status', 'posted'),
            'payments.refunds',
        ])
            ->where('student_id', $student->id)
            ->get();

        $totalBilled = round((float) $invoices->sum('total_amount'), 2);
        $totalPaid = round((float) $invoices->sum('paid_amount'), 2);
        $outstanding = FinanceAmounts::balance($totalBilled, $totalPaid);

        // Enrolled class and subjects with teachers & syllabus
        $db = \Illuminate\Support\Facades\DB::connection('tenant');
        $enrolledClass = $db->table('academic_class_memberships as m')
            ->join('academic_classes as c', 'c.id', '=', 'm.academic_class_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.class_teacher_user_id')
            ->where('m.student_id', $student->id)
            ->where('m.status', 'active')
            ->select('c.*', 'u.name as class_teacher_name')
            ->first();

        $enrolledSubjects = collect();
        if ($enrolledClass) {
            $enrolledSubjects = $db->table('academic_class_offerings as a')
                ->join('course_offerings as co', 'co.id', '=', 'a.course_offering_id')
                ->join('subjects as s', 's.id', '=', 'co.subject_id')
                ->where('a.academic_class_id', $enrolledClass->id)
                ->select(
                    'co.id as offering_id',
                    'co.offering_code',
                    'co.syllabus_summary',
                    'co.syllabus_file_path',
                    'co.syllabus_file_name',
                    's.name as subject_name',
                    's.code as subject_code',
                    's.credit_hours'
                )
                ->get();

            foreach ($enrolledSubjects as $subj) {
                $subj->teachers = $db->table('teacher_assignments as ta')
                    ->join('users as u', 'u.id', '=', 'ta.teacher_user_id')
                    ->where('ta.course_offering_id', $subj->offering_id)
                    ->select('u.name', 'ta.assignment_role')
                    ->get();
            }
        }

        return view('portal.profile.student', [
            'college' => $request->attributes->get('tenant'),
            'user' => $user,
            'student' => $student,
            'enrolledClass' => $enrolledClass,
            'enrolledSubjects' => $enrolledSubjects,
            'attendanceSummary' => [
                'total' => $attendanceTotal,
                'present' => $attendancePresent,
                'rate' => $attendanceTotal > 0 ? round(($attendancePresent / $attendanceTotal) * 100, 1) : null,
            ],
            'financeSummary' => [
                'billed' => $totalBilled,
                'paid' => $totalPaid,
                'outstanding' => $outstanding,
                'invoice_count' => $invoices->count(),
            ],
        ]);
    }
}
