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
        Schema::create('academic_study_program_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_program_id')
                ->constrained('ref_study_programs')
                ->restrictOnDelete();
            $table->foreignId('academic_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->foreignId('default_new_student_curriculum_id')
                ->nullable()
                ->constrained('academic_curriculums')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['study_program_id', 'academic_period_id'],
                'academic_program_settings_program_period_uq',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_study_program_settings');
    }
};
