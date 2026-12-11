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
        Schema::create('academic_study_plan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_plan_id')
                ->constrained('academic_study_plans')
                ->cascadeOnDelete();
            $table->foreignId('course_class_id')
                ->constrained('academic_course_classes')
                ->restrictOnDelete();
            $table->foreignId('course_id')
                ->constrained('academic_courses')
                ->restrictOnDelete();
            $table->unsignedTinyInteger('credits')->default(0);
            $table->decimal('attendance_score', 5, 2)->nullable();
            $table->decimal('assignment_score', 5, 2)->nullable();
            $table->decimal('midterm_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->decimal('numeric_score', 5, 2)->nullable();
            $table->string('grade_letter', 5)->nullable();
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->boolean('is_passing')->nullable();
            $table->boolean('is_grade_locked')->default(false)->index();
            $table->timestamp('grade_locked_at')->nullable();
            $table->foreignId('grade_locked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('feeder_enrollment_synced_at')->nullable();
            $table->timestamp('feeder_grade_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['study_plan_id', 'course_class_id'], 'academic_study_plan_items_plan_class_unique');
            $table->unique(['study_plan_id', 'course_id'], 'academic_study_plan_items_plan_course_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_study_plan_items');
    }
};
