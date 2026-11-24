<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClinicalLogEntry;
use App\Models\ClinicalRotation;
use App\Models\ClinicalRotationSession;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ClinicalLogController extends Controller
{
    public function index()
    {
        $user = Auth::guard('tenant')->user();
        $student = Student::where('user_id',$user->id)->firstOrFail();

        $rotations = $student->clinicalRotations()
            ->wherePivot('status','active')->with('site','ward','offering.subject')->get();

        $logs = ClinicalLogEntry::with('rotation','session')
            ->where('student_id',$student->id)->latest()->get();

        return view('portal.clinical.logbook', compact('student','rotations','logs'));
    }

    public function store(Request $request)
    {
        $user = Auth::guard('tenant')->user();
        abort_unless($user->hasRole('student'),403);

        $student = Student::where('user_id',$user->id)->firstOrFail();

        $data = $request->validate([
            'clinical_rotation_id'=>['required','exists:tenant.clinical_rotations,id'],
            'clinical_rotation_session_id'=>['nullable','exists:tenant.clinical_rotation_sessions,id'],
            'log_date'=>['required','date'],
            'hours'=>['required','numeric','gt:0','max:24'],
            'activity_summary'=>['required','string','max:3000'],
            'reflection'=>['nullable','string','max:3000'],
        ]);

        $rotation = ClinicalRotation::findOrFail($data['clinical_rotation_id']);

        abort_unless(
            $rotation->students()->where('students.id',$student->id)
                ->wherePivot('status','active')->exists(),
            403,'You are not assigned to this rotation.'
        );

        if ($data['log_date'] < $rotation->starts_on->format('Y-m-d') ||
            $data['log_date'] > $rotation->ends_on->format('Y-m-d')) {
            throw ValidationException::withMessages([
                'log_date'=>'Log date must fall within your rotation.',
            ]);
        }

        if (!empty($data['clinical_rotation_session_id'])) {
            $session = ClinicalRotationSession::findOrFail(
                $data['clinical_rotation_session_id']
            );

            if ($session->clinical_rotation_id !== $rotation->id ||
                $session->session_date->format('Y-m-d') !== $data['log_date']) {
                throw ValidationException::withMessages([
                    'clinical_rotation_session_id'=>'Selected session does not match the rotation and date.',
                ]);
            }
        }

        // Patient names, hospital numbers and other identifying details must never be entered.
        $text = ($data['activity_summary'] ?? '').' '.($data['reflection'] ?? '');
        if (preg_match('/\b(patient name|mrn|medical record number|patient id|phone number of patient)\b/i',$text)) {
            throw ValidationException::withMessages([
                'activity_summary'=>'Do not enter patient-identifiable information in the clinical logbook.',
            ]);
        }

        ClinicalLogEntry::create([
            ...$data,
            'student_id'=>$student->id,
            'status'=>'submitted',
        ]);

        return back()->with('status','Clinical log submitted for review.');
    }
}
