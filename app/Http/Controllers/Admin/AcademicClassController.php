<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicClassController extends Controller
{
    private function db()
    {
        return DB::connection('tenant');
    }

    public function index(Request $request)
    {
        $db = $this->db();
        $selectedTermId = $request->integer('academic_term_id') ?: null;

        $classesQuery = $db->table('academic_classes as c')
            ->join('programs as p', 'p.id', '=', 'c.program_id')
            ->join('academic_terms as t', 't.id', '=', 'c.academic_term_id')
            ->leftJoin('academic_sessions as s', 's.id', '=', 't.academic_session_id')
            ->leftJoin('cohorts as h', 'h.id', '=', 'c.cohort_id')
            ->select(
                'c.*',
                'p.name as program_name',
                'p.code as program_code',
                't.semester_number',
                's.name as session_name',
                'h.name as cohort_name'
            )
            ->when($selectedTermId, fn ($q) => $q->where('c.academic_term_id', $selectedTermId))
            ->when($request->filled('search'), function ($query) use ($request, $db) {
                $search = trim($request->search);
                $like = $db->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $query->where(function ($q) use ($search, $like) {
                    $q->where('c.name', $like, "%{$search}%")
                        ->orWhere('c.class_code', $like, "%{$search}%")
                        ->orWhere('p.name', $like, "%{$search}%");
                });
            })
            ->orderBy('p.name')
            ->orderBy('t.semester_number')
            ->orderBy('c.section');

        $classes = $classesQuery->paginate(50)->withQueryString();

        $countsByClass = $db->table('academic_class_memberships')
            ->where('status', 'active')
            ->selectRaw('academic_class_id, COUNT(*) as cnt')
            ->groupBy('academic_class_id')
            ->pluck('cnt', 'academic_class_id');

        $completedCountsByClass = $db->table('academic_class_memberships')
            ->where('status', 'completed')
            ->selectRaw('academic_class_id, COUNT(*) as cnt')
            ->groupBy('academic_class_id')
            ->pluck('cnt', 'academic_class_id');

        foreach ($classes as $class) {
            $class->student_count = (int) ($countsByClass->get($class->id) ?? 0);
            $class->completed_count = (int) ($completedCountsByClass->get($class->id) ?? 0);
        }

        $classesBySemester = $classes->getCollection()->groupBy(function ($class) {
            $prog = $class->program_code ?: $class->program_name;
            $sess = $class->session_name ? " ({$class->session_name})" : '';

            return "{$prog} · Semester {$class->semester_number}{$sess}";
        })->map(fn ($group, $label) => [
            'label' => $label,
            'classes' => $group->values(),
            'total_students' => $group->sum('student_count'),
        ])->values();

        $programs = $db->table('programs')->where('status', 'active')->orderBy('name')->get();

        $terms = $db->table('academic_terms as t')
            ->join('programs as p', 'p.id', '=', 't.program_id')
            ->leftJoin('academic_sessions as s', 's.id', '=', 't.academic_session_id')
            ->select('t.*', 'p.name as program_name', 's.name as session_name')
            ->orderBy('p.name')->orderBy('t.semester_number')->get();

        $cohorts = $db->table('cohorts')->where('status', 'active')->orderBy('name')->get();

        $teachers = $db->table('users as u')
            ->join('user_roles as ur', 'ur.user_id', '=', 'u.id')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->whereIn('r.slug', ['teacher', 'clinical_instructor'])
            ->where('u.status', 'active')
            ->select('u.id', 'u.name', 'u.username')
            ->distinct()
            ->orderBy('u.name')
            ->get();

        $selectedClass = null;
        $roster = collect();

        if ($request->filled('class_id')) {
            $selectedClass = $db->table('academic_classes')->where('id', $request->class_id)->first();

            if ($selectedClass) {
                $roster = $db->table('academic_class_memberships as m')
                    ->join('students as st', 'st.id', '=', 'm.student_id')
                    ->leftJoin('users as u', 'u.id', '=', 'st.user_id')
                    ->where('m.academic_class_id', $selectedClass->id)
                    ->where('m.status', 'active')
                    ->select(
                        'm.id as membership_id',
                        'm.joined_on',
                        'm.status as membership_status',
                        'st.id as student_id',
                        'st.admission_number',
                        'u.name',
                        'u.email',
                        'u.phone'
                    )
                    ->orderBy('u.name')
                    ->get();
            }
        }

        $availableStudents = $db->table('students as st')
            ->leftJoin('users as u', 'u.id', '=', 'st.user_id')
            ->select('st.id', 'st.admission_number', 'u.name', 'u.email')
            ->where(function ($q) {
                $q->whereNull('st.academic_status')
                    ->orWhere('st.academic_status', 'active');
            })
            ->orderBy('u.name')
            ->limit(1000)
            ->get();

        return view('admin.academics.classes', compact(
            'classes', 'classesBySemester', 'selectedTermId',
            'programs', 'terms', 'cohorts', 'teachers',
            'selectedClass', 'roster', 'availableStudents'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_code' => ['required', 'string', 'max:80', 'unique:tenant.academic_classes,class_code'],
            'name' => ['required', 'string', 'max:150'],
            'program_id' => ['required', 'integer', 'exists:tenant.programs,id'],
            'academic_term_id' => ['required', 'integer', 'exists:tenant.academic_terms,id'],
            'cohort_id' => ['nullable', 'integer', 'exists:tenant.cohorts,id'],
            'section' => ['required', 'string', 'max:30'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'room_label' => ['nullable', 'string', 'max:100'],
            'class_teacher_user_id' => ['nullable', 'integer', 'exists:tenant.users,id'],
        ]);

        $db = $this->db();
        $term = $db->table('academic_terms')->where('id', $data['academic_term_id'])->first();

        if (! $term || (int) $term->program_id !== (int) $data['program_id']) {
            throw ValidationException::withMessages([
                'academic_term_id' => 'The selected semester does not belong to this program.',
            ]);
        }

        if (! empty($data['cohort_id'])) {
            $cohort = $db->table('cohorts')->where('id', $data['cohort_id'])->first();

            if (! $cohort || (int) $cohort->program_id !== (int) $data['program_id']) {
                throw ValidationException::withMessages([
                    'cohort_id' => 'The selected cohort must belong to the selected program.',
                ]);
            }
        }

        $id = $db->table('academic_classes')->insertGetId([
            ...$data,
            'status' => 'active',
            'created_by' => Auth::guard('tenant')->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('tenant.admin.academics.classes', ['class_id' => $id])
            ->with('success', 'Class created successfully.');
    }

    public function update(Request $request, int $classId)
    {
        $class = $this->db()->table('academic_classes')->where('id', $classId)->first();

        abort_unless($class, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'section' => ['required', 'string', 'max:30'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'room_label' => ['nullable', 'string', 'max:100'],
            'class_teacher_user_id' => ['nullable', 'integer', 'exists:tenant.users,id'],
            'status' => ['required', 'in:active,inactive,completed'],
        ]);

        $this->db()->table('academic_classes')->where('id', $classId)->update([
            ...$data,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Class updated successfully.');
    }

    public function addStudent(Request $request, int $classId)
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:tenant.students,id'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $db = $this->db();

        $class = $db->table('academic_classes')->where('id', $classId)->first();
        $student = $db->table('students')->where('id', $data['student_id'])->lockForUpdate()->first();

        abort_unless($class && $student, 404);

        if ($student->program_id && (int) $student->program_id !== (int) $class->program_id) {
            throw ValidationException::withMessages([
                'student_id' => 'This student belongs to a different academic program.',
            ]);
        }

        $existing = $db->table('academic_class_memberships')
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->first();

        if ($existing && (int) $existing->academic_class_id !== $classId) {
            throw ValidationException::withMessages([
                'student_id' => 'This student is already assigned to another active class. Transfer them first.',
            ]);
        }

        if ($existing) {
            return back()->with('success', 'Student is already in this class.');
        }

        if ($class->capacity) {
            $count = $db->table('academic_class_memberships')
                ->where('academic_class_id', $classId)
                ->where('status', 'active')
                ->count();

            if ($count >= $class->capacity) {
                throw ValidationException::withMessages([
                    'student_id' => 'This class has reached its capacity.',
                ]);
            }
        }

        $db->transaction(function () use ($db, $classId, $student, $data) {
            $db->table('academic_class_memberships')->insert([
                'academic_class_id' => $classId,
                'student_id' => $student->id,
                'joined_on' => now()->toDateString(),
                'status' => 'active',
                'added_by' => Auth::guard('tenant')->id(),
                'remarks' => $data['remarks'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Student added to class.');
    }

    public function removeStudent(int $classId, int $studentId)
    {
        $membership = $this->db()->table('academic_class_memberships')
            ->where('academic_class_id', $classId)
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->first();

        abort_unless($membership, 404);

        $this->db()->table('academic_class_memberships')
            ->where('id', $membership->id)
            ->update([
                'status' => 'transferred',
                'left_on' => now()->toDateString(),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Student removed from the active roster. Historical membership was preserved.');
    }
}
