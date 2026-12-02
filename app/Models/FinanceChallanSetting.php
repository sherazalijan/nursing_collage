<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceChallanSetting extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'default_challan_type',
        'bank_name',
        'account_title',
        'account_number',
        'branch_code',
        'iban',
        'late_fee_amount',
        'instructions',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'late_fee_amount' => 'decimal:2',
        ];
    }

    public static function current(?string $collegeName = null): self
    {
        $existing = static::query()->first();
        if ($existing) {
            return $existing;
        }

        return new static([
            'default_challan_type' => 'Semester Tuition Fee Challan',
            'bank_name' => 'National Bank of Pakistan (NBP)',
            'account_title' => ($collegeName ?: 'College').' - Fees',
            'account_number' => '0142-0045892103',
            'branch_code' => '0142',
            'iban' => null,
            'late_fee_amount' => 500.00,
            'instructions' => "Payment can be deposited at any online branch of the designated bank.\nFee once deposited is non-refundable and non-transferable.\nBank stamp & cashier signature are compulsory on all copies.",
        ]);
    }
}
