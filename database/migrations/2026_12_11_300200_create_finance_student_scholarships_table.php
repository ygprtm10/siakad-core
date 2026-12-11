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
        Schema::create('finance_student_scholarships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scholarship_id')
                ->constrained('finance_scholarships')
                ->restrictOnDelete();
            $table->foreignId('student_id')
                ->nullable()
                ->constrained('academic_students')
                ->cascadeOnDelete();
            $table->foreignId('applicant_id')
                ->nullable()
                ->constrained('admission_applicants')
                ->nullOnDelete();
            $table->foreignId('start_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->foreignId('end_period_id')
                ->nullable()
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['student_id', 'is_active'], 'finance_student_scholarships_student_active_idx');
            $table->index(['scholarship_id', 'is_active'], 'finance_student_scholarships_scheme_active_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance_student_scholarships');
    }
};
