<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceAnalyticsController extends Controller
{
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
            'academic_term_id' => ['nullable', 'integer'],
            'low_only' => ['nullable', 'boolean'],
        ]);

        $termId = ! empty($data['academic_term_id']) ? (int) $data['academic_term_id'] : null;

        // When filtering by a semester without explicit dates, span 180 days so the full semester shows.
        $defaultFrom = $termId
            ? now()->subDays(179)->toDateString()
            : now()->subDays(89)->toDateString();

        return [
            $data['from'] ?? $defaultFrom,
            $data['to'] ?? now()->toDateString(),
            (int) ($data['threshold'] ?? 75),
            $termId,
            ! empty($data['low_only']),
        ];
    }

    private function recordsQuery(string $from, string $to, ?int $termId = null)
    {
        $query = DB::connection('tenant')
            ->table('attendance_records as ar')
            ->join('attendance_sessions as ats', 'ats.id', '=', 'ar.attendance_session_id')
            ->join('students as st', 'st.id', '=', 'ar.student_id')
            ->leftJoin('users as u', 'u.id', '=', 'st.user_id')
            ->leftJoin('programs as prog', 'prog.id', '=', 'st.program_id')
            ->leftJoin('cohorts as coh', 'coh.id', '=', 'st.cohort_id')
            ->leftJoin('academic_classes as ac', 'ac.id', '=', 'ats.academic_class_id')
            ->leftJoin('course_offerings as co', 'co.id', '=', 'ats.course_offering_id')
            ->leftJoin('subjects as sub', 'sub.id', '=', 'co.subject_id')
            ->leftJoin('academic_terms as at', 'at.id', '=', 'co.academic_term_id')
            ->leftJoin('academic_sessions as asess', 'asess.id', '=', 'at.academic_session_id')
            ->whereDate('ats.attendance_date', '>=', $from)
            ->whereDate('ats.attendance_date', '<=', $to);

        if ($termId) {
            $query->where('co.academic_term_id', $termId);
        }

        return $query;
    }

    private function studentStats(string $from, string $to, ?int $termId = null)
    {
        return $this->recordsQuery($from, $to, $termId)
            ->select(
                'st.id',
                'st.admission_number',
                'st.father_name',
                'st.father_phone',
                'st.academic_status',
                'u.name as student_name',
                'u.username',
                'u.email as student_email',
                'u.phone as student_phone',
                'prog.name as program_name',
                'prog.code as program_code',
                'coh.name as cohort_name'
            )
            ->selectRaw('MIN(at.semester_number) AS first_semester')
            ->selectRaw('MAX(at.semester_number) AS last_semester')
            ->selectRaw('COUNT(ar.id) AS total_sessions')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")
            ->selectRaw("SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) AS absent")
            ->selectRaw("SUM(CASE WHEN ar.status = 'late' THEN 1 ELSE 0 END) AS late")
            ->groupBy(
                'st.id',
                'st.admission_number',
                'st.father_name',
                'st.father_phone',
                'st.academic_status',
                'u.name',
                'u.username',
                'u.email',
                'u.phone',
                'prog.name',
                'prog.code',
                'coh.name'
            )
            ->orderBy('u.name');
    }

    private function enrichStudents(Collection $students, int $threshold): Collection
    {
        if ($students->isEmpty()) {
            return $students;
        }

        $primaryRolls = DB::connection('tenant')
            ->table('student_identifiers')
            ->whereIn('student_id', $students->pluck('id')->all())
            ->where('is_primary', true)
            ->pluck('value', 'student_id');

        return $students->map(function ($student) use ($primaryRolls, $threshold) {
            $student->total_sessions = (int) $student->total_sessions;
            $student->attended = (int) $student->attended;
            $student->absent = (int) $student->absent;
            $student->late = (int) $student->late;
            $student->attendance_rate = $student->total_sessions > 0
                ? round(($student->attended / $student->total_sessions) * 100, 1)
                : 0;
            $student->shortfall = max(0, round($threshold - $student->attendance_rate, 1));
            $student->flagged = $student->attendance_rate < $threshold;
            $student->roll_number = $primaryRolls->get($student->id) ?? $student->username ?? $student->admission_number ?? ('STU-'.$student->id);
            $student->semester_label = $student->first_semester
                ? ($student->first_semester === $student->last_semester
                    ? 'Semester '.$student->first_semester
                    : 'Sem '.$student->first_semester.'–'.$student->last_semester)
                : 'General';

            return $student;
        });
    }

    public function index(Request $request)
    {
        [$from, $to, $threshold, $termId] = $this->filters($request);

        $terms = AcademicTerm::with(['program', 'session'])
            ->orderBy('program_id')
            ->orderBy('semester_number')
            ->get();

        $records = $this->recordsQuery($from, $to, $termId);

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

        $students = $this->enrichStudents(
            $this->studentStats($from, $to, $termId)->get(),
            $threshold
        );

        $lowAttendance = $students
            ->filter(fn ($student) => $student->attendance_rate < $threshold)
            ->sortBy('attendance_rate')
            ->values();

        // Semester-wise attendance summary (across filtered date range, regardless of single-term selection or filtered).
        $semesterBreakdown = $this->recordsQuery($from, $to, $termId)
            ->select(
                'at.id as term_id',
                'at.semester_number',
                'prog.code as program_code',
                'prog.name as program_name',
                'asess.name as session_name'
            )
            ->selectRaw('COUNT(DISTINCT ats.id) AS total_sessions')
            ->selectRaw('COUNT(DISTINCT st.id) AS total_students')
            ->selectRaw('COUNT(ar.id) AS total_records')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")
            ->selectRaw("SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) AS absent")
            ->selectRaw("SUM(CASE WHEN ar.status = 'late' THEN 1 ELSE 0 END) AS late")
            ->groupBy('at.id', 'at.semester_number', 'prog.code', 'prog.name', 'asess.name')
            ->orderBy('prog.name')
            ->orderBy('at.semester_number')
            ->get()
            ->map(function ($row) {
                $row->total_records = (int) $row->total_records;
                $row->attended = (int) $row->attended;
                $row->absent = (int) $row->absent;
                $row->late = (int) $row->late;
                $row->attendance_rate = $row->total_records > 0
                    ? round(($row->attended / $row->total_records) * 100, 1)
                    : 0;

                return $row;
            });

        $monthExpr = DB::connection('tenant')->getDriverName() === 'pgsql'
            ? "TO_CHAR(ats.attendance_date, 'YYYY-MM')"
            : "strftime('%Y-%m', ats.attendance_date)";

        $monthly = $this->recordsQuery($from, $to, $termId)
            ->selectRaw("{$monthExpr} AS month")
            ->selectRaw('COUNT(ar.id) AS total')
            ->selectRaw("SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")
            ->selectRaw("SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) AS absent")
            ->groupByRaw($monthExpr)
            ->orderBy('month')
            ->get();

        $classes = $this->recordsQuery($from, $to, $termId)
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

        $statusBreakdown = $this->recordsQuery($from, $to, $termId)
            ->select('ar.status')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('ar.status')
            ->orderBy('ar.status')
            ->get();

        return view('admin.attendance.analytics', compact(
            'from',
            'to',
            'threshold',
            'termId',
            'terms',
            'summary',
            'semesterBreakdown',
            'students',
            'lowAttendance',
            'monthly',
            'classes',
            'statusBreakdown'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to, $threshold, $termId, $lowOnly] = $this->filters($request);

        $students = $this->enrichStudents(
            $this->studentStats($from, $to, $termId)->get(),
            $threshold
        );

        if ($lowOnly) {
            $students = $students->filter(fn ($s) => $s->flagged)->sortBy('attendance_rate')->values();
        }

        $prefix = $lowOnly ? 'low-attendance-students' : 'attendance-report';
        $filename = "{$prefix}-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($students) {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Roll Number',
                'Admission Number',
                'Student Name',
                'Father Name',
                'Program',
                'Semester',
                'Batch / Cohort',
                'Student Phone',
                'Father Phone',
                'Email',
                'Recorded Sessions',
                'Attended',
                'Absent',
                'Late',
                'Attendance Percentage',
                'Shortfall Below Threshold',
            ]);

            foreach ($students as $student) {
                fputcsv($output, [
                    $student->roll_number,
                    $student->admission_number,
                    $student->student_name,
                    $student->father_name,
                    $student->program_name ?? $student->program_code,
                    $student->semester_label,
                    $student->cohort_name,
                    $student->student_phone,
                    $student->father_phone,
                    $student->student_email,
                    $student->total_sessions,
                    $student->attended,
                    $student->absent,
                    $student->late,
                    $student->attendance_rate.'%',
                    $student->flagged ? ($student->shortfall.'%') : '0%',
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function student(Request $request, int|string $studentId)
    {
        abort_unless(is_numeric($studentId), 404);
        $studentId = (int) $studentId;
        [$from, $to, $threshold, $termId] = $this->filters($request);

        $student = DB::connection('tenant')->table('students as st')
            ->leftJoin('users as u', 'u.id', '=', 'st.user_id')
            ->leftJoin('programs as prog', 'prog.id', '=', 'st.program_id')
            ->leftJoin('cohorts as coh', 'coh.id', '=', 'st.cohort_id')
            ->where('st.id', $studentId)
            ->select(
                'st.id',
                'st.admission_number',
                'st.father_name',
                'st.father_phone',
                'u.name as student_name',
                'u.username',
                'u.email',
                'u.phone as student_phone',
                'prog.name as program_name',
                'coh.name as cohort_name'
            )
            ->first();

        abort_unless($student, 404);

        $base = $this->recordsQuery($from, $to, $termId)->where('st.id', $studentId);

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
                'at.semester_number',
                'ar.status', 'ar.method', 'ar.check_in_at', 'ar.remarks'
            )
            ->orderByDesc('ats.attendance_date')
            ->orderByDesc('ats.starts_at')
            ->get();

        $subjects = $this->recordsQuery($from, $to, $termId)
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
            'student', 'from', 'to', 'threshold', 'termId', 'summary', 'history', 'subjects'
        ));
    }

    public function print(Request $request)
    {
        [$from, $to, $threshold, $termId, $lowOnly] = $this->filters($request);

        $students = $this->enrichStudents(
            $this->studentStats($from, $to, $termId)->get(),
            $threshold
        );

        if ($lowOnly) {
            $students = $students->filter(fn ($s) => $s->flagged)->sortBy('attendance_rate')->values();
        }

        $selectedTerm = $termId ? AcademicTerm::with('program')->find($termId) : null;

        return view('admin.attendance.print', compact(
            'from', 'to', 'threshold', 'lowOnly', 'selectedTerm', 'students'
        ));
    }
}
