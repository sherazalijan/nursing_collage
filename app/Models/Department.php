<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['code', 'name', 'description', 'status'];

    public function programs()
    {
        return $this->hasMany(Program::class);
    }

    public function teachers()
    {
        return $this->hasMany(TeacherProfile::class);
    }
}
