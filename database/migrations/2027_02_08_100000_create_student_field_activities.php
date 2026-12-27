<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_field_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('academic_students')->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('academic_lecturers')->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('ref_academic_periods');
            $table->string('kind', 20);
            $table->string('title');
            $table->string('location');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('notes')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->index(['lecturer_id', 'period_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_field_activities');
    }
};
