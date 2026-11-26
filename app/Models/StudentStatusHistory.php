<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentStatusHistory extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'student_id', 'from_status', 'to_status',
        'reason', 'changed_by', 'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function changer()
    {
        return $this->belongsTo(TenantUser::class, 'changed_by');
    }
}
