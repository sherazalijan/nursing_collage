<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentMark extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'assessment_component_id', 'student_id',
        'marks_obtained', 'remarks', 'entered_by', 'entered_at',
    ];

    protected function casts(): array
    {
        return [
            'marks_obtained' => 'decimal:2',
            'entered_at' => 'datetime',
        ];
    }

    public function component()
    {
        return $this->belongsTo(AssessmentComponent::class, 'assessment_component_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function enteredBy()
    {
        return $this->belongsTo(TenantUser::class, 'entered_by');
    }
}
