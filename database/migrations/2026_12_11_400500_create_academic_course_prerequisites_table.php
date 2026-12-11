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
        Schema::create('academic_course_prerequisites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')
                ->constrained('academic_courses')
                ->cascadeOnDelete();
            $table->foreignId('prerequisite_course_id')
                ->constrained('academic_courses')
                ->cascadeOnDelete();
            $table->decimal('min_grade_point', 4, 2)->default(2.00);
            $table->timestamps();

            $table->unique(['course_id', 'prerequisite_course_id'], 'academic_course_prerequisites_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_course_prerequisites');
    }
};
