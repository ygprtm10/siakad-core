<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive tables and columns powering the 6 remaining StudentResource sub-navigation pages:
     * - Riwayat Keuangan (student_bills, student_virtual_accounts, student_payments, student_payment_items)
     * - Berhenti Studi (student_study_leaves)
     * - MK Mengulang (lecture_class_enrollments.is_retake)
     * - Nilai Konversi (student_grade_conversions + academic_students.origin_nim / transfer_status)
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards and short FK/index names.
     */
    public function up(): void
    {
        if (! Schema::hasTable('student_bills')) {
            Schema::create('student_bills', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'sb_student_fk')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'sb_period_fk')
                    ->nullOnDelete();
                $table->string('bill_code', 40)->unique('sb_bill_code_uq');
                $table->string('bill_month', 20)->nullable();
                $table->string('bill_type_code', 20);
                $table->string('bill_type_name', 100);
                $table->string('bill_group', 50)->default('Kuliah');
                $table->unsignedTinyInteger('installment_number')->default(1);
                $table->date('due_date')->nullable();
                $table->decimal('amount', 14, 2)->default(0);
                $table->decimal('fine_amount', 14, 2)->default(0);
                $table->decimal('discount_amount', 14, 2)->default(0);
                $table->decimal('paid_amount', 14, 2)->default(0);
                $table->boolean('is_paid')->default(false);
                $table->timestamps();

                $table->index(['student_id', 'is_paid'], 'sb_student_paid_idx');
            });
        }

        if (! Schema::hasTable('student_virtual_accounts')) {
            Schema::create('student_virtual_accounts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'sva_student_fk')
                    ->cascadeOnDelete();
                $table->string('va_code', 64)->unique('sva_va_code_uq');
                $table->string('payment_gateway', 40)->default('Midtrans');
                $table->string('payment_channel_code', 40);
                $table->string('payment_channel_label', 80);
                $table->json('midtrans_enabled_payments');
                $table->string('snap_token', 255)->nullable();
                $table->string('snap_redirect_url', 500)->nullable();
                $table->json('bill_ids');
                $table->decimal('amount', 14, 2);
                $table->decimal('admin_fee', 12, 2)->default(0);
                $table->decimal('total_amount', 14, 2);
                $table->timestamp('expires_at')->nullable();
                $table->string('status', 20)->default('active');
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users', 'id', 'sva_user_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['student_id', 'status'], 'sva_student_status_idx');
            });
        }

        if (! Schema::hasTable('student_payments')) {
            Schema::create('student_payments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'sp_student_fk')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'sp_period_fk')
                    ->nullOnDelete();
                $table->string('payment_code', 40)->unique('sp_pay_code_uq');
                $table->timestamp('paid_at');
                $table->string('payment_method', 60);
                $table->string('payment_channel', 60);
                $table->boolean('is_online')->default(true);
                $table->decimal('admin_fee', 12, 2)->default(0);
                $table->decimal('amount', 14, 2);
                $table->string('operator_name', 120)->nullable();
                $table->foreignId('student_virtual_account_id')
                    ->nullable()
                    ->constrained('student_virtual_accounts', 'id', 'sp_sva_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['student_id', 'paid_at'], 'sp_student_paid_at_idx');
            });
        }

        if (! Schema::hasTable('student_payment_items')) {
            Schema::create('student_payment_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_payment_id')
                    ->constrained('student_payments', 'id', 'spi_pay_fk')
                    ->cascadeOnDelete();
                $table->foreignId('student_bill_id')
                    ->nullable()
                    ->constrained('student_bills', 'id', 'spi_bill_fk')
                    ->nullOnDelete();
                $table->string('bill_code', 40);
                $table->string('bill_type_label', 120);
                $table->unsignedTinyInteger('installment_number')->default(1);
                $table->string('bill_month', 20)->nullable();
                $table->decimal('amount', 14, 2);
                $table->decimal('fine_amount', 14, 2)->default(0);
                $table->decimal('discount_amount', 14, 2)->default(0);
                $table->decimal('paid_amount', 14, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_study_leaves')) {
            Schema::create('student_study_leaves', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'ssl_student_fk')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'ssl_period_fk')
                    ->cascadeOnDelete();
                $table->string('requested_status', 30);
                $table->string('current_academic_status', 30);
                $table->date('requested_at');
                $table->text('reason');
                $table->string('attachment_path', 255)->nullable();
                $table->string('approval_status', 20)->default('pending');
                $table->boolean('is_cancelled')->default(false);
                $table->foreignId('reviewed_by')
                    ->nullable()
                    ->constrained('users', 'id', 'ssl_user_fk')
                    ->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'ref_academic_period_id'], 'ssl_student_period_idx');
            });
        }

        if (Schema::hasTable('lecture_class_enrollments') && ! Schema::hasColumn('lecture_class_enrollments', 'is_retake')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                $table->boolean('is_retake')->default(false);
            });
        }

        if (! Schema::hasTable('student_grade_conversions')) {
            Schema::create('student_grade_conversions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'sgc_student_fk')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'sgc_period_fk')
                    ->nullOnDelete();
                $table->string('origin_course_code', 30);
                $table->string('origin_course_name', 150);
                $table->unsignedTinyInteger('origin_credits');
                $table->string('origin_grade', 10);
                $table->foreignId('course_id')
                    ->nullable()
                    ->constrained('academic_courses', 'id', 'sgc_course_fk')
                    ->nullOnDelete();
                $table->string('target_course_code', 30);
                $table->string('target_course_name', 150);
                $table->unsignedTinyInteger('target_credits');
                $table->string('grade_letter', 10);
                $table->decimal('grade_point', 4, 2)->default(0.00);
                $table->boolean('is_passed')->default(true);
                $table->timestamps();

                $table->index(['student_id', 'ref_academic_period_id'], 'sgc_student_period_idx');
            });
        }

        if (Schema::hasTable('academic_students')) {
            if (! Schema::hasColumn('academic_students', 'origin_nim')) {
                Schema::table('academic_students', function (Blueprint $table): void {
                    $table->string('origin_nim', 40)->nullable();
                });
            }

            if (! Schema::hasColumn('academic_students', 'transfer_status')) {
                Schema::table('academic_students', function (Blueprint $table): void {
                    $table->string('transfer_status', 60)->nullable();
                });
            }
        }
    }

    /**
     * Reverse the additive tables and columns safely in dependency order.
     */
    public function down(): void
    {
        if (Schema::hasTable('academic_students')) {
            if (Schema::hasColumn('academic_students', 'transfer_status')) {
                Schema::table('academic_students', function (Blueprint $table): void {
                    $table->dropColumn('transfer_status');
                });
            }

            if (Schema::hasColumn('academic_students', 'origin_nim')) {
                Schema::table('academic_students', function (Blueprint $table): void {
                    $table->dropColumn('origin_nim');
                });
            }
        }

        Schema::dropIfExists('student_grade_conversions');

        if (Schema::hasTable('lecture_class_enrollments') && Schema::hasColumn('lecture_class_enrollments', 'is_retake')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                $table->dropColumn('is_retake');
            });
        }

        Schema::dropIfExists('student_study_leaves');
        Schema::dropIfExists('student_payment_items');
        Schema::dropIfExists('student_payments');
        Schema::dropIfExists('student_virtual_accounts');
        Schema::dropIfExists('student_bills');
    }
};
