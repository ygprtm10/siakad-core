<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create curriculum_course_equivalencies table supporting 1-to-many / many-to-many
     * course equivalency mappings (Ekivalensi Mata Kuliah) per target curriculum and
     * source curriculum year inside SIM Akademik Kurikulum Prodi.
     */
    public function up(): void
    {
        if (! Schema::hasTable('curriculum_course_equivalencies')) {
            Schema::create('curriculum_course_equivalencies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_curriculum_id')
                    ->constrained('study_program_curricula', indexName: 'cce_curriculum_fk')
                    ->cascadeOnDelete();
                $table->string('source_curriculum_year', 10);
                $table->foreignId('target_course_id')
                    ->constrained('academic_courses', indexName: 'cce_target_course_fk')
                    ->cascadeOnDelete();
                $table->foreignId('source_course_id')
                    ->constrained('academic_courses', indexName: 'cce_source_course_fk')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(
                    [
                        'study_program_curriculum_id',
                        'source_curriculum_year',
                        'target_course_id',
                        'source_course_id',
                    ],
                    'cce_unique_mapping',
                );

                $table->index(
                    ['study_program_curriculum_id', 'source_curriculum_year'],
                    'cce_lookup_idx',
                );
            });
        }
    }

    /**
     * Reverse the curriculum_course_equivalencies migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_course_equivalencies');
    }
};
