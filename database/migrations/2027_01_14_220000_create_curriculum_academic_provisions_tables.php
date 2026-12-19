<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create level-scoped academic provision tables under Tahun Kurikulum > Ketentuan Akademik:
     * - curriculum_level_grade_scales (Skala Nilai per Tahun Kurikulum + Jenjang + Periode)
     * - curriculum_level_credit_limits (Batas SKS per Tahun Kurikulum + Jenjang)
     * - curriculum_level_graduation_predicates (Predikat Kelulusan per Tahun Kurikulum + Jenjang)
     *
     * SQLite + MySQL compatible with Schema::hasTable guards and explicit short FK/index names (<64 chars).
     */
    public function up(): void
    {
        if (! Schema::hasTable('curriculum_level_grade_scales')) {
            Schema::create('curriculum_level_grade_scales', function (Blueprint $table): void {
                $table->id();
                $table->string('curriculum_year', 10);
                $table->foreignId('education_level_id')
                    ->constrained('ref_university_education_levels', 'id', 'clgs_edu_level_fk')
                    ->restrictOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'clgs_period_fk')
                    ->restrictOnDelete();
                $table->string('grade', 10);
                $table->decimal('grade_point', 4, 2);
                $table->decimal('min_score', 5, 2);
                $table->decimal('max_score', 5, 2);
                $table->string('description', 150)->nullable();
                $table->boolean('is_default')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(
                    ['curriculum_year', 'education_level_id', 'ref_academic_period_id'],
                    'clgs_scope_idx',
                );
            });
        }

        if (! Schema::hasTable('curriculum_level_credit_limits')) {
            Schema::create('curriculum_level_credit_limits', function (Blueprint $table): void {
                $table->id();
                $table->string('curriculum_year', 10);
                $table->foreignId('education_level_id')
                    ->constrained('ref_university_education_levels', 'id', 'clcl_edu_level_fk')
                    ->restrictOnDelete();
                $table->decimal('min_ips', 4, 2);
                $table->decimal('max_ips', 4, 2);
                $table->unsignedSmallInteger('max_credits');
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(
                    ['curriculum_year', 'education_level_id'],
                    'clcl_scope_idx',
                );
            });
        }

        if (! Schema::hasTable('curriculum_level_graduation_predicates')) {
            Schema::create('curriculum_level_graduation_predicates', function (Blueprint $table): void {
                $table->id();
                $table->string('curriculum_year', 10);
                $table->foreignId('education_level_id')
                    ->constrained('ref_university_education_levels', 'id', 'clgp_edu_level_fk')
                    ->restrictOnDelete();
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
                    ['curriculum_year', 'education_level_id', 'order_number'],
                    'clgp_order_unique',
                );
                $table->unique(
                    ['curriculum_year', 'education_level_id', 'code'],
                    'clgp_code_unique',
                );
            });
        }
    }

    /**
     * Reverse the level-scoped academic provision tables safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_level_graduation_predicates');
        Schema::dropIfExists('curriculum_level_credit_limits');
        Schema::dropIfExists('curriculum_level_grade_scales');
    }
};
