<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $connection = 'tenant';

    protected $fillable = ['code', 'name', 'head_user_id', 'description', 'status'];

    public function head()
    {
        return $this->belongsTo(TenantUser::class, 'head_user_id');
    }

    public function programs()
    {
        return $this->hasMany(Program::class);
    }

    public function teachers()
    {
        return $this->hasMany(TeacherProfile::class);
    }
}
