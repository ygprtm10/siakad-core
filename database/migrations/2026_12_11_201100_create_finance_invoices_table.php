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
        Schema::create('finance_invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('parent_invoice_id')
                ->nullable()
                ->constrained('finance_invoices')
                ->nullOnDelete();
            $table->unsignedTinyInteger('installment_number')->nullable();
            $table->foreignId('academic_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->foreignId('fee_type_id')
                ->constrained('finance_fee_types')
                ->restrictOnDelete();
            $table->string('blocking_stage', 30)->default('none')->index();
            $table->foreignId('applicant_id')
                ->nullable()
                ->constrained('admission_applicants')
                ->nullOnDelete();
            $table->foreignId('student_id')
                ->nullable()
                ->constrained('academic_students')
                ->nullOnDelete();
            $table->foreignId('scholarship_id')
                ->nullable()
                ->constrained('finance_scholarships')
                ->nullOnDelete();
            $table->decimal('gross_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0);
            $table->decimal('admin_fee', 15, 2)->default(0);
            $table->decimal('total_payable', 15, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('unpaid')->index();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('waived_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('waived_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['applicant_id', 'blocking_stage', 'status'], 'finance_invoices_applicant_stage_status_idx');
            $table->index(['student_id', 'blocking_stage', 'status'], 'finance_invoices_student_stage_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance_invoices');
    }
};
