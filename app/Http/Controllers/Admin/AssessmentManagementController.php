<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AssessmentComponent;
use App\Models\AssessmentMark;
use App\Models\CourseOffering;
use App\Models\CourseResult;
use App\Models\Cohort;
use App\Models\GradingRule;
use App\Models\StudentEnrollment;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AssessmentManagementController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'cohort_id', 'academic_term_id']);

        $offerings = CourseOffering::with([
            'subject', 'term.program', 'term.session', 'cohort',
            'assessmentComponents', 'results',
        ])->latest()->get();

        // Only approved/published results count towards official analytics.
        $resultQuery = CourseResult::with([
            'student.user',
            'student.cohort',
            'offering.subject',
            'offering.term.program',
        ])->whereIn('status', ['approved', 'published']);

        if ($request->filled('search')) {
            $term = trim($request->input('search'));
            $resultQuery->whereHas('student.user', fn ($q) =>
                $q->where('name', 'ilike', "%{$term}%")
                  ->orWhere('username', 'ilike', "%{$term}%")
            );
        }

        if ($request->filled('cohort_id')) {
            $resultQuery->whereHas('offering', fn ($q) =>
                $q->where('cohort_id', $request->integer('cohort_id'))
            );
        }

        if ($request->filled('academic_term_id')) {
            $resultQuery->whereHas('offering', fn ($q) =>
                $q->where('academic_term_id', $request->integer('academic_term_id'))
            );
        }

        $results = $resultQuery->get();

        $studentRankings = $results->groupBy('student_id')
            ->map(function ($studentResults) {
                $student = $studentResults->first()->student;
                $average = (float) $studentResults->avg('percentage');

                return [
                    'student' => $student,
                    'average' => round($average, 2),
                    'subjects' => $studentResults->count(),
                    'passed' => $studentResults->where('is_pass', true)->count(),
                    'failed' => $studentResults->where('is_pass', false)->count(),
                ];
            })
            ->sortByDesc('average')
            ->values()
            ->map(function ($row, $index) {
                $row['rank'] = $index + 1;
                return $row;
            });

        $subjectPerformance = $results->groupBy(
            fn ($result) => $result->offering?->subject?->name ?? 'Unassigned subject'
        )->map(function ($subjectResults, $subject) {
            return [
                'subject' => $subject,
                'average' => round((float) $subjectResults->avg('percentage'), 2),
                'pass' => $subjectResults->where('is_pass', true)->count(),
                'fail' => $subjectResults->where('is_pass', false)->count(),
                'count' => $subjectResults->count(),
            ];
        })->sortByDesc('average')->values();

        $cohortPerformance = $results->groupBy(
            fn ($result) => $result->student?->cohort?->name ?? 'Unassigned cohort'
        )->map(fn ($items, $cohort) => [
            'cohort' => $cohort,
            'average' => round((float) $items->avg('percentage'), 2),
            'pass' => $items->where('is_pass', true)->count(),
            'fail' => $items->where('is_pass', false)->count(),
            'count' => $items->count(),
        ])->sortByDesc('average')->values();

        $gradeDistribution = $results->groupBy(
            fn ($result) => $result->grade ?: 'Ungraded'
        )->map(fn ($items, $grade) => [
            'grade' => $grade,
            'count' => $items->count(),
        ])->sortBy('grade')->values();

        $passCount = $results->where('is_pass', true)->count();
        $failCount = $results->where('is_pass', false)->count();
        $totalResults = $results->count();

        return view('admin.examinations.index', [
            'offerings' => $offerings,
            'grades' => GradingRule::orderBy('sort_order')
                ->orderByDesc('min_percentage')->get(),
            'examCohorts' => Cohort::orderBy('name')->get(),
            'examTerms' => AcademicTerm::orderByDesc('starts_on')->get(),
            'examFilters' => $filters,
            'examAnalytics' => [
                'total' => $totalResults,
                'pass' => $passCount,
                'fail' => $failCount,
                'pass_rate' => $totalResults
                    ? round(($passCount / $totalResults) * 100, 2) : 0,
                'fail_rate' => $totalResults
                    ? round(($failCount / $totalResults) * 100, 2) : 0,
                'average' => $totalResults
                    ? round((float) $results->avg('percentage'), 2) : 0,
                'top_students' => $studentRankings->take(10),
                'top_three' => $studentRankings->take(3),
                'top_five' => $studentRankings->take(5),
                'subject_performance' => $subjectPerformance,
                'cohort_performance' => $cohortPerformance,
                'grade_distribution' => $gradeDistribution,
            ],
        ]);
    }

    public function addGrade(Request $request)
    {
        $data = $request->validate([
            'grade' => ['required', 'string', 'max:20', 'unique:tenant.grading_rules,grade'],
            'min_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_percentage' => ['required', 'numeric', 'gt:min_percentage', 'max:100'],
            'grade_points' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'is_pass' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        $overlap = GradingRule::where('min_percentage', '<=', $data['max_percentage'])
            ->where('max_percentage', '>=', $data['min_percentage'])
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'min_percentage' => 'This grading range overlaps an existing grade.',
            ]);
        }

        GradingRule::create([
            ...$data,
            'grade' => strtoupper(trim($data['grade'])),
            'is_pass' => $data['is_pass'] ?? false,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        return back()->with('status', 'College grading rule created.');
    }

    public function addComponent(Request $request)
    {
        $data = $request->validate([
            'course_offering_id' => ['required', 'exists:tenant.course_offerings,id'],
            'assessment_mode' => ['required', 'in:weighted,raw'],
            'name' => ['required', 'string', 'max:150'],
            'component_type' => [
                'required',
                'in:quiz,assignment,midterm,final,practical,clinical,viva,other',
            ],
            'max_marks' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'weight_percentage' => [
                'nullable',
                'required_if:assessment_mode,weighted',
                'numeric',
                'gt:0',
                'max:100',
            ],
            'assessment_date' => ['nullable', 'date'],
        ]);

        $offering = CourseOffering::findOrFail($data['course_offering_id']);

        if ($offering->results()->whereIn('status', [
            'approved', 'published',
        ])->exists()) {
            throw ValidationException::withMessages([
                'course_offering_id' => 'Assessments cannot be changed after results are approved.',
            ]);
        }

        $nameExists = AssessmentComponent::where(
            'course_offering_id',
            $offering->id
        )->where('name', $data['name'])->exists();

        if ($nameExists) {
            throw ValidationException::withMessages([
                'name' => 'This assessment component already exists for the course.',
            ]);
        }

        DB::connection('tenant')->transaction(function () use ($data, $offering) {
            $offering->update([
                'assessment_mode' => $data['assessment_mode'],
            ]);

            AssessmentComponent::create([
                'course_offering_id' => $offering->id,
                'name' => $data['name'],
                'component_type' => $data['component_type'],
                'max_marks' => $data['max_marks'],
                'weight_percentage' => $data['assessment_mode'] === 'weighted'
                    ? $data['weight_percentage']
                    : null,
                'sort_order' => $offering->assessmentComponents()->count() + 1,
                'assessment_date' => $data['assessment_date'] ?? null,
            ]);
        });

        return back()->with('status', 'Assessment component created.');
    }

    public function marks(Request $request, AssessmentComponent $component)
    {
        $component->load(['offering.subject', 'offering.term.program']);

        $this->authorizeMarking($component->offering);

        if ($component->offering->results()->whereIn('status', [
            'approved', 'published',
        ])->exists()) {
            abort(409, 'Results have been approved. Marks are locked.');
        }

        $students = $this->enrolledStudents($component->offering);

        $existingMarks = AssessmentMark::where(
            'assessment_component_id',
            $component->id
        )->get()->keyBy('student_id');

        return view('teacher.assessments.marks', [
            'component' => $component,
            'students' => $students,
            'existingMarks' => $existingMarks,
        ]);
    }

    public function saveMarks(Request $request, AssessmentComponent $component)
    {
        $component->load('offering');
        $this->authorizeMarking($component->offering);

        if ($component->offering->results()->whereIn('status', [
            'approved', 'published',
        ])->exists()) {
            abort(409, 'Marks are locked after result approval.');
        }

        $data = $request->validate([
            'marks' => ['required', 'array', 'min:1'],
            'marks.*' => [
                'required',
                'numeric',
                'min:0',
                'max:' . (float) $component->max_marks,
            ],
            'remarks' => ['nullable', 'array'],
            'remarks.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $students = $this->enrolledStudents($component->offering);
        $expected = $students->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
        $provided = collect(array_keys($data['marks']))
            ->map(fn ($id) => (string) $id)->sort()->values()->all();

        if ($expected !== $provided) {
            throw ValidationException::withMessages([
                'marks' => 'The submitted student list does not match this course enrollment.',
            ]);
        }

        DB::connection('tenant')->transaction(function () use ($data, $component) {
            // Lock the enrolled students while marks are being saved.
            // This closes the gap between the earlier authorization check
            // and the database writes.
            $enrollmentQuery = \App\Models\StudentEnrollment::query()
                ->where('academic_term_id', $component->offering->academic_term_id)
                ->where('status', 'enrolled');

            if ($component->offering->cohort_id) {
                $enrollmentQuery->whereHas('student', fn ($query) =>
                    $query->where('cohort_id', $component->offering->cohort_id)
                );
            }

            $currentStudentIds = $enrollmentQuery
                ->lockForUpdate()
                ->pluck('student_id')
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            $submittedStudentIds = array_map('strval', array_keys($data['marks']));
            sort($submittedStudentIds);

            if ($currentStudentIds !== $submittedStudentIds) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'marks' => 'Course enrollment changed. Reload the marks page before submitting again.',
                ]);
            }

            foreach ($data['marks'] as $studentId => $marks) {
                AssessmentMark::updateOrCreate(
                    [
                        'assessment_component_id' => $component->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'marks_obtained' => $marks,
                        'remarks' => $data['remarks'][$studentId] ?? null,
                        'entered_by' => Auth::guard('tenant')->id(),
                        'entered_at' => now(),
                    ]
                );
            }
        });

        return back()->with('status', 'Student marks saved.');
    }

    public function submitResults(CourseOffering $offering)
    {
        $this->authorizeMarking($offering);

        if ($offering->results()->whereIn('status', [
            'approved', 'published',
        ])->exists()) {
            abort(409, 'Approved or published results cannot be recalculated.');
        }

        $offering->load('assessmentComponents');

        $components = $offering->assessmentComponents;

        if ($components->isEmpty()) {
            throw ValidationException::withMessages([
                'assessment' => 'Add assessment components before submitting results.',
            ]);
        }

        if ($offering->assessment_mode === 'weighted') {
            $weightTotal = $components->sum(
                fn ($component) => (float) $component->weight_percentage
            );

            if (abs($weightTotal - 100) > 0.01) {
                throw ValidationException::withMessages([
                    'assessment' => "Assessment weights must total 100%. Current total: {$weightTotal}%.",
                ]);
            }
        }

        $students = $this->enrolledStudents($offering);

        if ($students->isEmpty()) {
            throw ValidationException::withMessages([
                'assessment' => 'No students are enrolled in this course offering.',
            ]);
        }

        $gradeRules = GradingRule::orderBy('min_percentage')->get();

        if ($gradeRules->isEmpty()) {
            throw ValidationException::withMessages([
                'assessment' => 'Configure the college grading scale before submitting results.',
            ]);
        }

        $componentIds = $components->pluck('id');

        $allMarks = AssessmentMark::whereIn(
            'assessment_component_id',
            $componentIds
        )->get()->groupBy('student_id');

        DB::connection('tenant')->transaction(function () use (
            $offering,
            $components,
            $students,
            $allMarks,
            $gradeRules
        ) {
            foreach ($students as $student) {
                $studentMarks = $allMarks->get($student->id, collect())
                    ->keyBy('assessment_component_id');

                $earned = 0.0;
                $possible = 0.0;

                foreach ($components as $component) {
                    $mark = $studentMarks->get($component->id);

                    if (!$mark) {
                        throw new RuntimeException(
                            "Marks are missing for student {$student->user->name} in {$component->name}."
                        );
                    }

                    $score = (float) $mark->marks_obtained;
                    $maximum = (float) $component->max_marks;

                    if ($offering->assessment_mode === 'weighted') {
                        $earned += ($score / $maximum) *
                            (float) $component->weight_percentage;
                    } else {
                        $earned += $score;
                        $possible += $maximum;
                    }
                }

                if ($offering->assessment_mode === 'weighted') {
                    $possible = 100;
                }

                $percentage = round(($earned / $possible) * 100, 2);

                $grade = $gradeRules->first(
                    fn ($rule) =>
                        $percentage >= (float) $rule->min_percentage &&
                        $percentage <= (float) $rule->max_percentage
                );

                if (!$grade) {
                    throw new RuntimeException(
                        "No grading rule covers {$percentage}% for {$student->user->name}."
                    );
                }

                CourseResult::updateOrCreate(
                    [
                        'course_offering_id' => $offering->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'total_marks' => round($earned, 2),
                        'total_possible' => round($possible, 2),
                        'percentage' => $percentage,
                        'grade' => $grade->grade,
                        'grade_points' => $grade->grade_points,
                        'is_pass' => $grade->is_pass,
                        'status' => 'submitted',
                        'submitted_by' => Auth::guard('tenant')->id(),
                        'submitted_at' => now(),
                        'approved_by' => null,
                        'approved_at' => null,
                        'published_at' => null,
                    ]
                );
            }
        });

        return back()->with('status', 'Results calculated and submitted to the Examination Controller.');
    }

    public function approveResults(CourseOffering $offering)
    {
        abort_unless(
            Auth::guard('tenant')->user()->hasRole('examination_controller'),
            403
        );

        $count = $offering->results()
            ->where('status', 'submitted')
            ->count();

        if ($count === 0) {
            throw ValidationException::withMessages([
                'results' => 'There are no submitted results awaiting approval.',
            ]);
        }

        $offering->results()->where('status', 'submitted')->update([
            'status' => 'approved',
            'approved_by' => Auth::guard('tenant')->id(),
            'approved_at' => now(),
        ]);

        return back()->with('status', "{$count} student results approved.");
    }

    public function publishResults(CourseOffering $offering)
    {
        abort_unless(
            Auth::guard('tenant')->user()->hasRole('examination_controller'),
            403
        );

        $count = $offering->results()
            ->where('status', 'approved')
            ->count();

        if ($count === 0) {
            throw ValidationException::withMessages([
                'results' => 'Approve results before publishing.',
            ]);
        }

        $offering->results()->where('status', 'approved')->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return back()->with('status', "{$count} results published. Published results are now locked.");
    }

    private function authorizeMarking(CourseOffering $offering): void
    {
        $user = Auth::guard('tenant')->user();

        if (
            $user->hasRole('college_admin') ||
            $user->hasRole('teacher') ||
            $user->hasRole('clinical_instructor')
        ) {
            if ($user->hasRole('college_admin')) {
                return;
            }

            $assigned = DB::connection('tenant')
                ->table('teacher_assignments')
                ->where('course_offering_id', $offering->id)
                ->where('teacher_user_id', $user->id)
                ->exists();

            abort_unless($assigned, 403, 'You are not assigned to this course.');
            return;
        }

        abort(403, 'You are not permitted to enter marks.');
    }

    private function enrolledStudents(CourseOffering $offering)
    {
        $query = StudentEnrollment::with(['student.user'])
            ->where('academic_term_id', $offering->academic_term_id)
            ->where('status', 'enrolled');

        if ($offering->cohort_id) {
            $query->whereHas('student', fn ($q) =>
                $q->where('cohort_id', $offering->cohort_id)
            );
        }

        return $query->get()->pluck('student')->filter()->values();
    }
}
