<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class HospitalPreceptor extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['hospital_site_id','hospital_ward_id','name','designation','qualification','phone','email','registration_number','status'];
    public function site() { return $this->belongsTo(HospitalSite::class,'hospital_site_id'); }
    public function ward() { return $this->belongsTo(HospitalWard::class,'hospital_ward_id'); }
}
