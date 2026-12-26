<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend lecture_classes and lecture_class_enrollments with grade-lock
     * audit columns, and create normalized tables for FinalThesisStage, FinalThesisStageRule,
     * FinalThesisStageRuleItem, and FinalThesisStageRuleRequirement.
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards
     * and explicit short FK/index names under 64 characters.
     */
    public function up(): void
    {
        if (Schema::hasTable('lecture_classes')) {
            Schema::table('lecture_classes', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_classes', 'grade_locked_by')) {
                    $table->foreignId('grade_locked_by')
                        ->nullable()
                        ->constrained('users', 'id', 'lc_locked_by_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('lecture_classes', 'grade_locked_by_name')) {
                    $table->string('grade_locked_by_name', 150)->nullable();
                }
            });
        }

        if (Schema::hasTable('lecture_class_enrollments')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_class_enrollments', 'grade_lock_source')) {
                    $table->string('grade_lock_source', 30)->nullable();
                }

                if (! Schema::hasColumn('lecture_class_enrollments', 'grade_locked_by')) {
                    $table->foreignId('grade_locked_by')
                        ->nullable()
                        ->constrained('users', 'id', 'lce_locked_by_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('lecture_class_enrollments', 'grade_locked_by_name')) {
                    $table->string('grade_locked_by_name', 150)->nullable();
                }
            });
        }

        if (! Schema::hasTable('final_thesis_stages')) {
            Schema::create('final_thesis_stages', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique('name', 'fts_name_unique');
            });
        }

        if (! Schema::hasTable('final_thesis_stage_rules')) {
            Schema::create('final_thesis_stage_rules', function (Blueprint $table): void {
                $table->id();
                $table->string('unit_key', 60);
                $table->string('unit_label', 180);
                $table->string('thesis_type', 40)->default('skripsi');
                $table->foreignId('effective_period_id')
                    ->constrained('ref_academic_periods', 'id', 'ftsr_period_fk')
                    ->restrictOnDelete();
                $table->unsignedSmallInteger('stage_count')->default(0);
                $table->decimal('total_weight', 5, 2)->default(0.00);
                $table->timestamps();

                $table->unique(
                    ['unit_key', 'thesis_type', 'effective_period_id'],
                    'ftsr_unit_type_period_unique',
                );
            });
        }

        if (! Schema::hasTable('final_thesis_stage_rule_items')) {
            Schema::create('final_thesis_stage_rule_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_stage_rule_id')
                    ->constrained('final_thesis_stage_rules', 'id', 'ftsri_rule_fk')
                    ->cascadeOnDelete();
                $table->foreignId('final_thesis_stage_id')
                    ->constrained('final_thesis_stages', 'id', 'ftsri_stage_fk')
                    ->restrictOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->string('stage_type', 30)->default('without_exam');
                $table->decimal('weight', 5, 2)->nullable();
                $table->boolean('composition_configured')->default(false);
                $table->timestamps();

                $table->unique(
                    ['final_thesis_stage_rule_id', 'final_thesis_stage_id'],
                    'ftsri_rule_stage_unique',
                );
            });
        }

        if (! Schema::hasTable('final_thesis_stage_rule_requirements')) {
            Schema::create('final_thesis_stage_rule_requirements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_stage_rule_item_id')
                    ->constrained('final_thesis_stage_rule_items', 'id', 'ftsrr_item_fk')
                    ->cascadeOnDelete();
                $table->string('name', 255);
                $table->string('description', 255)->nullable();
                $table->string('requirement_type', 20)->default('no_upload');
                $table->unsignedSmallInteger('required_quantity')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(['final_thesis_stage_rule_item_id', 'sort_order'], 'ftsrr_item_sort_idx');
            });
        }
    }

    /**
     * Reverse the final thesis stages, stage rules, requirements, and lock-audit columns.
     */
    public function down(): void
    {
        Schema::dropIfExists('final_thesis_stage_rule_requirements');
        Schema::dropIfExists('final_thesis_stage_rule_items');
        Schema::dropIfExists('final_thesis_stage_rules');
        Schema::dropIfExists('final_thesis_stages');

        if (Schema::hasTable('lecture_class_enrollments')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                if (Schema::hasColumn('lecture_class_enrollments', 'grade_locked_by')) {
                    $table->dropForeign('lce_locked_by_fk');
                }

                $cols = array_values(array_filter(
                    ['grade_lock_source', 'grade_locked_by', 'grade_locked_by_name'],
                    static fn (string $col): bool => Schema::hasColumn('lecture_class_enrollments', $col),
                ));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('lecture_classes')) {
            Schema::table('lecture_classes', function (Blueprint $table): void {
                if (Schema::hasColumn('lecture_classes', 'grade_locked_by')) {
                    $table->dropForeign('lc_locked_by_fk');
                }

                $cols = array_values(array_filter(
                    ['grade_locked_by', 'grade_locked_by_name'],
                    static fn (string $col): bool => Schema::hasColumn('lecture_classes', $col),
                ));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
