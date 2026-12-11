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
        Schema::create('academic_class_meetings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_class_id')
                ->constrained('academic_course_classes')
                ->cascadeOnDelete();
            $table->foreignId('lecturer_id')
                ->nullable()
                ->constrained('academic_lecturers')
                ->nullOnDelete();
            $table->unsignedTinyInteger('meeting_number');
            $table->date('meeting_date');
            $table->string('topic', 255);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['course_class_id', 'meeting_number'], 'academic_class_meetings_class_number_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_class_meetings');
    }
};
