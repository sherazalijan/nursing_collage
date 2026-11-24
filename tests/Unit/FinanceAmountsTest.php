<?php

namespace Tests\Unit;

use App\Support\FinanceAmounts;
use PHPUnit\Framework\TestCase;

class FinanceAmountsTest extends TestCase
{
    public function test_approved_refunds_reduce_net_collections(): void
    {
        $this->assertSame(700.00, FinanceAmounts::netPaid(1000, 300));
    }

    public function test_net_collections_never_become_negative(): void
    {
        $this->assertSame(0.00, FinanceAmounts::netPaid(100, 150));
    }

    public function test_financial_calculations_round_to_two_decimal_places(): void
    {
        $this->assertSame(99.99, FinanceAmounts::netPaid(120.00, 20.01));
        $this->assertSame(50.25, FinanceAmounts::balance(100.00, 49.75));
    }

    public function test_invoice_balance_never_becomes_negative(): void
    {
        $this->assertSame(0.00, FinanceAmounts::balance(100, 120));
    }

    public function test_pending_and_approved_refunds_reserve_payment_amount(): void
    {
        $this->assertSame(250.00, FinanceAmounts::refundableAmount(500, 250));
    }

    public function test_payment_cannot_be_refunded_beyond_its_remaining_amount(): void
    {
        $this->assertSame(0.00, FinanceAmounts::refundableAmount(500, 600));
    }

    public function test_invoice_status_is_paid_after_full_net_payment(): void
    {
        $this->assertSame('paid', FinanceAmounts::invoiceStatus(1000, 1000));
    }

    public function test_refund_can_return_a_paid_invoice_to_partial(): void
    {
        $this->assertSame('partial', FinanceAmounts::invoiceStatus(1000, 700));
    }

    public function test_fully_refunded_invoice_becomes_unpaid_or_overdue(): void
    {
        $this->assertSame('unpaid', FinanceAmounts::invoiceStatus(1000, 0));
        $this->assertSame('overdue', FinanceAmounts::invoiceStatus(1000, 0, true));
    }
}
