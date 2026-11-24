<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class College extends Model
{
    use SoftDeletes;

    protected $connection = 'central';

    protected $fillable = [
        'tenant_uuid', 'name', 'slug', 'email', 'phone',
        'logo_path', 'status', 'is_demo', 'timezone',
        'locale', 'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'activated_at' => 'datetime',
        ];
    }

    public function database()
    {
        return $this->hasOne(TenantDatabase::class);
    }

    public function domains()
    {
        return $this->hasMany(CollegeDomain::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
