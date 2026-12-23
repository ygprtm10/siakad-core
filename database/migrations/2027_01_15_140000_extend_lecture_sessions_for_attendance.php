<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend lecture_class_sessions and lecture_class_session_lecturers
     * for Jadwal & Presensi (list-jadwal), and create lecture_class_session_student_attendances.
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards
     * and explicit short FK and index names under 64 characters.
     */
    public function up(): void
    {
        if (Schema::hasTable('lecture_class_sessions')) {
            Schema::table('lecture_class_sessions', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_class_sessions', 'credits')) {
                    $table->decimal('credits', 4, 2)->nullable()->after('lecture_hours');
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'location')) {
                    $table->string('location', 255)->nullable()->after('credits');
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'planned_topic')) {
                    $table->text('planned_topic')->nullable()->after('location');
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'actual_topic')) {
                    $table->text('actual_topic')->nullable()->after('planned_topic');
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'notes')) {
                    $table->text('notes')->nullable()->after('actual_topic');
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'topic_filled_by_employee_id')) {
                    $table->foreignId('topic_filled_by_employee_id')
                        ->nullable()
                        ->after('notes')
                        ->constrained('academic_lecturers', 'id', 'lcs_topic_filler_emp_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'topic_filled_by_user_id')) {
                    $table->foreignId('topic_filled_by_user_id')
                        ->nullable()
                        ->after('topic_filled_by_employee_id')
                        ->constrained('users', 'id', 'lcs_topic_filler_usr_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'topic_filled_at')) {
                    $table->timestamp('topic_filled_at')->nullable()->after('topic_filled_by_user_id');
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'started_at')) {
                    $table->timestamp('started_at')->nullable()->after('topic_filled_at');
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'completed_at')) {
                    $table->timestamp('completed_at')->nullable()->after('started_at');
                }
            });
        }

        if (Schema::hasTable('lecture_class_session_lecturers')) {
            Schema::table('lecture_class_session_lecturers', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_class_session_lecturers', 'is_substitute')) {
                    $table->boolean('is_substitute')->default(false)->after('employee_id');
                }

                if (! Schema::hasColumn('lecture_class_session_lecturers', 'attendance_status')) {
                    $table->string('attendance_status', 20)->nullable()->after('is_substitute');
                }

                if (! Schema::hasColumn('lecture_class_session_lecturers', 'attendance_notes')) {
                    $table->string('attendance_notes', 255)->nullable()->after('attendance_status');
                }

                if (! Schema::hasColumn('lecture_class_session_lecturers', 'attendance_recorded_at')) {
                    $table->timestamp('attendance_recorded_at')->nullable()->after('attendance_notes');
                }
            });
        }

        if (! Schema::hasTable('lecture_class_session_student_attendances')) {
            $hasAcademicStudents = Schema::hasTable('academic_students');

            Schema::create('lecture_class_session_student_attendances', function (Blueprint $table) use ($hasAcademicStudents): void {
                $table->id();
                $table->foreignId('lecture_class_session_id')
                    ->constrained('lecture_class_sessions', 'id', 'lcssa_session_fk')
                    ->cascadeOnDelete();

                if ($hasAcademicStudents) {
                    $table->foreignId('student_id')
                        ->nullable()
                        ->constrained('academic_students', 'id', 'lcssa_student_fk')
                        ->cascadeOnDelete();
                } else {
                    $table->unsignedBigInteger('student_id')->nullable();
                }

                $table->string('student_nim', 30)->nullable();
                $table->string('student_name', 150)->nullable();
                $table->string('status', 20)->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamp('recorded_at')->nullable();
                $table->timestamps();

                $table->index(['lecture_class_session_id'], 'lcssa_session_idx');
            });
        }
    }

    /**
     * Reverse additive session and attendance schema updates safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecture_class_session_student_attendances');

        if (Schema::hasTable('lecture_class_session_lecturers')) {
            $lecturerColumns = array_values(array_filter(
                ['is_substitute', 'attendance_status', 'attendance_notes', 'attendance_recorded_at'],
                static fn (string $column): bool => Schema::hasColumn('lecture_class_session_lecturers', $column),
            ));

            if ($lecturerColumns !== []) {
                Schema::table('lecture_class_session_lecturers', function (Blueprint $table) use ($lecturerColumns): void {
                    $table->dropColumn($lecturerColumns);
                });
            }
        }

        if (Schema::hasTable('lecture_class_sessions')) {
            Schema::table('lecture_class_sessions', function (Blueprint $table): void {
                if (Schema::hasColumn('lecture_class_sessions', 'topic_filled_by_employee_id')) {
                    $table->dropForeign('lcs_topic_filler_emp_fk');
                }

                if (Schema::hasColumn('lecture_class_sessions', 'topic_filled_by_user_id')) {
                    $table->dropForeign('lcs_topic_filler_usr_fk');
                }
            });

            $sessionColumns = array_values(array_filter(
                [
                    'credits',
                    'location',
                    'planned_topic',
                    'actual_topic',
                    'notes',
                    'topic_filled_by_employee_id',
                    'topic_filled_by_user_id',
                    'topic_filled_at',
                    'started_at',
                    'completed_at',
                ],
                static fn (string $column): bool => Schema::hasColumn('lecture_class_sessions', $column),
            ));

            if ($sessionColumns !== []) {
                Schema::table('lecture_class_sessions', function (Blueprint $table) use ($sessionColumns): void {
                    $table->dropColumn($sessionColumns);
                });
            }
        }
    }
};
