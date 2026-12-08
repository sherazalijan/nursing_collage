<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'user_id', 'program_id', 'cohort_id',
        'program_name', 'cohort_name',
        'enrollment_date', 'academic_status',
        'father_name', 'father_phone', 'date_of_birth',
        'gender', 'address', 'admission_date', 'admission_number',
        'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation',
        'previous_qualification', 'previous_institution', 'previous_marks_percentage',
        'disciplinary_notes', 'biometric_id',
    ];

    protected function casts(): array
    {
        return [
            'enrollment_date' => 'date',
            'admission_date' => 'date',
            'date_of_birth' => 'date',
            'previous_marks_percentage' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(TenantUser::class, 'user_id');
    }

    public function identifiers()
    {
        return $this->hasMany(StudentIdentifier::class);
    }

    public function documents()
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(StudentStatusHistory::class)->latest('changed_at');
    }

    public function transitions()
    {
        return $this->hasMany(StudentAcademicTransition::class)->latest('effective_on');
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function clinicalRotations()
    {
        return $this->belongsToMany(
            ClinicalRotation::class,
            'clinical_rotation_students',
            'student_id',
            'clinical_rotation_id'
        )->withPivot(['assigned_at', 'status'])->withTimestamps();
    }

    public function parentLinks()
    {
        return $this->hasMany(ParentStudentLink::class);
    }

    public function parents()
    {
        return $this->belongsToMany(
            TenantUser::class,
            'parent_student_links',
            'student_id',
            'parent_user_id'
        )->withPivot(['relationship', 'status', 'approved_at'])->withTimestamps();
    }

    public function classMemberships()
    {
        return $this->hasMany(AcademicClassMembership::class);
    }

    public function academicClasses()
    {
        return $this->belongsToMany(
            AcademicClass::class,
            'academic_class_memberships',
            'student_id',
            'academic_class_id'
        )->withPivot(['joined_on', 'left_on', 'status', 'remarks'])->withTimestamps();
    }

    public function feeInvoices()
    {
        return $this->hasMany(FeeInvoice::class);
    }

    public function attendanceRecords()
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function courseResults()
    {
        return $this->hasMany(CourseResult::class);
    }
}

