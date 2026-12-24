<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend lecture_class_sessions (room notes, native material attachments/URL,
     * attendance & journal documents) and lecture_class_session_student_attendances
     * (is_valid & validated_at for Validasi Presensi and Laporan Persentase Presensi Mahasiswa).
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards.
     */
    public function up(): void
    {
        if (Schema::hasTable('lecture_class_sessions')) {
            Schema::table('lecture_class_sessions', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_class_sessions', 'room_notes')) {
                    $table->string('room_notes', 255)->nullable();
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'material_attachments')) {
                    $table->json('material_attachments')->nullable();
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'material_url')) {
                    $table->string('material_url', 500)->nullable();
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'attendance_document_path')) {
                    $table->string('attendance_document_path', 255)->nullable();
                }

                if (! Schema::hasColumn('lecture_class_sessions', 'journal_document_path')) {
                    $table->string('journal_document_path', 255)->nullable();
                }
            });
        }

        if (Schema::hasTable('lecture_class_session_student_attendances')) {
            Schema::table('lecture_class_session_student_attendances', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_class_session_student_attendances', 'is_valid')) {
                    $table->boolean('is_valid')->default(true);
                }

                if (! Schema::hasColumn('lecture_class_session_student_attendances', 'validated_at')) {
                    $table->timestamp('validated_at')->nullable();
                }
            });
        }
    }

    /**
     * Reverse additive session detail and attendance validation columns safely.
     */
    public function down(): void
    {
        if (Schema::hasTable('lecture_class_session_student_attendances')) {
            $attendanceCols = array_values(array_filter(
                ['is_valid', 'validated_at'],
                static fn (string $col): bool => Schema::hasColumn('lecture_class_session_student_attendances', $col),
            ));

            if ($attendanceCols !== []) {
                Schema::table('lecture_class_session_student_attendances', function (Blueprint $table) use ($attendanceCols): void {
                    $table->dropColumn($attendanceCols);
                });
            }
        }

        if (Schema::hasTable('lecture_class_sessions')) {
            $sessionCols = array_values(array_filter(
                [
                    'room_notes',
                    'material_attachments',
                    'material_url',
                    'attendance_document_path',
                    'journal_document_path',
                ],
                static fn (string $col): bool => Schema::hasColumn('lecture_class_sessions', $col),
            ));

            if ($sessionCols !== []) {
                Schema::table('lecture_class_sessions', function (Blueprint $table) use ($sessionCols): void {
                    $table->dropColumn($sessionCols);
                });
            }
        }
    }
};
