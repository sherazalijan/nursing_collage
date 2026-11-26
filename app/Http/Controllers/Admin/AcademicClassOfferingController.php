<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AcademicClassOfferingController extends Controller
{
    public function index(int $classId)
    {
        $db = DB::connection('tenant');

        $class = $db->table('academic_classes as c')
            ->join('programs as p', 'p.id', '=', 'c.program_id')
            ->join('academic_terms as t', 't.id', '=', 'c.academic_term_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.class_teacher_user_id')
            ->where('c.id', $classId)
            ->select(
                'c.*',
                'p.name as program_name',
                'u.name as class_teacher_name',
                DB::raw("CONCAT('Semester ', t.semester_number) as term_name")
            )
            ->first();

        abort_unless($class, 404);

        $query = $db->table('course_offerings as co')
            ->join('academic_terms as t', 't.id', '=', 'co.academic_term_id')
            ->join('subjects as s', 's.id', '=', 'co.subject_id')
            ->where('t.program_id', $class->program_id)
            ->where('co.academic_term_id', $class->academic_term_id)
            ->select('co.id', 'co.subject_id', 's.name as subject_name');

        if (Schema::connection('tenant')->hasColumn('subjects', 'code')) {
            $query->addSelect('s.code as subject_code');
        }

        if (Schema::connection('tenant')->hasColumn('course_offerings', 'cohort_id')
            && $class->cohort_id) {
            $query->where(function ($q) use ($class) {
                $q->whereNull('co.cohort_id')
                    ->orWhere('co.cohort_id', $class->cohort_id);
            });
        }

        $availableOfferings = $query
            ->orderBy('s.name')
            ->get();

        $assigned = $db->table('academic_class_offerings as a')
            ->join('course_offerings as co', 'co.id', '=', 'a.course_offering_id')
            ->join('subjects as s', 's.id', '=', 'co.subject_id')
            ->where('a.academic_class_id', $classId)
            ->select(
                'a.id as link_id',
                'co.id as offering_id',
                'co.offering_code',
                'co.syllabus_summary',
                'co.syllabus_file_path',
                'co.syllabus_file_name',
                's.name as subject_name',
                's.code as subject_code'
            )
            ->orderBy('s.name')
            ->get();

        // Attach assigned teachers for each subject offering
        foreach ($assigned as $subj) {
            $subj->teachers = $db->table('teacher_assignments as ta')
                ->join('users as u', 'u.id', '=', 'ta.teacher_user_id')
                ->where('ta.course_offering_id', $subj->offering_id)
                ->select('u.id', 'u.name', 'ta.assignment_role', 'ta.id as assignment_id')
                ->get();
        }

        $assignedIds = $assigned->pluck('offering_id')->all();

        $availableOfferings = $availableOfferings
            ->reject(fn ($offering) => in_array($offering->id, $assignedIds, true))
            ->values();

        // All active teachers available for assignment
        $teachers = $db->table('users as u')
            ->join('user_roles as ur', 'ur.user_id', '=', 'u.id')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->whereIn('r.slug', ['teacher', 'clinical_instructor'])
            ->where('u.status', 'active')
            ->select('u.id', 'u.name', 'u.username')
            ->distinct()
            ->orderBy('u.name')
            ->get();

        return view('admin.academics.class-subjects', compact(
            'class',
            'assigned',
            'availableOfferings',
            'teachers'
        ));
    }

    public function store(Request $request, int $classId)
    {
        $db = DB::connection('tenant');
        $class = $db->table('academic_classes')->where('id', $classId)->first();
        abort_unless($class, 404);

        $data = $request->validate([
            'course_offering_id' => ['required', 'integer', 'exists:tenant.course_offerings,id'],
            'teacher_user_id' => ['nullable', 'integer', 'exists:tenant.users,id'],
        ]);

        $offering = $db->table('course_offerings as co')
            ->join('academic_terms as t', 't.id', '=', 'co.academic_term_id')
            ->where('co.id', $data['course_offering_id'])
            ->select('co.*', 't.program_id as term_program_id')
            ->first();

        if (! $offering
            || (int) $offering->term_program_id !== (int) $class->program_id
            || (int) $offering->academic_term_id !== (int) $class->academic_term_id) {
            throw ValidationException::withMessages([
                'course_offering_id' => 'This subject offering does not belong to this class program and semester.',
            ]);
        }

        $db->table('academic_class_offerings')->insertOrIgnore([
            'academic_class_id' => $classId,
            'course_offering_id' => $offering->id,
            'assigned_by' => Auth::guard('tenant')->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // If teacher is selected, assign teacher to this subject offering
        if (!empty($data['teacher_user_id'])) {
            $db->table('teacher_assignments')->updateOrInsert(
                [
                    'course_offering_id' => $offering->id,
                    'teacher_user_id' => $data['teacher_user_id'],
                ],
                [
                    'assignment_role' => 'lead',
                    'assigned_by' => Auth::guard('tenant')->id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        return back()->with('success', 'Subject added to this class.');
    }

    /**
     * Assign or edit teacher for a subject offering in this class.
     */
    public function assignTeacher(Request $request, int $classId, int $offeringId)
    {
        $data = $request->validate([
            'teacher_user_id' => ['required', 'integer', 'exists:tenant.users,id'],
            'assignment_role' => ['required', 'in:lead,co_teacher,practical_instructor'],
        ]);

        $db = DB::connection('tenant');

        $db->table('teacher_assignments')->updateOrInsert(
            [
                'course_offering_id' => $offeringId,
                'teacher_user_id' => $data['teacher_user_id'],
            ],
            [
                'assignment_role' => $data['assignment_role'],
                'assigned_by' => Auth::guard('tenant')->id(),
                'updated_at' => now(),
            ]
        );

        return back()->with('success', 'Teacher assigned to this subject offering successfully.');
    }

    /**
     * Remove teacher assignment from this subject.
     */
    public function removeTeacher(int $classId, int $offeringId, int $teacherId)
    {
        DB::connection('tenant')->table('teacher_assignments')
            ->where('course_offering_id', $offeringId)
            ->where('teacher_user_id', $teacherId)
            ->delete();

        return back()->with('success', 'Teacher assignment removed.');
    }

    /**
     * Upload or update course syllabus (description + PDF document).
     */
    public function updateSyllabus(Request $request, int $classId, int $offeringId)
    {
        $data = $request->validate([
            'syllabus_summary' => ['nullable', 'string', 'max:5000'],
            'syllabus_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'], // max 20MB
        ]);

        $offering = CourseOffering::findOrFail($offeringId);

        $update = [
            'syllabus_summary' => $data['syllabus_summary'] ?? $offering->syllabus_summary,
        ];

        if ($request->hasFile('syllabus_pdf')) {
            $file = $request->file('syllabus_pdf');
            $tenantDbName = DB::connection('tenant')->getDatabaseName();
            $path = $file->store("tenants/{$tenantDbName}/syllabus/{$offering->id}", 'local');

            // Delete old file if present
            if ($offering->syllabus_file_path && Storage::disk('local')->exists($offering->syllabus_file_path)) {
                Storage::disk('local')->delete($offering->syllabus_file_path);
            }

            $update['syllabus_file_path'] = $path;
            $update['syllabus_file_name'] = $file->getClientOriginalName();
        }

        $offering->update($update);

        return back()->with('success', 'Syllabus and study material updated successfully.');
    }

    /**
     * Download syllabus PDF.
     */
    public function downloadSyllabus($arg1, $arg2 = null)
    {
        $offeringId = $arg2 !== null ? (int) $arg2 : (int) $arg1;
        $offering = CourseOffering::findOrFail($offeringId);

        abort_unless(
            $offering->syllabus_file_path && Storage::disk('local')->exists($offering->syllabus_file_path),
            404,
            'Syllabus document not found.'
        );

        return Storage::disk('local')->download(
            $offering->syllabus_file_path,
            $offering->syllabus_file_name ?? 'Syllabus.pdf'
        );
    }

    public function destroy(int $classId, int $linkId)
    {
        DB::connection('tenant')->table('academic_class_offerings')
            ->where('id', $linkId)
            ->where('academic_class_id', $classId)
            ->delete();

        return back()->with('success', 'Subject removed from this class. Existing academic records were not deleted.');
    }
}
