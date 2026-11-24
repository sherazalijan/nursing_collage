<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class HospitalSite extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['code','name','address','contact_person','contact_phone','status'];
    public function wards() { return $this->hasMany(HospitalWard::class); }
}
