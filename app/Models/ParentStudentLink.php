<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ParentStudentLink extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'parent_user_id',
        'student_id',
        'relationship',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function parent()
    {
        return $this->belongsTo(TenantUser::class, 'parent_user_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function approver()
    {
        return $this->belongsTo(TenantUser::class, 'approved_by');
    }
}
