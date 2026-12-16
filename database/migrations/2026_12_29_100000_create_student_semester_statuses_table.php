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
        if (Schema::hasTable('student_semester_statuses')) {
            return;
        }

        Schema::create('student_semester_statuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')
                ->constrained('academic_students')
                ->cascadeOnDelete();
            $table->foreignId('ref_academic_period_id')
                ->constrained('ref_academic_periods')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('semester_number')->default(1);
            $table->string('status_code', 10)->default('A');
            $table->foreignId('academic_advisor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->unsignedSmallInteger('semester_credits')->default(0);
            $table->decimal('ips', 4, 2)->default(0.00);
            $table->unsignedSmallInteger('attempted_credits')->default(0);
            $table->unsignedSmallInteger('total_credits')->default(0);
            $table->unsignedSmallInteger('passed_credits')->default(0);
            $table->decimal('total_ipk', 4, 2)->default(0.00);
            $table->decimal('passed_ipk', 4, 2)->default(0.00);
            $table->string('sk_number', 100)->nullable();
            $table->date('sk_date')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['student_id', 'ref_academic_period_id'],
                'student_semester_statuses_student_period_unique',
            );
            $table->index(['student_id', 'semester_number'], 'student_semester_statuses_student_smt_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_semester_statuses');
    }
};
