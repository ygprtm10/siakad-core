<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fin_vouchers')) {
            Schema::create('fin_vouchers', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name', 150);
                $table->foreignId('start_period_id')->constrained('ref_academic_periods')->restrictOnDelete();
                $table->foreignId('end_period_id')->constrained('ref_academic_periods')->restrictOnDelete();
                $table->date('expired_at')->nullable();
                $table->decimal('nominal_amount', 14, 2)->default(0);
                $table->decimal('budget_amount', 14, 2)->default(0);
                $table->decimal('realized_amount', 14, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('fin_voucher_rules')) {
            Schema::create('fin_voucher_rules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('fin_voucher_id')->constrained('fin_vouchers')->cascadeOnDelete();
                $table->foreignId('fin_transaction_account_id')->constrained('fin_transaction_accounts')->restrictOnDelete();
                $table->decimal('max_nominal', 14, 2)->default(0);
                $table->timestamps();
                $table->unique(['fin_voucher_id', 'fin_transaction_account_id'], 'fin_voucher_rules_account_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_voucher_rules');
        Schema::dropIfExists('fin_vouchers');
    }
};
