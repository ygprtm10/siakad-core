<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive closure schema for SIM Akademik Perkuliahan > Semester Pendek:
 * - short_semester_course_classes (pivot linking SP course offerings to generated lecture_classes)
 * - short_semester_participants (student-level summary per SP period powering list-pesertapendek & 5 KPI cards)
 *
 * SQLite and MySQL compatible with Schema::hasTable guards and explicit short FK/index names under 64 chars.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('short_semester_course_classes')) {
            Schema::create('short_semester_course_classes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('short_semester_course_id')
                    ->constrained('short_semester_courses', 'id', 'sscc_mk_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'sscc_cls_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['short_semester_course_id', 'lecture_class_id'],
                    'sscc_mk_cls_unique',
                );
            });
        }

        if (! Schema::hasTable('short_semester_participants')) {
            Schema::create('short_semester_participants', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('short_semester_period_id')
                    ->constrained('short_semester_periods', 'id', 'ssp_part_per_fk')
                    ->cascadeOnDelete();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'ssp_part_stu_fk')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('offered_credits')->default(0);
                $table->unsignedSmallInteger('submitted_krs_credits')->default(0);
                $table->string('semester_status', 30)->default('not_created');
                $table->string('payment_status', 30)->default('no_bill');
                $table->string('krs_status', 30)->default('not_filled');
                $table->timestamp('krs_approved_at')->nullable();
                $table->foreignId('krs_approved_by')
                    ->nullable()
                    ->constrained('users', 'id', 'ssp_part_user_fk')
                    ->nullOnDelete();
                $table->timestamp('generated_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['short_semester_period_id', 'student_id'],
                    'ssp_part_per_stu_unique',
                );
                $table->index(
                    ['short_semester_period_id', 'krs_status', 'payment_status', 'semester_status'],
                    'ssp_part_kpi_idx',
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('short_semester_participants');
        Schema::dropIfExists('short_semester_course_classes');
    }
};
