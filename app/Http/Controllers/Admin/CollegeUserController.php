<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\TenantUser;
use App\Services\Tenancy\TenantUserProvisioner;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class CollegeUserController extends Controller
{
    public function index(Request $request)
    {
        $users = TenantUser::with(['roles', 'student.identifiers'])
            ->latest()
            ->paginate(20);

        return view('admin.users.index', [
            'college' => $request->attributes->get('tenant'),
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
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
            'identifier_type' => ['required', 'in:roll_number,file_number'],
            'father_name' => ['nullable', 'string', 'max:190'],
            'father_phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:3000'],
            'admission_date' => ['nullable', 'date'],
            'admission_number' => ['nullable', 'string', 'max:100'],
            'program_name' => ['nullable', 'string', 'max:190'],
            'cohort_name' => ['nullable', 'string', 'max:190'],
        ]);

        if (!Role::where('slug', $data['role'])->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Please select a valid college role.',
            ]);
        }

        if ($data['role'] !== 'student' && empty($data['username'])) {
            throw ValidationException::withMessages([
                'username' => 'A username is required for non-student accounts.',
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
}
