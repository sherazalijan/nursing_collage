<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AcademicClassOfferingController
{
    public function index(int $classId)
    {
        $class = DB::table('academic_classes as c')
            ->join('programs as p', 'p.id', '=', 'c.program_id')
            ->join('academic_terms as t', 't.id', '=', 'c.academic_term_id')
            ->where('c.id', $classId)
            ->select('c.*', 'p.name as program_name', 't.name as term_name')
            ->first();

        abort_unless($class, 404);

        $query = DB::table('course_offerings as co')
            ->join('subjects as s', 's.id', '=', 'co.subject_id')
            ->where('co.program_id', $class->program_id)
            ->where('co.academic_term_id', $class->academic_term_id)
            ->select('co.id', 'co.subject_id', 's.name as subject_name');

        if (Schema::hasColumn('subjects', 'code')) {
            $query->addSelect('s.code as subject_code');
        }

        if (Schema::hasColumn('course_offerings', 'cohort_id')
            && $class->cohort_id) {
            $query->where(function ($q) use ($class) {
                $q->whereNull('co.cohort_id')
                    ->orWhere('co.cohort_id', $class->cohort_id);
            });
        }

        $availableOfferings = $query
            ->orderBy('s.name')
            ->get();

        $assigned = DB::table('academic_class_offerings as a')
            ->join('course_offerings as co', 'co.id', '=', 'a.course_offering_id')
            ->join('subjects as s', 's.id', '=', 'co.subject_id')
            ->where('a.academic_class_id', $classId)
            ->select('a.id as link_id', 'co.id as offering_id', 's.name as subject_name')
            ->orderBy('s.name')
            ->get();

        $assignedIds = $assigned->pluck('offering_id')->all();

        $availableOfferings = $availableOfferings
            ->reject(fn ($offering) => in_array($offering->id, $assignedIds))
            ->values();

        return view('admin.academics.class-subjects', compact(
            'class',
            'assigned',
            'availableOfferings'
        ));
    }

    public function store(Request $request, int $classId)
    {
        $class = DB::table('academic_classes')->where('id', $classId)->first();
        abort_unless($class, 404);

        $data = $request->validate([
            'course_offering_id' => ['required', 'integer', 'exists:tenant.course_offerings,id'],
        ]);

        $offering = DB::table('course_offerings')
            ->where('id', $data['course_offering_id'])
            ->first();

        if (!$offering
            || $offering->program_id != $class->program_id
            || $offering->academic_term_id != $class->academic_term_id) {
            throw ValidationException::withMessages([
                'course_offering_id' => 'This subject offering does not belong to this class program and semester.',
            ]);
        }

        if (Schema::hasColumn('course_offerings', 'cohort_id')
            && $offering->cohort_id
            && $offering->cohort_id != $class->cohort_id) {
            throw ValidationException::withMessages([
                'course_offering_id' => 'This subject offering belongs to a different student cohort.',
            ]);
        }

        DB::table('academic_class_offerings')->insertOrIgnore([
            'academic_class_id' => $classId,
            'course_offering_id' => $offering->id,
            'assigned_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Subject added to this class.');
    }

    public function destroy(int $classId, int $linkId)
    {
        DB::table('academic_class_offerings')
            ->where('id', $linkId)
            ->where('academic_class_id', $classId)
            ->delete();

        return back()->with('success', 'Subject removed from this class. Existing academic records were not deleted.');
    }
}
