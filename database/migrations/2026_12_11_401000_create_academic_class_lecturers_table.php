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
        Schema::create('academic_class_lecturers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_class_id')
                ->constrained('academic_course_classes')
                ->cascadeOnDelete();
            $table->foreignId('lecturer_id')
                ->constrained('academic_lecturers')
                ->cascadeOnDelete();
            $table->boolean('is_primary')->default(true);
            $table->decimal('credit_allocation', 4, 2)->default(0.00);
            $table->unsignedTinyInteger('planned_meetings')->default(16);
            $table->unsignedTinyInteger('actual_meetings')->default(0);
            $table->char('feeder_id', 36)->nullable()->unique();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['course_class_id', 'lecturer_id'], 'academic_class_lecturers_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_class_lecturers');
    }
};
