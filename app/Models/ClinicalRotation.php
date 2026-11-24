<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicalRotation extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['code','course_offering_id','cohort_id','hospital_site_id','hospital_ward_id','starts_on','ends_on','max_students','required_hours','status','objectives'];
    protected function casts(): array { return ['starts_on'=>'date','ends_on'=>'date','required_hours'=>'decimal:2']; }
    public function site() { return $this->belongsTo(HospitalSite::class,'hospital_site_id'); }
    public function ward() { return $this->belongsTo(HospitalWard::class,'hospital_ward_id'); }
    public function cohort() { return $this->belongsTo(Cohort::class); }
    public function offering() { return $this->belongsTo(CourseOffering::class,'course_offering_id'); }
    public function students() { return $this->belongsToMany(Student::class,'clinical_rotation_students')->withPivot(['status','assigned_at'])->withTimestamps(); }
    public function sessions() { return $this->hasMany(ClinicalRotationSession::class); }
}
