<?php

namespace App\Services\Academic;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentAcademicLifecycle
{
    /**
     * Promote one student to the next semester.
     *
     * Existing enrollments and class memberships are preserved as history.
     */
    public function promote(
        int $studentId,
        int $targetTermId,
        ?int $targetCohortId,
        int $approvedBy,
        string $effectiveOn,
        ?string $reason = null,
        ?string $remarks = null
    ): void {
        DB::connection('tenant')->transaction(function () use (
            $studentId,
            $targetTermId,
            $targetCohortId,
            $approvedBy,
            $effectiveOn,
            $reason,
            $remarks
        ) {
            $student = DB::connection('tenant')->table('students')
                ->where('id', $studentId)
                ->lockForUpdate()
                ->first();

            if (! $student) {
                $this->fail('student_ids', 'Student does not exist.');
            }

            if (! in_array($student->academic_status ?? 'active', ['active'], true)) {
                $this->fail('student_ids', 'Only active students can be promoted.');
            }

            $targetTerm = DB::connection('tenant')->table('academic_terms')
                ->where('id', $targetTermId)
                ->first();

            if (! $targetTerm) {
                $this->fail('target_term_id', 'The selected target semester does not exist.');
            }

            if ((int) $targetTerm->program_id !== (int) $student->program_id) {
                $this->fail('target_term_id', 'The target semester belongs to a different program.');
            }

            // Find the student's current academic term from their active class first.
            $activeMembership = DB::connection('tenant')->table('academic_class_memberships as m')
                ->join('academic_classes as c', 'c.id', '=', 'm.academic_class_id')
                ->where('m.student_id', $studentId)
                ->where('m.status', 'active')
                ->where('c.status', 'active')
                ->orderByDesc('m.id')
                ->select('m.*', 'c.academic_term_id', 'c.cohort_id', 'c.section')
                ->lockForUpdate()
                ->first();

            $currentTermId = $activeMembership->academic_term_id ?? null;

            // Fallback for students not yet assigned to a class.
            if (! $currentTermId) {
                $currentEnrollment = DB::connection('tenant')->table('student_enrollments')
                    ->where('student_id', $studentId)
                    ->where('status', 'enrolled')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                $currentTermId = $currentEnrollment->academic_term_id ?? null;
            }

            if (! $currentTermId) {
                $this->fail('student_ids', 'No current active semester enrollment was found.');
            }

            $currentTerm = DB::connection('tenant')->table('academic_terms')
                ->where('id', $currentTermId)
                ->first();

            if (! $currentTerm) {
                $this->fail('student_ids', 'The current academic semester could not be found.');
            }

            if ((int) $currentTerm->program_id !== (int) $targetTerm->program_id) {
                $this->fail('target_term_id', 'Promotion between different programs is not permitted.');
            }

            if ((int) $targetTerm->semester_number !== ((int) $currentTerm->semester_number + 1)) {
                $this->fail(
                    'target_term_id',
                    'Promotion must be to the immediately following semester. Current semester: '
                    .$currentTerm->semester_number.'.'
                );
            }

            if ($targetCohortId) {
                $targetCohort = DB::connection('tenant')->table('cohorts')
                    ->where('id', $targetCohortId)
                    ->first();

                if (! $targetCohort || (int) $targetCohort->program_id !== (int) $student->program_id) {
                    $this->fail('target_cohort_id', 'The destination cohort must belong to the student program.');
                }
            }

            // Prevent duplicate promotion or enrollment.
            $existingTargetEnrollment = DB::connection('tenant')->table('student_enrollments')
                ->where('student_id', $studentId)
                ->where('academic_term_id', $targetTermId)
                ->lockForUpdate()
                ->exists();

            if ($existingTargetEnrollment) {
                $this->fail('student_ids', 'The student already has an enrollment record for the target semester.');
            }

            $existingPromotion = DB::connection('tenant')->table('student_academic_transitions')
                ->where('student_id', $studentId)
                ->where('to_term_id', $targetTermId)
                ->where('transition_type', 'semester_promotion')
                ->exists();

            if ($existingPromotion) {
                $this->fail('student_ids', 'This student has already been promoted to the selected semester.');
            }

            // All offerings in the current semester must have a passing,
            // approved or published result.
            $offeringIds = DB::connection('tenant')->table('course_offerings')
                ->where('academic_term_id', $currentTermId)
                ->pluck('id');

            if ($offeringIds->isEmpty()) {
                $this->fail('student_ids', 'The current semester has no course offerings. Promotion cannot be verified.');
            }

            $passingResults = DB::connection('tenant')->table('course_results')
                ->whereIn('course_offering_id', $offeringIds)
                ->where('student_id', $studentId)
                ->whereIn('status', ['approved', 'published'])
                ->where('is_pass', true)
                ->count();

            if ($passingResults !== $offeringIds->count()) {
                $missing = $offeringIds->count() - $passingResults;

                $this->fail(
                    'student_ids',
                    "{$missing} course result(s) are missing, unapproved, unpublished or failed. Promotion is blocked."
                );
            }

            // Attendance requirement: 75% of sessions in the current semester.
            $totalSessions = DB::connection('tenant')->table('attendance_sessions')
                ->whereIn('course_offering_id', $offeringIds)
                ->count();

            $attendedSessions = DB::connection('tenant')->table('attendance_records as ar')
                ->join('attendance_sessions as ats', 'ats.id', '=', 'ar.attendance_session_id')
                ->whereIn('ats.course_offering_id', $offeringIds)
                ->where('ar.student_id', $studentId)
                ->whereIn('ar.status', ['present', 'late'])
                ->count();

            $attendanceRate = $totalSessions > 0
                ? round(($attendedSessions / $totalSessions) * 100, 2)
                : null;

            if ($attendanceRate !== null && $attendanceRate < config('academic.promotion.minimum_attendance_percentage', 75)) {
                $this->fail(
                    'student_ids',
                    "Attendance is {$attendanceRate}%. At least 75% is required for promotion."
                );
            }

            $effectiveDate = $effectiveOn;
            $oldCohortId = $student->cohort_id ?? null;
            $newCohortId = $targetCohortId ?: $oldCohortId;

            // Close the previous semester enrollment without deleting it.
            DB::connection('tenant')->table('student_enrollments')
                ->where('student_id', $studentId)
                ->where('academic_term_id', $currentTermId)
                ->where('status', 'enrolled')
                ->update([
                    'status' => 'completed',
                    'updated_at' => now(),
                ]);

            // Create the next semester enrollment.
            DB::connection('tenant')->table('student_enrollments')->insert([
                'student_id' => $studentId,
                'academic_term_id' => $targetTermId,
                'enrolled_at' => $effectiveDate,
                'status' => 'enrolled',
                'remarks' => $remarks,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Close previous class memberships, preserving their history.
            DB::connection('tenant')->table('academic_class_memberships')
                ->where('student_id', $studentId)
                ->where('status', 'active')
                ->update([
                    'status' => 'completed',
                    'left_on' => $effectiveDate,
                    'updated_at' => now(),
                ]);

            // Update the student's current cohort.
            DB::connection('tenant')->table('students')
                ->where('id', $studentId)
                ->update([
                    'cohort_id' => $newCohortId,
                    'updated_at' => now(),
                ]);

            // Automatically assign the student only if exactly one active
            // destination class matches the new term and cohort.
            $destinationClasses = DB::connection('tenant')->table('academic_classes')
                ->where('academic_term_id', $targetTermId)
                ->where('status', 'active')
                ->when(
                    $newCohortId,
                    fn ($query) => $query->where('cohort_id', $newCohortId),
                    fn ($query) => $query->whereNull('cohort_id')
                )
                ->lockForUpdate()
                ->get();

            $assignedClassId = null;

            if ($destinationClasses->count() === 1) {
                $destinationClass = $destinationClasses->first();

                $activeCount = DB::connection('tenant')->table('academic_class_memberships')
                    ->where('academic_class_id', $destinationClass->id)
                    ->where('status', 'active')
                    ->count();

                if (! $destinationClass->capacity || $activeCount < $destinationClass->capacity) {
                    $assignedClassId = $destinationClass->id;

                    DB::connection('tenant')->table('academic_class_memberships')->insert([
                        'academic_class_id' => $assignedClassId,
                        'student_id' => $studentId,
                        'joined_on' => $effectiveDate,
                        'left_on' => null,
                        'status' => 'active',
                        'added_by' => $approvedBy,
                        'remarks' => 'Automatically assigned during semester promotion.',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // Permanent academic transition record.
            DB::connection('tenant')->table('student_academic_transitions')->insert([
                'student_id' => $studentId,
                'from_cohort_id' => $oldCohortId,
                'to_cohort_id' => $newCohortId,
                'from_term_id' => $currentTermId,
                'to_term_id' => $targetTermId,
                'transition_type' => 'semester_promotion',
                'effective_on' => $effectiveDate,
                'approved_by' => $approvedBy,
                'reference_number' => 'NEX-PROMO-'.strtoupper(Str::random(10)),
                'reason' => $reason,
                'remarks' => $remarks,
                'metadata' => json_encode([
                    'attendance_rate' => $attendanceRate,
                    'attendance_sessions' => $totalSessions,
                    'attended_sessions' => $attendedSessions,
                    'course_offerings' => $offeringIds->count(),
                    'passing_results' => $passingResults,
                    'assigned_class_id' => $assignedClassId,
                    'class_assignment_pending' => $assignedClassId === null,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 3);
    }

    /**
     * Transfer a student to another cohort within the same program.
     */
    public function transferCohort(
        int $studentId,
        int $targetCohortId,
        int $approvedBy,
        string $effectiveOn,
        ?string $reason = null,
        ?string $remarks = null
    ): void {
        DB::connection('tenant')->transaction(function () use (
            $studentId,
            $targetCohortId,
            $approvedBy,
            $effectiveOn,
            $reason,
            $remarks
        ) {
            $student = DB::connection('tenant')->table('students')
                ->where('id', $studentId)
                ->lockForUpdate()
                ->first();

            if (! $student) {
                $this->fail('student_ids', 'Student does not exist.');
            }

            $targetCohort = DB::connection('tenant')->table('cohorts')
                ->where('id', $targetCohortId)
                ->first();

            if (! $targetCohort) {
                $this->fail('target_cohort_id', 'Destination cohort does not exist.');
            }

            if ((int) $targetCohort->program_id !== (int) $student->program_id) {
                $this->fail('target_cohort_id', 'The destination cohort belongs to a different program.');
            }

            $oldCohortId = $student->cohort_id ?? null;

            if ((int) $oldCohortId === $targetCohortId) {
                $this->fail('target_cohort_id', 'The student is already assigned to this cohort.');
            }

            $activeMembership = DB::connection('tenant')->table('academic_class_memberships as m')
                ->join('academic_classes as c', 'c.id', '=', 'm.academic_class_id')
                ->where('m.student_id', $studentId)
                ->where('m.status', 'active')
                ->where('c.status', 'active')
                ->orderByDesc('m.id')
                ->select('m.*', 'c.academic_term_id', 'c.section')
                ->lockForUpdate()
                ->first();

            $currentTermId = $activeMembership->academic_term_id ?? null;

            if (! $currentTermId) {
                $enrollment = DB::connection('tenant')->table('student_enrollments')
                    ->where('student_id', $studentId)
                    ->where('status', 'enrolled')
                    ->orderByDesc('id')
                    ->first();

                $currentTermId = $enrollment->academic_term_id ?? null;
            }

            if (! $currentTermId) {
                $this->fail('student_ids', 'No active semester enrollment was found for this student.');
            }

            $targetClasses = DB::connection('tenant')->table('academic_classes')
                ->where('academic_term_id', $currentTermId)
                ->where('cohort_id', $targetCohortId)
                ->where('status', 'active')
                ->when(
                    $activeMembership,
                    fn ($query) => $query->where('section', $activeMembership->section)
                )
                ->lockForUpdate()
                ->get();

            if ($targetClasses->count() > 1) {
                $this->fail(
                    'target_cohort_id',
                    'Multiple destination classes match this student. Resolve the destination class before transferring.'
                );
            }

            if ($targetClasses->count() === 1) {
                $destinationClass = $targetClasses->first();

                $activeCount = DB::connection('tenant')->table('academic_class_memberships')
                    ->where('academic_class_id', $destinationClass->id)
                    ->where('status', 'active')
                    ->count();

                if ($destinationClass->capacity && $activeCount >= $destinationClass->capacity) {
                    $this->fail('target_cohort_id', 'The destination class has reached its capacity.');
                }
            }

            // Close the old class membership.
            DB::connection('tenant')->table('academic_class_memberships')
                ->where('student_id', $studentId)
                ->where('status', 'active')
                ->update([
                    'status' => 'transferred',
                    'left_on' => $effectiveOn,
                    'updated_at' => now(),
                ]);

            DB::connection('tenant')->table('students')
                ->where('id', $studentId)
                ->update([
                    'cohort_id' => $targetCohortId,
                    'updated_at' => now(),
                ]);

            $assignedClassId = null;

            if ($targetClasses->count() === 1) {
                $assignedClassId = $targetClasses->first()->id;

                DB::connection('tenant')->table('academic_class_memberships')->insert([
                    'academic_class_id' => $assignedClassId,
                    'student_id' => $studentId,
                    'joined_on' => $effectiveOn,
                    'left_on' => null,
                    'status' => 'active',
                    'added_by' => $approvedBy,
                    'remarks' => 'Transferred from another cohort.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::connection('tenant')->table('student_academic_transitions')->insert([
                'student_id' => $studentId,
                'from_cohort_id' => $oldCohortId,
                'to_cohort_id' => $targetCohortId,
                'from_term_id' => $currentTermId,
                'to_term_id' => $currentTermId,
                'transition_type' => 'cohort_transfer',
                'effective_on' => $effectiveOn,
                'approved_by' => $approvedBy,
                'reference_number' => 'NEX-TRANSFER-'.strtoupper(Str::random(10)),
                'reason' => $reason,
                'remarks' => $remarks,
                'metadata' => json_encode([
                    'assigned_class_id' => $assignedClassId,
                    'class_assignment_pending' => $assignedClassId === null,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 3);
    }

    /**
     * Move an entire active semester (all classes/sections and all active students)
     * into the next semester (e.g. Semester 3 -> Semester 4) while preserving
     * every historical attendance, exam, clinical, and fee record in the old semester.
     *
     * @return array{
     *     moved_students:int,
     *     created_classes:int,
     *     source_semester:int,
     *     target_semester:int,
     *     target_term_id:int
     * }
     */
    public function shiftWholeSemester(
        int $sourceTermId,
        ?int $targetTermId,
        ?int $nextSemesterNumber,
        int $approvedBy,
        string $effectiveOn,
        ?string $reason = null
    ): array {
        return DB::connection('tenant')->transaction(function () use (
            $sourceTermId,
            $targetTermId,
            $nextSemesterNumber,
            $approvedBy,
            $effectiveOn,
            $reason
        ) {
            $db = DB::connection('tenant');

            $sourceTerm = $db->table('academic_terms')->where('id', $sourceTermId)->lockForUpdate()->first();
            if (! $sourceTerm) {
                $this->fail('source_term_id', 'Selected current semester does not exist.');
            }

            $program = $db->table('programs')->where('id', $sourceTerm->program_id)->first();
            $progCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($program?->code ?: 'PROG')));

            if ($targetTermId) {
                $targetTerm = $db->table('academic_terms')->where('id', $targetTermId)->lockForUpdate()->first();
                if (! $targetTerm) {
                    $this->fail('target_term_id', 'Selected destination semester does not exist.');
                }
                if ((int) $targetTerm->id === (int) $sourceTerm->id) {
                    $this->fail('target_term_id', 'Destination semester must be different from the current semester.');
                }
                if ((int) $targetTerm->program_id !== (int) $sourceTerm->program_id) {
                    $this->fail('target_term_id', 'Destination semester belongs to a different program.');
                }
            } else {
                $desiredSemNum = $nextSemesterNumber ?: ((int) $sourceTerm->semester_number + 1);
                if ($desiredSemNum === (int) $sourceTerm->semester_number) {
                    $this->fail('next_semester_number', 'New semester number must differ from the current semester.');
                }

                $targetTerm = $db->table('academic_terms')
                    ->where('program_id', $sourceTerm->program_id)
                    ->where('academic_session_id', $sourceTerm->academic_session_id)
                    ->where('semester_number', $desiredSemNum)
                    ->first()
                    ?? $db->table('academic_terms')
                        ->where('program_id', $sourceTerm->program_id)
                        ->where('semester_number', $desiredSemNum)
                        ->orderByDesc('id')
                        ->first();

                if (! $targetTerm) {
                    $newTermId = $db->table('academic_terms')->insertGetId([
                        'program_id' => $sourceTerm->program_id,
                        'academic_session_id' => $sourceTerm->academic_session_id,
                        'semester_number' => $desiredSemNum,
                        'starts_on' => $effectiveOn,
                        'ends_on' => null,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $targetTerm = $db->table('academic_terms')->where('id', $newTermId)->first();
                } else {
                    $db->table('academic_terms')->where('id', $targetTerm->id)->update([
                        'status' => 'active',
                        'updated_at' => now(),
                    ]);
                }
            }

            $sourceSemNum = (int) $sourceTerm->semester_number;
            $targetSemNum = (int) $targetTerm->semester_number;

            $sourceClasses = $db->table('academic_classes')
                ->where('academic_term_id', $sourceTerm->id)
                ->where('status', 'active')
                ->orderBy('section')
                ->lockForUpdate()
                ->get();

            $classMap = [];
            $createdClasses = 0;

            foreach ($sourceClasses as $srcClass) {
                $existingTargetClass = $db->table('academic_classes')
                    ->where('academic_term_id', $targetTerm->id)
                    ->where('section', $srcClass->section)
                    ->where('status', 'active')
                    ->when(
                        $srcClass->cohort_id,
                        fn ($q) => $q->where('cohort_id', $srcClass->cohort_id),
                        fn ($q) => $q->whereNull('cohort_id')
                    )
                    ->first();

                if ($existingTargetClass) {
                    $classMap[$srcClass->id] = $existingTargetClass->id;
                    continue;
                }

                $newName = preg_replace(
                    '/\bsemester\s+'.$sourceSemNum.'\b/i',
                    'Semester '.$targetSemNum,
                    (string) $srcClass->name,
                    1,
                    $nameReplaced
                );
                if (! $nameReplaced) {
                    $newName = trim((string) $srcClass->name)." — Semester {$targetSemNum}";
                }

                $candidateCode = preg_replace(
                    '/(?<![A-Za-z0-9])S'.$sourceSemNum.'(?![A-Za-z0-9])/i',
                    'S'.$targetSemNum,
                    (string) $srcClass->class_code,
                    1,
                    $codeReplaced
                );
                if (! $codeReplaced || $db->table('academic_classes')->where('class_code', $candidateCode)->exists()) {
                    $secSlug = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $srcClass->section) ?: 'A');
                    $baseCode = "{$progCode}-S{$targetSemNum}-{$secSlug}";
                    $candidateCode = $baseCode;
                    $suffix = 2;
                    while ($db->table('academic_classes')->where('class_code', $candidateCode)->exists()) {
                        $candidateCode = "{$baseCode}-{$suffix}";
                        $suffix++;
                    }
                }

                $targetClassId = $db->table('academic_classes')->insertGetId([
                    'class_code' => $candidateCode,
                    'name' => $newName,
                    'program_id' => $srcClass->program_id,
                    'academic_term_id' => $targetTerm->id,
                    'cohort_id' => $srcClass->cohort_id,
                    'section' => $srcClass->section,
                    'capacity' => $srcClass->capacity,
                    'room_label' => $srcClass->room_label,
                    'status' => 'active',
                    'created_by' => $approvedBy,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $classMap[$srcClass->id] = $targetClassId;
                $createdClasses++;
            }

            $sourceClassIds = $sourceClasses->pluck('id')->all();

            $membershipsByStudent = empty($sourceClassIds)
                ? collect()
                : $db->table('academic_class_memberships')
                    ->whereIn('academic_class_id', $sourceClassIds)
                    ->where('status', 'active')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->get()
                    ->groupBy('student_id');

            $enrollmentStudentIds = $db->table('student_enrollments')
                ->where('academic_term_id', $sourceTerm->id)
                ->whereIn('status', ['enrolled', 'active'])
                ->pluck('student_id');

            $candidateStudentIds = $membershipsByStudent->keys()
                ->merge($enrollmentStudentIds)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            $activeStudents = $candidateStudentIds->isEmpty()
                ? collect()
                : $db->table('students')
                    ->whereIn('id', $candidateStudentIds->all())
                    ->where('academic_status', 'active')
                    ->lockForUpdate()
                    ->get();

            if ($activeStudents->isEmpty() && $sourceClasses->isEmpty()) {
                $this->fail(
                    'source_term_id',
                    "No active students or classes were found in Semester {$sourceSemNum}."
                );
            }

            $movedStudents = 0;

            foreach ($activeStudents as $student) {
                $sid = (int) $student->id;

                // Keep the historical enrollment record completely intact as 'completed'.
                $db->table('student_enrollments')
                    ->where('student_id', $sid)
                    ->where('academic_term_id', $sourceTerm->id)
                    ->whereIn('status', ['enrolled', 'active'])
                    ->update([
                        'status' => 'completed',
                        'updated_at' => now(),
                    ]);

                $existingNewEnrollment = $db->table('student_enrollments')
                    ->where('student_id', $sid)
                    ->where('academic_term_id', $targetTerm->id)
                    ->first();

                if (! $existingNewEnrollment) {
                    $db->table('student_enrollments')->insert([
                        'student_id' => $sid,
                        'academic_term_id' => $targetTerm->id,
                        'enrolled_at' => $effectiveOn,
                        'status' => 'enrolled',
                        'remarks' => $reason ?: "Changed from Semester {$sourceSemNum} to Semester {$targetSemNum}",
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } elseif (! in_array($existingNewEnrollment->status, ['enrolled', 'active'], true)) {
                    $db->table('student_enrollments')
                        ->where('id', $existingNewEnrollment->id)
                        ->update([
                            'status' => 'enrolled',
                            'updated_at' => now(),
                        ]);
                }

                $stuMemberships = $membershipsByStudent->get($sid, collect());
                $latestOldClassId = $stuMemberships->first()?->academic_class_id;
                $targetClassId = $latestOldClassId ? ($classMap[$latestOldClassId] ?? null) : null;

                if ($stuMemberships->isNotEmpty()) {
                    $db->table('academic_class_memberships')
                        ->whereIn('id', $stuMemberships->pluck('id')->all())
                        ->update([
                            'status' => 'completed',
                            'left_on' => $effectiveOn,
                            'updated_at' => now(),
                        ]);
                }

                if ($targetClassId) {
                    $alreadyActive = $db->table('academic_class_memberships')
                        ->where('academic_class_id', $targetClassId)
                        ->where('student_id', $sid)
                        ->where('status', 'active')
                        ->exists();

                    if (! $alreadyActive) {
                        $db->table('academic_class_memberships')->insert([
                            'academic_class_id' => $targetClassId,
                            'student_id' => $sid,
                            'joined_on' => $effectiveOn,
                            'left_on' => null,
                            'status' => 'active',
                            'added_by' => $approvedBy,
                            'remarks' => "Moved from Semester {$sourceSemNum} to Semester {$targetSemNum}",
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                $db->table('student_academic_transitions')->insert([
                    'student_id' => $sid,
                    'from_cohort_id' => $student->cohort_id,
                    'to_cohort_id' => $student->cohort_id,
                    'from_term_id' => $sourceTerm->id,
                    'to_term_id' => $targetTerm->id,
                    'transition_type' => 'semester_promotion',
                    'effective_on' => $effectiveOn,
                    'approved_by' => $approvedBy,
                    'reference_number' => 'NEX-SEM-'.strtoupper(Str::random(10)),
                    'reason' => $reason ?: "Changed semester {$sourceSemNum} -> {$targetSemNum} (old data preserved)",
                    'remarks' => "Whole-semester change from Semester {$sourceSemNum} to Semester {$targetSemNum}.",
                    'metadata' => json_encode([
                        'mode' => 'whole_semester_shift',
                        'assigned_class_id' => $targetClassId,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $movedStudents++;
            }

            $db->table('academic_terms')->where('id', $sourceTerm->id)->update([
                'status' => 'completed',
                'updated_at' => now(),
            ]);

            return [
                'moved_students' => $movedStudents,
                'created_classes' => $createdClasses,
                'source_semester' => $sourceSemNum,
                'target_semester' => $targetSemNum,
                'target_term_id' => (int) $targetTerm->id,
            ];
        }, 3);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
