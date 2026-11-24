<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $connection = 'tenant';

    protected $fillable = ['slug', 'name', 'is_system'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function users()
    {
        return $this->belongsToMany(
            TenantUser::class,
            'user_roles',
            'role_id',
            'user_id'
        )->withTimestamps();
    }
}
