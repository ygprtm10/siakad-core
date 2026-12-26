<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized additive tables for SIM Akademik Perkuliahan > Data Tugas Akhir:
     * - final_thesis_exam_requirements
     * - final_thesis_requirement_checks
     * - final_thesis_exams
     * - final_thesis_exam_examiners
     * - final_thesis_stage_compositions
     * - final_thesis_stage_scores
     */
    public function up(): void
    {
        if (! Schema::hasTable('final_thesis_exam_requirements')) {
            Schema::create('final_thesis_exam_requirements', function (Blueprint $table): void {
                $table->id();
                $table->string('stage_name', 120);
                $table->string('name', 255);
                $table->string('description', 255)->nullable();
                $table->boolean('is_required')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(['stage_name', 'sort_order'], 'fter_stage_sort_idx');
            });
        }

        if (! Schema::hasTable('final_thesis_requirement_checks')) {
            Schema::create('final_thesis_requirement_checks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_id')
                    ->constrained('final_theses', 'id', 'ftrc_thesis_fk')
                    ->cascadeOnDelete();
                $table->foreignId('final_thesis_exam_requirement_id')
                    ->constrained('final_thesis_exam_requirements', 'id', 'ftrc_req_fk')
                    ->cascadeOnDelete();
                $table->string('file_path', 255)->nullable();
                $table->string('original_filename', 255)->nullable();
                $table->boolean('is_validated')->default(false);
                $table->date('validated_at')->nullable();
                $table->foreignId('validated_by')
                    ->nullable()
                    ->constrained('users', 'id', 'ftrc_user_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(
                    ['final_thesis_id', 'final_thesis_exam_requirement_id'],
                    'ftrc_thesis_req_unique',
                );
            });
        }

        if (! Schema::hasTable('final_thesis_exams')) {
            Schema::create('final_thesis_exams', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_id')
                    ->constrained('final_theses', 'id', 'ftex_thesis_fk')
                    ->cascadeOnDelete();
                $table->string('stage_name', 120);
                $table->unsignedSmallInteger('attempt_number')->default(1);
                $table->boolean('is_retake')->default(false);
                $table->string('room_type', 20)->default('offline');
                $table->date('exam_date');
                $table->string('start_time', 5);
                $table->string('end_time', 5);
                $table->foreignId('room_id')
                    ->nullable()
                    ->constrained('ref_classrooms', 'id', 'ftex_room_fk')
                    ->nullOnDelete();
                $table->string('meeting_url', 500)->nullable();
                $table->json('examiner_notes')->nullable();
                $table->json('supervisor_notes')->nullable();
                $table->timestamps();

                $table->index(['exam_date', 'room_id'], 'ftex_date_room_idx');
                $table->index(['final_thesis_id', 'stage_name', 'attempt_number'], 'ftex_thesis_stage_idx');
            });
        }

        if (! Schema::hasTable('final_thesis_exam_examiners')) {
            Schema::create('final_thesis_exam_examiners', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_exam_id')
                    ->constrained('final_thesis_exams', 'id', 'ftee_exam_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'ftee_emp_fk')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['final_thesis_exam_id', 'employee_id'], 'ftee_exam_emp_unique');
            });
        }

        if (! Schema::hasTable('final_thesis_stage_compositions')) {
            Schema::create('final_thesis_stage_compositions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_id')
                    ->constrained('final_theses', 'id', 'ftsc_thesis_fk')
                    ->cascadeOnDelete();
                $table->string('stage_key', 80);
                $table->decimal('supervisor_role_weight', 5, 2)->default(0.00);
                $table->decimal('examiner_role_weight', 5, 2)->default(0.00);
                $table->json('supervisor_portions')->nullable();
                $table->json('examiner_portions')->nullable();
                $table->json('supervisor_components')->nullable();
                $table->json('examiner_components')->nullable();
                $table->timestamps();

                $table->unique(['final_thesis_id', 'stage_key'], 'ftsc_thesis_stage_unique');
            });
        }

        if (! Schema::hasTable('final_thesis_stage_scores')) {
            Schema::create('final_thesis_stage_scores', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_id')
                    ->constrained('final_theses', 'id', 'ftss_thesis_fk')
                    ->cascadeOnDelete();
                $table->string('stage_key', 80);
                $table->foreignId('final_thesis_exam_id')
                    ->nullable()
                    ->constrained('final_thesis_exams', 'id', 'ftss_exam_fk')
                    ->cascadeOnDelete();
                $table->string('scorer_role', 20);
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'ftss_emp_fk')
                    ->cascadeOnDelete();
                $table->string('component_key', 60)->default('direct');
                $table->decimal('score', 5, 2)->nullable();
                $table->timestamps();

                $table->unique(
                    ['final_thesis_id', 'stage_key', 'final_thesis_exam_id', 'scorer_role', 'employee_id', 'component_key'],
                    'ftss_unique_score',
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('final_thesis_stage_scores');
        Schema::dropIfExists('final_thesis_stage_compositions');
        Schema::dropIfExists('final_thesis_exam_examiners');
        Schema::dropIfExists('final_thesis_exams');
        Schema::dropIfExists('final_thesis_requirement_checks');
        Schema::dropIfExists('final_thesis_exam_requirements');
    }
};
