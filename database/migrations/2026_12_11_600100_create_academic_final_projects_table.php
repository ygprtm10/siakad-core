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
        Schema::create('academic_final_projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')
                ->constrained('academic_students')
                ->cascadeOnDelete();
            $table->foreignId('academic_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->string('title', 500);
            $table->text('abstract')->nullable();
            $table->foreignId('first_supervisor_id')
                ->nullable()
                ->constrained('academic_lecturers')
                ->nullOnDelete();
            $table->foreignId('second_supervisor_id')
                ->nullable()
                ->constrained('academic_lecturers')
                ->nullOnDelete();
            $table->foreignId('first_examiner_id')
                ->nullable()
                ->constrained('academic_lecturers')
                ->nullOnDelete();
            $table->foreignId('second_examiner_id')
                ->nullable()
                ->constrained('academic_lecturers')
                ->nullOnDelete();
            $table->date('defense_date')->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('grade_letter', 5)->nullable();
            $table->decimal('grade_point', 3, 2)->nullable();
            $table->boolean('is_passing')->default(false);
            $table->string('status', 25)->default('proposed')->index();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->char('feeder_activity_id', 36)->nullable()->index();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_final_projects');
    }
};
