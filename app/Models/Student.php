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
    ];

    protected function casts(): array
    {
        return [
            'enrollment_date' => 'date',
            'admission_date' => 'date',
            'date_of_birth' => 'date',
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

}
