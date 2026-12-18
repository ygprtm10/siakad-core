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
        if (! Schema::hasTable('academic_unit_settings')) {
            Schema::create('academic_unit_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->cascadeOnDelete();
                $table->string('unit_type', 30);
                $table->unsignedBigInteger('unit_id');
                $table->unsignedSmallInteger('new_student_curriculum_year')->nullable();

                // Tab 1: KRS & Validation
                $table->boolean('is_krs_open')->default(false);
                $table->date('krs_start_date')->nullable();
                $table->date('krs_end_date')->nullable();
                $table->date('krs_print_date')->nullable();
                $table->boolean('is_krs_validation_open')->default(false);
                $table->date('krs_validation_start_date')->nullable();
                $table->date('krs_validation_end_date')->nullable();
                $table->boolean('show_lecturer_on_krs')->default(false);
                $table->boolean('is_krs_print_open')->default(true);

                // Tab 2: KHS & Grading
                $table->boolean('is_khs_open')->default(false);
                $table->date('khs_start_date')->nullable();
                $table->date('khs_end_date')->nullable();
                $table->date('khs_print_date')->nullable();
                $table->boolean('is_grading_open')->default(true);
                $table->boolean('can_lecturer_edit_grade_weight')->default(false);
                $table->date('grading_start_date')->nullable();
                $table->date('grading_end_date')->nullable();

                // Tab 3: Exams
                $table->boolean('is_midterm_card_print_open')->default(false);
                $table->date('midterm_card_start_date')->nullable();
                $table->date('midterm_card_end_date')->nullable();
                $table->date('midterm_card_print_date')->nullable();
                $table->unsignedSmallInteger('midterm_min_attendance_percent')->default(50);
                $table->unsignedSmallInteger('final_exam_min_attendance_percent')->default(15);
                $table->boolean('is_final_exam_card_print_open')->default(false);
                $table->date('final_exam_card_start_date')->nullable();
                $table->date('final_exam_card_end_date')->nullable();
                $table->date('final_exam_card_print_date')->nullable();

                // Tab 4: Other Settings
                $table->boolean('is_biodata_edit_open')->default(true);
                $table->boolean('is_questionnaire_open')->default(false);
                $table->date('questionnaire_start_date')->nullable();
                $table->date('questionnaire_end_date')->nullable();
                $table->boolean('can_lecturer_generate_meetings')->default(false);
                $table->unsignedSmallInteger('meeting_count')->default(16);
                $table->unsignedSmallInteger('lecturer_attendance_change_limit_days')->nullable();
                $table->boolean('is_class_leader_setting_open')->default(false);

                $table->timestamps();

                $table->unique(
                    ['ref_academic_period_id', 'unit_type', 'unit_id'],
                    'academic_unit_settings_period_unit_unique',
                );
                $table->index(['unit_type', 'unit_id'], 'academic_unit_settings_unit_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_unit_settings');
    }
};
