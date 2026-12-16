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
        if (Schema::hasTable('student_study_stop_requests')) {
            return;
        }

        Schema::create('student_study_stop_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')
                ->constrained('academic_students')
                ->cascadeOnDelete();
            $table->foreignId('ref_academic_period_id')
                ->nullable()
                ->constrained('ref_academic_periods')
                ->nullOnDelete();
            $table->string('request_type', 40);
            $table->date('requested_at');
            $table->boolean('is_advisor_approved')->default(false);
            $table->boolean('is_dean_approved')->default(false);
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->index(['student_id', 'requested_at'], 'student_study_stop_requests_student_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_study_stop_requests');
    }
};
