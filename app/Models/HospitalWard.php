<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class HospitalWard extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['hospital_site_id','code','name','capacity','specialty','status'];
    public function site() { return $this->belongsTo(HospitalSite::class,'hospital_site_id'); }
}
