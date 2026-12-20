<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive tables for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah
     * (lecture_classes, lecture_class_lecturers, lecture_class_weekly_schedules,
     * and the three distribution pivot tables), reusing canonical reference tables
     * (ref_academic_periods, ref_study_programs, academic_courses, ref_learning_systems,
     * ref_class_sections, academic_lecturers, ref_meeting_types, ref_classrooms).
     *
     * SQLite and MySQL compatible with explicit short FK and index names under 64 chars.
     */
    public function up(): void
    {
        if (! Schema::hasTable('lecture_classes')) {
            Schema::create('lecture_classes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'lc_period_fk')
                    ->restrictOnDelete();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs', 'id', 'lc_prodi_fk')
                    ->restrictOnDelete();
                $table->string('curriculum_year', 10)
                    ->default('2026')
                    ->index('lc_curr_year_idx');
                $table->foreignId('course_id')
                    ->constrained('academic_courses', 'id', 'lc_course_fk')
                    ->restrictOnDelete();
                $table->string('name', 50);
                $table->foreignId('lecture_system_id')
                    ->constrained('ref_learning_systems', 'id', 'lc_system_fk')
                    ->restrictOnDelete();
                $table->foreignId('student_class_id')
                    ->nullable()
                    ->constrained('ref_class_sections', 'id', 'lc_student_class_fk')
                    ->nullOnDelete();
                $table->unsignedSmallInteger('capacity')->default(50);
                $table->unsignedSmallInteger('enrolled_count')->default(0);
                $table->string('class_type', 40)->default('case_method');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->unsignedSmallInteger('meeting_count')->default(16);
                $table->boolean('is_impactful_campus')->default(false);
                $table->string('teaching_method', 30)->default('single');
                $table->boolean('is_biweekly_schedule')->default(false);
                $table->boolean('is_grade_locked')->default(false);
                $table->timestamps();

                $table->unique(
                    ['ref_academic_period_id', 'study_program_id', 'curriculum_year', 'course_id', 'name'],
                    'lc_unique_class',
                );
                $table->index(
                    ['ref_academic_period_id', 'study_program_id', 'curriculum_year'],
                    'lc_filter_idx',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_lecturers')) {
            Schema::create('lecture_class_lecturers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcl_class_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'lcl_emp_fk')
                    ->restrictOnDelete();
                $table->boolean('is_primary')->default(true);
                $table->decimal('sks_load', 4, 2)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['lecture_class_id', 'employee_id'], 'lcl_unique_emp');
                $table->index(['employee_id', 'lecture_class_id'], 'lcl_emp_class_idx');
            });
        }

        if (! Schema::hasTable('lecture_class_weekly_schedules')) {
            Schema::create('lecture_class_weekly_schedules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcws_class_fk')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('day_of_week');
                $table->string('start_time', 5);
                $table->string('end_time', 5);
                $table->foreignId('meeting_type_id')
                    ->nullable()
                    ->constrained('ref_meeting_types', 'id', 'lcws_mt_fk')
                    ->nullOnDelete();
                $table->string('learning_method', 20)->default('offline');
                $table->foreignId('room_id')
                    ->nullable()
                    ->constrained('ref_classrooms', 'id', 'lcws_room_fk')
                    ->nullOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(['lecture_class_id', 'sort_order'], 'lcws_class_sort_idx');
            });
        }

        if (! Schema::hasTable('lecture_class_study_programs')) {
            Schema::create('lecture_class_study_programs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcsp_class_fk')
                    ->cascadeOnDelete();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs', 'id', 'lcsp_prodi_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['lecture_class_id', 'study_program_id'], 'lcsp_unique');
            });
        }

        if (! Schema::hasTable('lecture_class_lecture_systems')) {
            Schema::create('lecture_class_lecture_systems', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcls_class_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_system_id')
                    ->constrained('ref_learning_systems', 'id', 'lcls_system_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['lecture_class_id', 'lecture_system_id'], 'lcls_unique');
            });
        }

        if (! Schema::hasTable('lecture_class_student_classes')) {
            Schema::create('lecture_class_student_classes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcsc_class_fk')
                    ->cascadeOnDelete();
                $table->foreignId('student_class_id')
                    ->constrained('ref_class_sections', 'id', 'lcsc_sc_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['lecture_class_id', 'student_class_id'], 'lcsc_unique');
            });
        }
    }

    /**
     * Drop the lecture class tables in reverse dependency order.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecture_class_student_classes');
        Schema::dropIfExists('lecture_class_lecture_systems');
        Schema::dropIfExists('lecture_class_study_programs');
        Schema::dropIfExists('lecture_class_weekly_schedules');
        Schema::dropIfExists('lecture_class_lecturers');
        Schema::dropIfExists('lecture_classes');
    }
};
