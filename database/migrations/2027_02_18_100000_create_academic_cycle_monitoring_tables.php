<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized snapshot tables for SIM Akademik Monitoring > Siklus Akademik.
     */
    public function up(): void
    {
        if (! Schema::hasTable('academic_cycle_snapshots')) {
            Schema::create('academic_cycle_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('ref_academic_period_id');
                $table->timestamp('computed_at');
                $table->unsignedBigInteger('computed_by')->nullable();
                $table->string('computed_by_name', 150)->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->date('semester_start_date')->nullable();
                $table->date('semester_end_date')->nullable();
                $table->string('pddikti_prev_period_name', 100)->nullable();
                $table->date('pddikti_close_date')->nullable();
                $table->unsignedInteger('pddikti_reported_count')->default(0);
                $table->unsignedInteger('pddikti_total_akm_count')->default(0);
                $table->json('pddikti_by_prodi')->nullable();
                $table->json('stage_summaries');
                $table->json('deadlines');
                $table->json('executive_summary');
                $table->json('top_issues');
                $table->timestamps();

                $table->unique('ref_academic_period_id', 'acs_ap_unique');
                $table->foreign('ref_academic_period_id', 'acs_ap_fk')
                    ->references('id')
                    ->on('ref_academic_periods')
                    ->cascadeOnDelete();
                $table->foreign('computed_by', 'acs_user_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('academic_cycle_prodi_results')) {
            Schema::create('academic_cycle_prodi_results', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('academic_cycle_snapshot_id');
                $table->unsignedBigInteger('study_program_id');
                $table->string('curriculum_status', 30);
                $table->unsignedTinyInteger('curriculum_score')->default(0);
                $table->string('krs_status', 30);
                $table->unsignedTinyInteger('krs_score')->default(0);
                $table->string('lecture_status', 30);
                $table->unsignedTinyInteger('lecture_score')->default(0);
                $table->string('grading_status', 30);
                $table->unsignedTinyInteger('grading_score')->default(0);
                $table->json('checkpoints');
                $table->timestamps();

                $table->unique(
                    ['academic_cycle_snapshot_id', 'study_program_id'],
                    'acpr_snap_prodi_unique',
                );
                $table->foreign('academic_cycle_snapshot_id', 'acpr_snap_fk')
                    ->references('id')
                    ->on('academic_cycle_snapshots')
                    ->cascadeOnDelete();
                $table->foreign('study_program_id', 'acpr_prodi_fk')
                    ->references('id')
                    ->on('ref_study_programs')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the academic cycle monitoring snapshot tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_cycle_prodi_results');
        Schema::dropIfExists('academic_cycle_snapshots');
    }
};
