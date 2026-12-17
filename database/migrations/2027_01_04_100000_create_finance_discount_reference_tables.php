<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fin_partners')) {
            Schema::create('fin_partners', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('fin_discounts')) {
            Schema::create('fin_discounts', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 180);
                $table->string('discount_category', 20)->default('discount');
                $table->string('discount_type', 10)->default('PR');
                $table->string('calculation_method', 5)->default('N');
                $table->decimal('nominal_amount', 14, 2)->default(0);
                $table->decimal('percentage_value', 5, 2)->default(0);
                $table->decimal('budget_amount', 14, 2)->default(0);
                $table->foreignId('start_period_id')->constrained('ref_academic_periods')->restrictOnDelete();
                $table->foreignId('end_period_id')->constrained('ref_academic_periods')->restrictOnDelete();
                $table->foreignId('fin_partner_id')->nullable()->constrained('fin_partners')->nullOnDelete();
                $table->unsignedInteger('recipient_count')->default(0);
                $table->decimal('realized_amount', 14, 2)->default(0);
                $table->boolean('deducts_bill')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('fin_discount_rules')) {
            Schema::create('fin_discount_rules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('fin_discount_id')->constrained('fin_discounts')->cascadeOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->foreignId('fin_transaction_account_id')->constrained('fin_transaction_accounts')->restrictOnDelete();
                $table->decimal('max_nominal', 14, 2)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Preserve reference data and any tables that existed before this migration.
    }
};
