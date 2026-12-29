<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively create and extend tables for:
     * 1. SIM Akademik Perkuliahan > Kuesioner
     *    - edom_categories
     *    - questionnaire_questions (additively extended with education_level_id, edom_category_id, is_essay)
     *    - questionnaire_answers
     * 2. SIM Akademik Perkuliahan > Data Wisuda > Periode Wisuda
     *    - graduation_periods
     *    - graduation_period_yudisium_period
     *    - graduation_groups
     */
    public function up(): void
    {
        if (! Schema::hasTable('edom_categories')) {
            Schema::create('edom_categories', function (Blueprint $table): void {
                $table->id();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->string('name', 150)->unique('edom_cat_name_uq');
                $table->timestamps();

                $table->index(['sort_order', 'id'], 'edom_cat_sort_idx');
            });
        }

        if (! Schema::hasTable('questionnaire_questions')) {
            Schema::create('questionnaire_questions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'qq_ap_fk')
                    ->restrictOnDelete();
                $table->foreignId('education_level_id')
                    ->nullable()
                    ->constrained('ref_university_education_levels', 'id', 'qq_lvl_fk')
                    ->restrictOnDelete();
                $table->foreignId('edom_category_id')
                    ->nullable()
                    ->constrained('edom_categories', 'id', 'qq_cat_fk')
                    ->nullOnDelete();
                $table->string('category', 60)->nullable();
                $table->string('question_type', 20)->default('scale');
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->text('question_text');
                $table->boolean('is_essay')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(
                    ['ref_academic_period_id', 'education_level_id', 'sort_order'],
                    'qq_period_lvl_idx',
                );
            });
        } else {
            $addedEducationLevel = false;

            Schema::table('questionnaire_questions', function (Blueprint $table) use (&$addedEducationLevel): void {
                if (! Schema::hasColumn('questionnaire_questions', 'education_level_id')) {
                    $table->foreignId('education_level_id')
                        ->nullable()
                        ->constrained('ref_university_education_levels', 'id', 'qq_lvl_fk')
                        ->restrictOnDelete();
                    $addedEducationLevel = true;
                }

                if (! Schema::hasColumn('questionnaire_questions', 'edom_category_id')) {
                    $table->foreignId('edom_category_id')
                        ->nullable()
                        ->constrained('edom_categories', 'id', 'qq_cat_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('questionnaire_questions', 'is_essay')) {
                    $table->boolean('is_essay')->default(false);
                }
            });

            if ($addedEducationLevel) {
                Schema::table('questionnaire_questions', function (Blueprint $table): void {
                    $table->index(
                        ['ref_academic_period_id', 'education_level_id', 'sort_order'],
                        'qq_period_lvl_idx',
                    );
                });
            }
        }

        if (! Schema::hasTable('questionnaire_answers')) {
            Schema::create('questionnaire_answers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'qa_ap_fk')
                    ->restrictOnDelete();
                $table->foreignId('education_level_id')
                    ->constrained('ref_university_education_levels', 'id', 'qa_lvl_fk')
                    ->restrictOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->string('label', 150);
                $table->unsignedSmallInteger('score')->default(1);
                $table->timestamps();

                $table->index(
                    ['ref_academic_period_id', 'education_level_id', 'sort_order'],
                    'qa_period_lvl_idx',
                );
            });
        }

        if (! Schema::hasTable('graduation_periods')) {
            Schema::create('graduation_periods', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150);
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'gp_ap_fk')
                    ->restrictOnDelete();
                $table->timestamps();

                $table->index(['ref_academic_period_id'], 'gp_period_idx');
            });
        }

        if (! Schema::hasTable('graduation_period_yudisium_period')) {
            Schema::create('graduation_period_yudisium_period', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('graduation_period_id')
                    ->constrained('graduation_periods', 'id', 'gpyp_gp_fk')
                    ->cascadeOnDelete();
                $table->foreignId('yudisium_period_id')
                    ->constrained('yudisium_periods', 'id', 'gpyp_yp_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['graduation_period_id', 'yudisium_period_id'],
                    'gpyp_unique',
                );
            });
        }

        if (! Schema::hasTable('graduation_groups')) {
            Schema::create('graduation_groups', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('graduation_period_id')
                    ->constrained('graduation_periods', 'id', 'gg_gp_fk')
                    ->cascadeOnDelete();
                $table->string('name', 150);
                $table->date('ceremony_date')->nullable();
                $table->string('venue', 255)->nullable();
                $table->string('start_time', 5)->nullable();
                $table->string('end_time', 5)->nullable();
                $table->unsignedInteger('quota')->default(0);
                $table->unsignedInteger('participants_count')->default(0);
                $table->timestamps();

                $table->index(['graduation_period_id'], 'gg_gp_idx');
            });
        }
    }

    /**
     * Reverse additive questionnaire master and graduation period tables safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('graduation_groups');
        Schema::dropIfExists('graduation_period_yudisium_period');
        Schema::dropIfExists('graduation_periods');
        Schema::dropIfExists('questionnaire_answers');

        if (Schema::hasTable('questionnaire_questions')) {
            Schema::table('questionnaire_questions', function (Blueprint $table): void {
                if (Schema::hasColumn('questionnaire_questions', 'edom_category_id')) {
                    $table->dropConstrainedForeignId('edom_category_id');
                }

                if (Schema::hasColumn('questionnaire_questions', 'education_level_id')) {
                    $table->dropIndex('qq_period_lvl_idx');
                    $table->dropConstrainedForeignId('education_level_id');
                }

                if (Schema::hasColumn('questionnaire_questions', 'is_essay')) {
                    $table->dropColumn('is_essay');
                }
            });
        }

        Schema::dropIfExists('edom_categories');
    }
};
