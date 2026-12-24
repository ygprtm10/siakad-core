<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create lightweight, future-ready lecturer evaluation questionnaire tables
     * for SIM Akademik Kelas Kuliah > Rekap Kuesioner (ready for Perkuliahan > Kuesioner).
     *
     * Reuses canonical ref_academic_periods, lecture_classes, academic_lecturers (Employee),
     * and lecture_class_enrollments with explicit short FK/index names under 64 chars.
     */
    public function up(): void
    {
        if (! Schema::hasTable('questionnaire_questions')) {
            Schema::create('questionnaire_questions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'qq_period_fk')
                    ->cascadeOnDelete();
                $table->string('category', 60)->nullable();
                $table->string('question_type', 20)->default('scale');
                $table->text('question_text');
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(
                    ['ref_academic_period_id', 'question_type', 'sort_order'],
                    'qq_period_type_idx',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_questionnaire_answers')) {
            Schema::create('lecture_class_questionnaire_answers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcqa_class_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'lcqa_emp_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_class_enrollment_id')
                    ->constrained('lecture_class_enrollments', 'id', 'lcqa_enroll_fk')
                    ->cascadeOnDelete();
                $table->foreignId('questionnaire_question_id')
                    ->constrained('questionnaire_questions', 'id', 'lcqa_q_fk')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('score')->nullable();
                $table->text('answer_text')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['lecture_class_id', 'employee_id', 'lecture_class_enrollment_id', 'questionnaire_question_id'],
                    'lcqa_unique_answer',
                );
            });
        }
    }

    /**
     * Drop lecturer questionnaire tables safely in reverse dependency order.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecture_class_questionnaire_answers');
        Schema::dropIfExists('questionnaire_questions');
    }
};
