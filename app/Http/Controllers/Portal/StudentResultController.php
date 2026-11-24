<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\CourseResult;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentResultController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('tenant')->user();

        abort_unless($user->hasRole('student'), 403);

        $student = Student::where('user_id', $user->id)->firstOrFail();

        $results = CourseResult::with([
            'offering.subject',
            'offering.term.program',
            'offering.term.session',
        ])
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->get();

        return view('portal.results.student', [
            'college' => $request->attributes->get('tenant'),
            'student' => $student,
            'results' => $results,
        ]);
    }
}
