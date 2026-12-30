<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized snapshot tables for SIM Akademik Monitoring > Kurikulum OBE.
     */
    public function up(): void
    {
        if (! Schema::hasTable('curriculum_obe_snapshots')) {
            Schema::create('curriculum_obe_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->timestamp('computed_at');
                $table->unsignedBigInteger('computed_by')->nullable();
                $table->string('computed_by_name', 150)->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->unsignedInteger('total_curricula')->default(0);
                $table->unsignedInteger('obe_curricula_count')->default(0);
                $table->unsignedInteger('non_obe_curricula_count')->default(0);
                $table->unsignedInteger('obe_prodi_count')->default(0);
                $table->unsignedInteger('total_prodi_count')->default(0);
                $table->unsignedInteger('prodi_without_curriculum_count')->default(0);
                $table->decimal('avg_readiness_score', 5, 2)->default(0.00);
                $table->json('summary_payload');
                $table->timestamps();

                $table->foreign('computed_by', 'cobs_user_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('curriculum_obe_snapshot_items')) {
            Schema::create('curriculum_obe_snapshot_items', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('curriculum_obe_snapshot_id');
                $table->unsignedBigInteger('study_program_curriculum_id');
                $table->json('row_metrics');
                $table->json('grade_distribution')->nullable();
                $table->timestamp('computed_at');
                $table->timestamps();

                $table->unique(
                    ['curriculum_obe_snapshot_id', 'study_program_curriculum_id'],
                    'cobsi_snap_curr_unique',
                );
                $table->foreign('curriculum_obe_snapshot_id', 'cobsi_snap_fk')
                    ->references('id')
                    ->on('curriculum_obe_snapshots')
                    ->cascadeOnDelete();
                $table->foreign('study_program_curriculum_id', 'cobsi_curr_fk')
                    ->references('id')
                    ->on('study_program_curricula')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the OBE curriculum monitoring snapshot tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_obe_snapshot_items');
        Schema::dropIfExists('curriculum_obe_snapshots');
    }
};
