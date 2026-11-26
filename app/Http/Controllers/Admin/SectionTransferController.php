<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SectionTransferController extends Controller
{
    public function index()
    {
        $students = DB::connection('tenant')->table('students as s')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->join('academic_class_memberships as m', function ($join) {
                $join->on('m.student_id', '=', 's.id')
                    ->where('m.status', '=', 'active');
            })
            ->join('academic_classes as c', 'c.id', '=', 'm.academic_class_id')
            ->where('c.status', 'active')
            ->select(
                's.id',
                's.admission_number',
                's.program_id',
                's.cohort_id',
                'u.name',
                'c.name as class_name',
                'c.section',
                'c.academic_term_id',
                'c.id as current_class_id'
            )
            ->orderBy('u.name')
            ->get();

        $classes = DB::connection('tenant')->table('academic_classes as c')
            ->join('programs as p', 'p.id', '=', 'c.program_id')
            ->join('academic_terms as t', 't.id', '=', 'c.academic_term_id')
            ->where('c.status', 'active')
            ->select(
                'c.id',
                'c.name',
                'c.section',
                'c.program_id',
                'c.cohort_id',
                'c.academic_term_id',
                'c.capacity',
                'p.name as program_name',
                't.semester_number'
            )
            ->orderBy('p.name')
            ->orderBy('t.semester_number')
            ->orderBy('c.section')
            ->get();

        return view('admin.academics.section-transfers', compact(
            'students',
            'classes'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct'],
            'target_class_id' => ['required', 'integer', 'exists:tenant.academic_classes,id'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $transferred = 0;

        DB::connection('tenant')->transaction(function () use ($data, &$transferred) {
            $target = DB::connection('tenant')->table('academic_classes')
                ->where('id', $data['target_class_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $target) {
                throw ValidationException::withMessages([
                    'target_class_id' => 'The destination class is not active.',
                ]);
            }

            $activeCount = DB::connection('tenant')->table('academic_class_memberships')
                ->where('academic_class_id', $target->id)
                ->where('status', 'active')
                ->count();

            $remaining = max(0, (int) $target->capacity - $activeCount);

            if ($remaining < count($data['student_ids'])) {
                throw ValidationException::withMessages([
                    'target_class_id' => "The destination class has capacity for only {$remaining} additional student(s).",
                ]);
            }

            foreach ($data['student_ids'] as $studentId) {
                $student = DB::connection('tenant')->table('students')
                    ->where('id', $studentId)
                    ->lockForUpdate()
                    ->first();

                if (! $student) {
                    throw ValidationException::withMessages([
                        'student_ids' => "Student ID {$studentId} was not found.",
                    ]);
                }

                $membership = DB::connection('tenant')->table('academic_class_memberships as m')
                    ->join('academic_classes as c', 'c.id', '=', 'm.academic_class_id')
                    ->where('m.student_id', $studentId)
                    ->where('m.status', 'active')
                    ->where('c.status', 'active')
                    ->select('m.*', 'c.program_id', 'c.academic_term_id', 'c.cohort_id')
                    ->lockForUpdate()
                    ->first();

                if (! $membership) {
                    throw ValidationException::withMessages([
                        'student_ids' => "Student ID {$studentId} has no active class membership.",
                    ]);
                }

                if ((int) $membership->academic_class_id === (int) $target->id) {
                    throw ValidationException::withMessages([
                        'student_ids' => "Student ID {$studentId} is already in the destination class.",
                    ]);
                }

                $sameProgram = (int) $membership->program_id === (int) $target->program_id;
                $sameTerm = (int) $membership->academic_term_id === (int) $target->academic_term_id;
                $sameCohort = $membership->cohort_id == $target->cohort_id;
                $studentProgramMatches = (int) $student->program_id === (int) $target->program_id;
                $studentCohortMatches = $student->cohort_id == $target->cohort_id;

                if (! $sameProgram || ! $sameTerm || ! $sameCohort ||
                    ! $studentProgramMatches || ! $studentCohortMatches) {
                    throw ValidationException::withMessages([
                        'target_class_id' => 'All selected students must match the destination class program, semester, and cohort.',
                    ]);
                }

                DB::connection('tenant')->table('academic_class_memberships')
                    ->where('id', $membership->id)
                    ->update([
                        'status' => 'transferred',
                        'left_on' => now()->toDateString(),
                        'remarks' => $data['remarks'] ?? 'Section transfer',
                        'updated_at' => now(),
                    ]);

                DB::connection('tenant')->table('academic_class_memberships')->insert([
                    'academic_class_id' => $target->id,
                    'student_id' => $studentId,
                    'joined_on' => now()->toDateString(),
                    'status' => 'active',
                    'added_by' => Auth::guard('tenant')->id(),
                    'remarks' => $data['remarks'] ?? 'Section transfer',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $transferred++;
            }
        });

        return redirect()
            ->route('tenant.admin.academics.section-transfers.index')
            ->with('success', "{$transferred} student(s) successfully transferred. Previous class history has been preserved.");
    }
}
