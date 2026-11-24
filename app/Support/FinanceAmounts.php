<?php

namespace App\Support;

final class FinanceAmounts
{
    public static function netPaid(float|int|string $gross, float|int|string $refunded): float
    {
        return max(0, round((float) $gross - (float) $refunded, 2));
    }

    public static function balance(float|int|string $total, float|int|string $netPaid): float
    {
        return max(0, round((float) $total - (float) $netPaid, 2));
    }

    public static function refundableAmount(float|int|string $payment, float|int|string $reserved): float
    {
        return max(0, round((float) $payment - (float) $reserved, 2));
    }

    public static function invoiceStatus(
        float|int|string $total,
        float|int|string $netPaid,
        bool $overdue = false
    ): string {
        $paid = max(0, (float) $netPaid);
        $balance = self::balance($total, $paid);

        if ($balance <= 0.009) {
            return 'paid';
        }

        if ($paid > 0.009) {
            return 'partial';
        }

        return $overdue ? 'overdue' : 'unpaid';
    }
}
