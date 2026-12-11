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
        Schema::create('academic_evaluation_responses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->foreignId('student_id')
                ->constrained('academic_students')
                ->cascadeOnDelete();
            $table->foreignId('course_class_id')
                ->constrained('academic_course_classes')
                ->cascadeOnDelete();
            $table->foreignId('lecturer_id')
                ->nullable()
                ->constrained('academic_lecturers')
                ->nullOnDelete();
            $table->json('answers');
            $table->decimal('average_score', 4, 2)->default(0.00);
            $table->text('comment')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(
                ['academic_period_id', 'student_id', 'course_class_id'],
                'academic_evaluation_responses_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_evaluation_responses');
    }
};
