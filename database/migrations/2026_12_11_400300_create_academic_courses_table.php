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
        Schema::create('academic_courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_program_id')
                ->constrained('ref_study_programs')
                ->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 150);
            $table->unsignedTinyInteger('theory_credits')->default(0);
            $table->unsignedTinyInteger('practice_credits')->default(0);
            $table->unsignedTinyInteger('total_credits')->default(0);
            $table->string('course_type', 20)->default('mandatory')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->char('feeder_id', 36)->nullable()->unique();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['study_program_id', 'code'], 'academic_courses_program_code_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_courses');
    }
};
