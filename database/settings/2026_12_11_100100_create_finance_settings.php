<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Seed default finance settings.
     */
    public function up(): void
    {
        $this->migrator->add('finance.pass_on_fee', false);
        $this->migrator->add('finance.admin_fee_type', 'fixed');
        $this->migrator->add('finance.admin_fee_value', 4000.00);
        $this->migrator->add('finance.enable_manual_transfer', true);
        $this->migrator->add('finance.manual_bank_accounts', []);
        $this->migrator->add('finance.block_study_plan_on_unpaid_invoice', true);
        $this->migrator->add('finance.block_exam_on_unpaid_invoice', true);
        $this->migrator->add('finance.block_graduation_on_unpaid_invoice', true);
    }
};
