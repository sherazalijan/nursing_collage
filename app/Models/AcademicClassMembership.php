<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicClassMembership extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'academic_class_id',
        'student_id',
        'joined_on',
        'left_on',
        'status',
        'added_by',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'joined_on' => 'date',
            'left_on' => 'date',
        ];
    }

    public function academicClass()
    {
        return $this->belongsTo(AcademicClass::class, 'academic_class_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
