<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentFinanceController extends Controller
{
    public function index()
    {
        $user = Auth::guard('tenant')->user();

        abort_unless($user->hasRole('student'), 403);

        $student = Student::with(['user', 'cohort', 'program'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        $invoices = FeeInvoice::with([
            'items.feeHead', 'installment', 'payments', 'adjustments',
        ])->where('student_id', $student->id)
            ->latest()->get();

        return view('portal.finance.student', compact(
            'student',
            'invoices'
        ));
    }

    /**
     * View or download a 3-copy bank fee challan for the logged-in student.
     */
    public function challan(Request $request, FeeInvoice $invoice)
    {
        $user = Auth::guard('tenant')->user();
        abort_unless($user->hasRole('student'), 403);

        $student = Student::where('user_id', $user->id)->firstOrFail();
        abort_unless((int) $invoice->student_id === (int) $student->id, 403, 'Unauthorized access to this challan.');

        $invoice->load([
            'student.user', 'student.cohort', 'student.program',
            'items.feeHead', 'installment', 'payments', 'adjustments',
        ]);

        $college = request()->attributes->get('tenant');
        $challanSetting = \App\Models\FinanceChallanSetting::current($college?->name);

        if ($request->query('pdf') === '1') {
            $pdf = Pdf::loadView('admin.finance.challan', [
                'college' => $college,
                'invoice' => $invoice,
                'challanSetting' => $challanSetting,
            ])->setPaper('a4', 'landscape');

            return $pdf->download("challan-{$invoice->invoice_number}.pdf");
        }

        return view('admin.finance.challan', [
            'college' => $college,
            'invoice' => $invoice,
            'challanSetting' => $challanSetting,
        ]);
    }
}
