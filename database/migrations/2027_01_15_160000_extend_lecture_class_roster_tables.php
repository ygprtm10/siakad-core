<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend academic_students, lecture_class_lecturers, and
     * lecture_class_enrollments to power Kelas Kuliah > Dosen Pengajar,
     * Peserta Kelas, and Tambah Peserta Kelas (Banyak Peserta).
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards
     * and explicit short FK names under 64 characters.
     */
    public function up(): void
    {
        if (Schema::hasTable('academic_students')) {
            Schema::table('academic_students', function (Blueprint $table): void {
                if (! Schema::hasColumn('academic_students', 'lecture_system_id')) {
                    $table->foreignId('lecture_system_id')
                        ->nullable()
                        ->constrained('ref_learning_systems', 'id', 'as_lecture_sys_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('academic_students', 'student_class_id')) {
                    $table->foreignId('student_class_id')
                        ->nullable()
                        ->constrained('ref_class_sections', 'id', 'as_student_cls_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('academic_students', 'semester_credits')) {
                    $table->unsignedSmallInteger('semester_credits')->default(0);
                }
            });
        }

        if (Schema::hasTable('lecture_class_lecturers')) {
            Schema::table('lecture_class_lecturers', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_class_lecturers', 'reporting_substitute_employee_id')) {
                    $table->foreignId('reporting_substitute_employee_id')
                        ->nullable()
                        ->constrained('academic_lecturers', 'id', 'lcl_rep_sub_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('lecture_class_lecturers', 'is_questionnaire_active')) {
                    $table->boolean('is_questionnaire_active')->default(true);
                }

                if (! Schema::hasColumn('lecture_class_lecturers', 'schedule_ids')) {
                    $table->json('schedule_ids')->nullable();
                }

                if (! Schema::hasColumn('lecture_class_lecturers', 'session_numbers')) {
                    $table->json('session_numbers')->nullable();
                }
            });
        }

        if (Schema::hasTable('lecture_class_enrollments')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_class_enrollments', 'study_program_id')) {
                    $table->foreignId('study_program_id')
                        ->nullable()
                        ->constrained('ref_study_programs', 'id', 'lce_prodi_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('lecture_class_enrollments', 'entry_year')) {
                    $table->string('entry_year', 10)->nullable();
                }

                if (! Schema::hasColumn('lecture_class_enrollments', 'krs_status')) {
                    $table->string('krs_status', 20)->default('approved');
                }

                if (! Schema::hasColumn('lecture_class_enrollments', 'group_number')) {
                    $table->unsignedSmallInteger('group_number')->nullable();
                }

                if (! Schema::hasColumn('lecture_class_enrollments', 'attended_sessions_count')) {
                    $table->unsignedSmallInteger('attended_sessions_count')->default(0);
                }
            });
        }
    }

    /**
     * Reverse the additive roster columns safely.
     */
    public function down(): void
    {
        if (Schema::hasTable('lecture_class_enrollments')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                if (Schema::hasColumn('lecture_class_enrollments', 'study_program_id')) {
                    $table->dropForeign('lce_prodi_fk');
                }

                $cols = array_values(array_filter(
                    ['study_program_id', 'entry_year', 'krs_status', 'group_number', 'attended_sessions_count'],
                    static fn (string $col): bool => Schema::hasColumn('lecture_class_enrollments', $col),
                ));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('lecture_class_lecturers')) {
            Schema::table('lecture_class_lecturers', function (Blueprint $table): void {
                if (Schema::hasColumn('lecture_class_lecturers', 'reporting_substitute_employee_id')) {
                    $table->dropForeign('lcl_rep_sub_fk');
                }

                $cols = array_values(array_filter(
                    ['reporting_substitute_employee_id', 'is_questionnaire_active', 'schedule_ids', 'session_numbers'],
                    static fn (string $col): bool => Schema::hasColumn('lecture_class_lecturers', $col),
                ));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('academic_students')) {
            Schema::table('academic_students', function (Blueprint $table): void {
                if (Schema::hasColumn('academic_students', 'lecture_system_id')) {
                    $table->dropForeign('as_lecture_sys_fk');
                }

                if (Schema::hasColumn('academic_students', 'student_class_id')) {
                    $table->dropForeign('as_student_cls_fk');
                }

                $cols = array_values(array_filter(
                    ['lecture_system_id', 'student_class_id', 'semester_credits'],
                    static fn (string $col): bool => Schema::hasColumn('academic_students', $col),
                ));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
