<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\CourseResult;
use App\Models\FeeInvoice;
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
            'student.program',
            'student.cohort',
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

        $attendanceByStudent = AttendanceRecord::query()
            ->whereIn('student_id', $studentIds)
            ->get()
            ->groupBy('student_id')
            ->map(function ($records) {
                $total = $records->count();
                $present = $records->whereIn('status', ['present', 'late'])->count();

                return [
                    'total' => $total,
                    'present' => $present,
                    'rate' => $total > 0 ? round(($present / $total) * 100, 1) : null,
                ];
            });

        $invoicesByStudent = FeeInvoice::with([
            'payments' => fn ($q) => $q->where('status', 'posted'),
            'payments.refunds',
            'installment',
        ])
            ->whereIn('student_id', $studentIds)
            ->latest('issue_date')
            ->get()
            ->groupBy('student_id');

        return view('portal.results.parent', [
            'college' => $request->attributes->get('tenant'),
            'links' => $links,
            'results' => $results,
            'attendanceByStudent' => $attendanceByStudent,
            'invoicesByStudent' => $invoicesByStudent,
        ]);
    }
}
