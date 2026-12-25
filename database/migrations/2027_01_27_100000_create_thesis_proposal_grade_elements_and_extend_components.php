<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive thesis_proposal_grade_elements (Unsur Nilai Proposal) table
     * and extend thesis_proposal_grade_components (Komposisi Nilai Proposal) with
     * education_level_id & thesis_proposal_grade_element_id foreign keys.
     */
    public function up(): void
    {
        if (! Schema::hasTable('thesis_proposal_grade_elements')) {
            Schema::create('thesis_proposal_grade_elements', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique('tpge_code_unique');
                $table->string('name', 150);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('thesis_proposal_grade_components')) {
            $needsEducationLevel = ! Schema::hasColumn('thesis_proposal_grade_components', 'education_level_id');
            $needsGradeElement = ! Schema::hasColumn('thesis_proposal_grade_components', 'thesis_proposal_grade_element_id');

            if ($needsEducationLevel || $needsGradeElement) {
                Schema::table('thesis_proposal_grade_components', function (Blueprint $table) use ($needsEducationLevel, $needsGradeElement): void {
                    if ($needsEducationLevel) {
                        $table->foreignId('education_level_id')
                            ->nullable()
                            ->after('id')
                            ->constrained('ref_education_levels', 'id', 'tpgc_edulvl_fk')
                            ->nullOnDelete();
                    }

                    if ($needsGradeElement) {
                        $table->foreignId('thesis_proposal_grade_element_id')
                            ->nullable()
                            ->after('education_level_id')
                            ->constrained('thesis_proposal_grade_elements', 'id', 'tpgc_elem_fk')
                            ->nullOnDelete();
                    }

                    $table->index(
                        ['education_level_id', 'thesis_proposal_grade_element_id'],
                        'tpgc_lvl_elem_idx',
                    );
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('thesis_proposal_grade_components')) {
            $hasEducationLevel = Schema::hasColumn('thesis_proposal_grade_components', 'education_level_id');
            $hasGradeElement = Schema::hasColumn('thesis_proposal_grade_components', 'thesis_proposal_grade_element_id');

            if ($hasEducationLevel || $hasGradeElement) {
                Schema::table('thesis_proposal_grade_components', function (Blueprint $table) use ($hasEducationLevel, $hasGradeElement): void {
                    if ($hasEducationLevel && $hasGradeElement) {
                        $table->dropIndex('tpgc_lvl_elem_idx');
                    }

                    if ($hasGradeElement) {
                        $table->dropForeign('tpgc_elem_fk');
                        $table->dropColumn('thesis_proposal_grade_element_id');
                    }

                    if ($hasEducationLevel) {
                        $table->dropForeign('tpgc_edulvl_fk');
                        $table->dropColumn('education_level_id');
                    }
                });
            }
        }

        Schema::dropIfExists('thesis_proposal_grade_elements');
    }
};
