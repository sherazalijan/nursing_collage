<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cohort extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'program_id', 'code', 'name', 'starting_year',
        'expected_graduation_year', 'status',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }
}
