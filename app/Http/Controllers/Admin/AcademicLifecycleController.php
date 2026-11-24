<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Cohort;
use App\Models\Student;
use App\Models\StudentAcademicTransition;
use App\Services\Academic\StudentAcademicLifecycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class AcademicLifecycleController extends Controller
{
    public function index(Request $request)
    {
        $students = Student::query()
            ->with(['user', 'program', 'cohort'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('student_number', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('cohort_id'), fn ($q) => $q->where('cohort_id', $request->cohort_id))
            ->orderBy('id', 'desc')
            ->paginate(25)
            ->withQueryString();

        $terms = AcademicTerm::with(['program', 'session'])
            ->orderBy('semester_number')
            ->get();

        $cohorts = Cohort::with('program')
            ->orderBy('name')
            ->get();

        $transitions = StudentAcademicTransition::with([
            'student.user',
            'fromCohort',
            'toCohort',
            'fromTerm',
            'toTerm',
            'approver',
        ])->latest()->paginate(20, ['*'], 'history_page');

        return view('admin.academics.lifecycle', compact(
            'students',
            'terms',
            'cohorts',
            'transitions'
        ));
    }

    public function promote(Request $request, StudentAcademicLifecycle $lifecycle)
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct'],
            'target_term_id' => ['required', 'integer', 'exists:tenant.academic_terms,id'],
            'target_cohort_id' => ['nullable', 'integer', 'exists:tenant.cohorts,id'],
            'effective_on' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        $success = 0;
        $failures = [];

        foreach ($data['student_ids'] as $studentId) {
            try {
                $lifecycle->promote(
                    (int) $studentId,
                    (int) $data['target_term_id'],
                    isset($data['target_cohort_id']) ? (int) $data['target_cohort_id'] : null,
                    (int) auth()->id(),
                    $data['effective_on'],
                    $data['reason'] ?? null,
                    $data['remarks'] ?? null
                );

                $success++;
            } catch (ValidationException $e) {
                $failures[] = "Student #{$studentId}: " . collect($e->errors())->flatten()->first();
            } catch (Throwable $e) {
                report($e);
                $failures[] = "Student #{$studentId}: The operation failed.";
            }
        }

        return redirect()->route('tenant.admin.academics.lifecycle')
            ->with('success', "{$success} student(s) promoted successfully.")
            ->with('failures', $failures);
    }

    public function transfer(Request $request, StudentAcademicLifecycle $lifecycle)
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct'],
            'target_cohort_id' => ['required', 'integer', 'exists:tenant.cohorts,id'],
            'effective_on' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        $success = 0;
        $failures = [];

        foreach ($data['student_ids'] as $studentId) {
            try {
                $lifecycle->transferCohort(
                    (int) $studentId,
                    (int) $data['target_cohort_id'],
                    (int) auth()->id(),
                    $data['effective_on'],
                    $data['reason'] ?? null,
                    $data['remarks'] ?? null
                );

                $success++;
            } catch (ValidationException $e) {
                $failures[] = "Student #{$studentId}: " . collect($e->errors())->flatten()->first();
            } catch (Throwable $e) {
                report($e);
                $failures[] = "Student #{$studentId}: The operation failed.";
            }
        }

        return redirect()->route('tenant.admin.academics.lifecycle')
            ->with('success', "{$success} student(s) transferred successfully.")
            ->with('failures', $failures);
    }
}
