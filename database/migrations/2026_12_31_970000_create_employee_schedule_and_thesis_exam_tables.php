<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend academic_lecturers with Lain-lain fields (alma mater study program &
     * signature upload metadata) and create future-ready teaching_schedules, lecture_sessions,
     * and thesis_exams tables for SIM Akademik Portal > Pegawai.
     *
     * SQLite + MySQL compatible.
     */
    public function up(): void
    {
        if (Schema::hasTable('academic_lecturers')) {
            Schema::table('academic_lecturers', function (Blueprint $table): void {
                if (! Schema::hasColumn('academic_lecturers', 'alma_mater_study_program')) {
                    $table->string('alma_mater_study_program', 150)->nullable();
                }

                if (! Schema::hasColumn('academic_lecturers', 'signature_path')) {
                    $table->string('signature_path', 255)->nullable();
                }

                if (! Schema::hasColumn('academic_lecturers', 'signature_original_filename')) {
                    $table->string('signature_original_filename', 255)->nullable();
                }
            });
        }

        if (! Schema::hasTable('teaching_schedules')) {
            Schema::create('teaching_schedules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->restrictOnDelete();
                $table->foreignId('study_program_id')
                    ->nullable()
                    ->constrained('ref_study_programs')
                    ->nullOnDelete();
                $table->foreignId('classroom_id')
                    ->nullable()
                    ->constrained('ref_classrooms')
                    ->nullOnDelete();
                $table->string('room_label', 100)->nullable();
                $table->string('course_code', 30);
                $table->string('course_name', 180);
                $table->decimal('credits', 5, 2)->default(0.00);
                $table->unsignedTinyInteger('semester_number')->default(1);
                $table->string('class_name', 30);
                $table->unsignedTinyInteger('day_of_week');
                $table->time('start_time');
                $table->time('end_time');
                $table->boolean('is_online')->default(false);
                $table->timestamps();

                $table->index(['employee_id', 'ref_academic_period_id'], 'idx_teaching_schedules_emp_period');
                $table->index(['day_of_week', 'start_time'], 'idx_teaching_schedules_day_time');
            });
        }

        if (! Schema::hasTable('lecture_sessions')) {
            Schema::create('lecture_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('teaching_schedule_id')
                    ->constrained('teaching_schedules')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->restrictOnDelete();
                $table->date('session_date');
                $table->time('start_time');
                $table->time('end_time');
                $table->string('session_type', 30)->default('Kuliah');
                $table->string('topic', 255)->nullable();
                $table->string('room_name', 120)->nullable();
                $table->string('status', 20)->default('scheduled');
                $table->timestamps();

                $table->index(['employee_id', 'ref_academic_period_id', 'session_date'], 'idx_lecture_sessions_emp_period_date');
                $table->index(['employee_id', 'session_date'], 'idx_lecture_sessions_emp_date');
            });
        }

        if (! Schema::hasTable('thesis_exams')) {
            Schema::create('thesis_exams', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers')
                    ->cascadeOnDelete();
                $table->foreignId('student_id')
                    ->nullable()
                    ->constrained('academic_students')
                    ->nullOnDelete();
                $table->string('student_nim', 30)->nullable();
                $table->string('student_name', 150)->nullable();
                $table->date('exam_date');
                $table->time('start_time');
                $table->time('end_time');
                $table->string('exam_stage', 40);
                $table->json('roles');
                $table->text('title');
                $table->string('room_name', 120)->nullable();
                $table->timestamps();

                $table->index(['employee_id', 'exam_date'], 'idx_thesis_exams_emp_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('thesis_exams');
        Schema::dropIfExists('lecture_sessions');
        Schema::dropIfExists('teaching_schedules');
    }
};
