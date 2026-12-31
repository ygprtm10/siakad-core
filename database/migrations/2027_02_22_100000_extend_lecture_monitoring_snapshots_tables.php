<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend lecture_monitoring_snapshots with period-snapshot metadata
     * and create lecture_monitoring_prodi_items & lecture_monitoring_lecturer_items.
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards
     * and explicit short FK/index names under 64 characters.
     */
    public function up(): void
    {
        if (! Schema::hasTable('lecture_monitoring_snapshots')) {
            Schema::create('lecture_monitoring_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'lms_ap_fk')
                    ->cascadeOnDelete();
                $table->string('unit_key', 60)->default('university:0');
                $table->string('curriculum_year', 10)->nullable();
                $table->foreignId('lecture_system_id')
                    ->nullable()
                    ->constrained('ref_learning_systems', 'id', 'lms_system_fk')
                    ->nullOnDelete();
                $table->boolean('is_period_snapshot')->default(false);
                $table->json('summary_payload');
                $table->foreignId('refreshed_by')
                    ->nullable()
                    ->constrained('users', 'id', 'lms_user_fk')
                    ->nullOnDelete();
                $table->timestamp('refreshed_at')->nullable();
                $table->timestamp('computed_at')->nullable();
                $table->foreignId('computed_by')
                    ->nullable()
                    ->constrained('users', 'id', 'lms_comp_user_fk')
                    ->nullOnDelete();
                $table->string('computed_by_name', 150)->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->timestamps();

                $table->index(['ref_academic_period_id', 'is_period_snapshot'], 'lms_ap_period_idx');
            });
        } else {
            Schema::table('lecture_monitoring_snapshots', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_monitoring_snapshots', 'is_period_snapshot')) {
                    $table->boolean('is_period_snapshot')->default(false)->after('lecture_system_id');
                }

                if (! Schema::hasColumn('lecture_monitoring_snapshots', 'computed_at')) {
                    $table->timestamp('computed_at')->nullable()->after('refreshed_at');
                }

                if (! Schema::hasColumn('lecture_monitoring_snapshots', 'computed_by')) {
                    $table->foreignId('computed_by')
                        ->nullable()
                        ->after('computed_at')
                        ->constrained('users', 'id', 'lms_comp_user_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('lecture_monitoring_snapshots', 'computed_by_name')) {
                    $table->string('computed_by_name', 150)->nullable()->after('computed_by');
                }

                if (! Schema::hasColumn('lecture_monitoring_snapshots', 'duration_ms')) {
                    $table->unsignedInteger('duration_ms')->default(0)->after('computed_by_name');
                }
            });
        }

        if (! Schema::hasTable('lecture_monitoring_prodi_items')) {
            Schema::create('lecture_monitoring_prodi_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_monitoring_snapshot_id')
                    ->constrained('lecture_monitoring_snapshots', 'id', 'lmpi_snap_fk')
                    ->cascadeOnDelete();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs', 'id', 'lmpi_prodi_fk')
                    ->cascadeOnDelete();
                $table->json('lecture_metrics');
                $table->json('grading_metrics');
                $table->timestamp('computed_at');
                $table->timestamps();

                $table->unique(
                    ['lecture_monitoring_snapshot_id', 'study_program_id'],
                    'lmpi_snap_prodi_unique',
                );
            });
        }

        if (! Schema::hasTable('lecture_monitoring_lecturer_items')) {
            Schema::create('lecture_monitoring_lecturer_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_monitoring_snapshot_id')
                    ->constrained('lecture_monitoring_snapshots', 'id', 'lmli_snap_fk')
                    ->cascadeOnDelete();
                $table->unsignedBigInteger('employee_id')->nullable()->index('lmli_emp_idx');
                $table->foreignId('study_program_id')
                    ->nullable()
                    ->constrained('ref_study_programs', 'id', 'lmli_prodi_fk')
                    ->nullOnDelete();
                $table->string('lecturer_name', 180);
                $table->json('metrics');
                $table->timestamp('computed_at');
                $table->timestamps();

                $table->index(
                    ['lecture_monitoring_snapshot_id', 'study_program_id'],
                    'lmli_snap_prodi_idx',
                );
            });
        }
    }

    /**
     * Reverse additive snapshot item tables and added metadata columns.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecture_monitoring_lecturer_items');
        Schema::dropIfExists('lecture_monitoring_prodi_items');

        if (Schema::hasTable('lecture_monitoring_snapshots')) {
            $columns = [];
            foreach (['is_period_snapshot', 'computed_at', 'computed_by', 'computed_by_name', 'duration_ms'] as $col) {
                if (Schema::hasColumn('lecture_monitoring_snapshots', $col)) {
                    $columns[] = $col;
                }
            }

            if ($columns !== []) {
                Schema::table('lecture_monitoring_snapshots', function (Blueprint $table) use ($columns): void {
                    if (in_array('computed_by', $columns, true)) {
                        try {
                            $table->dropForeign('lms_comp_user_fk');
                        } catch (\Throwable) {
                            // SQLite handles column drops without explicit named foreign constraints
                        }
                    }

                    $table->dropColumn($columns);
                });
            }
        }
    }
};
