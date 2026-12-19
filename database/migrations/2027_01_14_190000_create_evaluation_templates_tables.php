<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized evaluation_templates and evaluation_template_components tables
     * for SIM Akademik Perkuliahan > Manajemen Kurikulum > Template Evaluasi.
     */
    public function up(): void
    {
        if (! Schema::hasTable('evaluation_templates')) {
            Schema::create('evaluation_templates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs', 'id', 'et_study_program_fk')
                    ->restrictOnDelete();
                $table->string('curriculum_year', 10)->index('et_curriculum_year_idx');
                $table->foreignId('course_type_id')
                    ->constrained('ref_course_types', 'id', 'et_course_type_fk')
                    ->restrictOnDelete();
                $table->timestamps();

                $table->unique(
                    ['study_program_id', 'curriculum_year', 'course_type_id'],
                    'et_unique_scope',
                );
            });
        }

        if (! Schema::hasTable('evaluation_template_components')) {
            Schema::create('evaluation_template_components', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('evaluation_template_id')
                    ->constrained('evaluation_templates', 'id', 'etc_template_fk')
                    ->cascadeOnDelete();
                $table->foreignId('parent_id')
                    ->nullable()
                    ->constrained('evaluation_template_components', 'id', 'etc_parent_fk')
                    ->cascadeOnDelete();
                $table->foreignId('grade_element_id')
                    ->constrained('ref_grade_components', 'id', 'etc_grade_element_fk')
                    ->restrictOnDelete();
                $table->string('evaluation_type_code', 40)
                    ->nullable()
                    ->index('etc_eval_type_idx');
                $table->decimal('weight', 5, 2)->default(0.00);
                $table->boolean('is_passing_requirement')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(
                    ['evaluation_template_id', 'parent_id', 'sort_order'],
                    'etc_template_parent_sort_idx',
                );
            });
        }
    }

    /**
     * Reverse the evaluation template tables safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_template_components');
        Schema::dropIfExists('evaluation_templates');
    }
};
