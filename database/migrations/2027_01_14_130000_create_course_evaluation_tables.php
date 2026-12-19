<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized course_evaluation_components and course_evaluation_reports tables
     * for Perkuliahan > Manajemen Kurikulum > Mata Kuliah > Rencana Evaluasi.
     */
    public function up(): void
    {
        if (! Schema::hasTable('course_evaluation_components')) {
            Schema::create('course_evaluation_components', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('course_id')
                    ->constrained('academic_courses')
                    ->cascadeOnDelete();
                $table->foreignId('parent_id')
                    ->nullable()
                    ->constrained('course_evaluation_components')
                    ->cascadeOnDelete();
                $table->foreignId('grade_element_id')
                    ->nullable()
                    ->constrained('ref_grade_components')
                    ->restrictOnDelete();
                $table->string('custom_name', 150)->nullable();
                $table->string('evaluation_type_code', 40)->nullable()->index();
                $table->decimal('weight', 5, 2)->default(0.00);
                $table->boolean('is_passing_requirement')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(
                    ['course_id', 'parent_id', 'sort_order'],
                    'course_eval_components_course_parent_sort_idx',
                );
            });
        }

        if (! Schema::hasTable('course_evaluation_reports')) {
            Schema::create('course_evaluation_reports', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('course_id')
                    ->constrained('academic_courses')
                    ->cascadeOnDelete();
                $table->string('evaluation_type_code', 40);
                $table->decimal('weight', 5, 2)->default(0.00);
                $table->text('description_id')->nullable();
                $table->text('description_en')->nullable();
                $table->timestamps();

                $table->unique(
                    ['course_id', 'evaluation_type_code'],
                    'course_eval_reports_course_type_unique',
                );
            });
        }
    }

    /**
     * Reverse the course evaluation tables safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_evaluation_reports');
        Schema::dropIfExists('course_evaluation_components');
    }
};
