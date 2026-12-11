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
        Schema::create('academic_student_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')
                ->constrained('academic_students')
                ->cascadeOnDelete();
            $table->foreignId('academic_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->string('status', 20)->default('active')->index();
            $table->unsignedTinyInteger('semester_credits')->default(0);
            $table->unsignedSmallInteger('total_credits')->default(0);
            $table->decimal('semester_gpa', 4, 2)->default(0.00);
            $table->decimal('cumulative_gpa', 4, 2)->default(0.00);
            $table->decimal('tuition_fee', 15, 2)->default(0.00);
            $table->string('feeder_financing_code', 10)->nullable();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_period_id'], 'academic_student_activities_student_period_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_student_activities');
    }
};
