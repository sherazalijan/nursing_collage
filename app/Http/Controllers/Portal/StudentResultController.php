<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\CourseResult;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;

class StudentResultController extends Controller
{
    public function index()
    {
        $user = Auth::guard('tenant')->user();

        abort_unless($user->hasRole('student'), 403);

        $student = Student::with(['user', 'program', 'cohort'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        $results = CourseResult::with([
            'offering.subject',
            'offering.term.program',
            'offering.term.session',
        ])
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->get()
            ->sortBy(fn ($r) => sprintf(
                '%05d-%05d-%s',
                (int) ($r->offering?->term?->program_id ?? 0),
                (int) ($r->offering?->term?->semester_number ?? 9999),
                $r->offering?->subject?->code ?? ''
            ))
            ->values();

        $resultsBySemester = $results
            ->groupBy(fn ($r) => (string) ($r->offering?->academic_term_id ?? '0'))
            ->map(function ($group) {
                $first = $group->first();
                $term = $first?->offering?->term;
                $obtained = round((float) $group->sum('total_marks'), 2);
                $possible = round((float) $group->sum('total_possible'), 2);
                $pct = $possible > 0 ? round(($obtained / $possible) * 100, 2) : 0.0;
                $gpa = $group->isNotEmpty() ? round((float) $group->avg('grade_points'), 2) : 0.0;

                return [
                    'term' => $term,
                    'label' => $term
                        ? (($term->program?->code ?? $term->program?->name ?? 'Program') . ' · Semester ' . $term->semester_number . ($term->session ? ' (' . $term->session->name . ')' : ''))
                        : 'Other Published Results',
                    'semester_number' => $term?->semester_number,
                    'subject_count' => $group->count(),
                    'passed_count' => $group->where('is_pass', true)->count(),
                    'failed_count' => $group->where('is_pass', false)->count(),
                    'total_marks' => $obtained,
                    'total_possible' => $possible,
                    'percentage' => $pct,
                    'gpa' => $gpa,
                    'results' => $group->values(),
                ];
            })
            ->values();

        $cumObtained = round((float) $results->sum('total_marks'), 2);
        $cumPossible = round((float) $results->sum('total_possible'), 2);
        $cumulative = [
            'semesters_count' => $resultsBySemester->count(),
            'subjects_count' => $results->count(),
            'passed_count' => $results->where('is_pass', true)->count(),
            'failed_count' => $results->where('is_pass', false)->count(),
            'total_marks' => $cumObtained,
            'total_possible' => $cumPossible,
            'percentage' => $cumPossible > 0 ? round(($cumObtained / $cumPossible) * 100, 2) : 0.0,
            'cgpa' => $results->isNotEmpty() ? round((float) $results->avg('grade_points'), 2) : 0.0,
        ];

        return view('portal.results.student', compact(
            'student',
            'results',
            'resultsBySemester',
            'cumulative'
        ));
    }
}
