<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized tables for SIM Akademik Perkuliahan > Data Tugas Akhir:
     * - final_theses (Daftar Tugas Akhir)
     * - final_thesis_members (Dosen Pembimbing & Dosen Penguji)
     */
    public function up(): void
    {
        if (! Schema::hasTable('final_theses')) {
            Schema::create('final_theses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'ft_student_fk')
                    ->cascadeOnDelete();
                $table->foreignId('thesis_proposal_id')
                    ->nullable()
                    ->constrained('thesis_proposals', 'id', 'ft_proposal_fk')
                    ->nullOnDelete();
                $table->string('thesis_type', 40)->default('skripsi');
                $table->longText('title');
                $table->longText('title_en')->nullable();
                $table->string('topic', 255);
                $table->string('topic_en', 255)->nullable();
                $table->date('submission_date');
                $table->date('start_date');
                $table->date('end_date')->nullable();
                $table->date('sk_date')->nullable();
                $table->string('sk_number', 100)->nullable();
                $table->foreignId('start_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'ft_start_period_fk')
                    ->restrictOnDelete();
                $table->foreignId('end_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'ft_end_period_fk')
                    ->nullOnDelete();
                $table->longText('abstract')->nullable();
                $table->string('final_file_path', 255)->nullable();
                $table->string('current_stage_name', 120)->nullable();
                $table->string('status', 30)->default('active');
                $table->boolean('is_rule_changed')->default(false);
                $table->decimal('final_score', 5, 2)->nullable();
                $table->string('grade_letter', 10)->nullable();
                $table->date('exam_date')->nullable();
                $table->string('exam_start_time', 5)->nullable();
                $table->string('exam_end_time', 5)->nullable();
                $table->foreignId('exam_room_id')
                    ->nullable()
                    ->constrained('ref_classrooms', 'id', 'ft_exam_room_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'start_academic_period_id', 'thesis_type'], 'ft_status_period_idx');
            });
        }

        if (! Schema::hasTable('final_thesis_members')) {
            Schema::create('final_thesis_members', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_id')
                    ->constrained('final_theses', 'id', 'ftm_thesis_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'ftm_emp_fk')
                    ->cascadeOnDelete();
                $table->string('role', 20);
                $table->unsignedTinyInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['final_thesis_id', 'employee_id', 'role'], 'ftm_unique_role');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('final_thesis_members');
        Schema::dropIfExists('final_theses');
    }
};
