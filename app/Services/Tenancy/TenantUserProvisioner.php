<?php

namespace App\Services\Tenancy;

use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentIdentifier;
use App\Models\TenantDatabase;
use App\Models\TenantUser;
use App\Models\UserActivationToken;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TenantUserProvisioner
{
    public function create(
        string $slug,
        string $name,
        string $username,
        string $roleSlug,
        ?string $email = null,
        ?string $identifier = null,
        string $identifierType = 'roll_number',
        array $profile = []
    ): array {
        $college = College::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $database = TenantDatabase::where('college_id', $college->id)
            ->where('status', 'ready')
            ->firstOrFail();

        $credentials = json_decode(
            Crypt::decryptString($database->encrypted_credentials),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        Config::set('database.connections.tenant.host', $credentials['host']);
        Config::set('database.connections.tenant.port', $credentials['port']);
        Config::set('database.connections.tenant.database', $credentials['database']);
        Config::set('database.connections.tenant.username', $credentials['username']);
        Config::set('database.connections.tenant.password', $credentials['password']);

        DB::purge('tenant');

        try {
            $identity = DB::connection('tenant')
                ->table('tenant_meta')
                ->where('id', 1)
                ->value('tenant_uuid');

            if (!$identity || !hash_equals($college->tenant_uuid, $identity)) {
                throw new RuntimeException('Tenant identity verification failed.');
            }

            $name = trim($name);
            $email = $email ? mb_strtolower(trim($email)) : null;
            $identifier = $identifier ? trim($identifier) : null;
            $isStudent = $roleSlug === 'student';

            if ($isStudent && !$identifier) {
                throw new RuntimeException('Student roll number or file number is required.');
            }

            if ($email) {
                $username = $email;
            } elseif ($isStudent) {
                $cleanId = preg_replace('/[^a-z0-9._-]/', '', mb_strtolower($identifier)) ?: ('student' . random_int(100, 999));
                $email = "{$cleanId}@{$college->slug}.nexus.local";
                $username = $email;
            } else {
                $cleanUser = preg_replace('/[^a-z0-9@._+-]/', '', mb_strtolower(trim($username)));
                if ($cleanUser === '') {
                    throw new RuntimeException('An email address or username is required.');
                }
                if (str_contains($cleanUser, '@')) {
                    $email = $cleanUser;
                    $username = $cleanUser;
                } else {
                    $email = "{$cleanUser}@{$college->slug}.nexus.local";
                    $username = $email;
                }
            }

            $username = mb_strtolower(trim($username));

            if (!preg_match('/^[a-z0-9@._+-]{2,190}$/', $username)) {
                throw new RuntimeException('Invalid email or username format.');
            }

            if (!in_array($identifierType, ['roll_number', 'file_number'], true)) {
                throw new RuntimeException('Invalid student identifier type.');
            }

            $role = Role::where('slug', $roleSlug)->first();

            if (!$role) {
                throw new RuntimeException('Invalid college role.');
            }

            $normalizedIdentifier = $identifier
                ? mb_strtolower($identifier)
                : null;

            $temporaryPassword = '12345678';

            $domain = CollegeDomain::where('college_id', $college->id)
                ->where('is_primary', true)
                ->whereNotNull('verified_at')
                ->first();

            $hostname = $domain?->hostname ?? ($college->slug . '.localhost');
            $scheme = str_ends_with($hostname, '.localhost') ? 'http' : 'https';
            $port = $scheme === 'http' ? ':8000' : '';

            $result = DB::connection('tenant')->transaction(function () use (
                $username,
                $name,
                $email,
                $role,
                $roleSlug,
                $identifier,
                $identifierType,
                $normalizedIdentifier,
                $profile,
                $isStudent,
                $temporaryPassword,
                $college
            ) {
                if (TenantUser::where('username', $username)->exists()) {
                    throw new RuntimeException("Login email / username {$username} already exists.");
                }

                if ($email && TenantUser::where('email', $email)->exists()) {
                    throw new RuntimeException("Email {$email} is already registered.");
                }

                if ($isStudent && StudentIdentifier::where(
                    'normalized_value',
                    $normalizedIdentifier
                )->exists()) {
                    throw new RuntimeException('Student identifier already exists.');
                }

                $user = TenantUser::create([
                    'public_id' => (string) Str::uuid(),
                    'name' => $name,
                    'username' => $username,
                    'email' => $email,
                    'phone' => $profile['phone'] ?? null,
                    'password' => $temporaryPassword,
                    'status' => 'active',
                    'must_change_password' => true,
                    'activated_at' => now(),
                ]);

                $user->roles()->attach($role->id);

                $plainToken = null;

                if ($isStudent) {
                    $academicClass = null;
                    if (! empty($profile['academic_class_id'])) {
                        $academicClass = \App\Models\AcademicClass::with(['program', 'cohort', 'term'])
                            ->find($profile['academic_class_id']);
                    } elseif (! empty($profile['class_code'])) {
                        $academicClass = \App\Models\AcademicClass::with(['program', 'cohort', 'term'])
                            ->where('class_code', trim((string) $profile['class_code']))
                            ->first();
                    }

                    $student = Student::create([
                        'user_id' => $user->id,
                        'program_id' => $academicClass?->program_id ?? ($profile['program_id'] ?? null),
                        'cohort_id' => $academicClass?->cohort_id ?? ($profile['cohort_id'] ?? null),
                        'program_name' => $profile['program_name'] ?: ($academicClass?->program?->name),
                        'cohort_name' => $profile['cohort_name'] ?: ($academicClass?->cohort?->name),
                        'enrollment_date' => $profile['admission_date'] ?? null,
                        'admission_date' => $profile['admission_date'] ?? null,
                        'admission_number' => $profile['admission_number'] ?? null,
                        'father_name' => $profile['father_name'] ?? null,
                        'father_phone' => $profile['father_phone'] ?? null,
                        'date_of_birth' => $profile['date_of_birth'] ?? null,
                        'gender' => $profile['gender'] ?? null,
                        'address' => $profile['address'] ?? null,
                        'academic_status' => 'active',
                    ]);

                    StudentIdentifier::create([
                        'student_id' => $student->id,
                        'type' => $identifierType,
                        'value' => $identifier,
                        'normalized_value' => $normalizedIdentifier,
                        'is_primary' => true,
                        'verified_at' => now(),
                    ]);

                    if ($academicClass) {
                        \App\Models\AcademicClassMembership::firstOrCreate(
                            [
                                'academic_class_id' => $academicClass->id,
                                'student_id' => $student->id,
                            ],
                            [
                                'joined_on' => now()->toDateString(),
                                'status' => 'active',
                                'remarks' => 'Assigned on student creation / import',
                            ]
                        );

                        if ($academicClass->academic_term_id) {
                            \App\Models\StudentEnrollment::firstOrCreate(
                                [
                                    'student_id' => $student->id,
                                    'academic_term_id' => $academicClass->academic_term_id,
                                ],
                                [
                                    'enrolled_at' => now()->toDateString(),
                                    'status' => 'active',
                                ]
                            );
                        }
                    }

                    // Automatically provision parent account and approved link
                    try {
                        app(\App\Services\Tenancy\ParentAccessService::class)->autoProvisionParentForStudent($student, null, $college->slug);
                    } catch (\Throwable $e) {
                        // Log or ignore non-critical parent auto-provisioning failure during student creation
                    }
                } else {
                    $plainToken = Str::random(64);

                    UserActivationToken::create([
                        'user_id' => $user->id,
                        'token_hash' => hash('sha256', $plainToken),
                        'expires_at' => now()->addHours(24),
                    ]);
                }

                return [
                    'user' => $user,
                    'temporary_password' => $temporaryPassword,
                    'plain_token' => $plainToken,
                ];
            });

            return [
                'user' => $result['user'],
                'temporary_password' => $result['temporary_password'],
                'activation_url' => $result['plain_token']
                    ? "{$scheme}://{$hostname}{$port}/activate/{$result['plain_token']}"
                    : null,
            ];
        } finally {
            DB::purge('tenant');
        }
    }
}
