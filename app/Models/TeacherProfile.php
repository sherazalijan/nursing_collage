<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherProfile extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'user_id', 'department_id', 'employee_number',
        'designation', 'highest_qualification',
        'employment_type', 'joining_date', 'status',
    ];

    protected function casts(): array
    {
        return ['joining_date' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(TenantUser::class, 'user_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
