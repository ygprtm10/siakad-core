<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized study_program_curricula, study_program_curriculum_courses,
     * and study_program_curriculum_course_prerequisites tables for
     * Perkuliahan > Manajemen Kurikulum > Kurikulum Prodi.
     */
    public function up(): void
    {
        if (! Schema::hasTable('study_program_curricula')) {
            Schema::create('study_program_curricula', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs', indexName: 'spc_study_program_fk')
                    ->restrictOnDelete();

                if (Schema::hasTable('ref_curriculum_years')) {
                    $table->foreignId('curriculum_year_id')
                        ->nullable()
                        ->constrained('ref_curriculum_years', indexName: 'spc_curriculum_year_fk')
                        ->nullOnDelete();
                }

                $table->string('curriculum_year', 10)->index();
                $table->timestamps();

                $table->unique(
                    ['study_program_id', 'curriculum_year'],
                    'spc_program_year_unique',
                );
            });
        }

        if (! Schema::hasTable('study_program_curriculum_courses')) {
            Schema::create('study_program_curriculum_courses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_curriculum_id')
                    ->constrained('study_program_curricula', indexName: 'spcc_curriculum_fk')
                    ->cascadeOnDelete();
                $table->foreignId('course_id')
                    ->constrained('academic_courses', indexName: 'spcc_course_fk')
                    ->restrictOnDelete();
                $table->unsignedTinyInteger('semester')->default(1);
                $table->string('min_grade', 5)->default('D');
                $table->boolean('is_mandatory')->default(true);
                $table->boolean('is_package')->default(false);

                if (Schema::hasTable('ref_study_concentrations')) {
                    $table->foreignId('concentration_id')
                        ->nullable()
                        ->constrained('ref_study_concentrations', indexName: 'spcc_concentration_fk')
                        ->nullOnDelete();
                } else {
                    $table->string('concentration_name', 150)->nullable();
                }

                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(
                    ['study_program_curriculum_id', 'course_id'],
                    'spcc_curriculum_course_unique',
                );
                $table->index(
                    ['study_program_curriculum_id', 'is_active', 'semester'],
                    'spcc_curriculum_active_sem_idx',
                );
            });
        }

        if (! Schema::hasTable('study_program_curriculum_course_prerequisites')) {
            Schema::create('study_program_curriculum_course_prerequisites', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_curriculum_course_id')
                    ->constrained('study_program_curriculum_courses', indexName: 'spcc_prereq_spcc_fk')
                    ->cascadeOnDelete();
                $table->foreignId('prerequisite_course_id')
                    ->constrained('academic_courses', indexName: 'spcc_prereq_course_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['study_program_curriculum_course_id', 'prerequisite_course_id'],
                    'spcc_prereq_unique',
                );
            });
        }
    }

    /**
     * Reverse the study program curricula tables safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('study_program_curriculum_course_prerequisites');
        Schema::dropIfExists('study_program_curriculum_courses');
        Schema::dropIfExists('study_program_curricula');
    }
};
