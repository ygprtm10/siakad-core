<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive tables for lecture class batch operations and dated sessions:
     * lecture_class_sessions, lecture_class_session_lecturers, and lecture_class_batch_logs.
     *
     * Reuses canonical reference tables (lecture_classes, ref_meeting_types, ref_classrooms,
     * academic_lecturers, ref_academic_periods, ref_study_programs, users).
     * SQLite and MySQL compatible with explicit short FK and index names under 64 chars.
     */
    public function up(): void
    {
        if (! Schema::hasTable('lecture_class_sessions')) {
            Schema::create('lecture_class_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcs_class_fk')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('session_number');
                $table->date('session_date');
                $table->string('start_time', 5);
                $table->string('end_time', 5);
                $table->unsignedSmallInteger('group_number')->default(1);
                $table->foreignId('meeting_type_id')
                    ->nullable()
                    ->constrained('ref_meeting_types', 'id', 'lcs_mt_fk')
                    ->nullOnDelete();
                $table->string('learning_method', 20)->default('offline');
                $table->foreignId('room_id')
                    ->nullable()
                    ->constrained('ref_classrooms', 'id', 'lcs_room_fk')
                    ->nullOnDelete();
                $table->unsignedSmallInteger('lecture_hours')->nullable();
                $table->string('status', 20)->default('scheduled');
                $table->timestamps();

                $table->unique(
                    ['lecture_class_id', 'session_number', 'group_number'],
                    'lcs_unique_session',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_session_lecturers')) {
            Schema::create('lecture_class_session_lecturers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_session_id')
                    ->constrained('lecture_class_sessions', 'id', 'lcsl_session_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'lcsl_emp_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['lecture_class_session_id', 'employee_id'],
                    'lcsl_unique',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_batch_logs')) {
            Schema::create('lecture_class_batch_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('type', 30);
                $table->foreignId('ref_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'lcbl_period_fk')
                    ->nullOnDelete();
                $table->foreignId('study_program_id')
                    ->nullable()
                    ->constrained('ref_study_programs', 'id', 'lcbl_prodi_fk')
                    ->nullOnDelete();
                $table->string('curriculum_year', 10)->nullable();
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained('users', 'id', 'lcbl_user_fk')
                    ->nullOnDelete();
                $table->unsignedInteger('total_count')->default(0);
                $table->unsignedInteger('success_count')->default(0);
                $table->unsignedInteger('skipped_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->string('status', 20)->default('completed');
                $table->text('notes')->nullable();
                $table->json('error_details')->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->timestamps();

                $table->index(['type', 'created_at'], 'lcbl_type_created_idx');
            });
        }
    }

    /**
     * Drop batch logging and lecture session tables in reverse dependency order.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecture_class_batch_logs');
        Schema::dropIfExists('lecture_class_session_lecturers');
        Schema::dropIfExists('lecture_class_sessions');
    }
};
