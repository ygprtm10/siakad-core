<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Stores institutional finance policies, Midtrans fee pass-on toggle, and academic blocking switches.
 */
class FinanceSettings extends Settings
{
    public bool $pass_on_fee;

    public string $admin_fee_type;

    public float $admin_fee_value;

    public bool $enable_manual_transfer;

    public array $manual_bank_accounts;

    public bool $block_study_plan_on_unpaid_invoice;

    public bool $block_exam_on_unpaid_invoice;

    public bool $block_graduation_on_unpaid_invoice;

    /**
     * Get the settings group identifier.
     */
    public static function group(): string
    {
        return 'finance';
    }
}
