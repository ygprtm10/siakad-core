<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('finance_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')
                ->constrained('finance_invoices')
                ->cascadeOnDelete();
            $table->string('payment_method', 30)->default('midtrans_snap')->index();
            $table->string('midtrans_order_id', 80)->nullable()->unique();
            $table->string('midtrans_snap_token', 255)->nullable();
            $table->string('midtrans_transaction_id', 100)->nullable();
            $table->string('midtrans_payment_type', 50)->nullable();
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->decimal('admin_fee_paid', 15, 2)->default(0);
            $table->string('proof_file_path', 255)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->json('raw_webhook_payload')->nullable();
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'status'], 'finance_payments_invoice_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance_payments');
    }
};
