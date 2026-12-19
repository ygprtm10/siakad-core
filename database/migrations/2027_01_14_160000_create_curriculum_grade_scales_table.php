<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create curriculum_grade_scales table for per-curriculum and per-effective-period
     * grading scales (Skala Nilai) inside SIM Akademik Kurikulum Prodi.
     */
    public function up(): void
    {
        if (! Schema::hasTable('curriculum_grade_scales')) {
            Schema::create('curriculum_grade_scales', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_curriculum_id')
                    ->constrained('study_program_curricula', indexName: 'cgs_curriculum_fk')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', indexName: 'cgs_period_fk')
                    ->restrictOnDelete();
                $table->string('grade', 10);
                $table->decimal('grade_point', 4, 2);
                $table->decimal('min_score', 5, 2);
                $table->decimal('max_score', 5, 2);
                $table->string('description', 150)->nullable();
                $table->boolean('is_default')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(
                    ['study_program_curriculum_id', 'ref_academic_period_id'],
                    'cgs_scope_idx',
                );
            });
        }
    }

    /**
     * Reverse the curriculum_grade_scales migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_grade_scales');
    }
};
