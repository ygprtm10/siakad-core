<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create curriculum_graduation_predicates table for per-curriculum graduation predicate
     * rules (Predikat Kelulusan) inside SIM Akademik Kurikulum Prodi.
     */
    public function up(): void
    {
        if (! Schema::hasTable('curriculum_graduation_predicates')) {
            Schema::create('curriculum_graduation_predicates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_curriculum_id')
                    ->constrained('study_program_curricula', indexName: 'cgp_curriculum_fk')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('order_number');
                $table->string('code', 20);
                $table->string('name_id', 150);
                $table->string('name_en', 150)->nullable();
                $table->decimal('min_gpa', 4, 2);
                $table->decimal('max_gpa', 4, 2);
                $table->unsignedSmallInteger('max_study_semesters')->nullable();
                $table->boolean('no_retake_course')->default(false);
                $table->boolean('no_leave_or_inactive')->default(false);
                $table->boolean('is_new_student_only')->default(false);
                $table->string('min_course_grade', 10)->nullable();
                $table->string('min_thesis_grade', 10)->nullable();
                $table->timestamps();

                $table->unique(
                    ['study_program_curriculum_id', 'order_number'],
                    'cgp_curr_order_unique',
                );
                $table->unique(
                    ['study_program_curriculum_id', 'code'],
                    'cgp_curr_code_unique',
                );
            });
        }
    }

    /**
     * Reverse the curriculum_graduation_predicates migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_graduation_predicates');
    }
};
