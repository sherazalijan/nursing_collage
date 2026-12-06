<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Role;
use App\Models\StudentIdentifier;
use App\Models\TenantUser;
use App\Services\Tenancy\TenantUserProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class BulkUserImportController extends Controller
{
    private const HEADER_ALIASES = [
        'name' => 'name',
        'student_name' => 'name',
        'full_name' => 'name',
        'student' => 'name',
        'teacher_name' => 'name',
        'faculty_name' => 'name',
        'candidate_name' => 'name',
        'role' => 'role',
        'user_type' => 'role',
        'account_type' => 'role',
        'type' => 'role',
        'username' => 'username',
        'user_name' => 'username',
        'login' => 'username',
        'email' => 'email',
        'email_address' => 'email',
        'e_mail' => 'email',
        'mail' => 'email',
        'phone' => 'phone',
        'mobile' => 'phone',
        'mobile_no' => 'phone',
        'contact' => 'phone',
        'contact_no' => 'phone',
        'phone_no' => 'phone',
        'phone_number' => 'phone',
        'whatsapp' => 'phone',
        'father_name' => 'father_name',
        'father' => 'father_name',
        'guardian_name' => 'father_name',
        'guardian' => 'father_name',
        'parent_name' => 'father_name',
        'parent' => 'father_name',
        'father_phone' => 'father_phone',
        'father_mobile' => 'father_phone',
        'father_contact' => 'father_phone',
        'guardian_phone' => 'father_phone',
        'parent_phone' => 'father_phone',
        'emergency_phone' => 'father_phone',
        'emergency_contact' => 'father_phone',
        'identifier' => 'identifier',
        'roll_no' => 'identifier',
        'roll_number' => 'identifier',
        'roll' => 'identifier',
        'rollno' => 'identifier',
        'enrollment_no' => 'identifier',
        'enrolment_no' => 'identifier',
        'reg_no' => 'identifier',
        'registration_no' => 'identifier',
        'regno' => 'identifier',
        'student_id' => 'identifier',
        'file_no' => 'identifier',
        'file_number' => 'identifier',
        'identifier_type' => 'identifier_type',
        'date_of_birth' => 'date_of_birth',
        'dob' => 'date_of_birth',
        'birth_date' => 'date_of_birth',
        'birthdate' => 'date_of_birth',
        'gender' => 'gender',
        'sex' => 'gender',
        'address' => 'address',
        'home_address' => 'address',
        'admission_date' => 'admission_date',
        'date_of_admission' => 'admission_date',
        'admission_number' => 'admission_number',
        'admission_no' => 'admission_number',
        'program_name' => 'program_name',
        'program' => 'program_name',
        'degree' => 'program_name',
        'course' => 'program_name',
        'cohort_name' => 'cohort_name',
        'cohort' => 'cohort_name',
        'batch' => 'cohort_name',
        'batch_name' => 'cohort_name',
        'session' => 'cohort_name',
        'class_code' => 'class_code',
        'class' => 'class_code',
        'class_name' => 'class_code',
        'section' => 'section',
        'sec' => 'section',
    ];

    public function show()
    {
        $academicClasses = AcademicClass::with(['program', 'term', 'cohort'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('admin.users.import', compact('academicClasses'));
    }

    public function template(Request $request)
    {
        $isSimple = $request->query('mode') === 'simple';

        $filename = $isSimple
            ? 'easy-student-list-template.csv'
            : 'nexus-student-admission-template.csv';

        return response()->streamDownload(function () use ($isSimple) {
            $output = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel opens columns and Pakistani names/numbers cleanly
            fwrite($output, "\xEF\xBB\xBF");

            if ($isSimple) {
                fputcsv($output, ['Name', 'Roll Number', 'Father Name', 'Father Phone']);
                fputcsv($output, ['Amina Khan', 'BSN-2026-001', 'Mohammad Khan', '03001122334']);
                fputcsv($output, ['Bilal Ahmed', 'BSN-2026-002', 'Tariq Ahmed', '03015566778']);
            } else {
                fputcsv($output, [
                    'name', 'username', 'role', 'email', 'phone',
                    'father_name', 'father_phone', 'identifier',
                    'identifier_type', 'date_of_birth', 'gender',
                    'address', 'admission_date', 'admission_number',
                    'program_name', 'cohort_name', 'class_code', 'section',
                ]);

                fputcsv($output, [
                    'Ali Khan', '', 'student', 'ali@example.com', '+923001234567',
                    'Ahmad Khan', '+923001112233', 'SWN-2026-001',
                    'roll_number', '2007-05-12', 'male',
                    'Mingora, Swat', '2026-09-01', 'ADM-001',
                    'BS Nursing', '2026-2030', '', 'A',
                ]);

                fputcsv($output, [
                    'Sara Ahmed', 'sara.ahmed', 'teacher', 'sara@example.com',
                    '+923009876543', '', '', '', '', '', '', '', '', '', '', '', '', '',
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'pasted_rows' => ['nullable', 'string', 'max:250000'],
            'default_role' => ['nullable', 'in:student,teacher'],
            'default_academic_class_id' => ['nullable', 'integer', 'exists:tenant.academic_classes,id'],
        ]);

        if (! $request->hasFile('file') && trim((string) $request->input('pasted_rows')) === '') {
            return back()
                ->withInput()
                ->withErrors(['file' => 'Please upload a CSV file OR paste/type your student names in the Quick Paste box.']);
        }

        $defaultRole = $request->input('default_role', 'student') ?: 'student';
        $defaultClass = $request->filled('default_academic_class_id')
            ? AcademicClass::with(['program', 'cohort', 'term'])->find($request->integer('default_academic_class_id'))
            : null;

        $parsed = $request->hasFile('file')
            ? $this->parseUploadedCsv($request->file('file')->getRealPath())
            : $this->parsePastedText((string) $request->input('pasted_rows'));

        if ($parsed['error'] !== null) {
            return back()->withInput()->withErrors(['file' => $parsed['error']]);
        }

        $rawHeaders = $parsed['headers'];
        $rawRows = $parsed['rows'];

        $mappedHeaders = array_map(fn ($h) => $this->mapHeaderName((string) $h), $rawHeaders);

        if (! in_array('name', $mappedHeaders, true)) {
            return back()->withInput()->withErrors([
                'file' => 'Could not find a "Name" column. Include a Name column (e.g. Name or Student Name), or use the Quick Paste box.',
            ]);
        }

        $college = $request->attributes->get('tenant');
        $collegeSlug = $college?->slug ?? 'college';
        $roles = Role::pluck('slug')->all();
        $allClasses = AcademicClass::all();
        $classesByCode = $allClasses->keyBy(fn ($c) => strtolower(trim((string) $c->class_code)));

        $seenUsernames = [];
        $seenIdentifiers = [];
        $autoSeq = StudentIdentifier::count() + 1;
        $rows = [];

        foreach ($rawRows as $entry) {
            $line = $entry['line'];
            $values = $entry['values'];

            if (count($rows) >= 500) {
                return back()->withInput()->withErrors([
                    'file' => 'Maximum 500 data rows per import.',
                ]);
            }

            // Skip totally blank lines smoothly
            $nonEmpty = array_filter($values, fn ($v) => trim((string) $v) !== '');
            if ($nonEmpty === []) {
                continue;
            }

            // Pad short trailing columns or slice extra blank trailing cells safely
            if (count($values) < count($mappedHeaders)) {
                $values = array_pad($values, count($mappedHeaders), '');
            } elseif (count($values) > count($mappedHeaders)) {
                $values = array_slice($values, 0, count($mappedHeaders));
            }

            $data = [
                'name' => '',
                'role' => $defaultRole,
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
                'class_code' => '',
                'section' => '',
            ];

            foreach ($mappedHeaders as $idx => $canonicalKey) {
                if ($canonicalKey === null) {
                    continue; // Ignore unrecognized columns (e.g. Sr. No., Remarks) smoothly
                }
                $val = trim((string) ($values[$idx] ?? ''));
                if ($val !== '' || $canonicalKey === 'role') {
                    $data[$canonicalKey] = $val !== '' ? $val : $data[$canonicalKey];
                }
            }

            $errors = [];

            foreach ($data as $key => $value) {
                $formulaLike = preg_match('/^\s*[=@]/u', $value)
                    || (
                        ! in_array($key, ['phone', 'father_phone'], true)
                        && preg_match('/^\s*[+-]/u', $value)
                    );

                if ($formulaLike) {
                    $errors[] = "Potential spreadsheet formula detected in {$key}.";
                    break;
                }
            }

            // Normalize role aliases cleanly (defaults to form dropdown if blank)
            $roleRaw = strtolower(trim($data['role']));
            $data['role'] = match ($roleRaw) {
                '', 'students', 'learner' => $defaultRole,
                'teachers', 'faculty', 'lecturer', 'instructor' => 'teacher',
                default => $roleRaw,
            };

            // Normalize gender & dates into friendly formats
            $data['gender'] = $this->normalizeGender($data['gender']);
            if ($data['date_of_birth'] !== '') {
                $data['date_of_birth'] = $this->normalizeDateValue($data['date_of_birth']);
            }
            if ($data['admission_date'] !== '') {
                $data['admission_date'] = $this->normalizeDateValue($data['admission_date']);
            }

            // Auto-generate Roll No / Username if the clerk didn't provide one
            $wasAutoGeneratedId = false;
            if ($data['role'] === 'student') {
                if ($data['identifier'] === '') {
                    $wasAutoGeneratedId = true;
                    do {
                        $candidate = 'STD-' . date('Y') . '-' . str_pad((string) $autoSeq, 3, '0', STR_PAD_LEFT);
                        $autoSeq++;
                    } while (
                        isset($seenIdentifiers[strtolower($candidate)])
                        || StudentIdentifier::where('normalized_value', strtolower($candidate))->exists()
                    );
                    $data['identifier'] = $candidate;
                }
                $cleanId = preg_replace('/[^a-z0-9._-]/', '', strtolower($data['identifier'])) ?: ('std' . $line);
                $data['username'] = $cleanId;
                $data['identifier_type'] = $data['identifier_type'] ?: 'roll_number';
            } else {
                if ($data['username'] === '') {
                    $baseSlug = preg_replace('/[^a-z0-9]+/', '.', strtolower($data['name']));
                    $baseSlug = trim((string) $baseSlug, '.') ?: ('staff' . $line);
                    $data['username'] = $baseSlug;
                } else {
                    $data['username'] = strtolower($data['username']);
                }
                $data['identifier_type'] = 'roll_number';
            }

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:190'],
                'role' => ['required', 'in:' . implode(',', $roles)],
                'username' => ['required', 'regex:/^[a-z0-9._-]{2,100}$/'],
                'email' => ['nullable', 'email', 'max:190'],
                'phone' => ['nullable', 'string', 'max:30'],
                'father_name' => ['nullable', 'string', 'max:190'],
                'father_phone' => ['nullable', 'string', 'max:30'],
                'identifier' => [
                    $data['role'] === 'student' ? 'required' : 'nullable',
                    'string',
                    'max:100',
                ],
                'identifier_type' => ['required', 'in:roll_number,file_number'],
                'date_of_birth' => ['nullable', 'date'],
                'gender' => ['nullable', 'string', 'max:30'],
                'address' => ['nullable', 'string', 'max:3000'],
                'admission_date' => ['nullable', 'date'],
                'admission_number' => ['nullable', 'string', 'max:100'],
                'program_name' => ['nullable', 'string', 'max:190'],
                'cohort_name' => ['nullable', 'string', 'max:190'],
                'class_code' => ['nullable', 'string', 'max:100'],
                'section' => ['nullable', 'string', 'max:30'],
            ]);

            if ($validator->fails()) {
                $errors = array_merge($errors, $validator->errors()->all());
            }

            if ($data['username'] !== '') {
                $effectiveEmail = $data['email'] !== ''
                    ? strtolower($data['email'])
                    : "{$data['username']}@{$collegeSlug}.nexus.local";

                if (isset($seenUsernames[$data['username']])) {
                    $errors[] = 'Duplicate roll number / username within this list.';
                }

                $seenUsernames[$data['username']] = true;

                if (
                    TenantUser::where('username', $data['username'])
                        ->orWhere('username', $effectiveEmail)
                        ->exists()
                ) {
                    $errors[] = 'Username or roll number already exists in this college.';
                }
            }

            if ($data['role'] === 'student' && $data['identifier'] !== '') {
                $normalized = strtolower($data['identifier']);

                if (isset($seenIdentifiers[$normalized])) {
                    $errors[] = 'Duplicate roll number within this list.';
                }

                $seenIdentifiers[$normalized] = true;

                if (StudentIdentifier::where('normalized_value', $normalized)->exists()) {
                    $errors[] = 'Student roll number already exists in this college.';
                }
            }

            $resolvedClass = null;
            if ($data['role'] === 'student') {
                if ($data['class_code'] !== '') {
                    $needle = strtolower($data['class_code']);
                    $resolvedClass = $classesByCode->get($needle);
                    if (! $resolvedClass) {
                        $resolvedClass = $allClasses->first(function ($c) use ($needle, $data) {
                            $nameMatch = strtolower(trim((string) $c->name)) === $needle;
                            if (! $nameMatch) {
                                return false;
                            }

                            return $data['section'] === ''
                                || strtolower(trim((string) $c->section)) === strtolower($data['section']);
                        });
                    }
                    if (! $resolvedClass) {
                        $errors[] = "Class '{$data['class_code']}' was not found in Classes & Sections.";
                    }
                } elseif ($defaultClass) {
                    $resolvedClass = $defaultClass;
                }
            }

            $data['identifier_auto_generated'] = $wasAutoGeneratedId;
            $data['resolved_class_id'] = $resolvedClass?->id;
            $data['resolved_class_label'] = $resolvedClass
                ? "{$resolvedClass->name} (Sec {$resolvedClass->section})"
                : ($defaultClass ? "{$defaultClass->name} (Sec {$defaultClass->section})" : '—');

            $rows[] = [
                'line' => $line,
                'data' => $data,
                'errors' => array_values(array_unique($errors)),
            ];
        }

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
            'default_academic_class_id' => $defaultClass?->id,
            'default_class_label' => $defaultClass ? "{$defaultClass->name} — Section {$defaultClass->section}" : null,
            'valid' => $valid,
            'invalid' => $invalid,
        ]);

        return view('admin.users.import-preview', [
            'valid' => $valid,
            'invalid' => $invalid,
            'defaultClassLabel' => $defaultClass ? "{$defaultClass->name} — Section {$defaultClass->section}" : null,
        ]);
    }

    /**
     * Parse uploaded CSV/TXT file while auto-detecting delimiter (comma, semicolon, or tab).
     */
    private function parseUploadedCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return ['error' => 'Could not read the uploaded file.', 'headers' => [], 'rows' => []];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return ['error' => 'The uploaded file is empty.', 'headers' => [], 'rows' => []];
        }

        $delimiter = $this->detectDelimiter($firstLine);
        rewind($handle);

        $headers = fgetcsv($handle, 0, $delimiter);
        if (! $headers) {
            fclose($handle);
            return ['error' => 'The uploaded file is empty.', 'headers' => [], 'rows' => []];
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            $rows[] = ['line' => $line, 'values' => $values];
        }

        fclose($handle);

        return ['error' => null, 'headers' => $headers, 'rows' => $rows];
    }

    /**
     * Parse plain copy-pasted text (Excel tabs or commas) with or without a header row.
     */
    private function parsePastedText(string $text): array
    {
        $rawLines = preg_split("/\r\n|\n|\r/", trim($text)) ?: [];
        $nonEmptyLines = array_values(array_filter($rawLines, fn ($l) => trim($l) !== ''));

        if ($nonEmptyLines === []) {
            return ['error' => 'The Quick Paste box is empty.', 'headers' => [], 'rows' => []];
        }

        $delimiter = $this->detectDelimiter($nonEmptyLines[0]);
        $firstCells = str_getcsv($nonEmptyLines[0], $delimiter);
        $firstMapped = array_map(fn ($c) => $this->mapHeaderName((string) $c), $firstCells);

        $looksLikeHeader = in_array('name', $firstMapped, true)
            && count(array_filter($firstMapped)) >= 1
            && (
                count($nonEmptyLines) > 1
                || in_array(strtolower(trim((string) $firstCells[0])), ['name', 'student name', 'full name', 'student'], true)
            );

        $headers = $looksLikeHeader
            ? $firstCells
            : ['name', 'identifier', 'father_name', 'father_phone', 'email'];

        $startIdx = $looksLikeHeader ? 1 : 0;
        $rows = [];

        for ($i = $startIdx; $i < count($nonEmptyLines); $i++) {
            $rows[] = [
                'line' => $i + 1,
                'values' => str_getcsv($nonEmptyLines[$i], $delimiter),
            ];
        }

        if ($rows === []) {
            return ['error' => 'Please enter at least one student row below the header.', 'headers' => [], 'rows' => []];
        }

        return ['error' => null, 'headers' => $headers, 'rows' => $rows];
    }

    private function detectDelimiter(string $sampleLine): string
    {
        $counts = [
            "\t" => substr_count($sampleLine, "\t"),
            ';' => substr_count($sampleLine, ';'),
            ',' => substr_count($sampleLine, ','),
        ];

        arsort($counts);
        $best = array_key_first($counts);

        return ($counts[$best] ?? 0) > 0 ? $best : ',';
    }

    private function mapHeaderName(string $header): ?string
    {
        $clean = strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean);
        $clean = trim((string) $clean, '_');

        return self::HEADER_ALIASES[$clean] ?? null;
    }

    private function normalizeGender(string $gender): string
    {
        return match (strtolower(trim($gender))) {
            'm', 'boy' => 'male',
            'f', 'girl' => 'female',
            default => strtolower(trim($gender)),
        };
    }

    private function normalizeDateValue(string $value): string
    {
        $trimmed = trim($value);
        foreach (['d/m/Y', 'd-m-Y', 'Y/m/d', 'd M Y', 'd-M-Y'] as $fmt) {
            $parsed = \DateTimeImmutable::createFromFormat($fmt, $trimmed);
            if ($parsed && $parsed->format($fmt) === $trimmed) {
                return $parsed->format('Y-m-d');
            }
        }

        return $trimmed;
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
                    'academic_class_id' => $data['resolved_class_id'] ?? ($preview['default_academic_class_id'] ?? null),
                    'class_code' => $data['class_code'] ?: null,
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
