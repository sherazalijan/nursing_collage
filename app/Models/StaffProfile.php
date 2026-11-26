<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffProfile extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'user_id', 'department_id', 'employee_number',
        'designation', 'highest_qualification',
        'employment_type', 'joining_date',
        'emergency_contact', 'status',
        'basic_salary', 'allowances', 'deductions',
        'biometric_id',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'basic_salary' => 'decimal:2',
            'allowances' => 'decimal:2',
            'deductions' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(TenantUser::class, 'user_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function attendances()
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(StaffLeaveRequest::class);
    }

    public function payrolls()
    {
        return $this->hasMany(StaffPayroll::class);
    }

    public function punchLogs()
    {
        return $this->hasMany(BiometricPunchLog::class);
    }
}
