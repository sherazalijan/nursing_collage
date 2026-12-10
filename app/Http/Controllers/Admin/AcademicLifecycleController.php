<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Cohort;
use App\Models\Student;
use App\Models\StudentAcademicTransition;
use App\Services\Academic\StudentAcademicLifecycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class AcademicLifecycleController extends Controller
{
    public function index(Request $request)
    {
        $students = Student::query()
            ->with(['user', 'program', 'cohort', 'identifiers'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('admission_number', 'like', "%{$search}%")
                        ->orWhereHas('identifiers', fn ($idQuery) => $idQuery->where('value', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('cohort_id'), fn ($q) => $q->where('cohort_id', $request->cohort_id))
            ->orderBy('id', 'desc')
            ->paginate(25)
            ->withQueryString();

        $terms = AcademicTerm::with(['program', 'session'])
            ->orderBy('program_id')
            ->orderBy('semester_number')
            ->get();

        $db = DB::connection('tenant');

        $classCountsByTerm = $db->table('academic_classes')
            ->where('status', 'active')
            ->selectRaw('academic_term_id, COUNT(*) as cnt')
            ->groupBy('academic_term_id')
            ->pluck('cnt', 'academic_term_id');

        $activeByTermViaClass = $db->table('academic_class_memberships as m')
            ->join('academic_classes as c', 'c.id', '=', 'm.academic_class_id')
            ->join('students as s', 's.id', '=', 'm.student_id')
            ->where('m.status', 'active')
            ->where('c.status', 'active')
            ->where('s.academic_status', 'active')
            ->selectRaw('c.academic_term_id, COUNT(DISTINCT m.student_id) as cnt')
            ->groupBy('c.academic_term_id')
            ->pluck('cnt', 'academic_term_id');

        $activeByTermViaEnroll = $db->table('student_enrollments as e')
            ->join('students as s', 's.id', '=', 'e.student_id')
            ->whereIn('e.status', ['enrolled', 'active'])
            ->where('s.academic_status', 'active')
            ->selectRaw('e.academic_term_id, COUNT(DISTINCT e.student_id) as cnt')
            ->groupBy('e.academic_term_id')
            ->pluck('cnt', 'academic_term_id');

        $completedByTerm = $db->table('student_enrollments')
            ->where('status', 'completed')
            ->selectRaw('academic_term_id, COUNT(DISTINCT student_id) as cnt')
            ->groupBy('academic_term_id')
            ->pluck('cnt', 'academic_term_id');

        $termStats = [];
        foreach ($terms as $term) {
            $termStats[$term->id] = [
                'classes' => (int) ($classCountsByTerm->get($term->id) ?? 0),
                'active_students' => max(
                    (int) ($activeByTermViaClass->get($term->id) ?? 0),
                    (int) ($activeByTermViaEnroll->get($term->id) ?? 0)
                ),
                'completed_students' => (int) ($completedByTerm->get($term->id) ?? 0),
            ];
        }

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
            'termStats',
            'cohorts',
            'transitions'
        ));
    }

    public function shiftSemester(Request $request, StudentAcademicLifecycle $lifecycle)
    {
        $data = $request->validate([
            'source_term_id' => ['required', 'integer', 'exists:tenant.academic_terms,id'],
            'target_term_id' => ['nullable', 'integer', 'exists:tenant.academic_terms,id'],
            'next_semester_number' => ['nullable', 'integer', 'min:1', 'max:20'],
            'effective_on' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $result = $lifecycle->shiftWholeSemester(
                (int) $data['source_term_id'],
                ! empty($data['target_term_id']) ? (int) $data['target_term_id'] : null,
                ! empty($data['next_semester_number']) ? (int) $data['next_semester_number'] : null,
                (int) Auth::guard('tenant')->id(),
                $data['effective_on'] ?? now()->toDateString(),
                $data['reason'] ?? null
            );

            return redirect()->route('tenant.admin.academics.lifecycle')
                ->with(
                    'success',
                    "Changed Semester {$result['source_semester']} → Semester {$result['target_semester']}: "
                    ."{$result['moved_students']} student(s) moved cleanly and {$result['created_classes']} new section(s) set up. "
                    ."All old Semester {$result['source_semester']} records remain untouched!"
                );
        } catch (ValidationException $e) {
            return back()
                ->withInput()
                ->withErrors($e->errors());
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['source_term_id' => 'Could not change semester: '.$e->getMessage()]);
        }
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
        $processed = [];

        foreach ($data['student_ids'] as $studentId) {
            try {
                $lifecycle->promote(
                    (int) $studentId,
                    (int) $data['target_term_id'],
                    isset($data['target_cohort_id']) ? (int) $data['target_cohort_id'] : null,
                    (int) Auth::guard('tenant')->id(),
                    $data['effective_on'],
                    $data['reason'] ?? null,
                    $data['remarks'] ?? null
                );

                $success++;
                $processed[] = (int) $studentId;
            } catch (ValidationException $e) {
                $failures[] = "Student #{$studentId}: ".collect($e->errors())->flatten()->first();
            } catch (Throwable $e) {
                report($e);
                $failures[] = "Student #{$studentId}: The operation failed.";
            }
        }

        return redirect()->route('tenant.admin.academics.lifecycle')
            ->with('success', "{$success} student(s) promoted successfully.")
            ->with('processed_students', $processed)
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
        $processed = [];

        foreach ($data['student_ids'] as $studentId) {
            try {
                $lifecycle->transferCohort(
                    (int) $studentId,
                    (int) $data['target_cohort_id'],
                    (int) Auth::guard('tenant')->id(),
                    $data['effective_on'],
                    $data['reason'] ?? null,
                    $data['remarks'] ?? null
                );

                $success++;
                $processed[] = (int) $studentId;
            } catch (ValidationException $e) {
                $failures[] = "Student #{$studentId}: ".collect($e->errors())->flatten()->first();
            } catch (Throwable $e) {
                report($e);
                $failures[] = "Student #{$studentId}: The operation failed.";
            }
        }

        return redirect()->route('tenant.admin.academics.lifecycle')
            ->with('success', "{$success} student(s) transferred successfully.")
            ->with('processed_students', $processed)
            ->with('failures', $failures);
    }

    public function preview(Request $request)
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct'],
            'target_term_id' => ['required', 'integer', 'exists:tenant.academic_terms,id'],
            'target_cohort_id' => ['nullable', 'integer', 'exists:tenant.cohorts,id'],
        ]);

        $db = DB::connection('tenant');
        $target = $db->table('academic_terms')->where('id', $data['target_term_id'])->first();
        $report = [];

        foreach ($data['student_ids'] as $studentId) {
            $student = $db->table('students as s')
                ->leftJoin('users as u', 'u.id', '=', 's.user_id')
                ->where('s.id', $studentId)
                ->select('s.*', 'u.name')
                ->first();

            $reason = null;
            $attendanceRate = null;
            $currentTerm = null;

            if (! $student || ($student->academic_status ?? 'active') !== 'active') {
                $reason = 'Student not found or not active.';
            } elseif (! $target || (int) $target->program_id !== (int) $student->program_id) {
                $reason = 'Target semester belongs to another program.';
            }

            $membership = $db->table('academic_class_memberships as m')
                ->join('academic_classes as c', 'c.id', '=', 'm.academic_class_id')
                ->where('m.student_id', $studentId)
                ->where('m.status', 'active')
                ->where('c.status', 'active')
                ->orderByDesc('m.id')
                ->select('c.academic_term_id')
                ->first();

            $enrollment = $db->table('student_enrollments')
                ->where('student_id', $studentId)
                ->where('status', 'enrolled')
                ->orderByDesc('id')
                ->first();

            $currentTermId = $membership->academic_term_id ?? $enrollment->academic_term_id ?? null;

            if (! $reason && ! $currentTermId) {
                $reason = 'No current active semester enrollment.';
            }

            if ($currentTermId) {
                $currentTerm = $db->table('academic_terms')->where('id', $currentTermId)->first();
            }

            if (! $reason && (! $currentTerm ||
                (int) $target->semester_number !== ((int) $currentTerm->semester_number + 1))) {
                $reason = 'Target must be the immediately following semester.';
            }

            $offeringIds = $currentTerm
                ? $db->table('course_offerings')->where('academic_term_id', $currentTermId)->pluck('id')
                : collect();

            $passing = $offeringIds->isEmpty() ? 0 : $db->table('course_results')
                ->whereIn('course_offering_id', $offeringIds)
                ->where('student_id', $studentId)
                ->whereIn('status', ['approved', 'published'])
                ->where('is_pass', true)
                ->count();

            if (! $reason && $offeringIds->isEmpty()) {
                $reason = 'No course offerings exist in the current semester.';
            } elseif (! $reason && $passing !== $offeringIds->count()) {
                $reason = ($offeringIds->count() - $passing).' course result(s) are missing, unapproved, unpublished or failed.';
            }

            $sessions = $offeringIds->isEmpty() ? 0 : $db->table('attendance_sessions')
                ->whereIn('course_offering_id', $offeringIds)->count();

            $attended = $offeringIds->isEmpty() ? 0 : $db->table('attendance_records as ar')
                ->join('attendance_sessions as ats', 'ats.id', '=', 'ar.attendance_session_id')
                ->whereIn('ats.course_offering_id', $offeringIds)
                ->where('ar.student_id', $studentId)
                ->whereIn('ar.status', ['present', 'late'])
                ->count();

            $minAttendance = (float) config('academic.promotion.minimum_attendance_percentage', 75);
            if ($sessions > 0) {
                $attendanceRate = round(($attended / $sessions) * 100, 2);
                if (! $reason && $attendanceRate < $minAttendance) {
                    $reason = "Attendance is {$attendanceRate}%; minimum required is {$minAttendance}%.";
                }
            }

            if (! $reason && $db->table('student_enrollments')
                ->where('student_id', $studentId)
                ->where('academic_term_id', $data['target_term_id'])
                ->exists()) {
                $reason = 'Student already has an enrollment in the target semester.';
            }

            $report[] = [
                'student_id' => $studentId,
                'student_name' => $student->name ?? "Student #{$studentId}",
                'current_semester' => $currentTerm->semester_number ?? '—',
                'target_semester' => $target->semester_number ?? '—',
                'courses' => $offeringIds->count(),
                'passing_results' => $passing,
                'attendance' => $attendanceRate,
                'eligible' => $reason === null,
                'reason' => $reason ?? 'Meets promotion requirements.',
            ];
        }

        return view('admin.academics.promotion-preview', [
            'report' => $report,
            'target' => $target,
            'targetCohortId' => $data['target_cohort_id'] ?? null,
        ]);
    }
}
