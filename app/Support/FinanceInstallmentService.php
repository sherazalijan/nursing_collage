<?php

namespace App\Support;

use App\Models\FeeInstallmentChallan;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinanceInstallmentService
{
    /**
     * Create a custom partial/installment challan voucher for the exact amount to pay now.
     */
    public static function createInstallmentChallan(
        FeeInvoice $invoice,
        float $amountToPay,
        ?string $label = null,
        ?string $dueDate = null,
        ?int $createdBy = null
    ): FeeInstallmentChallan {
        return DB::connection('tenant')->transaction(function () use (
            $invoice,
            $amountToPay,
            $label,
            $dueDate,
            $createdBy
        ) {
            $locked = FeeInvoice::lockForUpdate()->findOrFail($invoice->id);
            $currentBalance = round((float) $locked->balance, 2);

            if ($currentBalance <= 0 || in_array($locked->status, ['paid', 'void', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'amount_to_pay' => 'This invoice has no remaining balance left to pay.',
                ]);
            }

            $normalizedAmount = round($amountToPay, 2);
            if ($normalizedAmount <= 0 || $normalizedAmount > $currentBalance) {
                throw ValidationException::withMessages([
                    'amount_to_pay' => 'Amount to pay now must be between PKR 1.00 and PKR '.number_format($currentBalance, 2).'.',
                ]);
            }

            $remaining = max(0, round($currentBalance - $normalizedAmount, 2));
            $existingCount = FeeInstallmentChallan::where('fee_invoice_id', $locked->id)->count();
            $resolvedLabel = trim((string) $label) ?: ('Installment #'.($existingCount + 1));

            return FeeInstallmentChallan::create([
                'fee_invoice_id' => $locked->id,
                'student_id' => $locked->student_id,
                'voucher_number' => 'INS-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'installment_label' => $resolvedLabel,
                'amount_to_pay' => $normalizedAmount,
                'remaining_after_payment' => $remaining,
                'due_date' => $dueDate ?: ($locked->due_date?->toDateString() ?? today()->addDays(15)->toDateString()),
                'status' => 'pending',
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * Store a student's paid challan picture or PDF proof for verification.
     */
    public static function attachPaidProof(
        FeeInvoice $invoice,
        UploadedFile $file,
        float $amountPaid,
        ?int $installmentChallanId = null,
        ?string $reference = null,
        ?string $notes = null,
        ?int $uploadedBy = null
    ): FeeInstallmentChallan {
        $tenantDbName = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) DB::connection('tenant')->getDatabaseName());

        return DB::connection('tenant')->transaction(function () use (
            $invoice,
            $file,
            $amountPaid,
            $installmentChallanId,
            $reference,
            $notes,
            $uploadedBy,
            $tenantDbName
        ) {
            $locked = FeeInvoice::lockForUpdate()->findOrFail($invoice->id);
            $currentBalance = round((float) $locked->balance, 2);

            if ($currentBalance <= 0) {
                throw ValidationException::withMessages([
                    'proof_file' => 'This challan is already fully paid.',
                ]);
            }

            $challan = null;
            if ($installmentChallanId) {
                $challan = FeeInstallmentChallan::lockForUpdate()
                    ->where('fee_invoice_id', $locked->id)
                    ->whereKey($installmentChallanId)
                    ->firstOrFail();

                if ($challan->status === 'paid') {
                    throw ValidationException::withMessages([
                        'proof_file' => 'This installment challan has already been verified and paid.',
                    ]);
                }

                $amount = min($currentBalance, round((float) ($amountPaid > 0 ? $amountPaid : $challan->amount_to_pay), 2));
            } else {
                $amount = round($amountPaid > 0 ? $amountPaid : $currentBalance, 2);
                if ($amount <= 0 || $amount > $currentBalance) {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'Paid amount must be between PKR 1.00 and PKR '.number_format($currentBalance, 2).'.',
                    ]);
                }
            }

            $storedPath = $file->store(
                "tenants/{$tenantDbName}/finance/challan-proofs/{$locked->student_id}",
                'local'
            );

            $remaining = max(0, round($currentBalance - $amount, 2));

            if ($challan) {
                if ($challan->proof_file_path && Storage::disk('local')->exists($challan->proof_file_path)) {
                    Storage::disk('local')->delete($challan->proof_file_path);
                }

                $challan->update([
                    'amount_to_pay' => $amount,
                    'remaining_after_payment' => $remaining,
                    'status' => 'proof_uploaded',
                    'proof_file_path' => $storedPath,
                    'proof_original_name' => $file->getClientOriginalName(),
                    'proof_mime_type' => $file->getClientMimeType(),
                    'proof_reference' => $reference ? trim($reference) : null,
                    'proof_notes' => $notes ? trim($notes) : null,
                    'proof_uploaded_at' => now(),
                    'rejection_reason' => null,
                ]);

                return $challan->fresh();
            }

            $existingCount = FeeInstallmentChallan::where('fee_invoice_id', $locked->id)->count();

            return FeeInstallmentChallan::create([
                'fee_invoice_id' => $locked->id,
                'student_id' => $locked->student_id,
                'voucher_number' => 'INS-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'installment_label' => $amount < $currentBalance
                    ? 'Installment #'.($existingCount + 1).' (Uploaded Proof)'
                    : 'Full Balance Payment Proof',
                'amount_to_pay' => $amount,
                'remaining_after_payment' => $remaining,
                'due_date' => $locked->due_date?->toDateString() ?? today()->toDateString(),
                'status' => 'proof_uploaded',
                'proof_file_path' => $storedPath,
                'proof_original_name' => $file->getClientOriginalName(),
                'proof_mime_type' => $file->getClientMimeType(),
                'proof_reference' => $reference ? trim($reference) : null,
                'proof_notes' => $notes ? trim($notes) : null,
                'proof_uploaded_at' => now(),
                'created_by' => $uploadedBy,
            ]);
        });
    }

    /**
     * Approve an uploaded paid challan proof and automatically post the FeePayment receipt.
     */
    public static function approveProof(
        FeeInstallmentChallan $challan,
        int $verifiedBy,
        ?float $approvedAmount = null
    ): FeePayment {
        return DB::connection('tenant')->transaction(function () use ($challan, $verifiedBy, $approvedAmount) {
            $lockedChallan = FeeInstallmentChallan::lockForUpdate()->findOrFail($challan->id);

            if ($lockedChallan->status === 'paid') {
                throw ValidationException::withMessages([
                    'challan' => 'This challan proof has already been approved and recorded.',
                ]);
            }

            $invoice = FeeInvoice::lockForUpdate()->findOrFail($lockedChallan->fee_invoice_id);
            $paidBefore = (float) $invoice->paid_amount;
            $balanceBefore = round((float) $invoice->total_amount - $paidBefore, 2);

            if ($balanceBefore <= 0) {
                throw ValidationException::withMessages([
                    'challan' => 'Parent invoice already has zero outstanding balance.',
                ]);
            }

            $amount = round((float) ($approvedAmount ?? $lockedChallan->amount_to_pay), 2);
            if ($amount <= 0 || $amount > $balanceBefore) {
                throw ValidationException::withMessages([
                    'approved_amount' => "Approved amount exceeds remaining invoice balance of PKR {$balanceBefore}.",
                ]);
            }

            $payment = FeePayment::create([
                'fee_invoice_id' => $invoice->id,
                'receipt_number' => 'RCT-'.strtoupper(Str::random(12)),
                'amount' => $amount,
                'payment_method' => 'bank_transfer',
                'reference' => trim(collect([
                    $lockedChallan->voucher_number,
                    $lockedChallan->proof_reference,
                ])->filter()->implode(' / ')),
                'received_by' => $verifiedBy,
                'received_at' => now(),
                'status' => 'posted',
            ]);

            $newPaid = $paidBefore + $amount;
            $remainingAfter = max(0, round((float) $invoice->total_amount - $newPaid, 2));

            $invoice->update([
                'status' => $newPaid >= (float) $invoice->total_amount ? 'paid' : 'partial',
            ]);

            $lockedChallan->update([
                'amount_to_pay' => $amount,
                'remaining_after_payment' => $remainingAfter,
                'status' => 'paid',
                'fee_payment_id' => $payment->id,
                'verified_by' => $verifiedBy,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            return $payment;
        });
    }
}
