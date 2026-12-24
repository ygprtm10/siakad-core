<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively create lecture class session impressions, exam schedules (with supervisors
     * and participants), per-component student score audit logs, and class grade composition
     * history tables.
     *
     * SQLite and MySQL compatible with Schema::hasTable guards and explicit short
     * FK/index names under 64 characters.
     */
    public function up(): void
    {
        if (! Schema::hasTable('lecture_class_session_impressions')) {
            Schema::create('lecture_class_session_impressions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_session_id')
                    ->constrained('lecture_class_sessions', 'id', 'lcsi_session_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_class_enrollment_id')
                    ->constrained('lecture_class_enrollments', 'id', 'lcsi_enroll_fk')
                    ->cascadeOnDelete();
                $table->text('impression')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['lecture_class_session_id', 'lecture_class_enrollment_id'],
                    'lcsi_session_enroll_unique',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_exams')) {
            Schema::create('lecture_class_exams', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcexm_class_fk')
                    ->cascadeOnDelete();
                $table->string('exam_type', 30);
                $table->unsignedSmallInteger('group_number')->default(1);
                $table->date('exam_date');
                $table->string('start_time', 5);
                $table->string('end_time', 5);
                $table->foreignId('room_id')
                    ->nullable()
                    ->constrained('ref_classrooms', 'id', 'lcexm_room_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(
                    ['lecture_class_id', 'exam_type', 'group_number'],
                    'lcexm_unique_slot',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_exam_supervisors')) {
            Schema::create('lecture_class_exam_supervisors', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_exam_id')
                    ->constrained('lecture_class_exams', 'id', 'lces_exam_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'lces_emp_fk')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(
                    ['lecture_class_exam_id', 'employee_id'],
                    'lces_unique',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_exam_participants')) {
            Schema::create('lecture_class_exam_participants', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_exam_id')
                    ->constrained('lecture_class_exams', 'id', 'lcep_exam_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_class_enrollment_id')
                    ->constrained('lecture_class_enrollments', 'id', 'lcep_enroll_fk')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('seat_number')->nullable();
                $table->timestamps();

                $table->unique(
                    ['lecture_class_exam_id', 'lecture_class_enrollment_id'],
                    'lcep_unique',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_student_score_logs')) {
            Schema::create('lecture_class_student_score_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcssl_class_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_class_enrollment_id')
                    ->constrained('lecture_class_enrollments', 'id', 'lcssl_enroll_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_class_evaluation_component_id')
                    ->constrained('lecture_class_evaluation_components', 'id', 'lcssl_comp_fk')
                    ->cascadeOnDelete();
                $table->decimal('previous_score', 5, 2)->nullable();
                $table->decimal('new_score', 5, 2)->nullable();
                $table->string('source', 30)->default('SIAKAD');
                $table->foreignId('changed_by')
                    ->nullable()
                    ->constrained('users', 'id', 'lcssl_user_fk')
                    ->nullOnDelete();
                $table->timestamp('changed_at');
                $table->timestamps();

                $table->index(
                    ['lecture_class_id', 'lecture_class_enrollment_id', 'changed_at'],
                    'lcssl_class_enroll_idx',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_composition_histories')) {
            Schema::create('lecture_class_composition_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcch_class_fk')
                    ->cascadeOnDelete();
                $table->string('action_label', 150);
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained('users', 'id', 'lcch_user_fk')
                    ->nullOnDelete();
                $table->json('old_data')->nullable();
                $table->json('new_data')->nullable();
                $table->timestamp('recorded_at');
                $table->timestamps();

                $table->index(
                    ['lecture_class_id', 'recorded_at'],
                    'lcch_class_rec_idx',
                );
            });
        }
    }

    /**
     * Reverse the lecture class impressions, exams, and history tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecture_class_composition_histories');
        Schema::dropIfExists('lecture_class_student_score_logs');
        Schema::dropIfExists('lecture_class_exam_participants');
        Schema::dropIfExists('lecture_class_exam_supervisors');
        Schema::dropIfExists('lecture_class_exams');
        Schema::dropIfExists('lecture_class_session_impressions');
    }
};
