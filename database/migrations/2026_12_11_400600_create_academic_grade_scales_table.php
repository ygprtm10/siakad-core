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
        Schema::create('academic_grade_scales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_program_id')
                ->nullable()
                ->constrained('ref_study_programs')
                ->cascadeOnDelete();
            $table->decimal('min_score', 5, 2);
            $table->decimal('max_score', 5, 2);
            $table->string('grade_letter', 5);
            $table->decimal('grade_point', 4, 2);
            $table->boolean('is_passing')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['study_program_id', 'min_score', 'max_score'], 'academic_grade_scales_lookup_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_grade_scales');
    }
};
