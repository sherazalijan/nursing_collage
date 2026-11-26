<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdmissionApplication extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'application_number', 'program_id', 'academic_session_id',
        'full_name', 'email', 'phone', 'date_of_birth', 'gender',
        'cnic_or_id', 'address', 'guardian_name', 'guardian_phone',
        'guardian_relation', 'emergency_contact_name', 'emergency_contact_phone',
        'previous_qualification', 'previous_institution', 'obtained_marks',
        'total_marks', 'merit_percentage', 'status', 'review_notes',
        'reviewed_by', 'reviewed_at', 'converted_student_id',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'reviewed_at' => 'datetime',
            'obtained_marks' => 'decimal:2',
            'total_marks' => 'decimal:2',
            'merit_percentage' => 'decimal:2',
        ];
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function session()
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(TenantUser::class, 'reviewed_by');
    }

    public function convertedStudent()
    {
        return $this->belongsTo(Student::class, 'converted_student_id');
    }
}
