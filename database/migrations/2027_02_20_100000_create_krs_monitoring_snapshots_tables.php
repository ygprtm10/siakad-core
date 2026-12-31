<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create persisted snapshot tables for SIM Akademik Monitoring > Persiapan KRS.
     */
    public function up(): void
    {
        if (! Schema::hasTable('krs_monitoring_snapshots')) {
            Schema::create('krs_monitoring_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('ref_academic_period_id');
                $table->timestamp('computed_at');
                $table->unsignedBigInteger('computed_by')->nullable();
                $table->string('computed_by_name', 150)->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->unsignedInteger('total_prodi_count')->default(0);
                $table->unsignedInteger('ready_count')->default(0);
                $table->unsignedInteger('less_ready_count')->default(0);
                $table->unsignedInteger('not_ready_count')->default(0);
                $table->decimal('avg_readiness_score', 5, 2)->default(0.00);
                $table->json('summary_payload');
                $table->timestamps();

                $table->unique('ref_academic_period_id', 'kmsnap_ap_unique');
                $table->foreign('ref_academic_period_id', 'kmsnap_ap_fk')
                    ->references('id')
                    ->on('ref_academic_periods')
                    ->cascadeOnDelete();
                $table->foreign('computed_by', 'kmsnap_user_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('krs_monitoring_snapshot_items')) {
            Schema::create('krs_monitoring_snapshot_items', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('krs_monitoring_snapshot_id');
                $table->unsignedBigInteger('study_program_id');
                $table->json('row_metrics');
                $table->json('detail_payload');
                $table->timestamp('computed_at');
                $table->timestamps();

                $table->unique(
                    ['krs_monitoring_snapshot_id', 'study_program_id'],
                    'kmsi_snap_prodi_unique',
                );
                $table->foreign('krs_monitoring_snapshot_id', 'kmsi_snap_fk')
                    ->references('id')
                    ->on('krs_monitoring_snapshots')
                    ->cascadeOnDelete();
                $table->foreign('study_program_id', 'kmsi_prodi_fk')
                    ->references('id')
                    ->on('ref_study_programs')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the KRS preparation monitoring snapshot tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('krs_monitoring_snapshot_items');
        Schema::dropIfExists('krs_monitoring_snapshots');
    }
};
