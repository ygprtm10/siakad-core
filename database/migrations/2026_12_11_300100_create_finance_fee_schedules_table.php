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
        Schema::create('finance_fee_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fee_type_id')
                ->constrained('finance_fee_types')
                ->restrictOnDelete();
            $table->foreignId('study_program_id')
                ->constrained('ref_study_programs')
                ->restrictOnDelete();
            $table->foreignId('academic_period_id')
                ->nullable()
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('cohort_year');
            $table->decimal('amount', 15, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(
                ['study_program_id', 'cohort_year', 'fee_type_id', 'academic_period_id'],
                'finance_fee_schedules_lookup_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance_fee_schedules');
    }
};
