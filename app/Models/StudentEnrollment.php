<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentEnrollment extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'student_id', 'academic_term_id', 'enrolled_at',
        'status', 'remarks',
    ];

    protected function casts(): array
    {
        return ['enrolled_at' => 'date'];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function term()
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }
}
