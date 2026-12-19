<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized course_learning_plans and course_learning_plan_cpmks tables
     * for Perkuliahan > Manajemen Kurikulum > Mata Kuliah > Rencana Pembelajaran.
     */
    public function up(): void
    {
        if (! Schema::hasTable('course_learning_plans')) {
            Schema::create('course_learning_plans', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('course_id')
                    ->constrained('academic_courses')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('session_number');
                $table->foreignId('meeting_type_id')
                    ->constrained('ref_meeting_types')
                    ->restrictOnDelete();
                $table->longText('material_id');
                $table->longText('material_en')->nullable();
                $table->longText('assessment_indicator')->nullable();
                $table->longText('assessment_criteria')->nullable();
                $table->longText('offline_method')->nullable();
                $table->longText('online_method')->nullable();
                $table->decimal('assessment_weight', 5, 2)->nullable();
                $table->timestamps();

                $table->unique(
                    ['course_id', 'session_number'],
                    'course_learning_plans_course_session_unique',
                );
            });
        }

        if (! Schema::hasTable('course_learning_plan_cpmks')) {
            Schema::create('course_learning_plan_cpmks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('course_learning_plan_id')
                    ->constrained('course_learning_plans')
                    ->cascadeOnDelete();
                $table->foreignId('course_cpmk_id')
                    ->constrained('course_cpmks')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['course_learning_plan_id', 'course_cpmk_id'],
                    'course_lp_cpmks_plan_cpmk_unique',
                );
            });
        }
    }

    /**
     * Reverse the course learning plan tables safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_learning_plan_cpmks');
        Schema::dropIfExists('course_learning_plans');
    }
};
