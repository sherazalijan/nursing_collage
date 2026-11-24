<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicalAttendanceRecord extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['clinical_rotation_session_id','student_id','status','check_in','check_out','remarks','recorded_by'];
    public function session() { return $this->belongsTo(ClinicalRotationSession::class,'clinical_rotation_session_id'); }
    public function student() { return $this->belongsTo(Student::class); }
}
