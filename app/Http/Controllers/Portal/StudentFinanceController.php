<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;

class StudentFinanceController extends Controller
{
    public function index()
    {
        $user = Auth::guard('tenant')->user();

        abort_unless($user->hasRole('student'), 403);

        $student = Student::where('user_id', $user->id)->firstOrFail();

        $invoices = FeeInvoice::with([
            'items.feeHead', 'payments',
        ])->where('student_id', $student->id)
            ->latest()->get();

        return view('portal.finance.student', compact(
            'student',
            'invoices'
        ));
    }
}
