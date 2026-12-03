<?php

namespace App\Services\Tenancy;

use App\Models\ParentStudentLink;
use App\Models\Role;
use App\Models\Student;
use App\Models\TenantUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ParentAccessService
{
    private static ?string $prehashedPassword = null;

    /**
     * Get pre-hashed '12345678' starter password once to avoid running bcrypt 950 times in bulk operations.
     */
    public static function getPrehashedPassword(): string
    {
        if (self::$prehashedPassword === null) {
            self::$prehashedPassword = Hash::make('12345678');
        }

        return self::$prehashedPassword;
    }

    /**
     * Automatically ensure a parent user account exists and is linked with approved status to the student.
     */
    public function autoProvisionParentForStudent(Student $student, ?int $approverId = null, ?string $collegeSlug = null): ?ParentStudentLink
    {
        $existingLink = ParentStudentLink::where('student_id', $student->id)
            ->where('status', 'approved')
            ->first();

        if ($existingLink) {
            return $existingLink;
        }

        $student->loadMissing(['user', 'identifiers']);

        $fatherName = trim((string) ($student->father_name ?: $student->emergency_contact_name ?: ''));
        $fatherPhone = trim((string) ($student->father_phone ?: $student->emergency_contact_phone ?: ''));
        $relation = trim((string) ($student->emergency_contact_relation ?: 'Father'));

        if ($fatherName === '' && $fatherPhone === '') {
            $studentUser = $student->user;
            $fatherName = $studentUser ? "Guardian of {$studentUser->name}" : "Guardian of Student #{$student->id}";
        }

        $primaryRoll = $student->identifiers?->first()?->normalized_value;
        $studentKey = $primaryRoll ?: ($student->user?->username ?? ('std_' . $student->id));
        if (str_contains((string) $studentKey, '@')) {
            $studentKey = Str::before((string) $studentKey, '@');
        }
        $cleanStudentUser = preg_replace('/[^a-z0-9._-]/', '', strtolower((string) $studentKey)) ?: ('std_' . $student->id);
        $emailDomain = $collegeSlug ? "{$collegeSlug}.nexus.local" : 'nexus.local';
        $preferredEmail = "parent.{$cleanStudentUser}@{$emailDomain}";

        $parentRole = Role::firstOrCreate(
            ['slug' => 'parent'],
            ['name' => 'Parent / Guardian', 'description' => 'Parent or legal guardian with student portal access']
        );

        $parentUser = null;

        // 1. Try finding existing parent user by phone if phone is present
        if ($fatherPhone !== '') {
            $parentUser = TenantUser::where('phone', $fatherPhone)
                ->whereHas('roles', fn ($q) => $q->where('slug', 'parent'))
                ->first();
        }

        // 2. Try finding by email or legacy username
        if (! $parentUser) {
            $parentUser = TenantUser::where('username', $preferredEmail)
                ->orWhere('email', $preferredEmail)
                ->orWhere('username', 'parent_' . $cleanStudentUser)
                ->first();
        }

        // 3. Create parent user if not found (email = username, starter password = 12345678, must change on 1st login)
        if (! $parentUser) {
            $username = $preferredEmail;
            $counter = 1;
            while (TenantUser::where('username', $username)->orWhere('email', $username)->exists()) {
                $username = "parent.{$cleanStudentUser}.{$counter}@{$emailDomain}";
                $counter++;
            }

            $parentUser = TenantUser::create([
                'public_id' => (string) Str::uuid(),
                'name' => $fatherName !== '' ? $fatherName : "Guardian ({$cleanStudentUser})",
                'username' => $username,
                'email' => $username,
                'phone' => $fatherPhone !== '' ? $fatherPhone : null,
                'password' => self::getPrehashedPassword(),
                'status' => 'active',
                'must_change_password' => true,
                'activated_at' => now(),
            ]);

            $parentUser->roles()->syncWithoutDetaching([$parentRole->id]);
        } else {
            if (! $parentUser->roles()->where('slug', 'parent')->exists()) {
                $parentUser->roles()->attach($parentRole->id);
            }
        }

        return ParentStudentLink::updateOrCreate(
            [
                'parent_user_id' => $parentUser->id,
                'student_id' => $student->id,
            ],
            [
                'relationship' => $relation !== '' ? $relation : 'Father',
                'status' => 'approved',
                'approved_by' => $approverId,
                'approved_at' => now(),
            ]
        );
    }

    /**
     * Auto-provision parent access for all active students in the current tenant database who lack one.
     */
    public function autoProvisionAllStudents(?int $approverId = null): int
    {
        $students = Student::with(['user', 'identifiers'])
            ->whereDoesntHave('parentLinks', function ($q) {
                $q->where('status', 'approved');
            })
            ->get();

        $count = 0;
        foreach ($students as $student) {
            $link = $this->autoProvisionParentForStudent($student, $approverId);
            if ($link) {
                $count++;
            }
        }

        return $count;
    }
}
