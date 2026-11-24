<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicalLogEntry extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['clinical_rotation_id','clinical_rotation_session_id','student_id','log_date','hours','activity_summary','reflection','supervisor_feedback','status','reviewed_by','reviewed_at'];
    protected function casts(): array { return ['log_date'=>'date','hours'=>'decimal:2','reviewed_at'=>'datetime']; }
    public function student() { return $this->belongsTo(Student::class); }
    public function rotation() { return $this->belongsTo(ClinicalRotation::class,'clinical_rotation_id'); }
    public function session() { return $this->belongsTo(ClinicalRotationSession::class,'clinical_rotation_session_id'); }
    public function reviewer() { return $this->belongsTo(TenantUser::class,'reviewed_by'); }
}
