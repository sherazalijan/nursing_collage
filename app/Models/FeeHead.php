<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeHead extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'code', 'name', 'description', 'is_mandatory', 'status',
    ];

    protected function casts(): array
    {
        return ['is_mandatory' => 'boolean'];
    }
}
