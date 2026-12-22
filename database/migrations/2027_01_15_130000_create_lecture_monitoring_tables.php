<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend lecture_class_sessions with completion source and attendance
     * monitoring flags, and create lecture_monitoring_snapshots for cached scope snapshots.
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards
     * and explicit short FK and index names under 64 chars.
     */
    public function up(): void
    {
        if (Schema::hasTable('lecture_class_sessions')) {
            Schema::table('lecture_class_sessions', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_class_sessions', 'completion_source')) {
                    $table->string('completion_source', 30)->nullable()->after('status');
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'has_attendance')) {
                    $table->boolean('has_attendance')->default(false)->after('completion_source');
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'is_attendance_on_time')) {
                    $table->boolean('is_attendance_on_time')->default(false)->after('has_attendance');
                }
            });
        }

        if (! Schema::hasTable('lecture_monitoring_snapshots')) {
            Schema::create('lecture_monitoring_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'lms_period_fk')
                    ->cascadeOnDelete();
                $table->string('unit_key', 60);
                $table->string('curriculum_year', 10)->nullable();
                $table->foreignId('lecture_system_id')
                    ->nullable()
                    ->constrained('ref_learning_systems', 'id', 'lms_system_fk')
                    ->nullOnDelete();
                $table->json('summary_payload');
                $table->foreignId('refreshed_by')
                    ->nullable()
                    ->constrained('users', 'id', 'lms_user_fk')
                    ->nullOnDelete();
                $table->timestamp('refreshed_at');
                $table->timestamps();

                $table->index(
                    ['ref_academic_period_id', 'unit_key', 'curriculum_year', 'lecture_system_id'],
                    'lms_scope_idx',
                );
            });
        }
    }

    /**
     * Reverse lecture monitoring snapshot table and added session columns.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecture_monitoring_snapshots');

        if (Schema::hasTable('lecture_class_sessions')) {
            $columnsToDrop = [];

            foreach (['completion_source', 'has_attendance', 'is_attendance_on_time'] as $column) {
                if (Schema::hasColumn('lecture_class_sessions', $column)) {
                    $columnsToDrop[] = $column;
                }
            }

            if ($columnsToDrop !== []) {
                Schema::table('lecture_class_sessions', function (Blueprint $table) use ($columnsToDrop): void {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }
    }
};
