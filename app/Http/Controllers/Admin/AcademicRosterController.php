<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicRosterController extends Controller
{
    public function index(Request $request)
    {
        $classes = DB::connection('tenant')->table('academic_classes as c')
            ->join('programs as p', 'p.id', '=', 'c.program_id')
            ->join('academic_terms as t', 't.id', '=', 'c.academic_term_id')
            ->where('c.status', 'active')
            ->select(
                'c.id', 'c.name', 'c.section', 'c.capacity',
                'p.name as program_name', 't.semester_number'
            )
            ->orderBy('p.name')
            ->orderBy('t.semester_number')
            ->orderBy('c.section')
            ->get();

        $class = null;
        $students = collect();
        $availableStudents = collect();
        $activeCount = 0;

        if ($request->filled('class_id')) {
            $class = DB::connection('tenant')->table('academic_classes')
                ->where('id', $request->integer('class_id'))
                ->where('status', 'active')
                ->first();

            if ($class) {
                $students = DB::connection('tenant')->table('academic_class_memberships as m')
                    ->join('students as s', 's.id', '=', 'm.student_id')
                    ->leftJoin('users as u', 'u.id', '=', 's.user_id')
                    ->where('m.academic_class_id', $class->id)
                    ->where('m.status', 'active')
                    ->select(
                        'm.id as membership_id',
                        'm.student_id',
                        'm.joined_on',
                        's.admission_number',
                        'u.name'
                    )
                    ->orderBy('u.name')
                    ->get();

                $activeCount = $students->count();

                $alreadyInClass = DB::connection('tenant')->table('academic_class_memberships')
                    ->where('academic_class_id', $class->id)
                    ->where('status', 'active')
                    ->select('student_id');

                $availableStudents = DB::connection('tenant')->table('students as s')
                    ->leftJoin('users as u', 'u.id', '=', 's.user_id')
                    ->where('s.program_id', $class->program_id)
                    ->where(function ($query) use ($class) {
                        if ($class->cohort_id !== null) {
                            $query->where('s.cohort_id', $class->cohort_id);
                        }
                    })
                    ->whereNotIn('s.id', $alreadyInClass)
                    ->whereNotExists(function ($query) {
                        $query->selectRaw('1')
                            ->from('academic_class_memberships as active_membership')
                            ->whereColumn('active_membership.student_id', 's.id')
                            ->where('active_membership.status', 'active');
                    })
                    ->select('s.id', 's.admission_number', 'u.name')
                    ->orderBy('u.name')
                    ->get();
            }
        }

        return view('admin.academics.rosters', compact(
            'classes',
            'class',
            'students',
            'availableStudents',
            'activeCount'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:tenant.academic_classes,id'],
            'student_id' => ['required', 'integer', 'exists:tenant.students,id'],
        ]);

        DB::connection('tenant')->transaction(function () use ($data) {
            $class = DB::connection('tenant')->table('academic_classes')
                ->where('id', $data['class_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            $student = DB::connection('tenant')->table('students')
                ->where('id', $data['student_id'])
                ->lockForUpdate()
                ->first();

            if (! $class || ! $student) {
                throw ValidationException::withMessages([
                    'student_id' => 'The class or student is not available.',
                ]);
            }

            if ((int) $student->program_id !== (int) $class->program_id ||
                ($class->cohort_id !== null &&
                    (int) $student->cohort_id !== (int) $class->cohort_id)) {
                throw ValidationException::withMessages([
                    'student_id' => 'The student must match this class program and cohort.',
                ]);
            }

            $existing = DB::connection('tenant')->table('academic_class_memberships')
                ->where('student_id', $student->id)
                ->where('status', 'active')
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages([
                    'student_id' => 'This student already has an active class membership.',
                ]);
            }

            $count = DB::connection('tenant')->table('academic_class_memberships')
                ->where('academic_class_id', $class->id)
                ->where('status', 'active')
                ->count();

            if ($count >= (int) $class->capacity) {
                throw ValidationException::withMessages([
                    'student_id' => 'This class has reached its capacity.',
                ]);
            }

            DB::connection('tenant')->table('academic_class_memberships')->insert([
                'academic_class_id' => $class->id,
                'student_id' => $student->id,
                'joined_on' => now()->toDateString(),
                'status' => 'active',
                'added_by' => Auth::guard('tenant')->id(),
                'remarks' => 'Added through class roster',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()
            ->route('tenant.admin.academics.rosters.index', ['class_id' => $data['class_id']])
            ->with('success', 'Student added to the class roster.');
    }

    public function destroy(Request $request, int $membership)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:tenant.academic_classes,id'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = DB::connection('tenant')->table('academic_class_memberships')
            ->where('id', $membership)
            ->where('academic_class_id', $data['class_id'])
            ->where('status', 'active')
            ->update([
                'status' => 'removed',
                'left_on' => now()->toDateString(),
                'remarks' => $data['remarks'] ?? 'Removed through class roster',
                'updated_at' => now(),
            ]);

        if (! $updated) {
            throw ValidationException::withMessages([
                'membership' => 'The active class membership was not found.',
            ]);
        }

        return redirect()
            ->route('tenant.admin.academics.rosters.index', ['class_id' => $data['class_id']])
            ->with('success', 'Student removed from the active roster. Historical membership was preserved.');
    }

    public function print(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:tenant.academic_classes,id'],
        ]);

        $class = DB::connection('tenant')->table('academic_classes as c')
            ->join('programs as p', 'p.id', '=', 'c.program_id')
            ->join('academic_terms as t', 't.id', '=', 'c.academic_term_id')
            ->where('c.id', $data['class_id'])
            ->select(
                'c.*',
                'p.name as program_name',
                't.semester_number'
            )
            ->first();

        abort_unless($class, 404);

        $students = DB::connection('tenant')->table('academic_class_memberships as m')
            ->join('students as s', 's.id', '=', 'm.student_id')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->where('m.academic_class_id', $class->id)
            ->where('m.status', 'active')
            ->select('s.admission_number', 'u.name', 'm.joined_on')
            ->orderBy('u.name')
            ->get();

        return view('admin.academics.roster-print', compact('class', 'students'));
    }
}
