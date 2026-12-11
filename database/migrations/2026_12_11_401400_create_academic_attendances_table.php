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
        Schema::create('academic_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_meeting_id')
                ->constrained('academic_class_meetings')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained('academic_students')
                ->cascadeOnDelete();
            $table->string('status', 20)->default('present')->index();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['class_meeting_id', 'student_id'], 'academic_attendances_meeting_student_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_attendances');
    }
};
