<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StudentCompetencyAssessment extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['student_id','clinical_rotation_id','competency_id','assessor_user_id','rating','evidence_summary','status','signed_off_by','signed_off_at'];
    protected function casts(): array { return ['signed_off_at'=>'datetime']; }
    public function student() { return $this->belongsTo(Student::class); }
    public function competency() { return $this->belongsTo(ClinicalCompetency::class); }
    public function assessor() { return $this->belongsTo(TenantUser::class,'assessor_user_id'); }
}
