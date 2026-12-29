<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('km_students')) {
            Schema::create('km_students', function (Blueprint $table): void {
                $table->id();
                $table->string('nim', 40);
                $table->string('name', 180);
                $table->string('gender', 1)->default('L');
                $table->string('birth_place', 120);
                $table->date('birth_date');
                $table->string('religion_code', 10);
                $table->string('mother_name', 180);
                $table->foreignId('entry_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'kms_entry_ap_fk')
                    ->restrictOnDelete();
                $table->foreignId('target_study_program_id')
                    ->constrained('ref_study_programs', 'id', 'kms_prodi_fk')
                    ->restrictOnDelete();
                $table->foreignId('planned_graduation_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'kms_plan_ap_fk')
                    ->nullOnDelete();
                $table->string('origin_university_code', 40)->nullable();
                $table->string('origin_university_name', 255);
                $table->string('origin_study_program_code', 40)->nullable();
                $table->string('origin_study_program_name', 255);
                $table->string('origin_type', 30)->default('domestic');
                $table->string('nationality_code', 10)->default('IDN');
                $table->string('nik', 32);
                $table->string('passport_number', 40)->nullable();
                $table->string('nisn', 20);
                $table->string('province_code', 20);
                $table->string('province_name', 120)->nullable();
                $table->string('city_code', 20);
                $table->string('city_name', 120)->nullable();
                $table->string('district_code', 20);
                $table->string('district_name', 120)->nullable();
                $table->string('village', 150);
                $table->string('hamlet', 150)->nullable();
                $table->text('address')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email', 180);
                $table->boolean('is_email_verified')->default(false);
                $table->string('status', 30)->default('active');
                $table->foreignId('completion_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'kms_comp_ap_fk')
                    ->nullOnDelete();
                $table->date('completion_date')->nullable();
                $table->string('completion_sk_number', 120)->nullable();
                $table->date('completion_sk_date')->nullable();
                $table->text('completion_notes')->nullable();
                $table->timestamps();

                $table->unique(['nim', 'entry_academic_period_id'], 'kms_nim_period_unique');
                $table->index(['target_study_program_id', 'status'], 'kms_prodi_status_idx');
                $table->index(['origin_type', 'is_email_verified'], 'kms_origin_email_idx');
            });
        }

        if (! Schema::hasTable('km_classes')) {
            Schema::create('km_classes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'kmc_ap_fk')
                    ->restrictOnDelete();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs', 'id', 'kmc_prodi_fk')
                    ->restrictOnDelete();
                $table->string('curriculum_year', 10);
                $table->foreignId('course_id')
                    ->constrained('academic_courses', 'id', 'kmc_course_fk')
                    ->restrictOnDelete();
                $table->string('name', 60);
                $table->unsignedSmallInteger('capacity')->default(30);
                $table->unsignedSmallInteger('meeting_count')->default(16);
                $table->date('registration_close_date');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->foreignId('regular_lecture_class_id')
                    ->nullable()
                    ->constrained('lecture_classes', 'id', 'kmc_reg_cls_fk')
                    ->nullOnDelete();
                $table->boolean('is_grades_locked')->default(false);
                $table->timestamp('grades_locked_at')->nullable();
                $table->foreignId('grades_locked_by')
                    ->nullable()
                    ->constrained('users', 'id', 'kmc_lock_user_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(['ref_academic_period_id', 'course_id', 'name'], 'kmc_unique');
                $table->index(['ref_academic_period_id', 'study_program_id'], 'kmc_ap_prodi_idx');
                $table->index(['curriculum_year', 'is_grades_locked'], 'kmc_curr_lock_idx');
            });
        }

        if (! Schema::hasTable('km_class_schedules')) {
            Schema::create('km_class_schedules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('km_class_id')
                    ->constrained('km_classes', 'id', 'kmcs_cls_fk')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('slot_number');
                $table->unsignedTinyInteger('day_of_week')->nullable();
                $table->string('start_time', 5)->nullable();
                $table->string('end_time', 5)->nullable();
                $table->string('meeting_type', 40)->nullable();
                $table->string('learning_method', 40)->nullable();
                $table->foreignId('room_id')
                    ->nullable()
                    ->constrained('ref_classrooms', 'id', 'kmcs_room_fk')
                    ->nullOnDelete();
                $table->string('room_name', 120)->nullable();
                $table->timestamps();

                $table->unique(['km_class_id', 'slot_number'], 'kmcs_cls_slot_unique');
            });
        }

        if (! Schema::hasTable('km_class_lecturers')) {
            Schema::create('km_class_lecturers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('km_class_id')
                    ->constrained('km_classes', 'id', 'kmcl_cls_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'kmcl_emp_fk')
                    ->cascadeOnDelete();
                $table->boolean('is_coordinator')->default(false);
                $table->timestamps();

                $table->unique(['km_class_id', 'employee_id'], 'kmcl_unique');
            });
        }

        if (! Schema::hasTable('km_class_enrollments')) {
            Schema::create('km_class_enrollments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('km_class_id')
                    ->constrained('km_classes', 'id', 'kmce_cls_fk')
                    ->cascadeOnDelete();
                $table->foreignId('km_student_id')
                    ->constrained('km_students', 'id', 'kmce_stu_fk')
                    ->cascadeOnDelete();
                $table->decimal('numeric_score', 5, 2)->nullable();
                $table->string('letter_grade', 5)->nullable();
                $table->decimal('grade_point', 3, 2)->nullable();
                $table->boolean('is_passed')->nullable();
                $table->timestamps();

                $table->unique(['km_class_id', 'km_student_id'], 'kmce_unique');
            });
        }

        if (! Schema::hasTable('km_student_semester_histories')) {
            Schema::create('km_student_semester_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('km_student_id')
                    ->constrained('km_students', 'id', 'kmsh_stu_fk')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'kmsh_ap_fk')
                    ->restrictOnDelete();
                $table->string('status', 30)->default('active');
                $table->unsignedSmallInteger('semester_credits')->default(0);
                $table->decimal('ips', 4, 2)->default(0.00);
                $table->unsignedSmallInteger('total_credits')->default(0);
                $table->decimal('ipk', 4, 2)->default(0.00);
                $table->timestamps();

                $table->unique(['km_student_id', 'ref_academic_period_id'], 'kmsh_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('km_student_semester_histories');
        Schema::dropIfExists('km_class_enrollments');
        Schema::dropIfExists('km_class_lecturers');
        Schema::dropIfExists('km_class_schedules');
        Schema::dropIfExists('km_classes');
        Schema::dropIfExists('km_students');
    }
};
