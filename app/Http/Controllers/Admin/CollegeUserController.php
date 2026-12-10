<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\AttendanceRecord;
use App\Models\Cohort;
use App\Models\FeeInvoice;
use App\Models\ParentStudentLink;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentStatusHistory;
use App\Models\TenantUser;
use App\Services\Tenancy\TenantUserProvisioner;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class CollegeUserController extends Controller
{
    public function index(Request $request)
    {
        $like = DB::connection('tenant')->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query = TenantUser::with([
            'roles',
            'student.identifiers',
            'student.program',
            'student.cohort',
            'student.parentLinks.parent',
            'student.enrollments.term',
            'student.classMemberships' => fn ($q) => $q->where('status', 'active')->with('academicClass.term'),
            'student.feeInvoices.payments.refunds',
            'student.attendanceRecords',
            'student.courseResults' => fn ($q) => $q->where('status', 'published'),
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search, $like) {
                $q->where('name', $like, "%{$search}%")
                    ->orWhere('username', $like, "%{$search}%")
                    ->orWhere('email', $like, "%{$search}%")
                    ->orWhere('phone', $like, "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search, $like) {
                        $sq->where('admission_number', $like, "%{$search}%")
                            ->orWhere('father_name', $like, "%{$search}%")
                            ->orWhere('father_phone', $like, "%{$search}%");
                    })
                    ->orWhereHas('student.identifiers', function ($identifier) use ($search, $like) {
                        $identifier->where('value', $like, "%{$search}%");
                    });
            });
        }

        if ($role = $request->query('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('slug', $role));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($program = $request->query('program')) {
            $query->whereHas('student', function ($q) use ($program, $like) {
                $q->where('program_name', $like, "%{$program}%")
                    ->orWhereHas('program', fn ($pq) => $pq->where('name', $like, "%{$program}%")->orWhere('code', $like, "%{$program}%"));
            });
        }

        if ($cohort = $request->query('cohort')) {
            $query->whereHas('student', function ($q) use ($cohort, $like) {
                $q->where('cohort_name', $like, "%{$cohort}%")
                    ->orWhereHas('cohort', fn ($cq) => $cq->where('name', $like, "%{$cohort}%")->orWhere('code', $like, "%{$cohort}%"));
            });
        }

        if ($termId = $request->integer('academic_term_id')) {
            $query->whereHas('student', function ($sq) use ($termId) {
                $sq->whereHas('enrollments', fn ($eq) => $eq->where('academic_term_id', $termId)->whereIn('status', ['enrolled', 'active', 'completed']))
                    ->orWhereHas('classMemberships', fn ($cq) => $cq->whereIn('status', ['active', 'completed'])
                        ->whereHas('academicClass', fn ($ac) => $ac->where('academic_term_id', $termId)));
            });
        }

        if ($classId = $request->query('academic_class_id')) {
            $query->whereHas('student.classMemberships', function ($q) use ($classId) {
                $q->where('academic_class_id', (int) $classId)->whereIn('status', ['active', 'completed']);
            });
        }

        if ($section = trim((string) $request->query('section', ''))) {
            $query->whereHas('student.classMemberships', function ($q) use ($section, $like) {
                $q->where('status', 'active')
                    ->whereHas('academicClass', fn ($cq) => $cq->where('section', $like, $section));
            });
        }

        $users = $query->latest()->paginate(25)->withQueryString();

        $studentCount = Student::count();
        $staffCount = TenantUser::whereHas('roles', fn ($q) => $q->whereIn('slug', ['teacher', 'clinical_instructor', 'principal', 'hod', 'accountant', 'examination_controller', 'librarian', 'hr', 'hospital_coordinator']))->count();
        $parentCount = TenantUser::whereHas('roles', fn ($q) => $q->where('slug', 'parent'))->count();
        $totalUserCount = TenantUser::count();

        $academicTerms = AcademicTerm::with(['program', 'session'])
            ->orderBy('program_id')
            ->orderBy('semester_number')
            ->get();

        $academicClasses = AcademicClass::with(['program', 'term.session'])
            ->withCount([
                'memberships as active_students_count' => fn ($q) => $q->where('status', 'active'),
                'memberships as completed_students_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->where('status', 'active')
            ->orderBy('academic_term_id')
            ->orderBy('name')
            ->orderBy('section')
            ->get();

        $classesBySemester = $academicClasses->groupBy(function ($cls) {
            if (! $cls->term) {
                return 'Other Classes';
            }
            $prog = $cls->program?->code ?? $cls->program?->name ?? 'Program';

            return "{$prog} · Semester {$cls->term->semester_number}";
        });

        $sections = AcademicClass::where('status', 'active')
            ->distinct()
            ->orderBy('section')
            ->pluck('section');

        return view('admin.users.index', [
            'college' => $request->attributes->get('tenant'),
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'programs' => Program::orderBy('name')->get(),
            'cohorts' => Cohort::orderBy('name')->get(),
            'academicTerms' => $academicTerms,
            'academicClasses' => $academicClasses,
            'classesBySemester' => $classesBySemester,
            'sections' => $sections,
            'studentCount' => $studentCount,
            'staffCount' => $staffCount,
            'parentCount' => $parentCount,
            'totalUserCount' => $totalUserCount,
        ]);
    }

    public function store(Request $request, TenantUserProvisioner $provisioner)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'username' => ['nullable', 'string', 'max:100'],
            'role' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'identifier' => ['nullable', 'string', 'max:100'],
            'identifier_type' => ['nullable', 'in:roll_number,file_number'],
            'father_name' => ['nullable', 'string', 'max:190'],
            'father_phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:3000'],
            'admission_date' => ['nullable', 'date'],
            'admission_number' => ['nullable', 'string', 'max:100'],
            'program_name' => ['nullable', 'string', 'max:190'],
            'cohort_name' => ['nullable', 'string', 'max:190'],
            'academic_class_id' => ['nullable', 'integer', 'exists:tenant.academic_classes,id'],
        ]);

        $data['identifier_type'] = $data['identifier_type'] ?? 'roll_number';

        if (! Role::where('slug', $data['role'])->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Please select a valid college role.',
            ]);
        }

        if ($data['role'] !== 'student' && empty($data['email']) && empty($data['username'])) {
            throw ValidationException::withMessages([
                'email' => 'An email address (or username) is required for staff and faculty accounts.',
            ]);
        }

        if ($data['role'] === 'student' && empty($data['identifier'])) {
            throw ValidationException::withMessages([
                'identifier' => 'A student roll number or file number is required.',
            ]);
        }

        $profile = [
            'phone' => $data['phone'] ?? null,
            'father_name' => $data['father_name'] ?? null,
            'father_phone' => $data['father_phone'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
            'address' => $data['address'] ?? null,
            'admission_date' => $data['admission_date'] ?? null,
            'admission_number' => $data['admission_number'] ?? null,
            'program_name' => $data['program_name'] ?? null,
            'cohort_name' => $data['cohort_name'] ?? null,
            'academic_class_id' => $data['academic_class_id'] ?? null,
        ];

        $college = $request->attributes->get('tenant');

        try {
            $result = $provisioner->create(
                $college->slug,
                $data['name'],
                $data['username'] ?? '',
                $data['role'],
                $data['email'] ?? null,
                $data['identifier'] ?? null,
                $data['identifier_type'],
                $profile
            );

            return redirect()
                ->route('tenant.admin.users.index')
                ->with('activation_url', $result['activation_url'])
                ->with('temporary_password', $result['temporary_password'])
                ->with('created_username', $result['user']->username);

        } catch (Throwable $e) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['creation' => $e->getMessage()]);
        }
    }

    public function showStudent(int $studentId)
    {
        $student = Student::query()
            ->with([
                'user.roles',
                'identifiers',
                'program',
                'cohort',
                'enrollments.term.program',
                'clinicalRotations.site',
                'statusHistories.changer',
                'transitions.fromTerm',
                'transitions.toTerm',
                'classMemberships' => fn ($q) => $q->where('status', 'active')->with('academicClass'),
                'courseResults' => fn ($q) => $q->with(['offering.subject', 'offering.term'])->latest('published_at'),
            ])
            ->findOrFail($studentId);

        $parentLinks = ParentStudentLink::query()
            ->with('parent')
            ->where('student_id', $student->id)
            ->latest()
            ->get();

        $studentDocuments = StudentDocument::query()
            ->with('verifier')
            ->where('student_id', $student->id)
            ->latest()
            ->get();

        $attendanceTotal = AttendanceRecord::query()->where('student_id', $student->id)->count();
        $attendancePresent = AttendanceRecord::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['present', 'late'])
            ->count();

        $invoices = FeeInvoice::with(['installment', 'payments' => fn ($q) => $q->where('status', 'posted'), 'payments.refunds'])
            ->where('student_id', $student->id)
            ->latest('issue_date')
            ->get();
        $totalBilled = round((float) $invoices->sum('total_amount'), 2);
        $totalPaid = round((float) $invoices->sum('paid_amount'), 2);
        $outstanding = max(0, round($totalBilled - $totalPaid, 2));

        return view('admin.users.student-profile', [
            'student' => $student,
            'user' => $student->user,
            'parentLinks' => $parentLinks,
            'studentDocuments' => $studentDocuments,
            'invoices' => $invoices,
            'programs' => Program::orderBy('name')->get(),
            'cohorts' => Cohort::orderBy('name')->get(),
            'academicClasses' => AcademicClass::where('status', 'active')->orderBy('name')->get(),
            'attendanceSummary' => [
                'total' => $attendanceTotal,
                'present' => $attendancePresent,
                'rate' => $attendanceTotal > 0 ? round(($attendancePresent / $attendanceTotal) * 100, 1) : null,
            ],
            'financeSummary' => [
                'billed' => $totalBilled,
                'paid' => $totalPaid,
                'outstanding' => $outstanding,
            ],
            'photoDocument' => $studentDocuments->firstWhere('document_type', 'photograph'),
            'college' => request()->attributes->get('tenant'),
        ]);
    }

    public function updateStudent(Request $request, int $studentId)
    {
        $student = Student::query()->findOrFail($studentId);
        $user = $student->user;

        if (! $user) {
            abort(404, 'Student account not found.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('tenant.users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'father_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:60'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
            'address' => ['nullable', 'string', 'max:2000'],
            'admission_date' => ['nullable', 'date'],
            'admission_number' => ['nullable', 'string', 'max:100'],
            'program_id' => ['nullable', 'integer', 'exists:tenant.programs,id'],
            'cohort_id' => ['nullable', 'integer', 'exists:tenant.cohorts,id'],
            'program_name' => ['nullable', 'string', 'max:255'],
            'cohort_name' => ['nullable', 'string', 'max:255'],
            'previous_qualification' => ['nullable', 'string', 'max:255'],
            'previous_institution' => ['nullable', 'string', 'max:255'],
            'previous_marks_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'disciplinary_notes' => ['nullable', 'string', 'max:3000'],
            'status_change_reason' => ['nullable', 'string', 'max:500'],
            'academic_status' => [
                'required',
                'in:active,graduated,suspended,withdrawn,deferred,transferred',
            ],
        ]);

        $program = ! empty($validated['program_id']) ? Program::find($validated['program_id']) : null;
        $cohort = ! empty($validated['cohort_id']) ? Cohort::find($validated['cohort_id']) : null;

        if ($cohort && $program && (int) $cohort->program_id !== (int) $program->id) {
            throw ValidationException::withMessages([
                'cohort_id' => 'Selected cohort does not belong to the selected program.',
            ]);
        }

        $actorId = Auth::guard('tenant')->id();

        DB::connection('tenant')->transaction(
            function () use ($validated, $studentId, $program, $cohort, $actorId) {
                $lockedStudent = Student::query()
                    ->lockForUpdate()
                    ->findOrFail($studentId);

                $lockedUser = $lockedStudent->user;

                if (! $lockedUser) {
                    abort(404, 'Student account not found.');
                }

                $previousStatus = $lockedStudent->academic_status;

                $lockedUser->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                ]);

                $lockedStudent->update([
                    'father_name' => $validated['father_name'] ?? null,
                    'father_phone' => $validated['father_phone'] ?? null,
                    'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
                    'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
                    'emergency_contact_relation' => $validated['emergency_contact_relation'] ?? null,
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                    'gender' => $validated['gender'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'admission_date' => $validated['admission_date'] ?? null,
                    'admission_number' => $validated['admission_number'] ?? null,
                    'program_id' => $program?->id ?? $lockedStudent->program_id,
                    'cohort_id' => $cohort?->id ?? $lockedStudent->cohort_id,
                    'program_name' => $program?->name ?? ($validated['program_name'] ?? null),
                    'cohort_name' => $cohort?->name ?? ($validated['cohort_name'] ?? null),
                    'previous_qualification' => $validated['previous_qualification'] ?? null,
                    'previous_institution' => $validated['previous_institution'] ?? null,
                    'previous_marks_percentage' => $validated['previous_marks_percentage'] ?? null,
                    'disciplinary_notes' => $validated['disciplinary_notes'] ?? null,
                    'academic_status' => $validated['academic_status'],
                ]);

                if ($previousStatus !== $validated['academic_status']) {
                    StudentStatusHistory::create([
                        'student_id' => $lockedStudent->id,
                        'from_status' => $previousStatus,
                        'to_status' => $validated['academic_status'],
                        'reason' => $validated['status_change_reason'] ?? 'Updated from student profile',
                        'changed_by' => $actorId,
                        'changed_at' => now(),
                    ]);
                }
            }
        );

        return redirect()
            ->route('tenant.admin.students.show', $studentId)
            ->with('success', 'Student profile updated successfully.');
    }

    public function uploadStudentDocument(Request $request, int $studentId)
    {
        $validated = $request->validate([
            'document_type' => [
                'required',
                'in:photograph,cnic_bform,admission_form,matric_certificate,fsc_certificate,transcript,medical_certificate,other',
            ],
            'document' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,jpg,jpeg,png,doc,docx',
            ],
        ]);

        $student = Student::query()->findOrFail($studentId);
        $file = $request->file('document');
        $path = $file->store('tenants/'.DB::connection('tenant')->getDatabaseName()."/students/{$student->id}/documents", 'local');

        StudentDocument::create([
            'student_id' => $student->id,
            'document_type' => $validated['document_type'],
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => Auth::guard('tenant')->id(),
            'verification_status' => 'pending',
        ]);

        return back()->with('success', 'Student document uploaded successfully.');
    }

    public function verifyStudentDocument(Request $request, int $studentId, int $documentId)
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'in:pending,verified,rejected'],
            'verification_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $student = Student::query()->findOrFail($studentId);
        $document = StudentDocument::query()
            ->where('student_id', $student->id)
            ->findOrFail($documentId);

        $document->update([
            'verification_status' => $validated['verification_status'],
            'verification_notes' => $validated['verification_notes'] ?? null,
            'verified_by' => Auth::guard('tenant')->id(),
            'verified_at' => $validated['verification_status'] === 'pending' ? null : now(),
        ]);

        return back()->with('success', 'Document verification status updated.');
    }

    public function downloadStudentDocument(int $studentId, int $documentId)
    {
        $student = Student::query()->findOrFail($studentId);
        $document = StudentDocument::query()
            ->where('student_id', $student->id)
            ->findOrFail($documentId);

        abort_unless(
            Storage::disk('local')->exists($document->file_path),
            404
        );

        return Storage::disk('local')
            ->download($document->file_path, $document->original_name);
    }

    public function deleteStudentDocument(int $studentId, int $documentId)
    {
        $student = Student::query()->findOrFail($studentId);
        $document = StudentDocument::query()
            ->where('student_id', $student->id)
            ->findOrFail($documentId);

        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Student document deleted.');
    }

    public function bulkStudentStatus(Request $request)
    {
        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct', 'exists:tenant.students,id'],
            'academic_status' => ['required', 'in:active,graduated,suspended,withdrawn,deferred,transferred'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $actorId = Auth::guard('tenant')->id();
        $updated = 0;

        DB::connection('tenant')->transaction(function () use ($validated, $actorId, &$updated) {
            $students = Student::query()
                ->whereIn('id', $validated['student_ids'])
                ->lockForUpdate()
                ->get();

            foreach ($students as $student) {
                $previous = $student->academic_status;
                if ($previous === $validated['academic_status']) {
                    continue;
                }

                $student->update(['academic_status' => $validated['academic_status']]);

                StudentStatusHistory::create([
                    'student_id' => $student->id,
                    'from_status' => $previous,
                    'to_status' => $validated['academic_status'],
                    'reason' => $validated['reason'] ?? 'Bulk status update',
                    'changed_by' => $actorId,
                    'changed_at' => now(),
                ]);

                $updated++;
            }
        });

        return back()->with('status', "Updated status for {$updated} student(s).");
    }

    public function idCard(Request $request, int $studentId)
    {
        $student = Student::query()
            ->with(['user', 'identifiers', 'program', 'cohort', 'documents'])
            ->findOrFail($studentId);

        $data = [
            'college' => $request->attributes->get('tenant'),
            'student' => $student,
            'photoDocument' => $student->documents->firstWhere('document_type', 'photograph'),
        ];

        if ($request->boolean('pdf')) {
            $pdf = Pdf::loadView('admin.users.student-id-card', $data);

            return $pdf->download('student-id-card-'.$student->id.'.pdf');
        }

        return view('admin.users.student-id-card', $data);
    }

    public function printProfile(Request $request, int $studentId)
    {
        $student = Student::query()
            ->with([
                'user',
                'identifiers',
                'program',
                'cohort',
                'documents',
                'enrollments.term.program',
                'statusHistories.changer',
            ])
            ->findOrFail($studentId);

        $data = [
            'college' => $request->attributes->get('tenant'),
            'student' => $student,
            'photoDocument' => $student->documents->firstWhere('document_type', 'photograph'),
        ];

        if ($request->boolean('pdf')) {
            $pdf = Pdf::loadView('admin.users.student-print', $data);

            return $pdf->download('student-record-'.$student->id.'.pdf');
        }

        return view('admin.users.student-print', $data);
    }

    public function studentPhoto(int $studentId)
    {
        $student = Student::query()->findOrFail($studentId);
        $photo = StudentDocument::query()
            ->where('student_id', $student->id)
            ->where('document_type', 'photograph')
            ->latest()
            ->first();

        abort_unless($photo && Storage::disk('local')->exists($photo->file_path), 404);

        return Storage::disk('local')->response($photo->file_path);
    }

    public function updateUser(Request $request, int $userId)
    {
        $user = TenantUser::with('roles')->findOrFail($userId);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => [
                'nullable',
                'email',
                'max:190',
                Rule::unique('tenant.users', 'email')->ignore($user->id),
            ],
            'role' => ['required', 'string', 'exists:tenant.roles,slug'],
            'status' => ['required', 'in:active,suspended,pending_activation'],
            'sync_username_to_email' => ['nullable', 'boolean'],
        ]);

        $currentUserId = Auth::guard('tenant')->id();
        if ((int) $user->id === (int) $currentUserId) {
            if ($data['status'] !== 'active') {
                return back()->withErrors([
                    'user_update' => 'You cannot suspend or deactivate your own administrator account.',
                ]);
            }

            if ($data['role'] !== 'college_admin') {
                return back()->withErrors([
                    'user_update' => 'You cannot remove your own College Administrator role.',
                ]);
            }
        }

        $email = $data['email'] ? mb_strtolower(trim($data['email'])) : $user->email;
        $syncUsername = $request->boolean('sync_username_to_email', true);
        $username = ($syncUsername && $email) ? $email : $user->username;

        if ($username !== $user->username && TenantUser::where('username', $username)->where('id', '!=', $user->id)->exists()) {
            return back()->withErrors([
                'user_update' => "Cannot sync username: {$username} is already used by another user.",
            ]);
        }

        DB::connection('tenant')->transaction(function () use ($user, $data, $email, $username) {
            $user->update([
                'name' => trim($data['name']),
                'email' => $email,
                'username' => $username,
                'status' => $data['status'],
            ]);

            $role = Role::where('slug', $data['role'])->firstOrFail();
            $user->roles()->sync([$role->id]);
        });

        return back()->with('status', "Updated user account {$user->name} ({$username} · Role: {$data['role']}).");
    }

    public function resetUserPassword(int $userId)
    {
        $user = TenantUser::findOrFail($userId);

        $starterPassword = '12345678';
        $user->update([
            'password' => $starterPassword,
            'status' => 'active',
            'must_change_password' => true,
            'activated_at' => $user->activated_at ?? now(),
        ]);

        return back()
            ->with('status', "Password reset for {$user->name}. They must change it on next login.")
            ->with('temporary_password', $starterPassword)
            ->with('created_username', $user->email ?: $user->username);
    }
}
