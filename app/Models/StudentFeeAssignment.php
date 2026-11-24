<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentFeeAssignment extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'student_id', 'fee_structure_id',
        'academic_session_id', 'assigned_by', 'status',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function invoices()
    {
        return $this->hasMany(FeeInvoice::class);
    }
}
