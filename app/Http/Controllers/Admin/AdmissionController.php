<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\Cohort;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentIdentifier;
use App\Models\StudentStatusHistory;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdmissionController extends Controller
{
    public function index(Request $request)
    {
        $query = AdmissionApplication::with(['program', 'session', 'reviewer', 'convertedStudent.user']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($programId = $request->query('program_id')) {
            $query->where('program_id', (int) $programId);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $like = DB::connection('tenant')->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $like) {
                $q->where('full_name', $like, "%{$search}%")
                    ->orWhere('application_number', $like, "%{$search}%")
                    ->orWhere('cnic_or_id', $like, "%{$search}%")
                    ->orWhere('phone', $like, "%{$search}%");
            });
        }

        $applications = $query->orderByDesc('merit_percentage')->latest()->paginate(20)->withQueryString();

        $counts = AdmissionApplication::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.admissions.index', [
            'college' => $request->attributes->get('tenant'),
            'applications' => $applications,
            'counts' => $counts,
            'programs' => Program::where('status', 'active')->orderBy('name')->get(),
            'sessions' => AcademicSession::orderByDesc('starts_on')->get(),
            'cohorts' => Cohort::with('program')->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'program_id' => ['required', 'integer', 'exists:tenant.programs,id'],
            'academic_session_id' => ['nullable', 'integer', 'exists:tenant.academic_sessions,id'],
            'full_name' => ['required', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
            'cnic_or_id' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:2000'],
            'guardian_name' => ['nullable', 'string', 'max:190'],
            'guardian_phone' => ['nullable', 'string', 'max:40'],
            'guardian_relation' => ['nullable', 'string', 'max:60'],
            'emergency_contact_name' => ['nullable', 'string', 'max:190'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'previous_qualification' => ['nullable', 'string', 'max:190'],
            'previous_institution' => ['nullable', 'string', 'max:190'],
            'obtained_marks' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'total_marks' => ['nullable', 'numeric', 'gt:0', 'max:100000'],
        ]);

        $merit = null;
        if (isset($data['obtained_marks'], $data['total_marks']) && (float) $data['total_marks'] > 0) {
            if ((float) $data['obtained_marks'] > (float) $data['total_marks']) {
                throw ValidationException::withMessages([
                    'obtained_marks' => 'Obtained marks cannot exceed total marks.',
                ]);
            }
            $merit = round(((float) $data['obtained_marks'] / (float) $data['total_marks']) * 100, 2);
        }

        $appNumber = 'APP-'.now()->format('Y').'-'.strtoupper(Str::random(6));

        AdmissionApplication::create([
            ...$data,
            'application_number' => $appNumber,
            'merit_percentage' => $merit,
            'status' => 'submitted',
        ]);

        return redirect()->route('tenant.admin.admissions.index')
            ->with('status', "Admission application {$appNumber} submitted.");
    }

    public function review(Request $request, int $applicationId)
    {
        $data = $request->validate([
            'status' => ['required', 'in:under_review,approved,rejected'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $application = AdmissionApplication::findOrFail($applicationId);

        if ($application->status === 'enrolled') {
            throw ValidationException::withMessages([
                'status' => 'Enrolled applications cannot be re-reviewed.',
            ]);
        }

        $application->update([
            'status' => $data['status'],
            'review_notes' => $data['review_notes'] ?? null,
            'reviewed_by' => Auth::guard('tenant')->id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('status', "Application {$application->application_number} marked as ".str_replace('_', ' ', $data['status']).'.');
    }

    public function enroll(Request $request, int $applicationId)
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9._-]{2,100}$/'],
            'identifier_type' => ['required', 'in:roll_number,file_number'],
            'cohort_id' => ['nullable', 'integer', 'exists:tenant.cohorts,id'],
            'admission_number' => ['nullable', 'string', 'max:100'],
            'admission_date' => ['nullable', 'date'],
        ]);

        $college = $request->attributes->get('tenant');
        $identifier = trim($data['identifier']);
        $username = mb_strtolower($identifier);
        $actorId = Auth::guard('tenant')->id();

        $result = DB::connection('tenant')->transaction(function () use ($applicationId, $data, $college, $identifier, $username, $actorId) {
            $application = AdmissionApplication::query()->lockForUpdate()->findOrFail($applicationId);

            if ($application->status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'Only approved admission applications can be enrolled.',
                ]);
            }

            if ($application->converted_student_id) {
                throw ValidationException::withMessages([
                    'status' => 'This application has already been converted to a student.',
                ]);
            }

            if (TenantUser::where('username', $username)->exists()) {
                throw ValidationException::withMessages([
                    'identifier' => "Username or roll number {$username} already exists.",
                ]);
            }

            $email = $application->email ? mb_strtolower(trim($application->email)) : null;
            if ($email && TenantUser::where('email', $email)->exists()) {
                throw ValidationException::withMessages([
                    'email' => "Email {$email} is already registered to another user.",
                ]);
            }

            if (StudentIdentifier::where('normalized_value', $username)->exists()) {
                throw ValidationException::withMessages([
                    'identifier' => 'Student identifier already exists.',
                ]);
            }

            $program = Program::findOrFail($application->program_id);
            $cohort = ! empty($data['cohort_id']) ? Cohort::findOrFail($data['cohort_id']) : null;
            if ($cohort && (int) $cohort->program_id !== (int) $program->id) {
                throw ValidationException::withMessages([
                    'cohort_id' => 'Selected cohort does not belong to the application program.',
                ]);
            }

            $studentRole = Role::where('slug', 'student')->firstOrFail();
            $tempPassword = ($college && $college->is_demo)
                ? $identifier
                : Str::password(16, true, true, true, false);

            $user = TenantUser::create([
                'public_id' => (string) Str::uuid(),
                'name' => $application->full_name,
                'username' => $username,
                'email' => $email,
                'phone' => $application->phone,
                'password' => $tempPassword,
                'status' => 'active',
                'must_change_password' => true,
                'activated_at' => now(),
            ]);
            $user->roles()->attach($studentRole->id);

            $admissionDate = $data['admission_date'] ?? now()->toDateString();
            $student = Student::create([
                'user_id' => $user->id,
                'program_id' => $program->id,
                'cohort_id' => $cohort?->id,
                'program_name' => $program->name,
                'cohort_name' => $cohort?->name,
                'enrollment_date' => $admissionDate,
                'admission_date' => $admissionDate,
                'admission_number' => $data['admission_number'] ?: $application->application_number,
                'father_name' => $application->guardian_name,
                'father_phone' => $application->guardian_phone,
                'date_of_birth' => $application->date_of_birth,
                'gender' => $application->gender,
                'address' => $application->address,
                'emergency_contact_name' => $application->emergency_contact_name,
                'emergency_contact_phone' => $application->emergency_contact_phone,
                'emergency_contact_relation' => $application->guardian_relation,
                'previous_qualification' => $application->previous_qualification,
                'previous_institution' => $application->previous_institution,
                'previous_marks_percentage' => $application->merit_percentage,
                'academic_status' => 'active',
            ]);

            StudentIdentifier::create([
                'student_id' => $student->id,
                'type' => $data['identifier_type'],
                'value' => $identifier,
                'normalized_value' => $username,
                'is_primary' => true,
                'verified_at' => now(),
            ]);

            StudentStatusHistory::create([
                'student_id' => $student->id,
                'from_status' => null,
                'to_status' => 'active',
                'reason' => "Enrolled from admission application {$application->application_number}",
                'changed_by' => $actorId,
                'changed_at' => now(),
            ]);

            $application->update([
                'status' => 'enrolled',
                'converted_student_id' => $student->id,
            ]);

            // Automatically provision parent account and approved link
            try {
                app(\App\Services\Tenancy\ParentAccessService::class)->autoProvisionParentForStudent($student, $actorId);
            } catch (\Throwable $e) {
                // Ignore non-critical parent provisioning failure
            }

            return ['student' => $student, 'user' => $user, 'password' => $tempPassword];
        });

        return redirect()->route('tenant.admin.students.show', $result['student']->id)
            ->with('success', "Student enrolled! Roll/username: {$result['user']->username} · Temporary password: {$result['password']}");
    }
}
