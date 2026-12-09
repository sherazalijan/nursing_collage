<?php

namespace App\Support;

use App\Models\AcademicTerm;
use App\Models\FeeInvoice;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class StudentPaymentLedger
{
    /**
     * Build a student's complete chronological payment route and running ledger from Day 1 to today.
     *
     * @return array{
     *     student: Student,
     *     summary: array<string, mixed>,
     *     semester_breakdown: Collection<int, array<string, mixed>>,
     *     events: Collection<int, array<string, mixed>>
     * }
     */
    public static function build(Student $student): array
    {
        $student->loadMissing([
            'user',
            'program',
            'cohort',
            'identifiers',
            'enrollments.term.program',
            'enrollments.term.session',
            'classMemberships.academicClass.term.program',
            'classMemberships.academicClass.term.session',
        ]);

        $invoices = FeeInvoice::with([
            'items.feeHead',
            'installment',
            'payments' => fn ($q) => $q->orderBy('received_at')->orderBy('id'),
            'payments.refunds' => fn ($q) => $q->orderBy('processed_at')->orderBy('id'),
            'adjustments.creator',
            'installmentChallans' => fn ($q) => $q->orderBy('created_at')->orderBy('id'),
            'installmentChallans.creator',
            'installmentChallans.verifier',
        ])
            ->where('student_id', $student->id)
            ->whereNotIn('status', ['void', 'cancelled'])
            ->orderBy('issue_date')
            ->orderBy('id')
            ->get();

        $programTerms = AcademicTerm::with(['program', 'session'])
            ->when($student->program_id, fn ($q) => $q->where('program_id', $student->program_id))
            ->orderBy('semester_number')
            ->get();

        $fallbackTerm = $student->enrollments->sortByDesc('id')->first()?->term
            ?? $student->classMemberships->where('status', 'active')->first()?->academicClass?->term;

        $resolveSemester = function (FeeInvoice $invoice) use ($programTerms, $fallbackTerm): array {
            $haystack = trim(($invoice->challan_type ?? '').' '.($invoice->installment?->label ?? '').' '.($invoice->notes ?? ''));

            if (preg_match('/\bsemester\s+(\d+)\b/i', $haystack, $m)) {
                $semNum = (int) $m[1];
                $matched = $programTerms->firstWhere('semester_number', $semNum);

                if ($matched) {
                    $label = ($matched->program?->code ?? $matched->program?->name ?? 'Program')
                        .' · Semester '.$matched->semester_number
                        .($matched->session ? ' ('.$matched->session->name.')' : '');

                    return ['key' => 'term-'.$matched->id, 'sort' => $matched->semester_number, 'label' => $label];
                }

                $code = $programTerms->first()?->program?->code ?? 'Program';

                return ['key' => 'sem-'.$semNum, 'sort' => $semNum, 'label' => "{$code} · Semester {$semNum}"];
            }

            if ($fallbackTerm) {
                $label = ($fallbackTerm->program?->code ?? $fallbackTerm->program?->name ?? 'Program')
                    .' · Semester '.$fallbackTerm->semester_number
                    .($fallbackTerm->session ? ' ('.$fallbackTerm->session->name.')' : '');

                return ['key' => 'term-'.$fallbackTerm->id, 'sort' => $fallbackTerm->semester_number, 'label' => $label];
            }

            return ['key' => 'general', 'sort' => 9999, 'label' => 'General / Other Fee'];
        };

        $rawEvents = collect();

        if ($student->admission_date || $student->created_at) {
            $admAt = $student->admission_date
                ? Carbon::parse($student->admission_date)->startOfDay()
                : $student->created_at;

            $rawEvents->push([
                'timestamp' => $admAt->timestamp,
                'sort_priority' => 0,
                'sequence' => 0,
                'date' => $admAt,
                'semester' => 'Admission',
                'type' => 'account_opened',
                'type_label' => 'Account Opened',
                'reference' => $student->admission_number ?: ($student->user?->username ?? '—'),
                'title' => 'Student Fee Account Created',
                'details' => ($student->program?->name ?? 'Program').($student->cohort ? ' · '.$student->cohort->name : ''),
                'debit' => 0.0,
                'credit' => 0.0,
                'status' => 'active',
                'proof_challan_id' => null,
                'invoice_id' => null,
            ]);
        }

        $seq = 1;
        $semesterBuckets = [];

        foreach ($invoices as $invoice) {
            $sem = $resolveSemester($invoice);
            $semKey = $sem['key'];
            if (! isset($semesterBuckets[$semKey])) {
                $semesterBuckets[$semKey] = [
                    'sort' => $sem['sort'],
                    'label' => $sem['label'],
                    'billed' => 0.0,
                    'paid' => 0.0,
                    'outstanding' => 0.0,
                    'invoice_count' => 0,
                ];
            }

            $invBilled = round((float) $invoice->total_amount, 2);
            $invPaid = round((float) $invoice->paid_amount, 2);
            $semesterBuckets[$semKey]['billed'] = round($semesterBuckets[$semKey]['billed'] + $invBilled, 2);
            $semesterBuckets[$semKey]['paid'] = round($semesterBuckets[$semKey]['paid'] + $invPaid, 2);
            $semesterBuckets[$semKey]['outstanding'] = max(0, round($semesterBuckets[$semKey]['billed'] - $semesterBuckets[$semKey]['paid'], 2));
            $semesterBuckets[$semKey]['invoice_count']++;

            $issuedAt = $invoice->issue_date
                ? $invoice->issue_date->copy()->startOfDay()
                : ($invoice->created_at ?? now());

            $itemsSummary = $invoice->items->map(function ($it) {
                return ($it->description ?: $it->feeHead?->name ?: 'Fee').': PKR '.number_format((float) $it->amount, 0);
            })->implode(', ');

            $rawEvents->push([
                'timestamp' => $issuedAt->timestamp,
                'sort_priority' => 1,
                'sequence' => $seq++,
                'date' => $issuedAt,
                'semester' => $sem['label'],
                'type' => 'invoice_billed',
                'type_label' => 'Fee Billed',
                'reference' => $invoice->invoice_number,
                'title' => $invoice->challan_type ?: ($invoice->installment?->label ?: 'Semester Fee Challan'),
                'details' => ($itemsSummary ?: 'Standard fee billing').' · Due '.$invoice->due_date?->format('d M Y'),
                'debit' => round((float) $invoice->subtotal, 2),
                'credit' => 0.0,
                'status' => $invoice->status,
                'proof_challan_id' => null,
                'invoice_id' => $invoice->id,
            ]);

            $discountAdjustments = $invoice->adjustments->where('type', 'discount');
            $adjDiscountTotal = 0.0;
            foreach ($discountAdjustments as $adj) {
                $amt = round((float) $adj->amount, 2);
                $adjDiscountTotal += $amt;
                $at = $adj->created_at ?? $issuedAt;
                $rawEvents->push([
                    'timestamp' => $at->timestamp,
                    'sort_priority' => 2,
                    'sequence' => $seq++,
                    'date' => $at,
                    'semester' => $sem['label'],
                    'type' => 'discount',
                    'type_label' => 'Scholarship / Discount',
                    'reference' => $invoice->invoice_number,
                    'title' => $adj->description ?: 'Scholarship / Fee Concession',
                    'details' => $adj->creator ? 'Applied by '.$adj->creator->name : 'Institutional concession',
                    'debit' => 0.0,
                    'credit' => $amt,
                    'status' => 'applied',
                    'proof_challan_id' => null,
                    'invoice_id' => $invoice->id,
                ]);
            }

            $untrackedDiscount = round((float) $invoice->discount_amount - $adjDiscountTotal, 2);
            if ($untrackedDiscount > 0.009) {
                $rawEvents->push([
                    'timestamp' => $issuedAt->timestamp,
                    'sort_priority' => 2,
                    'sequence' => $seq++,
                    'date' => $issuedAt,
                    'semester' => $sem['label'],
                    'type' => 'discount',
                    'type_label' => 'Scholarship / Waiver',
                    'reference' => $invoice->invoice_number,
                    'title' => 'Fee Concession / Scholarship Applied',
                    'details' => 'Invoice-level fee discount',
                    'debit' => 0.0,
                    'credit' => $untrackedDiscount,
                    'status' => 'applied',
                    'proof_challan_id' => null,
                    'invoice_id' => $invoice->id,
                ]);
            }

            $fineAdjustments = $invoice->adjustments->where('type', 'fine');
            $adjFineTotal = 0.0;
            foreach ($fineAdjustments as $adj) {
                $amt = round((float) $adj->amount, 2);
                $adjFineTotal += $amt;
                $at = $adj->created_at ?? $issuedAt;
                $rawEvents->push([
                    'timestamp' => $at->timestamp,
                    'sort_priority' => 3,
                    'sequence' => $seq++,
                    'date' => $at,
                    'semester' => $sem['label'],
                    'type' => 'fine',
                    'type_label' => 'Fine / Surcharge',
                    'reference' => $invoice->invoice_number,
                    'title' => $adj->description ?: 'Late Fee / Surcharge',
                    'details' => $adj->creator ? 'Imposed by '.$adj->creator->name : 'Account fine adjustment',
                    'debit' => $amt,
                    'credit' => 0.0,
                    'status' => 'posted',
                    'proof_challan_id' => null,
                    'invoice_id' => $invoice->id,
                ]);
            }

            $untrackedFine = round((float) $invoice->fine_amount - $adjFineTotal, 2);
            if ($untrackedFine > 0.009) {
                $rawEvents->push([
                    'timestamp' => $issuedAt->timestamp,
                    'sort_priority' => 3,
                    'sequence' => $seq++,
                    'date' => $issuedAt,
                    'semester' => $sem['label'],
                    'type' => 'fine',
                    'type_label' => 'Fine / Surcharge',
                    'reference' => $invoice->invoice_number,
                    'title' => 'Late Payment / Surcharge Added',
                    'details' => 'Invoice-level fine adjustment',
                    'debit' => $untrackedFine,
                    'credit' => 0.0,
                    'status' => 'posted',
                    'proof_challan_id' => null,
                    'invoice_id' => $invoice->id,
                ]);
            }

            foreach ($invoice->installmentChallans as $ic) {
                $icAt = $ic->proof_uploaded_at ?? $ic->created_at ?? $issuedAt;
                $proofNote = $ic->proof_original_name
                    ? "Slip uploaded ({$ic->proof_original_name})".($ic->proof_reference ? " · Ref: {$ic->proof_reference}" : '')
                    : 'Custom partial installment voucher requested';

                if ($ic->status === 'rejected' && $ic->rejection_reason) {
                    $proofNote .= " · Rejected: {$ic->rejection_reason}";
                } elseif ($ic->status === 'paid' && $ic->verifier) {
                    $proofNote .= " · Verified by {$ic->verifier->name}";
                }

                $rawEvents->push([
                    'timestamp' => $icAt->timestamp,
                    'sort_priority' => 4,
                    'sequence' => $seq++,
                    'date' => $icAt,
                    'semester' => $sem['label'],
                    'type' => 'installment_challan',
                    'type_label' => $ic->proof_file_path ? 'Paid Slip Uploaded' : 'Installment Requested',
                    'reference' => $ic->voucher_number,
                    'title' => ($ic->installment_label ?: 'Custom Installment').' · PKR '.number_format((float) $ic->amount_to_pay, 2),
                    'details' => $proofNote,
                    'debit' => 0.0,
                    'credit' => 0.0,
                    'status' => $ic->status,
                    'proof_challan_id' => $ic->proof_file_path ? $ic->id : null,
                    'invoice_id' => $invoice->id,
                ]);
            }

            foreach ($invoice->payments->where('status', 'posted') as $payment) {
                $paidAt = $payment->received_at ?? $payment->created_at ?? $issuedAt;
                $method = ucfirst(str_replace('_', ' ', (string) $payment->payment_method));

                $rawEvents->push([
                    'timestamp' => $paidAt->timestamp,
                    'sort_priority' => 5,
                    'sequence' => $seq++,
                    'date' => $paidAt,
                    'semester' => $sem['label'],
                    'type' => 'payment_received',
                    'type_label' => 'Payment Verified',
                    'reference' => $payment->receipt_number,
                    'title' => "Paid against {$invoice->invoice_number} ({$method})",
                    'details' => $payment->reference ? "Ref: {$payment->reference}" : 'Posted fee receipt',
                    'debit' => 0.0,
                    'credit' => round((float) $payment->amount, 2),
                    'status' => 'paid',
                    'proof_challan_id' => null,
                    'invoice_id' => $invoice->id,
                ]);

                foreach ($payment->refunds->where('status', 'approved') as $refund) {
                    $refAt = $refund->processed_at ?? $refund->created_at ?? $paidAt;
                    $rawEvents->push([
                        'timestamp' => $refAt->timestamp,
                        'sort_priority' => 6,
                        'sequence' => $seq++,
                        'date' => $refAt,
                        'semester' => $sem['label'],
                        'type' => 'refund_approved',
                        'type_label' => 'Approved Refund',
                        'reference' => $payment->receipt_number,
                        'title' => "Refund Processed on {$payment->receipt_number}",
                        'details' => $refund->reason ?: 'Fee refund approved',
                        'debit' => round((float) $refund->amount, 2),
                        'credit' => 0.0,
                        'status' => 'refunded',
                        'proof_challan_id' => null,
                        'invoice_id' => $invoice->id,
                    ]);
                }
            }
        }

        $sorted = $rawEvents->sort(function ($a, $b) {
            if ($a['timestamp'] !== $b['timestamp']) {
                return $a['timestamp'] <=> $b['timestamp'];
            }
            if ($a['sort_priority'] !== $b['sort_priority']) {
                return $a['sort_priority'] <=> $b['sort_priority'];
            }

            return $a['sequence'] <=> $b['sequence'];
        })->values();

        $running = 0.0;
        $events = $sorted->map(function ($row) use (&$running) {
            $running = round($running + (float) $row['debit'] - (float) $row['credit'], 2);
            $row['running_balance'] = max(0, $running);

            return $row;
        });

        $grossBilled = round((float) $invoices->sum('subtotal'), 2);
        $totalDiscounts = round((float) $invoices->sum('discount_amount'), 2);
        $totalFines = round((float) $invoices->sum('fine_amount'), 2);
        $netBilled = round((float) $invoices->sum('total_amount'), 2);
        $netPaid = round((float) $invoices->sum('paid_amount'), 2);
        $currentBalance = max(0, round($netBilled - $netPaid, 2));

        $semesterBreakdown = collect($semesterBuckets)->sortBy('sort')->values();

        return [
            'student' => $student,
            'summary' => [
                'gross_billed' => $grossBilled,
                'total_discounts' => $totalDiscounts,
                'total_fines' => $totalFines,
                'net_billed' => $netBilled,
                'net_paid' => $netPaid,
                'current_balance' => $currentBalance,
                'invoice_count' => $invoices->count(),
                'payment_count' => $events->where('type', 'payment_received')->count(),
                'first_activity_at' => $events->first()['date'] ?? null,
                'last_activity_at' => $events->last()['date'] ?? null,
            ],
            'semester_breakdown' => $semesterBreakdown,
            'events' => $events,
        ];
    }

    /**
     * Sum unpaid balances on all OTHER active invoices for this student (previous/other semester arrears).
     */
    public static function otherInvoicesArrears(FeeInvoice $invoice): float
    {
        return round((float) FeeInvoice::with(['payments' => fn ($q) => $q->where('status', 'posted'), 'payments.refunds'])
            ->where('student_id', $invoice->student_id)
            ->where('id', '!=', $invoice->id)
            ->whereNotIn('status', ['void', 'cancelled', 'paid'])
            ->get()
            ->sum('balance'), 2);
    }

    /**
     * Stream chronological Day-1-to-Current ledger as CSV.
     *
     * @param  array<string, mixed>  $ledger
     */
    public static function toCsvResponse(array $ledger, string $filename)
    {
        return response()->streamDownload(function () use ($ledger) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Date',
                'Semester',
                'Event Type',
                'Reference #',
                'Description',
                'Details',
                'Billed / Debit (PKR)',
                'Paid / Credit (PKR)',
                'Running Balance (PKR)',
                'Status',
            ]);

            foreach ($ledger['events'] as $event) {
                fputcsv($handle, [
                    $event['date']?->format('Y-m-d H:i') ?? '',
                    $event['semester'],
                    $event['type_label'],
                    $event['reference'],
                    $event['title'],
                    $event['details'],
                    number_format((float) $event['debit'], 2, '.', ''),
                    number_format((float) $event['credit'], 2, '.', ''),
                    number_format((float) $event['running_balance'], 2, '.', ''),
                    strtoupper((string) $event['status']),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
