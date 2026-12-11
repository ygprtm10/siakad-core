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
        Schema::create('academic_curriculum_courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('curriculum_id')
                ->constrained('academic_curriculums')
                ->cascadeOnDelete();
            $table->foreignId('course_id')
                ->constrained('academic_courses')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('semester_number')->default(1);
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();

            $table->unique(['curriculum_id', 'course_id'], 'academic_curriculum_courses_unique');
            $table->index(['curriculum_id', 'semester_number'], 'academic_curriculum_courses_semester_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_curriculum_courses');
    }
};
