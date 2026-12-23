<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively create lecture_class_enrollments, lecture_class_student_scores,
     * and lecture_class_grade_logs to power Pemutihan Nilai (set-pemutihannilai)
     * and Kelas Kuliah > Nilai Perkuliahan (nilai-perkuliahan).
     *
     * SQLite and MySQL compatible with Schema::hasTable guards and explicit short
     * FK/index names under 64 characters.
     */
    public function up(): void
    {
        if (! Schema::hasTable('lecture_class_enrollments')) {
            $hasAcademicStudents = Schema::hasTable('academic_students');
            $hasStudents = Schema::hasTable('students');

            Schema::create('lecture_class_enrollments', function (Blueprint $table) use ($hasAcademicStudents, $hasStudents): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lce_class_fk')
                    ->cascadeOnDelete();

                if ($hasAcademicStudents) {
                    $table->foreignId('student_id')
                        ->nullable()
                        ->constrained('academic_students', 'id', 'lce_student_fk')
                        ->cascadeOnDelete();
                } elseif ($hasStudents) {
                    $table->foreignId('student_id')
                        ->nullable()
                        ->constrained('students', 'id', 'lce_student_fk')
                        ->cascadeOnDelete();
                } else {
                    $table->unsignedBigInteger('student_id')->nullable();
                }

                $table->string('student_nim', 30);
                $table->string('student_name', 150);
                $table->decimal('attendance_pct', 5, 2)->default(0.00);
                $table->decimal('final_score', 5, 2)->nullable();
                $table->string('grade_letter', 10)->nullable();
                $table->decimal('grade_point', 4, 2)->nullable();
                $table->boolean('is_passed')->nullable();
                $table->boolean('is_default_grade')->default(false);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['lecture_class_id', 'student_nim'], 'lce_class_nim_unique');
            });
        }

        if (! Schema::hasTable('lecture_class_student_scores')) {
            Schema::create('lecture_class_student_scores', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_enrollment_id')
                    ->constrained('lecture_class_enrollments', 'id', 'lcss_enroll_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_class_evaluation_component_id')
                    ->constrained('lecture_class_evaluation_components', 'id', 'lcss_comp_fk')
                    ->cascadeOnDelete();
                $table->decimal('score', 5, 2)->nullable();
                $table->boolean('is_whitened')->default(false);
                $table->timestamps();

                $table->unique(
                    ['lecture_class_enrollment_id', 'lecture_class_evaluation_component_id'],
                    'lcss_enroll_comp_unique',
                );
            });
        }

        if (! Schema::hasTable('lecture_class_grade_logs')) {
            Schema::create('lecture_class_grade_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcgl_class_fk')
                    ->cascadeOnDelete();
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained('users', 'id', 'lcgl_user_fk')
                    ->nullOnDelete();
                $table->string('action_type', 40);
                $table->text('description');
                $table->unsignedInteger('affected_count')->default(0);
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['lecture_class_id', 'created_at'], 'lcgl_class_created_idx');
            });
        }
    }

    /**
     * Reverse the lecture class grading tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecture_class_grade_logs');
        Schema::dropIfExists('lecture_class_student_scores');
        Schema::dropIfExists('lecture_class_enrollments');
    }
};
