<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentAcademicTransition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcademicReportsController extends Controller
{
    public function index()
    {
        $db = DB::connection('tenant');

        $totalStudents = $db->table('students')->count();

        $programStats = $db->table('programs')
            ->leftJoin('students', 'students.program_id', '=', 'programs.id')
            ->select(
                'programs.id',
                'programs.name',
                'programs.code',
                DB::raw('COUNT(students.id) as student_count')
            )
            ->groupBy('programs.id', 'programs.name', 'programs.code')
            ->orderByDesc('student_count')
            ->get();

        $cohortStats = $db->table('cohorts')
            ->leftJoin('students', 'students.cohort_id', '=', 'cohorts.id')
            ->leftJoin('programs', 'programs.id', '=', 'cohorts.program_id')
            ->select(
                'cohorts.id',
                'cohorts.name',
                'cohorts.code',
                'programs.name as program_name',
                DB::raw('COUNT(students.id) as student_count')
            )
            ->groupBy('cohorts.id', 'cohorts.name', 'cohorts.code', 'programs.name')
            ->orderBy('cohorts.name')
            ->get();

        $statusStats = $db->table('students')
            ->select(
                DB::raw("COALESCE(academic_status, 'active') as academic_status"),
                DB::raw('COUNT(*) as student_count')
            )
            ->groupBy('academic_status')
            ->orderByDesc('student_count')
            ->get();

        $termStats = $db->table('academic_terms')
            ->join('programs', 'programs.id', '=', 'academic_terms.program_id')
            ->leftJoin('academic_sessions', 'academic_sessions.id', '=', 'academic_terms.academic_session_id')
            ->leftJoin('student_enrollments', function ($join) {
                $join->on('student_enrollments.academic_term_id', '=', 'academic_terms.id')
                    ->whereIn('student_enrollments.status', ['enrolled', 'completed']);
            })
            ->select(
                'academic_terms.id',
                'academic_terms.semester_number',
                'academic_terms.status',
                'programs.name as program_name',
                'academic_sessions.name as session_name',
                DB::raw('COUNT(DISTINCT student_enrollments.student_id) as enrollment_count')
            )
            ->groupBy(
                'academic_terms.id',
                'academic_terms.semester_number',
                'academic_terms.status',
                'programs.name',
                'academic_sessions.name'
            )
            ->orderBy('programs.name')
            ->orderBy('academic_terms.semester_number')
            ->get();

        $transitionStats = $db->table('student_academic_transitions')
            ->select('transition_type', DB::raw('COUNT(*) as transition_count'))
            ->groupBy('transition_type')
            ->orderByDesc('transition_count')
            ->get();

        $recentTransitions = StudentAcademicTransition::with([
            'student.user',
            'fromCohort',
            'toCohort',
            'fromTerm',
            'toTerm',
            'approver',
        ])->latest()->limit(10)->get();

        $totalEnrollments = $db->table('student_enrollments')
            ->whereIn('status', ['enrolled', 'completed'])
            ->count();

        $activeStudents = $db->table('students')
            ->where('academic_status', 'active')
            ->count();

        $graduatedStudents = $db->table('students')
            ->where('academic_status', 'graduated')
            ->count();

        return view('admin.academics.reports', compact(
            'totalStudents',
            'activeStudents',
            'graduatedStudents',
            'totalEnrollments',
            'programStats',
            'cohortStats',
            'statusStats',
            'termStats',
            'transitionStats',
            'recentTransitions'
        ));
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');

            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($output, [
                'Student ID',
                'Student Name',
                'Email',
                'Phone',
                'Program',
                'Cohort',
                'Academic Status',
                'Admission Number',
                'Admission Date',
            ]);

            Student::with(['user', 'program', 'cohort'])
                ->orderBy('id')
                ->chunk(500, function ($students) use ($output) {
                    foreach ($students as $student) {
                        fputcsv($output, [
                            $student->id,
                            $student->user?->name ?? '',
                            $student->user?->email ?? '',
                            $student->user?->phone ?? '',
                            $student->program?->name ?? $student->program_name ?? '',
                            $student->cohort?->name ?? $student->cohort_name ?? '',
                            $student->academic_status ?? 'active',
                            $student->admission_number ?? '',
                            $student->admission_date ?? '',
                        ]);
                    }
                });

            fclose($output);
        }, 'nexus-academic-student-report-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
