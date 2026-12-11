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
        Schema::create('academic_course_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->foreignId('study_program_id')
                ->constrained('ref_study_programs')
                ->restrictOnDelete();
            $table->foreignId('course_id')
                ->constrained('academic_courses')
                ->restrictOnDelete();
            $table->foreignId('room_id')
                ->nullable()
                ->constrained('academic_rooms')
                ->nullOnDelete();
            $table->string('name', 50);
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->unsignedTinyInteger('day_of_week')->nullable()->index();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->json('grade_weights')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->char('feeder_id', 36)->nullable()->unique();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['academic_period_id', 'course_id', 'name'], 'academic_course_classes_period_course_name_unique');
            $table->index(['academic_period_id', 'study_program_id'], 'academic_course_classes_period_program_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_course_classes');
    }
};
