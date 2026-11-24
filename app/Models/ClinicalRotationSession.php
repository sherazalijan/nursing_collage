<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicalRotationSession extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['clinical_rotation_id','session_date','starts_at','ends_at','instructor_user_id','preceptor_id','status'];
    protected function casts(): array { return ['session_date'=>'date']; }
    public function rotation() { return $this->belongsTo(ClinicalRotation::class,'clinical_rotation_id'); }
    public function instructor() { return $this->belongsTo(TenantUser::class,'instructor_user_id'); }
    public function preceptor() { return $this->belongsTo(HospitalPreceptor::class,'preceptor_id'); }
    public function attendance() { return $this->hasMany(ClinicalAttendanceRecord::class,'clinical_rotation_session_id'); }
}
