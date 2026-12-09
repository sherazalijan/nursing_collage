<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\Cohort;
use App\Models\FeeHead;
use App\Models\FeeInstallmentChallan;
use App\Models\FeeInvoice;
use App\Models\FeeInvoiceAdjustment;
use App\Models\FeeNotification;
use App\Models\FeePayment;
use App\Models\FeeRefund;
use App\Models\FeeStructure;
use App\Models\FinanceChallanSetting;
use App\Models\Student;
use App\Models\StudentFeeAssignment;
use App\Models\StudentScholarship;
use App\Support\FinanceAmounts;
use App\Support\FinanceInstallmentService;
use App\Support\StudentPaymentLedger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only([
            'search', 'cohort_id', 'academic_session_id',
            'academic_term_id', 'academic_class_id', 'from', 'to', 'status',
        ]);

        $query = FeeInvoice::with([
            'student.user', 'student.cohort', 'student.identifiers',
            'student.enrollments.term.program', 'student.enrollments.term.session',
            'student.classMemberships.academicClass.term.program',
            'assignment', 'installment',
            'payments' => fn ($q) => $q->where('status', 'posted'),
            'payments.refunds',
            'adjustments',
            'installmentChallans',
        ]);

        if ($request->filled('search')) {
            $term = trim($request->input('search'));
            $like = DB::connection('tenant')->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($outer) use ($term, $like) {
                $outer->where('invoice_number', $like, "%{$term}%")
                    ->orWhereHas('student.user', fn ($q) => $q->where('name', $like, "%{$term}%")
                        ->orWhere('username', $like, "%{$term}%")
                    );
            });
        }

        if ($request->filled('cohort_id')) {
            $query->whereHas('student', fn ($q) => $q->where('cohort_id', $request->integer('cohort_id'))
            );
        }

        if ($request->filled('academic_session_id')) {
            $query->whereHas('assignment', fn ($q) => $q->where('academic_session_id', $request->integer('academic_session_id'))
            );
        }

        if ($request->filled('academic_term_id')) {
            $termId = $request->integer('academic_term_id');
            $query->whereHas('student', function ($sq) use ($termId) {
                $sq->whereHas('enrollments', fn ($eq) => $eq->where('academic_term_id', $termId))
                    ->orWhereHas('classMemberships', fn ($cq) => $cq
                        ->where('status', 'active')
                        ->whereHas('academicClass', fn ($ac) => $ac->where('academic_term_id', $termId)));
            });
        }

        if ($request->filled('academic_class_id')) {
            $classId = $request->integer('academic_class_id');
            $query->whereHas('student.classMemberships', fn ($cq) => $cq
                ->where('academic_class_id', $classId)
                ->where('status', 'active'));
        }

        if ($request->filled('from')) {
            $query->whereDate('issue_date', '>=', $request->date('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('issue_date', '<=', $request->date('to'));
        }

        $allInvoices = (clone $query)->get();

        if ($statusFilter = $request->input('status')) {
            if ($statusFilter === 'unpaid') {
                $query->whereIn('status', ['unpaid', 'partial']);
            } elseif ($statusFilter === 'overdue') {
                $query->whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', today());
            } elseif ($statusFilter === 'paid') {
                $query->where('status', 'paid');
            }
        }

        $rows = $allInvoices->map(function ($invoice) {
            $paid = (float) $invoice->paid_amount;
            $total = (float) $invoice->total_amount;

            return [
                'invoice' => $invoice,
                'paid' => $paid,
                'balance' => max(0, round($total - $paid, 2)),
                'total' => $total,
            ];
        });

        $fullyPaid = $rows->filter(fn ($r) => $r['balance'] <= 0.009);
        $partial = $rows->filter(fn ($r) => $r['paid'] > 0.009 && $r['balance'] > 0.009);
        $unpaid = $rows->filter(fn ($r) => $r['paid'] <= 0.009 && $r['balance'] > 0.009);
        $overdue = $rows->filter(fn ($r) => $r['balance'] > 0.009 && $r['invoice']->due_date?->lt(today())
        );

        $discounted = $rows->filter(fn ($r) => (float) $r['invoice']->discount_amount > 0);
        $halfFee = $discounted->filter(function ($r) {
            $subtotal = (float) $r['invoice']->subtotal;

            return $subtotal > 0 &&
                abs(((float) $r['invoice']->discount_amount / $subtotal) - 0.5) <= 0.01;
        });
        $scholarship = $discounted->filter(fn ($r) => $r['invoice']->adjustments->contains(fn ($a) => $a->type === 'discount' &&
                str_starts_with(strtolower($a->description), 'scholarship:')
        )
        );

        $payers = $rows->groupBy(fn ($r) => $r['invoice']->student_id)
            ->map(function ($items) {
                return [
                    'student' => $items->first()['invoice']->student,
                    'paid' => round($items->sum('paid'), 2),
                    'balance' => round($items->sum('balance'), 2),
                ];
            })->values();

        // Receipts increase collections; approved refunds reduce them
        // in the month the refund was processed.
        $monthlyEvents = $allInvoices->flatMap(fn ($invoice) => $invoice->payments->flatMap(function ($payment) {
            $receipt = collect([[
                'month' => $payment->received_at?->format('Y-m') ?? 'Unknown',
                'amount' => (float) $payment->amount,
            ]]);

            $refundEvents = $payment->refunds
                ->where('status', 'approved')
                ->map(fn ($refund) => [
                    'month' => $refund->processed_at?->format('Y-m') ?? 'Unknown',
                    'amount' => -(float) $refund->amount,
                ]);

            return $receipt->concat($refundEvents);
        })
        );

        $monthly = $monthlyEvents
            ->groupBy('month')
            ->map(fn ($events, $month) => [
                'month' => $month,
                'amount' => round((float) $events->sum('amount'), 2),
            ])
            ->sortBy('month')
            ->values();

        $recentFines = FeeInvoiceAdjustment::with([
            'invoice.student.user',
            'invoice.student.identifiers',
        ])
            ->where('type', 'fine')
            ->latest()
            ->take(25)
            ->get();

        $feeNotifications = FeeNotification::with('cohort')->latest()->get();
        $pendingProofChallans = FeeInstallmentChallan::with(['student.user', 'student.cohort', 'invoice'])
            ->whereIn('status', ['proof_uploaded', 'rejected'])
            ->latest('proof_uploaded_at')
            ->get();

        $academicTerms = AcademicTerm::with(['program', 'session'])
            ->orderBy('program_id')
            ->orderBy('semester_number')
            ->get();

        $semesterFeeSummary = $rows->groupBy(function ($row) use ($academicTerms) {
            $invoice = $row['invoice'];
            $student = $invoice->student;
            $haystack = trim(($invoice->challan_type ?? '').' '.($invoice->installment?->label ?? '').' '.($invoice->notes ?? ''));

            if (preg_match('/\bsemester\s+(\d+)\b/i', $haystack, $m)) {
                $semNum = (int) $m[1];
                $matched = $academicTerms
                    ->where('program_id', $student?->program_id)
                    ->firstWhere('semester_number', $semNum)
                    ?? $academicTerms->firstWhere('semester_number', $semNum);

                return $matched ? ('term-'.$matched->id) : ('sem-'.$semNum);
            }

            $term = $student?->enrollments?->sortByDesc('id')->first()?->term
                ?? $student?->classMemberships?->where('status', 'active')->first()?->academicClass?->term;

            return $term ? ('term-'.$term->id) : 'unassigned';
        })->map(function ($group, $key) use ($academicTerms) {
            $term = null;
            if (str_starts_with((string) $key, 'term-')) {
                $term = $academicTerms->firstWhere('id', (int) substr((string) $key, 5));
            }
            $label = $term
                ? (($term->program?->code ?? $term->program?->name ?? 'Program').' · Semester '.$term->semester_number.($term->session ? ' ('.$term->session->name.')' : ''))
                : (str_starts_with((string) $key, 'sem-') ? 'Semester '.substr((string) $key, 4) : 'General / Unassigned Semester');

            $billed = round($group->sum('total'), 2);
            $paid = round($group->sum('paid'), 2);
            $outstanding = max(0, round($billed - $paid, 2));

            return [
                'term_id' => $term?->id,
                'sort_order' => (int) ($term?->semester_number ?? 9999),
                'label' => $label,
                'invoice_count' => $group->count(),
                'student_count' => $group->pluck('invoice.student_id')->unique()->count(),
                'billed' => $billed,
                'collected' => $paid,
                'outstanding' => $outstanding,
            ];
        })->sortBy('sort_order')->values();

        return view('admin.finance.index', [
            'heads' => FeeHead::orderBy('name')->get(),
            'structures' => FeeStructure::with(['items.feeHead', 'installments'])->latest()->get(),
            'students' => Student::with(['user', 'cohort', 'program', 'identifiers'])->orderBy('id')->get(),
            'sessions' => AcademicSession::orderByDesc('starts_on')->get(),
            'cohorts' => Cohort::orderBy('name')->get(),
            'academicTerms' => $academicTerms,
            'academicClasses' => AcademicClass::with(['program', 'term'])->where('status', 'active')->orderBy('class_code')->get(),
            'semesterFeeSummary' => $semesterFeeSummary,
            'recentFines' => $recentFines,
            'feeNotifications' => $feeNotifications,
            'pendingProofChallans' => $pendingProofChallans,
            'invoices' => (clone $query)->latest()->paginate(30)->withQueryString(),
            'financeFilters' => $filters,
            'challanSetting' => FinanceChallanSetting::current($request->attributes->get('tenant')?->name),
            'financeAnalytics' => [
                'invoice_count' => $rows->count(),
                'billed' => round($rows->sum('total'), 2),
                'collected' => round($rows->sum('paid'), 2),
                'outstanding' => round($rows->sum('balance'), 2),
                'fully_paid' => $fullyPaid->count(),
                'partial' => $partial->count(),
                'unpaid' => $unpaid->count(),
                'overdue' => $overdue->count(),
                'discounted' => $discounted->count(),
                'half_fee' => $halfFee->count(),
                'scholarship' => $scholarship->count(),
                'top_payers' => $payers->filter(fn ($r) => $r['paid'] > 0)->sortByDesc('paid')->take(10)->values(),
                'lowest_payers' => $payers->filter(fn ($r) => $r['paid'] > 0)->sortBy('paid')->take(10)->values(),
                'monthly' => $monthly,
            ],
        ]);
    }

    public function exportAnalytics(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'cohort_id' => ['nullable', 'integer'],
            'academic_session_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = FeeInvoice::with([
            'student.user',
            'student.cohort',
            'payments' => fn ($q) => $q->where('status', 'posted'),
            'payments.refunds',
        ]);

        if ($request->filled('search')) {
            $term = trim($request->search);
            $like = DB::connection('tenant')->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->whereHas('student.user', fn ($q) => $q->where('name', $like, "%{$term}%")
                ->orWhere('username', $like, "%{$term}%")
            );
        }

        if ($request->filled('cohort_id')) {
            $query->whereHas('student', fn ($q) => $q->where('cohort_id', $request->integer('cohort_id'))
            );
        }

        if ($request->filled('academic_session_id')) {
            $query->whereHas('assignment', fn ($q) => $q->where('academic_session_id', $request->integer('academic_session_id'))
            );
        }

        if ($request->filled('from')) {
            $query->whereDate('issue_date', '>=', $request->date('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('issue_date', '<=', $request->date('to'));
        }

        $filename = 'nexus-finance-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($out, [
                'Invoice', 'Student', 'Roll Number', 'Cohort',
                'Issue Date', 'Due Date', 'Billed PKR',
                'Gross Receipts PKR', 'Approved Refunds PKR',
                'Net Paid PKR', 'Outstanding PKR', 'Payment Status',
                'Discount PKR', 'Fine PKR',
            ]);

            $query->orderBy('id')->chunk(200, function ($invoices) use ($out) {
                foreach ($invoices as $invoice) {
                    $grossPaid = (float) $invoice->payments->sum('amount');
                    $refunded = (float) $invoice->payments
                        ->flatMap(fn ($payment) => $payment->refunds)
                        ->where('status', 'approved')
                        ->sum('amount');
                    $paid = FinanceAmounts::netPaid($grossPaid, $refunded);
                    $total = (float) $invoice->total_amount;
                    $balance = max(0, round($total - $paid, 2));
                    $student = $invoice->student;
                    $user = $student?->user;

                    fputcsv($out, [
                        $invoice->invoice_number,
                        $user?->name,
                        $user?->username,
                        $student?->cohort?->name,
                        $invoice->issue_date?->format('Y-m-d'),
                        $invoice->due_date?->format('Y-m-d'),
                        number_format($total, 2, '.', ''),
                        number_format($grossPaid, 2, '.', ''),
                        number_format($refunded, 2, '.', ''),
                        number_format($paid, 2, '.', ''),
                        number_format($balance, 2, '.', ''),
                        $balance <= 0.009 ? 'Fully paid' :
                            ($paid > 0.009 ? 'Partially paid' : 'Unpaid'),
                        number_format((float) $invoice->discount_amount, 2, '.', ''),
                        number_format((float) $invoice->fine_amount, 2, '.', ''),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function storeHead(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:tenant.fee_heads,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_mandatory' => ['nullable', 'boolean'],
        ]);

        FeeHead::create([
            ...$data,
            'code' => strtoupper(trim($data['code'])),
            'is_mandatory' => $data['is_mandatory'] ?? false,
        ]);

        return back()->with('status', 'Fee category created.');
    }

    public function storeStructure(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:tenant.fee_structures,code'],
            'name' => ['required', 'string', 'max:190'],
            'program_id' => ['nullable', 'exists:tenant.programs,id'],
            'cohort_id' => ['nullable', 'exists:tenant.cohorts,id'],
            'academic_session_id' => ['nullable', 'exists:tenant.academic_sessions,id'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.fee_head_id' => ['required', 'distinct', 'exists:tenant.fee_heads,id'],
            'items.*.amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'installments' => ['required', 'array', 'min:1'],
            'installments.*.label' => ['required', 'string', 'max:100'],
            'installments.*.due_date' => ['nullable', 'date'],
            'installments.*.percentage' => ['required', 'numeric', 'gt:0', 'max:100'],
        ]);

        $percentageTotal = collect($data['installments'])
            ->sum(fn ($item) => (float) $item['percentage']);

        if (abs($percentageTotal - 100) > 0.01) {
            throw ValidationException::withMessages([
                'installments' => "Installment percentages must total 100%. Current total: {$percentageTotal}%.",
            ]);
        }

        if (! empty($data['cohort_id']) && ! empty($data['program_id'])) {
            $cohort = Cohort::findOrFail($data['cohort_id']);

            if ((int) $cohort->program_id !== (int) $data['program_id']) {
                throw ValidationException::withMessages([
                    'cohort_id' => 'The cohort does not belong to the selected program.',
                ]);
            }
        }

        DB::connection('tenant')->transaction(function () use ($data) {
            $structure = FeeStructure::create([
                'code' => strtoupper(trim($data['code'])),
                'name' => $data['name'],
                'program_id' => $data['program_id'] ?? null,
                'cohort_id' => $data['cohort_id'] ?? null,
                'academic_session_id' => $data['academic_session_id'] ?? null,
                'effective_from' => $data['effective_from'] ?? null,
                'effective_until' => $data['effective_until'] ?? null,
                'status' => 'active',
            ]);

            foreach ($data['items'] as $item) {
                $structure->items()->create([
                    'fee_head_id' => $item['fee_head_id'],
                    'amount' => $item['amount'],
                ]);
            }

            foreach ($data['installments'] as $index => $installment) {
                $structure->installments()->create([
                    'installment_number' => $index + 1,
                    'label' => $installment['label'],
                    'due_date' => $installment['due_date'] ?: null,
                    'percentage' => $installment['percentage'],
                ]);
            }
        });

        return back()->with('status', 'Fee structure and installment schedule created.');
    }

    public function assignStudent(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:tenant.students,id'],
            'fee_structure_id' => ['required', 'exists:tenant.fee_structures,id'],
            'academic_session_id' => ['nullable', 'exists:tenant.academic_sessions,id'],
            'challan_type' => ['nullable', 'string', 'max:120'],
        ]);

        DB::connection('tenant')->transaction(function () use ($data) {
            $student = Student::with('user')
                ->lockForUpdate()->findOrFail($data['student_id']);

            $structure = FeeStructure::with([
                'items.feeHead', 'installments',
            ])->lockForUpdate()->findOrFail($data['fee_structure_id']);

            $this->provisionStudentFeeInvoices(
                $student,
                $structure,
                $data['academic_session_id'] ?? null,
                $data['challan_type'] ?? null
            );
        });

        return back()->with('status', 'Student fee assignment and installment invoices generated.');
    }

    /**
     * Bulk-assign a fee structure and generate installment challans for all active students in a cohort.
     */
    public function assignCohort(Request $request)
    {
        $data = $request->validate([
            'cohort_id' => ['required', 'exists:tenant.cohorts,id'],
            'fee_structure_id' => ['required', 'exists:tenant.fee_structures,id'],
            'academic_session_id' => ['nullable', 'exists:tenant.academic_sessions,id'],
            'challan_type' => ['nullable', 'string', 'max:120'],
        ]);

        $assignedCount = 0;
        $skippedCount = 0;

        DB::connection('tenant')->transaction(function () use ($data, &$assignedCount, &$skippedCount) {
            $cohort = Cohort::findOrFail($data['cohort_id']);
            $structure = FeeStructure::with([
                'items.feeHead', 'installments',
            ])->lockForUpdate()->findOrFail($data['fee_structure_id']);

            if ($structure->status !== 'active') {
                throw new RuntimeException('This fee structure is not active.');
            }

            if ($structure->program_id && (int) $cohort->program_id !== (int) $structure->program_id) {
                throw new RuntimeException('Selected cohort does not belong to the fee structure program.');
            }

            if ($structure->cohort_id && (int) $cohort->id !== (int) $structure->cohort_id) {
                throw new RuntimeException('Selected cohort does not match the restricted fee structure cohort.');
            }

            $students = Student::query()
                ->where('cohort_id', $cohort->id)
                ->where('academic_status', 'active')
                ->lockForUpdate()
                ->get();

            if ($students->isEmpty()) {
                throw new RuntimeException('No active students found in the selected cohort.');
            }

            $alreadyAssignedIds = StudentFeeAssignment::where('fee_structure_id', $structure->id)
                ->whereIn('student_id', $students->pluck('id'))
                ->pluck('student_id')
                ->all();
            $assignedLookup = array_flip($alreadyAssignedIds);

            foreach ($students as $student) {
                if (isset($assignedLookup[$student->id])) {
                    $skippedCount++;
                    continue;
                }

                $this->provisionStudentFeeInvoices(
                    $student,
                    $structure,
                    $data['academic_session_id'] ?? null,
                    $data['challan_type'] ?? null
                );
                $assignedCount++;
            }
        });

        return back()->with(
            'status',
            "Bulk fee challans generated: {$assignedCount} student(s) billed, {$skippedCount} skipped (already assigned)."
        );
    }

    private function provisionStudentFeeInvoices(Student $student, FeeStructure $structure, ?int $academicSessionId = null, ?string $challanType = null): void
    {
        if ($structure->status !== 'active') {
            throw new RuntimeException('This fee structure is not active.');
        }

        if ($structure->program_id &&
            (int) $student->program_id !== (int) $structure->program_id) {
            throw new RuntimeException('Student is not enrolled in the selected program.');
        }

        if ($structure->cohort_id &&
            (int) $student->cohort_id !== (int) $structure->cohort_id) {
            throw new RuntimeException('Student does not belong to the selected cohort.');
        }

        if ($structure->academic_session_id &&
            ! empty($academicSessionId) &&
            (int) $structure->academic_session_id !== (int) $academicSessionId) {
            throw new RuntimeException('Selected session does not match this fee structure.');
        }

        if ($structure->items->isEmpty() || $structure->installments->isEmpty()) {
            throw new RuntimeException('Fee structure requires fee items and installments.');
        }

        if (StudentFeeAssignment::where('student_id', $student->id)
            ->where('fee_structure_id', $structure->id)->exists()) {
            throw new RuntimeException('This student already has this fee structure assigned.');
        }

        $assignment = StudentFeeAssignment::create([
            'student_id' => $student->id,
            'fee_structure_id' => $structure->id,
            'academic_session_id' => $academicSessionId ?? $structure->academic_session_id,
            'assigned_by' => Auth::guard('tenant')->id(),
            'status' => 'active',
        ]);

        $scholarship = StudentScholarship::where('student_id', $student->id)
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('starts_on')->orWhereDate('starts_on', '<=', today()))
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))
            ->latest()->first();

        $baseItems = $structure->items;
        $resolvedChallanType = trim((string) $challanType) ?: null;

        foreach ($structure->installments as $installment) {
            $percentage = (float) $installment->percentage;
            $invoiceItems = [];
            $subtotal = 0.0;

            foreach ($baseItems as $item) {
                $lineAmount = round((float) $item->amount * $percentage / 100, 2);
                $subtotal += $lineAmount;
                $invoiceItems[] = [
                    'fee_head_id' => $item->fee_head_id,
                    'description' => $item->feeHead->name,
                    'amount' => $lineAmount,
                ];
            }

            $discount = 0.0;

            if ($scholarship) {
                if ($scholarship->award_type === 'percentage') {
                    $discount = round($subtotal * (float) $scholarship->value / 100, 2);
                } else {
                    $discount = round((float) $scholarship->value * $percentage / 100, 2);
                }

                $discount = min($subtotal, max(0, $discount));
            }

            $total = max(0, round($subtotal - $discount, 2));
            $invoiceNumber = 'NEX-'.strtoupper(Str::random(12));

            $invoice = FeeInvoice::create([
                'student_fee_assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'installment_id' => $installment->id,
                'invoice_number' => $invoiceNumber,
                'challan_type' => $resolvedChallanType,
                'issue_date' => today(),
                'due_date' => $installment->due_date ?? today()->addDays(30),
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $discount,
                'fine_amount' => 0,
                'total_amount' => $total,
                'status' => 'unpaid',
                'created_by' => Auth::guard('tenant')->id(),
            ]);

            foreach ($invoiceItems as $item) {
                $invoice->items()->create($item);
            }

            if ($discount > 0) {
                $invoice->adjustments()->create([
                    'type' => 'discount',
                    'description' => 'Scholarship: '.$scholarship->name,
                    'amount' => $discount,
                    'created_by' => Auth::guard('tenant')->id(),
                ]);
            }
        }
    }

    public function recordPayment(Request $request, FeeInvoice $invoice)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'payment_method' => ['required', 'in:cash,bank_transfer,cheque,online,other'],
            'reference' => ['nullable', 'string', 'max:150'],
        ]);

        $payment = DB::connection('tenant')->transaction(function () use (
            $data, $invoice
        ) {
            $locked = FeeInvoice::lockForUpdate()->findOrFail($invoice->id);

            if (in_array($locked->status, ['void', 'cancelled'], true)) {
                throw new RuntimeException('Payments cannot be recorded against this invoice.');
            }

            $paid = (float) $locked->paid_amount;

            $balance = round((float) $locked->total_amount - $paid, 2);
            $amount = round((float) $data['amount'], 2);

            if ($amount > $balance) {
                throw new RuntimeException(
                    "Payment exceeds the outstanding balance of {$balance}."
                );
            }

            $payment = FeePayment::create([
                'fee_invoice_id' => $locked->id,
                'receipt_number' => 'RCT-'.strtoupper(Str::random(12)),
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'received_by' => Auth::guard('tenant')->id(),
                'received_at' => now(),
                'status' => 'posted',
            ]);

            $newPaid = $paid + $amount;

            $locked->update([
                'status' => $newPaid >= (float) $locked->total_amount
                    ? 'paid'
                    : 'partial',
            ]);

            return $payment;
        });

        return back()->with('status', "Payment recorded. Receipt: {$payment->receipt_number}");
    }

    public function addFine(Request $request, FeeInvoice $invoice)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'description' => ['required', 'string', 'max:250'],
        ]);

        DB::connection('tenant')->transaction(function () use ($data, $invoice) {
            $locked = FeeInvoice::lockForUpdate()->findOrFail($invoice->id);

            if (in_array($locked->status, ['void', 'cancelled'], true)) {
                throw new RuntimeException('Fine adjustments cannot be added to void or cancelled invoices.');
            }

            // Use posted payment records as the source of truth.
            $postedPayments = (float) $locked->payments()
                ->where('status', 'posted')
                ->sum('amount');

            if ($postedPayments > 0) {
                throw new RuntimeException('This invoice already has payments. Fine adjustments require finance review.');
            }

            $fine = round((float) $locked->fine_amount + (float) $data['amount'], 2);

            FeeInvoiceAdjustment::create([
                'fee_invoice_id' => $locked->id,
                'type' => 'fine',
                'description' => $data['description'],
                'amount' => $data['amount'],
                'created_by' => Auth::guard('tenant')->id(),
            ]);

            $locked->update([
                'fine_amount' => $fine,
                'total_amount' => round(
                    (float) $locked->subtotal -
                    (float) $locked->discount_amount + $fine,
                    2
                ),
            ]);
        });

        return back()->with('status', 'Fine adjustment added.');
    }

    public function requestRefund(Request $request, FeePayment $payment)
    {
        $user = Auth::guard('tenant')->user();

        abort_unless(
            $user->hasRole('college_admin') || $user->hasRole('accountant'),
            403
        );

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $refund = DB::connection('tenant')->transaction(function () use (
            $data, $payment, $user
        ) {
            $invoice = FeeInvoice::query()
                ->lockForUpdate()
                ->findOrFail($payment->fee_invoice_id);

            $lockedPayment = FeePayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'posted') {
                throw new RuntimeException('Only posted payments can be refunded.');
            }

            if (in_array($invoice->status, ['void', 'cancelled'], true)) {
                throw new RuntimeException('This invoice cannot be refunded.');
            }

            // Pending requests reserve funds; approved requests consume them.
            $reserved = (float) FeeRefund::query()
                ->where('fee_payment_id', $lockedPayment->id)
                ->whereIn('status', ['pending', 'approved'])
                ->sum('amount');

            $available = FinanceAmounts::refundableAmount($lockedPayment->amount, $reserved);
            $amount = round((float) $data['amount'], 2);

            if ($amount > $available || $available <= 0) {
                throw ValidationException::withMessages([
                    'amount' => "Remaining refundable amount: PKR {$available}.",
                ]);
            }

            return FeeRefund::create([
                'fee_payment_id' => $lockedPayment->id,
                'amount' => $amount,
                'reason' => trim($data['reason']),
                'status' => 'pending',
                'requested_by' => $user->id,
            ]);
        });

        return back()->with(
            'status',
            "Refund request #{$refund->id} submitted for approval."
        );
    }

    public function decideRefund(Request $request, FeeRefund $refund)
    {
        $user = Auth::guard('tenant')->user();

        // Only the college administrator may approve or reject refunds.
        abort_unless($user->hasRole('college_admin'), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $paymentReference = FeePayment::findOrFail($refund->fee_payment_id);

        DB::connection('tenant')->transaction(function () use (
            $refund, $paymentReference, $data, $user
        ) {
            // All finance operations use invoice -> payment lock ordering.
            $invoice = FeeInvoice::query()
                ->lockForUpdate()
                ->findOrFail($paymentReference->fee_invoice_id);

            $payment = FeePayment::query()
                ->lockForUpdate()
                ->findOrFail($paymentReference->id);

            $lockedRefund = FeeRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ((int) $lockedRefund->fee_payment_id !== (int) $payment->id) {
                throw new RuntimeException('Refund payment reference changed.');
            }

            if ($lockedRefund->status !== 'pending') {
                throw new RuntimeException('This refund has already been decided.');
            }

            if ($payment->status !== 'posted') {
                throw new RuntimeException('Original payment is no longer posted.');
            }

            if ($data['decision'] === 'approved') {
                $previouslyApproved = (float) FeeRefund::query()
                    ->where('fee_payment_id', $payment->id)
                    ->where('status', 'approved')
                    ->where('id', '<>', $lockedRefund->id)
                    ->sum('amount');

                if (
                    $previouslyApproved + (float) $lockedRefund->amount
                    > (float) $payment->amount + 0.001
                ) {
                    throw new RuntimeException(
                        'Refunds cannot exceed the original payment.'
                    );
                }
            }

            $lockedRefund->update([
                'status' => $data['decision'],
                'approved_by' => $user->id,
                'processed_at' => now(),
            ]);

            if ($data['decision'] === 'approved') {
                // Original receipt remains unchanged. The invoice's net paid
                // accessor deducts approved refunds.
                $netPaid = (float) $invoice->paid_amount;

                $status = FinanceAmounts::invoiceStatus(
                    $invoice->total_amount,
                    $netPaid,
                    $invoice->due_date && $invoice->due_date->lt(today())
                );

                $invoice->update(['status' => $status]);
            }
        });

        return back()->with(
            'status',
            'Refund request '.$data['decision'].'.'
        );
    }

    /**
     * Save college-wide default bank account, challan type, late fee, and print instructions.
     */
    public function updateChallanSettings(Request $request)
    {
        $data = $request->validate([
            'default_challan_type' => ['required', 'string', 'max:120'],
            'bank_name' => ['required', 'string', 'max:160'],
            'account_title' => ['nullable', 'string', 'max:190'],
            'account_number' => ['required', 'string', 'max:100'],
            'branch_code' => ['nullable', 'string', 'max:40'],
            'iban' => ['nullable', 'string', 'max:60'],
            'late_fee_amount' => ['required', 'numeric', 'min:0', 'max:100000'],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ]);

        $setting = FinanceChallanSetting::query()->first();
        $payload = [
            ...$data,
            'updated_by' => Auth::guard('tenant')->id(),
        ];

        if ($setting) {
            $setting->update($payload);
        } else {
            FinanceChallanSetting::create($payload);
        }

        return back()->with('status', 'Bank account & challan settings updated.');
    }

    /**
     * Edit an individual challan's type, bank account overrides, due date, or notes.
     */
    public function updateInvoice(Request $request, FeeInvoice $invoice)
    {
        $data = $request->validate([
            'challan_type' => ['nullable', 'string', 'max:120'],
            'due_date' => ['nullable', 'date'],
            'bank_name' => ['nullable', 'string', 'max:160'],
            'account_title' => ['nullable', 'string', 'max:190'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'branch_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice->update([
            'challan_type' => filled($data['challan_type'] ?? null) ? trim($data['challan_type']) : null,
            'due_date' => $data['due_date'] ?? $invoice->due_date,
            'bank_name' => filled($data['bank_name'] ?? null) ? trim($data['bank_name']) : null,
            'account_title' => filled($data['account_title'] ?? null) ? trim($data['account_title']) : null,
            'account_number' => filled($data['account_number'] ?? null) ? trim($data['account_number']) : null,
            'branch_code' => filled($data['branch_code'] ?? null) ? trim($data['branch_code']) : null,
            'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
        ]);

        return back()->with('status', "Challan {$invoice->invoice_number} details updated.");
    }

    /**
     * View or download a 3-copy bank fee challan for an invoice.
     */
    public function challan(Request $request, FeeInvoice $invoice)
    {
        return $this->renderChallanView($request, $invoice);
    }

    /**
     * View or download a 3-copy bank challan for a specific custom installment amount.
     */
    public function installmentChallanPrint(Request $request, FeeInstallmentChallan $installmentChallan)
    {
        return $this->renderChallanView($request, $installmentChallan->invoice, $installmentChallan);
    }

    private function renderChallanView(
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
        $previousArrears = StudentPaymentLedger::otherInvoicesArrears($invoice);

        $viewData = [
            'college' => $college,
            'invoice' => $invoice,
            'challanSetting' => $challanSetting,
            'installmentChallan' => $installmentChallan,
            'previousArrears' => $previousArrears,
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

    /**
     * Full chronological Day-1-to-Today Payment Route & Running Ledger for a student.
     */
    public function studentLedger(Request $request, Student $student)
    {
        $ledger = StudentPaymentLedger::build($student);

        if ($request->query('csv') === '1') {
            $roll = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($student->user?->username ?? $student->id));

            return StudentPaymentLedger::toCsvResponse($ledger, "payment-ledger-{$roll}.csv");
        }

        return view('admin.finance.student-ledger', [
            'ledger' => $ledger,
            'student' => $ledger['student'],
            'summary' => $ledger['summary'],
            'semesterBreakdown' => $ledger['semester_breakdown'],
            'events' => $ledger['events'],
        ]);
    }

    /**
     * Quick 1-step fee assignment for an entire Semester, Class & Section, Batch, or All Active Students at once.
     */
    public function quickAssign(Request $request)
    {
        $data = $request->validate([
            'target_scope' => ['required', 'in:all,academic_term,academic_class,cohort'],
            'academic_term_id' => ['nullable', 'integer', 'exists:tenant.academic_terms,id'],
            'academic_class_id' => ['nullable', 'integer', 'exists:tenant.academic_classes,id'],
            'cohort_id' => ['nullable', 'integer', 'exists:tenant.cohorts,id'],
            'fee_title' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'due_date' => ['nullable', 'date'],
        ]);

        $scope = $data['target_scope'];
        if ($scope === 'academic_term' && empty($data['academic_term_id'])) {
            return back()->withErrors(['academic_term_id' => 'Please select a semester to bill.']);
        }
        if ($scope === 'academic_class' && empty($data['academic_class_id'])) {
            return back()->withErrors(['academic_class_id' => 'Please select a class & section to bill.']);
        }
        if ($scope === 'cohort' && empty($data['cohort_id'])) {
            return back()->withErrors(['cohort_id' => 'Please select a batch / cohort to bill.']);
        }

        $billedCount = 0;

        DB::connection('tenant')->transaction(function () use ($data, $scope, &$billedCount) {
            $studentsQuery = Student::with('user')->where('academic_status', 'active');

            if ($scope === 'cohort') {
                $studentsQuery->where('cohort_id', (int) $data['cohort_id']);
            } elseif ($scope === 'academic_class') {
                $classId = (int) $data['academic_class_id'];
                $studentsQuery->whereHas('classMemberships', fn ($q) => $q
                    ->where('academic_class_id', $classId)
                    ->where('status', 'active')
                );
            } elseif ($scope === 'academic_term') {
                $term = AcademicTerm::findOrFail((int) $data['academic_term_id']);
                $termStudentIds = Student::query()
                    ->where('academic_status', 'active')
                    ->where(function ($q) use ($term) {
                        $q->whereHas('enrollments', fn ($eq) => $eq->where('academic_term_id', $term->id))
                            ->orWhereHas('classMemberships', fn ($cq) => $cq
                                ->where('status', 'active')
                                ->whereHas('academicClass', fn ($ac) => $ac->where('academic_term_id', $term->id))
                            );
                    })
                    ->pluck('id');

                if ($termStudentIds->isNotEmpty()) {
                    $studentsQuery->whereIn('id', $termStudentIds);
                } else {
                    $studentsQuery->where('program_id', $term->program_id);
                }
            }

            $students = $studentsQuery->lockForUpdate()->get();

            if ($students->isEmpty()) {
                throw ValidationException::withMessages([
                    'target_scope' => 'No active students found for the selected semester, class, or batch.',
                ]);
            }

            $head = FeeHead::firstOrCreate(
                ['code' => 'SEM-FEE'],
                [
                    'name' => 'Semester Tuition Fee',
                    'description' => 'Quick semester fee billing',
                    'is_mandatory' => true,
                    'status' => 'active',
                ]
            );

            $feeTitle = trim($data['fee_title']);
            $dueDate = $data['due_date'] ?? today()->addDays(30)->toDateString();

            $structure = FeeStructure::create([
                'code' => 'QF-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'name' => $feeTitle,
                'status' => 'active',
                'created_by' => Auth::guard('tenant')->id(),
            ]);

            $structure->items()->create([
                'fee_head_id' => $head->id,
                'amount' => round((float) $data['amount'], 2),
            ]);

            $structure->installments()->create([
                'installment_number' => 1,
                'label' => $feeTitle,
                'due_date' => $dueDate,
                'percentage' => 100,
            ]);

            $structure->load(['items.feeHead', 'installments']);

            foreach ($students as $student) {
                $this->provisionStudentFeeInvoices($student, $structure, null, $feeTitle);
                $billedCount++;
            }
        });

        return back()->with(
            'status',
            "Assigned {$data['fee_title']} (PKR ".number_format((float) $data['amount'], 2).") to {$billedCount} active student(s)."
        );
    }

    /**
     * Issue a fine simply by choosing or typing Student Name / Roll Number, Amount, and Description.
     */
    public function storeQuickFine(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:tenant.students,id'],
            'student_lookup' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'description' => ['required', 'string', 'max:250'],
            'due_date' => ['nullable', 'date'],
        ]);

        $student = null;
        if (! empty($data['student_id'])) {
            $student = Student::with('user')->find($data['student_id']);
        } elseif (! empty($data['student_lookup'])) {
            $lookup = trim($data['student_lookup']);
            $normalized = mb_strtolower($lookup);
            $like = DB::connection('tenant')->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            $student = Student::with('user')
                ->whereHas('identifiers', fn ($q) => $q->where('normalized_value', $normalized)->orWhere('value', $like, "%{$lookup}%"))
                ->orWhereHas('user', fn ($q) => $q
                    ->where('username', $like, $lookup)
                    ->orWhere('email', $like, $lookup)
                    ->orWhere('name', $like, "%{$lookup}%")
                )
                ->first();
        }

        if (! $student) {
            return back()->withInput()->withErrors([
                'student_lookup' => 'Please select a student or enter a valid student name or roll number.',
            ]);
        }

        $amount = round((float) $data['amount'], 2);
        $description = trim($data['description']);
        $invoiceNumber = null;

        DB::connection('tenant')->transaction(function () use ($student, $amount, $description, $data, &$invoiceNumber) {
            $head = FeeHead::firstOrCreate(
                ['code' => 'FINE'],
                [
                    'name' => 'Student Fine / Penalty',
                    'description' => 'Disciplinary, late, or breakage fine',
                    'is_mandatory' => false,
                    'status' => 'active',
                ]
            );

            $structure = FeeStructure::firstOrCreate(
                ['code' => 'FINES-GENERAL'],
                [
                    'name' => 'General Student Fines',
                    'status' => 'active',
                    'created_by' => Auth::guard('tenant')->id(),
                ]
            );

            $installment = $structure->installments()->first();
            if (! $installment) {
                $installment = $structure->installments()->create([
                    'installment_number' => 1,
                    'label' => 'Fine Challan',
                    'due_date' => today()->addDays(14)->toDateString(),
                    'percentage' => 100,
                ]);
            }

            $assignment = StudentFeeAssignment::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'fee_structure_id' => $structure->id,
                ],
                [
                    'assigned_by' => Auth::guard('tenant')->id(),
                    'status' => 'active',
                ]
            );

            $invoiceNumber = 'FINE-'.strtoupper(Str::random(10));
            $invoice = FeeInvoice::create([
                'student_fee_assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'installment_id' => $installment->id,
                'invoice_number' => $invoiceNumber,
                'challan_type' => 'Fine / Penalty Challan',
                'issue_date' => today(),
                'due_date' => $data['due_date'] ?? today()->addDays(14),
                'subtotal' => 0,
                'discount_amount' => 0,
                'fine_amount' => $amount,
                'total_amount' => $amount,
                'status' => 'unpaid',
                'notes' => $description,
                'created_by' => Auth::guard('tenant')->id(),
            ]);

            $invoice->items()->create([
                'fee_head_id' => $head->id,
                'description' => "Fine: {$description}",
                'amount' => $amount,
            ]);

            FeeInvoiceAdjustment::create([
                'fee_invoice_id' => $invoice->id,
                'type' => 'fine',
                'description' => $description,
                'amount' => $amount,
                'created_by' => Auth::guard('tenant')->id(),
            ]);
        });

        return back()->with(
            'status',
            "Fine added for {$student->user->name}: PKR ".number_format($amount, 2)." ({$description}) · Challan {$invoiceNumber}."
        );
    }

    /**
     * Publish a website-wide fee notification banner for students.
     */
    public function storeNotification(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:2000'],
            'audience' => ['required', 'in:all,unpaid,cohort'],
            'cohort_id' => ['nullable', 'integer', 'exists:tenant.cohorts,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        if ($data['audience'] === 'cohort' && empty($data['cohort_id'])) {
            return back()->withErrors(['cohort_id' => 'Please choose a batch/cohort for this notification.']);
        }

        FeeNotification::create([
            'title' => trim($data['title']),
            'message' => trim($data['message']),
            'audience' => $data['audience'],
            'cohort_id' => $data['audience'] === 'cohort' ? (int) $data['cohort_id'] : null,
            'due_date' => $data['due_date'] ?? null,
            'is_active' => true,
            'created_by' => Auth::guard('tenant')->id(),
        ]);

        return back()->with('status', 'Website fee notification published to students.');
    }

    public function toggleNotification(FeeNotification $feeNotification)
    {
        $feeNotification->update(['is_active' => ! $feeNotification->is_active]);

        return back()->with(
            'status',
            $feeNotification->is_active ? 'Fee notification activated.' : 'Fee notification paused.'
        );
    }

    public function destroyNotification(FeeNotification $feeNotification)
    {
        $feeNotification->delete();

        return back()->with('status', 'Fee notification removed.');
    }

    /**
     * Create a custom installment challan on behalf of a student for the exact amount payable now.
     */
    public function createInstallmentChallan(Request $request, FeeInvoice $invoice)
    {
        $data = $request->validate([
            'amount_to_pay' => ['required', 'numeric', 'gt:0'],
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

        return back()->with(
            'status',
            "Custom installment challan {$challan->voucher_number} generated for PKR "
            .number_format((float) $challan->amount_to_pay, 2)
            .' (Remaining after payment: PKR '
            .number_format((float) $challan->remaining_after_payment, 2).').'
        );
    }

    /**
     * View or download a student's uploaded paid challan picture or PDF.
     */
    public function downloadInstallmentProof(FeeInstallmentChallan $installmentChallan)
    {
        abort_unless(
            $installmentChallan->proof_file_path && Storage::disk('local')->exists($installmentChallan->proof_file_path),
            404
        );

        return Storage::disk('local')->response($installmentChallan->proof_file_path);
    }

    /**
     * Approve uploaded paid challan proof and record payment receipt against the parent invoice.
     */
    public function approveInstallmentProof(Request $request, FeeInstallmentChallan $installmentChallan)
    {
        $data = $request->validate([
            'approved_amount' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $payment = FinanceInstallmentService::approveProof(
            $installmentChallan,
            Auth::guard('tenant')->id(),
            isset($data['approved_amount']) ? (float) $data['approved_amount'] : null
        );

        return back()->with(
            'status',
            "Verified paid challan {$installmentChallan->voucher_number}. Receipt {$payment->receipt_number} recorded for PKR "
            .number_format((float) $payment->amount, 2).'.'
        );
    }

    public function rejectInstallmentProof(Request $request, FeeInstallmentChallan $installmentChallan)
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:255'],
        ]);

        $installmentChallan->update([
            'status' => 'rejected',
            'verified_by' => Auth::guard('tenant')->id(),
            'verified_at' => now(),
            'rejection_reason' => trim($data['rejection_reason']),
        ]);

        return back()->with(
            'status',
            "Marked proof for {$installmentChallan->voucher_number} as rejected so student can re-upload."
        );
    }
}

