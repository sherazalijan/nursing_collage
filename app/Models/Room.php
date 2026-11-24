<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'code', 'name', 'capacity', 'room_type',
        'location', 'status',
    ];

    public function timetableEntries()
    {
        return $this->hasMany(TimetableEntry::class);
    }
}
