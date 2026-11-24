<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\CourseResult;
use App\Models\ParentStudentLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ParentResultController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('tenant')->user();

        abort_unless($user->hasRole('parent'), 403);

        $links = ParentStudentLink::with([
            'student.user',
            'student.identifiers',
        ])
            ->where('parent_user_id', $user->id)
            ->where('status', 'approved')
            ->get();

        $studentIds = $links->pluck('student_id');

        $results = CourseResult::with([
            'offering.subject',
            'offering.term.program',
            'offering.term.session',
        ])
            ->whereIn('student_id', $studentIds)
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->get()
            ->groupBy('student_id');

        return view('portal.results.parent', [
            'college' => $request->attributes->get('tenant'),
            'links' => $links,
            'results' => $results,
        ]);
    }
}
