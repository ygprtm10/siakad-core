<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive normalized tables for SIM Akademik Perkuliahan > Proposal Tugas Akhir:
     * - thesis_proposal_grade_components (powers Nilai Ujian, Nilai Akhir & future Unsur/Komposisi Nilai)
     * - thesis_proposal_scores (unified examiner exam scores + supervisor final scores)
     * - thesis_proposal_stage_rule_items (ordered stages per Aturan Tahap dan Syarat Ujian Proposal rule)
     * - thesis_proposal_stage_rule_requirements (per-stage requirements for Tambah Syarat modal)
     */
    public function up(): void
    {
        if (! Schema::hasTable('thesis_proposal_grade_components')) {
            Schema::create('thesis_proposal_grade_components', function (Blueprint $table): void {
                $table->id();
                $table->string('thesis_type', 40)->default('skripsi');
                $table->string('code', 30)->nullable();
                $table->string('name', 150);
                $table->decimal('weight', 5, 2)->default(0.00);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['thesis_type', 'sort_order'], 'tpgc_type_order_idx');
            });
        }

        if (! Schema::hasTable('thesis_proposal_scores')) {
            Schema::create('thesis_proposal_scores', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_id')
                    ->constrained('thesis_proposals', 'id', 'tpsc_proposal_fk')
                    ->cascadeOnDelete();
                $table->foreignId('thesis_proposal_exam_id')
                    ->nullable()
                    ->constrained('thesis_proposal_exams', 'id', 'tpsc_exam_fk')
                    ->cascadeOnDelete();
                $table->string('scorer_role', 20);
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'tpsc_emp_fk')
                    ->cascadeOnDelete();
                $table->foreignId('thesis_proposal_grade_component_id')
                    ->constrained('thesis_proposal_grade_components', 'id', 'tpsc_comp_fk')
                    ->cascadeOnDelete();
                $table->decimal('score', 5, 2)->nullable();
                $table->timestamps();

                $table->unique(
                    [
                        'thesis_proposal_id',
                        'thesis_proposal_exam_id',
                        'scorer_role',
                        'employee_id',
                        'thesis_proposal_grade_component_id',
                    ],
                    'tpsc_unique_entry',
                );
            });
        }

        if (! Schema::hasTable('thesis_proposal_stage_rule_items')) {
            Schema::create('thesis_proposal_stage_rule_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_stage_rule_id')
                    ->constrained('thesis_proposal_stage_rules', 'id', 'tpsri_rule_fk')
                    ->cascadeOnDelete();
                $table->foreignId('thesis_proposal_stage_id')
                    ->constrained('thesis_proposal_stages', 'id', 'tpsri_stage_fk')
                    ->restrictOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->string('stage_type', 30)->default('without_exam');
                $table->timestamps();

                $table->unique(
                    ['thesis_proposal_stage_rule_id', 'thesis_proposal_stage_id'],
                    'tpsri_rule_stage_unique',
                );
            });
        }

        if (! Schema::hasTable('thesis_proposal_stage_rule_requirements')) {
            Schema::create('thesis_proposal_stage_rule_requirements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_stage_rule_item_id')
                    ->constrained('thesis_proposal_stage_rule_items', 'id', 'tpsrr_item_fk')
                    ->cascadeOnDelete();
                $table->string('name', 255);
                $table->string('description', 255)->nullable();
                $table->string('requirement_type', 20)->default('upload_file');
                $table->unsignedSmallInteger('physical_quantity')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(
                    ['thesis_proposal_stage_rule_item_id', 'sort_order'],
                    'tpsrr_item_sort_idx',
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('thesis_proposal_stage_rule_requirements');
        Schema::dropIfExists('thesis_proposal_stage_rule_items');
        Schema::dropIfExists('thesis_proposal_scores');
        Schema::dropIfExists('thesis_proposal_grade_components');
    }
};
