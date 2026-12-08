<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\FeeInstallmentChallan;
use App\Models\FeeInvoice;
use App\Models\FeeNotification;
use App\Models\FinanceChallanSetting;
use App\Models\Student;
use App\Support\FinanceInstallmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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
            'items.feeHead', 'installment', 'payments', 'adjustments', 'installmentChallans',
        ])->where('student_id', $student->id)
            ->latest()->get();

        $feeNotifications = FeeNotification::activeForStudent($student);

        return view('portal.finance.student', compact(
            'student',
            'invoices',
            'feeNotifications'
        ));
    }

    /**
     * View or download a 3-copy bank fee challan for the logged-in student.
     */
    public function challan(Request $request, FeeInvoice $invoice)
    {
        $student = $this->ownedStudent();
        abort_unless((int) $invoice->student_id === (int) $student->id, 403, 'Unauthorized access to this challan.');

        return $this->renderChallanResponse($request, $invoice);
    }

    /**
     * Generate a custom partial/installment challan for the exact amount the student wants to pay now.
     */
    public function createInstallmentChallan(Request $request, FeeInvoice $invoice)
    {
        $student = $this->ownedStudent();
        abort_unless((int) $invoice->student_id === (int) $student->id, 403, 'Unauthorized access to this invoice.');

        $data = $request->validate([
            'amount_to_pay' => ['required', 'numeric', 'min:1'],
            'installment_label' => ['nullable', 'string', 'max:120'],
            'due_date' => ['nullable', 'date'],
        ]);

        $challan = FinanceInstallmentService::createInstallmentChallan(
            $invoice,
            (float) $data['amount_to_pay'],
            $data['installment_label'] ?? null,
            $data['due_date'] ?? null,
            Auth::guard('tenant')->id()
        );

        return redirect()
            ->route('tenant.student.finance')
            ->with(
                'status',
                "Installment Challan {$challan->voucher_number} created for PKR "
                .number_format((float) $challan->amount_to_pay, 2)
                .' (Remaining after payment: PKR '
                .number_format((float) $challan->remaining_after_payment, 2).').'
            );
    }

    /**
     * View or download a custom installment challan (3-copy bank voucher matching exact amount to pay now).
     */
    public function installmentChallan(Request $request, FeeInstallmentChallan $installmentChallan)
    {
        $student = $this->ownedStudent();
        abort_unless((int) $installmentChallan->student_id === (int) $student->id, 403, 'Unauthorized access to this installment challan.');

        return $this->renderChallanResponse($request, $installmentChallan->invoice, $installmentChallan);
    }

    /**
     * Upload a paid challan picture or PDF proof for verification by Finance/Accounts.
     */
    public function uploadPaidProof(Request $request, FeeInvoice $invoice)
    {
        $student = $this->ownedStudent();
        abort_unless((int) $invoice->student_id === (int) $student->id, 403, 'Unauthorized access to this invoice.');

        $data = $request->validate([
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'installment_challan_id' => ['nullable', 'integer'],
            'amount_paid' => ['nullable', 'numeric', 'min:1'],
            'proof_reference' => ['nullable', 'string', 'max:150'],
            'proof_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $challan = FinanceInstallmentService::attachPaidProof(
            $invoice,
            $request->file('proof_file'),
            (float) ($data['amount_paid'] ?? 0),
            ! empty($data['installment_challan_id']) ? (int) $data['installment_challan_id'] : null,
            $data['proof_reference'] ?? null,
            $data['proof_notes'] ?? null,
            Auth::guard('tenant')->id()
        );

        return back()->with(
            'status',
            "Paid challan proof uploaded for {$challan->voucher_number} (PKR "
            .number_format((float) $challan->amount_to_pay, 2)
            .'). Accounts office will verify it shortly.'
        );
    }

    /**
     * Preview or download the student's uploaded paid challan image or PDF.
     */
    public function downloadProof(FeeInstallmentChallan $installmentChallan)
    {
        $student = $this->ownedStudent();
        abort_unless((int) $installmentChallan->student_id === (int) $student->id, 403);
        abort_unless(
            $installmentChallan->proof_file_path && Storage::disk('local')->exists($installmentChallan->proof_file_path),
            404
        );

        return Storage::disk('local')->response($installmentChallan->proof_file_path);
    }

    private function ownedStudent(): Student
    {
        $user = Auth::guard('tenant')->user();
        abort_unless($user->hasRole('student'), 403);

        return Student::where('user_id', $user->id)->firstOrFail();
    }

    private function renderChallanResponse(
        Request $request,
        FeeInvoice $invoice,
        ?FeeInstallmentChallan $installmentChallan = null
    ) {
        $invoice->load([
            'student.user', 'student.cohort', 'student.program',
            'items.feeHead', 'installment', 'payments', 'adjustments',
        ]);

        $college = request()->attributes->get('tenant');
        $challanSetting = FinanceChallanSetting::current($college?->name);

        $viewData = [
            'college' => $college,
            'invoice' => $invoice,
            'challanSetting' => $challanSetting,
            'installmentChallan' => $installmentChallan,
        ];

        if ($request->query('pdf') === '1') {
            $pdf = Pdf::loadView('admin.finance.challan', $viewData)->setPaper('a4', 'landscape');
            $filename = $installmentChallan
                ? "challan-{$installmentChallan->voucher_number}.pdf"
                : "challan-{$invoice->invoice_number}.pdf";

            return $pdf->download($filename);
        }

        return view('admin.finance.challan', $viewData);
    }
}
