<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend study_program_curriculum_courses and study_program_curriculum_course_prerequisites
     * additively, and create study_program_curriculum_course_concentrations pivot table for
     * the dedicated Mata Kuliah Kurikulum detail page (ViewCurriculumCourse).
     */
    public function up(): void
    {
        if (Schema::hasTable('study_program_curriculum_courses')) {
            Schema::table('study_program_curriculum_courses', function (Blueprint $table): void {
                if (! Schema::hasColumn('study_program_curriculum_courses', 'topic')) {
                    $table->text('topic')->nullable()->after('is_package');
                }

                if (! Schema::hasColumn('study_program_curriculum_courses', 'basic_competency')) {
                    $table->text('basic_competency')->nullable()->after('topic');
                }

                if (! Schema::hasColumn('study_program_curriculum_courses', 'min_credits')) {
                    $table->unsignedSmallInteger('min_credits')->nullable()->after('basic_competency');
                }
            });
        }

        if (Schema::hasTable('study_program_curriculum_course_prerequisites')) {
            Schema::table('study_program_curriculum_course_prerequisites', function (Blueprint $table): void {
                if (! Schema::hasColumn('study_program_curriculum_course_prerequisites', 'requirement_type')) {
                    $table->string('requirement_type', 30)->default('passed')->after('prerequisite_course_id');
                }

                if (! Schema::hasColumn('study_program_curriculum_course_prerequisites', 'min_grade')) {
                    $table->string('min_grade', 5)->nullable()->after('requirement_type');
                }
            });
        }

        if (! Schema::hasTable('study_program_curriculum_course_concentrations')) {
            Schema::create('study_program_curriculum_course_concentrations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_curriculum_course_id')
                    ->constrained('study_program_curriculum_courses', indexName: 'spcc_conc_course_fk')
                    ->cascadeOnDelete();
                $table->foreignId('concentration_id')
                    ->constrained('ref_study_concentrations', indexName: 'spcc_conc_ref_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['study_program_curriculum_course_id', 'concentration_id'],
                    'spcc_conc_unique',
                );
            });
        }
    }

    /**
     * Reverse the additive detail columns and concentration pivot table safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('study_program_curriculum_course_concentrations');

        if (Schema::hasTable('study_program_curriculum_course_prerequisites')) {
            Schema::table('study_program_curriculum_course_prerequisites', function (Blueprint $table): void {
                $dropColumns = [];

                if (Schema::hasColumn('study_program_curriculum_course_prerequisites', 'min_grade')) {
                    $dropColumns[] = 'min_grade';
                }

                if (Schema::hasColumn('study_program_curriculum_course_prerequisites', 'requirement_type')) {
                    $dropColumns[] = 'requirement_type';
                }

                if ($dropColumns !== []) {
                    $table->dropColumn($dropColumns);
                }
            });
        }

        if (Schema::hasTable('study_program_curriculum_courses')) {
            Schema::table('study_program_curriculum_courses', function (Blueprint $table): void {
                $dropColumns = [];

                if (Schema::hasColumn('study_program_curriculum_courses', 'min_credits')) {
                    $dropColumns[] = 'min_credits';
                }

                if (Schema::hasColumn('study_program_curriculum_courses', 'basic_competency')) {
                    $dropColumns[] = 'basic_competency';
                }

                if (Schema::hasColumn('study_program_curriculum_courses', 'topic')) {
                    $dropColumns[] = 'topic';
                }

                if ($dropColumns !== []) {
                    $table->dropColumn($dropColumns);
                }
            });
        }
    }
};
