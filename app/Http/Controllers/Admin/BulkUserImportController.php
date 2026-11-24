<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\StudentIdentifier;
use App\Models\TenantUser;
use App\Services\Tenancy\TenantUserProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class BulkUserImportController extends Controller
{
    public function show()
    {
        return view('admin.users.import');
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'name', 'username', 'role', 'email', 'phone',
                'father_name', 'father_phone', 'identifier',
                'identifier_type', 'date_of_birth', 'gender',
                'address', 'admission_date', 'admission_number',
                'program_name', 'cohort_name',
            ]);

            fputcsv($output, [
                'Ali Khan', '', 'student', 'ali@example.com', '+923001234567',
                'Ahmad Khan', '+923001112233', 'SWN-2026-001',
                'roll_number', '2007-05-12', 'male',
                'Mingora, Swat', '2026-09-01', 'ADM-001',
                'BS Nursing', '2026-2030',
            ]);

            fputcsv($output, [
                'Sara Ahmed', 'sara.ahmed', 'teacher', 'sara@example.com',
                '+923009876543', '', '', '', '', '', '', '', '', '', '', '',
            ]);

            fclose($output);
        }, 'nexus-student-admission-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');

        if (!$handle) {
            return back()->withErrors(['file' => 'Could not read the CSV file.']);
        }

        $headers = fgetcsv($handle);

        if (!$headers) {
            fclose($handle);
            return back()->withErrors(['file' => 'The CSV file is empty.']);
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
        $headers = array_map(
            fn ($value) => strtolower(trim((string) $value)),
            $headers
        );

        $allowedHeaders = [
            'name', 'username', 'role', 'email', 'phone',
            'father_name', 'father_phone', 'identifier',
            'identifier_type', 'date_of_birth', 'gender',
            'address', 'admission_date', 'admission_number',
            'program_name', 'cohort_name',
        ];

        if (
            !in_array('name', $headers, true) ||
            !in_array('role', $headers, true) ||
            count($headers) !== count(array_unique($headers)) ||
            array_diff($headers, $allowedHeaders)
        ) {
            fclose($handle);
            return back()->withErrors([
                'file' => 'CSV must contain unique supported columns, including name and role.',
            ]);
        }

        $roles = Role::pluck('slug')->all();
        $seenUsernames = [];
        $seenIdentifiers = [];
        $rows = [];
        $line = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $line++;

            if (count($rows) >= 500) {
                fclose($handle);
                return back()->withErrors([
                    'file' => 'Maximum 500 data rows per import.',
                ]);
            }

            if (count($values) !== count($headers)) {
                $rows[] = [
                    'line' => $line,
                    'data' => [],
                    'errors' => ['Column count does not match the header.'],
                ];
                continue;
            }

            $data = array_combine($headers, $values);

            foreach ($data as $key => $value) {
                $data[$key] = trim((string) $value);
            }

            $data += [
                'username' => '',
                'email' => '',
                'phone' => '',
                'father_name' => '',
                'father_phone' => '',
                'identifier' => '',
                'identifier_type' => 'roll_number',
                'date_of_birth' => '',
                'gender' => '',
                'address' => '',
                'admission_date' => '',
                'admission_number' => '',
                'program_name' => '',
                'cohort_name' => '',
            ];

            $errors = [];

            foreach ($data as $key => $value) {
                $formulaLike = preg_match('/^\s*[=@]/u', $value)
                    || (
                        !in_array($key, ['phone', 'father_phone'], true)
                        && preg_match('/^\s*[+-]/u', $value)
                    );

                if ($formulaLike) {
                    $errors[] = "Potential spreadsheet formula detected in {$key}.";
                    break;
                }
            }

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:190'],
                'username' => ['nullable', 'string', 'max:100'],
                'role' => ['required', 'string', 'in:' . implode(',', $roles ?: ['none'])],
                'email' => ['nullable', 'email', 'max:190'],
                'phone' => ['nullable', 'string', 'max:30'],
                'father_name' => ['nullable', 'string', 'max:190'],
                'father_phone' => ['nullable', 'string', 'max:30'],
                'identifier' => ['nullable', 'string', 'max:100'],
                'identifier_type' => ['nullable', 'in:roll_number,file_number'],
                'date_of_birth' => ['nullable', 'date'],
                'gender' => ['nullable', 'string', 'max:30'],
                'address' => ['nullable', 'string', 'max:3000'],
                'admission_date' => ['nullable', 'date'],
                'admission_number' => ['nullable', 'string', 'max:100'],
                'program_name' => ['nullable', 'string', 'max:190'],
                'cohort_name' => ['nullable', 'string', 'max:190'],
            ]);

            if ($validator->fails()) {
                $errors = array_merge($errors, $validator->errors()->all());
            }

            if ($data['role'] === 'student') {
                if ($data['identifier'] === '') {
                    $errors[] = 'Student roll number or file number is required.';
                } else {
                    // Student login username is always derived from the identifier.
                    $data['username'] = strtolower($data['identifier']);
                }
            } elseif ($data['username'] === '') {
                $errors[] = 'Non-student accounts require a username.';
            }

            $data['username'] = strtolower($data['username']);
            $data['email'] = strtolower($data['email']);

            if ($data['username'] !== '') {
                if (isset($seenUsernames[$data['username']])) {
                    $errors[] = 'Duplicate username within this CSV file.';
                }

                $seenUsernames[$data['username']] = true;

                if (TenantUser::where('username', $data['username'])->exists()) {
                    $errors[] = 'Username or roll number already exists in this college.';
                }
            }

            if ($data['role'] === 'student' && $data['identifier'] !== '') {
                $normalized = strtolower($data['identifier']);

                if (isset($seenIdentifiers[$normalized])) {
                    $errors[] = 'Duplicate student identifier within this CSV file.';
                }

                $seenIdentifiers[$normalized] = true;

                if (StudentIdentifier::where('normalized_value', $normalized)->exists()) {
                    $errors[] = 'Student identifier already exists in this college.';
                }
            }

            $rows[] = [
                'line' => $line,
                'data' => $data,
                'errors' => array_values(array_unique($errors)),
            ];
        }

        fclose($handle);

        $valid = array_values(array_filter(
            $rows,
            fn ($row) => count($row['errors']) === 0
        ));

        $invalid = array_values(array_filter(
            $rows,
            fn ($row) => count($row['errors']) > 0
        ));

        $request->session()->put('tenant_user_import', [
            'tenant_uuid' => $request->attributes->get('tenant')->tenant_uuid,
            'valid' => $valid,
            'invalid' => $invalid,
        ]);

        return view('admin.users.import-preview', [
            'valid' => $valid,
            'invalid' => $invalid,
        ]);
    }

    public function confirm(Request $request, TenantUserProvisioner $provisioner)
    {
        $preview = $request->session()->get('tenant_user_import');
        $college = $request->attributes->get('tenant');

        abort_unless(
            $preview &&
            hash_equals($college->tenant_uuid, $preview['tenant_uuid']),
            403,
            'Import preview is missing or belongs to another college.'
        );

        $results = [];

        foreach ($preview['valid'] as $row) {
            $data = $row['data'];

            try {
                $profile = [
                    'phone' => $data['phone'],
                    'father_name' => $data['father_name'],
                    'father_phone' => $data['father_phone'],
                    'date_of_birth' => $data['date_of_birth'] ?: null,
                    'gender' => $data['gender'],
                    'address' => $data['address'],
                    'admission_date' => $data['admission_date'] ?: null,
                    'admission_number' => $data['admission_number'],
                    'program_name' => $data['program_name'],
                    'cohort_name' => $data['cohort_name'],
                ];

                $created = $provisioner->create(
                    $college->slug,
                    $data['name'],
                    $data['username'],
                    $data['role'],
                    $data['email'] ?: null,
                    $data['role'] === 'student' ? $data['identifier'] : null,
                    $data['identifier_type'] ?: 'roll_number',
                    $profile
                );

                $results[] = [
                    'line' => $row['line'],
                    'username' => $created['user']->username,
                    'success' => true,
                    'temporary_password' => $created['temporary_password'],
                    'activation_url' => $created['activation_url'],
                    'error' => null,
                ];
            } catch (Throwable $e) {
                $results[] = [
                    'line' => $row['line'],
                    'username' => $data['username'],
                    'success' => false,
                    'temporary_password' => null,
                    'activation_url' => null,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $request->session()->forget('tenant_user_import');

        return view('admin.users.import-results', [
            'results' => $results,
            'invalid' => $preview['invalid'],
        ]);
    }
}
