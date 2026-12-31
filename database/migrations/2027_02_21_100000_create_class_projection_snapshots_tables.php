<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create persisted snapshot and item tables for SIM Akademik Proyeksi Kelas (/academic/proyeksikelas).
     */
    public function up(): void
    {
        if (! Schema::hasTable('class_projection_snapshots')) {
            Schema::create('class_projection_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('ref_academic_period_id');
                $table->string('curriculum_year', 10)->index('cps_curr_yr');
                $table->timestamp('computed_at');
                $table->unsignedBigInteger('computed_by')->nullable();
                $table->string('computed_by_name', 150)->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->json('prodi_readiness');
                $table->json('summary_payload');
                $table->timestamps();

                $table->unique(
                    ['ref_academic_period_id', 'curriculum_year'],
                    'cps_period_curr_unique',
                );
                $table->foreign('ref_academic_period_id', 'cps_ap_fk')
                    ->references('id')
                    ->on('ref_academic_periods')
                    ->cascadeOnDelete();
                $table->foreign('computed_by', 'cps_user_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('class_projection_items')) {
            Schema::create('class_projection_items', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('class_projection_snapshot_id');
                $table->unsignedBigInteger('course_id')->nullable();
                $table->string('course_code', 40);
                $table->string('course_name', 255);
                $table->boolean('is_mandatory')->default(true);
                $table->unsignedTinyInteger('semester')->default(1);
                $table->json('study_program_ids');
                $table->unsignedSmallInteger('study_program_count')->default(1);
                $table->unsignedInteger('student_count')->default(0);
                $table->string('student_breakdown_label', 100)->nullable();
                $table->unsignedInteger('krs_taken_count')->default(0);
                $table->string('krs_taken_breakdown_label', 100)->nullable();
                $table->unsignedInteger('retake_count')->default(0);
                $table->unsignedInteger('class_capacity')->default(0);
                $table->unsignedSmallInteger('class_count')->default(0);
                $table->unsignedSmallInteger('avg_capacity')->nullable();
                $table->unsignedSmallInteger('ideal_class_count')->nullable();
                $table->unsignedInteger('seat_shortage')->default(0);
                $table->unsignedSmallInteger('class_shortage')->default(0);
                $table->string('status', 20)->default('sufficient');
                $table->unsignedInteger('krs_ready_count')->default(0);
                $table->json('krs_issues');
                $table->string('class_names', 255)->nullable();
                $table->json('quota_by_prodi');
                $table->json('study_systems')->nullable();
                $table->json('cohort_years')->nullable();
                $table->timestamps();

                $table->index(
                    ['class_projection_snapshot_id', 'status'],
                    'cpi_snap_status_idx',
                );
                $table->foreign('class_projection_snapshot_id', 'cpi_snap_fk')
                    ->references('id')
                    ->on('class_projection_snapshots')
                    ->cascadeOnDelete();
                $table->foreign('course_id', 'cpi_course_fk')
                    ->references('id')
                    ->on('academic_courses')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the class projection snapshot tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_projection_items');
        Schema::dropIfExists('class_projection_snapshots');
    }
};
