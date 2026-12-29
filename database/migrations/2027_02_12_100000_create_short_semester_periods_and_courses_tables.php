<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive schema for SIM Akademik Perkuliahan > Semester Pendek:
 * - short_semester_periods (Periode Semester Pendek)
 * - short_semester_courses (Buka Mata Kuliah dan Kelas)
 * - short_semester_registrations (Pendaftar & Peserta MK SP)
 * - short_semester_import_logs (Log Import Pengajuan MK dan Pendaftar SP)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('short_semester_periods')) {
            Schema::create('short_semester_periods', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique('ssp_code_unique');
                $table->string('academic_year', 20);
                $table->string('name', 120);
                $table->string('short_name', 60)->nullable();
                $table->date('offering_start_date')->nullable();
                $table->date('offering_end_date')->nullable();
                $table->date('lecture_start_date')->nullable();
                $table->date('lecture_end_date')->nullable();
                $table->unsignedSmallInteger('min_applicants')->default(0);
                $table->boolean('show_fee_estimation')->default(false);
                $table->boolean('is_active')->default(false);
                $table->timestamps();

                $table->index(['is_active', 'code'], 'ssp_active_code_idx');
            });
        }

        if (! Schema::hasTable('short_semester_courses')) {
            Schema::create('short_semester_courses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('short_semester_period_id')
                    ->constrained('short_semester_periods', 'id', 'ssmk_period_fk')
                    ->cascadeOnDelete();
                $table->string('curriculum_year', 10);
                $table->foreignId('course_id')
                    ->constrained('academic_courses', 'id', 'ssmk_course_fk')
                    ->cascadeOnDelete();
                $table->foreignId('study_program_id')
                    ->nullable()
                    ->constrained('ref_study_programs', 'id', 'ssmk_prodi_fk')
                    ->nullOnDelete();
                $table->boolean('is_mandatory')->default(true);
                $table->unsignedSmallInteger('min_applicants')->default(0);
                $table->unsignedInteger('interested_count')->default(0);
                $table->unsignedInteger('registered_count')->default(0);
                $table->unsignedInteger('participant_count')->default(0);
                $table->unsignedSmallInteger('classes_count')->default(0);
                $table->string('status', 30)->default('waiting');
                $table->timestamps();

                $table->unique(
                    ['short_semester_period_id', 'curriculum_year', 'course_id'],
                    'ssmk_period_curr_course_unique',
                );
            });
        }

        if (! Schema::hasTable('short_semester_registrations')) {
            Schema::create('short_semester_registrations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('short_semester_course_id')
                    ->constrained('short_semester_courses', 'id', 'ssreg_mk_fk')
                    ->cascadeOnDelete();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'ssreg_stu_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_class_id')
                    ->nullable()
                    ->constrained('lecture_classes', 'id', 'ssreg_cls_fk')
                    ->nullOnDelete();
                $table->string('status', 30)->default('registered');
                $table->foreignId('registered_by')
                    ->nullable()
                    ->constrained('users', 'id', 'ssreg_user_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(
                    ['short_semester_course_id', 'student_id'],
                    'ssreg_mk_stu_unique',
                );
            });
        }

        if (! Schema::hasTable('short_semester_import_logs')) {
            Schema::create('short_semester_import_logs', function (Blueprint $table): void {
                $table->id();
                $table->timestamp('started_at');
                $table->timestamp('finished_at')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->unsignedInteger('total_rows')->default(0);
                $table->unsignedInteger('success_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->text('notes')->nullable();
                $table->json('error_details')->nullable();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users', 'id', 'ssil_user_fk')
                    ->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('short_semester_import_logs');
        Schema::dropIfExists('short_semester_registrations');
        Schema::dropIfExists('short_semester_courses');
        Schema::dropIfExists('short_semester_periods');
    }
};
