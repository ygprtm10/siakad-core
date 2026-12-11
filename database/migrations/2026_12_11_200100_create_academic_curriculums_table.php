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
        Schema::create('academic_curriculums', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_program_id')
                ->constrained('ref_study_programs')
                ->restrictOnDelete();
            $table->foreignId('academic_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->unsignedSmallInteger('total_credits_required')->default(144);
            $table->unsignedSmallInteger('mandatory_credits')->default(120);
            $table->unsignedSmallInteger('elective_credits')->default(24);
            $table->boolean('is_active')->default(true)->index();
            $table->char('feeder_id', 36)->nullable()->unique();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();

            $table->index(['study_program_id', 'academic_period_id'], 'academic_curriculums_program_period_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_curriculums');
    }
};
