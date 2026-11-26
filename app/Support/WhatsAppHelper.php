<?php

namespace App\Support;

use App\Models\FeeInvoice;
use App\Models\Student;

class WhatsAppHelper
{
    /**
     * Standardize Pakistani & international mobile numbers to E.164 without leading plus.
     * e.g., 0300-1234567 -> 923001234567, +92 345 1122334 -> 923451122334.
     */
    public static function cleanPhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);

        if (empty($digits)) {
            return null;
        }

        // Pakistani local format: 03001234567 (11 digits starting with 03)
        if (str_starts_with($digits, '03') && strlen($digits) === 11) {
            return '92'.substr($digits, 1);
        }

        // 0092 international format
        if (str_starts_with($digits, '0092')) {
            return substr($digits, 2);
        }

        // Already 92 format (12 digits starting with 923)
        if (str_starts_with($digits, '92') && strlen($digits) >= 11) {
            return $digits;
        }

        // 10 digits without leading zero e.g. 3001234567
        if (str_starts_with($digits, '3') && strlen($digits) === 10) {
            return '92'.$digits;
        }

        return $digits;
    }

    /**
     * Generate 1-click WhatsApp link for Fee Challan payment reminder.
     */
    public static function feeChallanLink(FeeInvoice $invoice, ?string $collegeName = null): string
    {
        $student = $invoice->student;
        $user = $student?->user;
        $phone = self::cleanPhone($user?->phone ?: ($student?->father_phone ?: $student?->emergency_contact_phone));

        $collegeTitle = $collegeName ?: 'College of Nursing';
        $studentName = $user?->name ?? 'Student';
        $rollNo = $user?->username ?? '';
        $challanNo = $invoice->invoice_number;
        $dueDate = $invoice->due_date?->format('d-M-Y') ?? 'Due Date';
        $totalAmount = number_format((float) $invoice->total_amount, 2);
        $balance = number_format($invoice->balance, 2);

        $message = "Assalam-o-Alaikum {$studentName},\n"
            ."Official Fee Notification from *{$collegeTitle}*.\n\n"
            ."📄 *Fee Challan No:* {$challanNo}\n"
            .($rollNo ? "🎓 *Roll No:* {$rollNo}\n" : '')
            ."💰 *Total Amount:* PKR {$totalAmount}\n"
            ."⏳ *Outstanding Balance:* PKR {$balance}\n"
            ."📅 *Due Date:* {$dueDate}\n\n"
            ."Please deposit your fee dues at the designated bank branch before the due date to avoid late surcharge fine.\n"
            ."Thank you.";

        return 'https://wa.me/'.($phone ?? '').'?text='.rawurlencode($message);
    }

    /**
     * Generate 1-click WhatsApp link for low attendance warning (< 75% PNC rule).
     */
    public static function attendanceAlertLink(
        Student $student,
        int $totalClasses,
        int $absences,
        float $ratePercentage,
        ?string $collegeName = null
    ): string {
        $user = $student->user;
        $phone = self::cleanPhone($student->father_phone ?: ($user?->phone ?: $student->emergency_contact_phone));

        $collegeTitle = $collegeName ?: 'College of Nursing';
        $studentName = $user?->name ?? 'Student';
        $rollNo = $user?->username ?? '';

        $message = "Assalam-o-Alaikum,\n"
            ."Official Attendance Alert from *{$collegeTitle}* for *{$studentName}* (Roll: {$rollNo}).\n\n"
            ."⚠️ *Current Attendance Rate: {$ratePercentage}%*\n"
            ."📊 Total Classes: {$totalClasses} | Absences: {$absences}\n\n"
            ."*Notice:* Minimum 75% attendance is compulsory under Pakistan Nursing & Midwifery Council (PNC) regulations to qualify for final board examinations.\n"
            ."Please ensure regular class attendance.";

        return 'https://wa.me/'.($phone ?? '').'?text='.rawurlencode($message);
    }

    /**
     * Generate 1-click WhatsApp link for direct message.
     */
    public static function directChatLink(?string $phone, ?string $message = null): string
    {
        $cleaned = self::cleanPhone($phone);
        $url = 'https://wa.me/'.($cleaned ?? '');

        if ($message) {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }
}
