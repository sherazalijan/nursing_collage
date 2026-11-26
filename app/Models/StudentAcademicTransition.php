<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAcademicTransition extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'student_id',
        'from_cohort_id',
        'to_cohort_id',
        'from_term_id',
        'to_term_id',
        'transition_type',
        'effective_on',
        'approved_by',
        'reference_number',
        'reason',
        'remarks',
        'metadata',
    ];

    protected $casts = [
        'effective_on' => 'date',
        'metadata' => 'array',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function fromCohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class, 'from_cohort_id');
    }

    public function toCohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class, 'to_cohort_id');
    }

    public function fromTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'from_term_id');
    }

    public function toTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'to_term_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'approved_by');
    }
}
