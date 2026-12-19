<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create curriculum_level_evaluation_rules table for Tahun Kurikulum > Ketentuan Akademik >
     * Aturan Evaluasi (SQLite + MySQL compatible, explicit short FK and index names under 64 chars).
     */
    public function up(): void
    {
        if (! Schema::hasTable('curriculum_level_evaluation_rules')) {
            Schema::create('curriculum_level_evaluation_rules', function (Blueprint $table): void {
                $table->id();
                $table->string('curriculum_year', 10);
                $table->foreignId('education_level_id')
                    ->constrained('ref_university_education_levels', 'id', 'cler_edu_level_fk')
                    ->restrictOnDelete();
                $table->unsignedTinyInteger('semester');
                $table->unsignedSmallInteger('min_total_credits');
                $table->decimal('min_gpa', 4, 2);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(
                    ['curriculum_year', 'education_level_id', 'semester'],
                    'cler_scope_semester_unique',
                );
            });
        }
    }

    /**
     * Reverse the curriculum_level_evaluation_rules table safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_level_evaluation_rules');
    }
};
