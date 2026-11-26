<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceAnalyticsController extends Controller
{
    private function dates(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return [
            $data['from'] ?? now()->subDays(29)->toDateString(),
            $data['to'] ?? now()->toDateString(),
            (int) ($data['threshold'] ?? 75),
        ];
    }

    private function recordsQuery(string $from, string $to)
    {
        return DB::connection('tenant')
            ->table('attendance_records as ar')
            ->join('attendance_sessions as ats', 'ats.id', '=', 'ar.attendance_session_id')
            ->join('students as st', 'st.id', '=', 'ar.student_id')
            ->leftJoin('users as u', 'u.id', '=', 'st.user_id')
            ->leftJoin('academic_classes as ac', 'ac.id', '=', 'ats.academic_class_id')
            ->leftJoin('course_offerings as co', 'co.id', '=', 'ats.course_offering_id')
            ->leftJoin('subjects as sub', 'sub.id', '=', 'co.subject_id')
            ->whereBetween('ats.attendance_date', [$from, $to]);
    }

    private function studentStats(string $from, string $to)
    {
        return $this->recordsQuery($from, $to)
            ->select(
                'st.id',
                'st.admission_number',
                'st.father_phone',
                'u.name as student_name',
                'u.phone as student_phone'
            )
            ->selectRaw('COUNT(ar.id) AS total_sessions')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")
            ->selectRaw("SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) AS absent")
            ->selectRaw("SUM(CASE WHEN ar.status = 'late' THEN 1 ELSE 0 END) AS late")
            ->groupBy('st.id', 'st.admission_number', 'st.father_phone', 'u.name', 'u.phone')
            ->orderBy('u.name');
    }

    public function index(Request $request)
    {
        [$from, $to, $threshold] = $this->dates($request);

        $records = $this->recordsQuery($from, $to);

        $summary = (clone $records)
            ->selectRaw('COUNT(ar.id) AS total_records')
            ->selectRaw('COUNT(DISTINCT ats.id) AS total_sessions')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")
            ->selectRaw("SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) AS absent")
            ->selectRaw("SUM(CASE WHEN ar.status = 'late' THEN 1 ELSE 0 END) AS late")
            ->first();

        $summary->total_records = (int) ($summary->total_records ?? 0);
        $summary->total_sessions = (int) ($summary->total_sessions ?? 0);
        $summary->attended = (int) ($summary->attended ?? 0);
        $summary->absent = (int) ($summary->absent ?? 0);
        $summary->late = (int) ($summary->late ?? 0);
        $summary->attendance_rate = $summary->total_records > 0
            ? round(($summary->attended / $summary->total_records) * 100, 1)
            : 0;

        $students = $this->studentStats($from, $to)->get()
            ->map(function ($student) {
                $student->total_sessions = (int) $student->total_sessions;
                $student->attended = (int) $student->attended;
                $student->absent = (int) $student->absent;
                $student->late = (int) $student->late;
                $student->attendance_rate = $student->total_sessions > 0
                    ? round(($student->attended / $student->total_sessions) * 100, 1)
                    : 0;

                return $student;
            });

        $lowAttendance = $students
            ->filter(fn ($student) => $student->attendance_rate < $threshold)
            ->values();

        $monthly = $this->recordsQuery($from, $to)
            ->selectRaw("TO_CHAR(ats.attendance_date, 'YYYY-MM') AS month")
            ->selectRaw('COUNT(ar.id) AS total')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")
            ->selectRaw("SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) AS absent")
            ->groupByRaw("TO_CHAR(ats.attendance_date, 'YYYY-MM')")
            ->orderBy('month')
            ->get();

        $classes = $this->recordsQuery($from, $to)
            ->whereNotNull('ats.academic_class_id')
            ->select('ac.id', 'ac.name as class_name', 'ac.section')
            ->selectRaw('COUNT(ar.id) AS total')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")
            ->groupBy('ac.id', 'ac.name', 'ac.section')
            ->orderBy('ac.name')
            ->get()
            ->map(function ($class) {
                $class->attendance_rate = $class->total > 0
                    ? round(($class->attended / $class->total) * 100, 1)
                    : 0;

                return $class;
            });

        $statusBreakdown = $this->recordsQuery($from, $to)
            ->select('ar.status')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('ar.status')
            ->orderBy('ar.status')
            ->get();

        return view('admin.attendance.analytics', compact(
            'from',
            'to',
            'threshold',
            'summary',
            'students',
            'lowAttendance',
            'monthly',
            'classes',
            'statusBreakdown'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->dates($request);

        $rows = $this->studentStats($from, $to);

        $filename = "attendance-report-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Admission Number',
                'Student Name',
                'Recorded Sessions',
                'Attended',
                'Absent',
                'Late',
                'Attendance Percentage',
            ]);

            foreach ($rows->cursor() as $student) {
                $total = (int) $student->total_sessions;
                $attended = (int) $student->attended;
                $percentage = $total > 0
                    ? round(($attended / $total) * 100, 1)
                    : 0;

                fputcsv($output, [
                    $student->admission_number,
                    $student->student_name,
                    $total,
                    $attended,
                    (int) $student->absent,
                    (int) $student->late,
                    $percentage.'%',
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function student(Request $request, int|string $studentId)
    {
        abort_unless(is_numeric($studentId), 404);
        $studentId = (int) $studentId;
        [$from, $to, $threshold] = $this->dates($request);

        $student = DB::connection('tenant')->table('students as st')
            ->leftJoin('users as u', 'u.id', '=', 'st.user_id')
            ->where('st.id', $studentId)
            ->select('st.id', 'st.admission_number', 'u.name as student_name', 'u.email')
            ->first();

        abort_unless($student, 404);

        $base = $this->recordsQuery($from, $to)->where('st.id', $studentId);

        $summary = (clone $base)
            ->selectRaw('COUNT(ar.id) AS total')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")
            ->selectRaw("SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) AS absent")
            ->selectRaw("SUM(CASE WHEN ar.status = 'late' THEN 1 ELSE 0 END) AS late")
            ->first();

        $summary->total = (int) ($summary->total ?? 0);
        $summary->attended = (int) ($summary->attended ?? 0);
        $summary->absent = (int) ($summary->absent ?? 0);
        $summary->late = (int) ($summary->late ?? 0);
        $summary->rate = $summary->total
            ? round($summary->attended / $summary->total * 100, 1) : 0;

        $history = (clone $base)
            ->select(
                'ats.attendance_date', 'ats.title', 'ats.session_type',
                'sub.name as subject_name', 'ac.name as class_name',
                'ar.status', 'ar.check_in_at', 'ar.remarks'
            )
            ->orderByDesc('ats.attendance_date')
            ->orderByDesc('ats.starts_at')
            ->get();

        $subjects = $this->recordsQuery($from, $to)
            ->leftJoin('academic_terms as at', 'at.id', '=', 'co.academic_term_id')
            ->where('st.id', $studentId)
            ->select('sub.name as subject_name', 'at.semester_number')
            ->selectRaw('COUNT(ar.id) AS total')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")
            ->selectRaw("SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) AS absent")
            ->groupBy('sub.name', 'at.semester_number')
            ->orderBy('at.semester_number')
            ->orderBy('sub.name')
            ->get()
            ->map(function ($row) {
                $row->rate = $row->total > 0
                    ? round($row->attended / $row->total * 100, 1) : 0;

                return $row;
            });

        return view('admin.attendance.student', compact(
            'student', 'from', 'to', 'threshold', 'summary', 'history', 'subjects'
        ));
    }

    public function print(Request $request)
    {
        [$from, $to, $threshold] = $this->dates($request);

        $students = $this->studentStats($from, $to)->get()->map(
            function ($student) use ($threshold) {
                $student->attendance_rate = $student->total_sessions > 0
                    ? round($student->attended / $student->total_sessions * 100, 1) : 0;
                $student->flagged = $student->attendance_rate < $threshold;

                return $student;
            }
        );

        return view('admin.attendance.print', compact(
            'from', 'to', 'threshold', 'students'
        ));
    }
}
