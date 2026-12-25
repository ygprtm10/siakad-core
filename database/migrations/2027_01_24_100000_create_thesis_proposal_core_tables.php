<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized tables for SIM Akademik Perkuliahan > Proposal Tugas Akhir:
     * - thesis_proposals
     * - thesis_proposal_supervisors
     * - thesis_proposal_stages
     * - thesis_proposal_stage_rules
     */
    public function up(): void
    {
        if (! Schema::hasTable('thesis_proposals')) {
            Schema::create('thesis_proposals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'tp_student_fk')
                    ->cascadeOnDelete();
                $table->string('thesis_type', 40)->default('skripsi');
                $table->date('submission_date');
                $table->string('topic', 255);
                $table->string('topic_en', 255)->nullable();
                $table->text('title');
                $table->text('title_en')->nullable();
                $table->longText('abstract')->nullable();
                $table->string('status', 30)->default('active');
                $table->foreignId('start_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'tp_start_period_fk')
                    ->nullOnDelete();
                $table->foreignId('approved_by')
                    ->nullable()
                    ->constrained('users', 'id', 'tp_approved_by_fk')
                    ->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->date('exam_date')->nullable();
                $table->timestamps();

                $table->index(['thesis_type', 'status', 'submission_date'], 'tp_type_status_idx');
            });
        }

        if (! Schema::hasTable('thesis_proposal_supervisors')) {
            Schema::create('thesis_proposal_supervisors', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_id')
                    ->constrained('thesis_proposals', 'id', 'tps_proposal_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'tps_emp_fk')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['thesis_proposal_id', 'employee_id'], 'tps_proposal_emp_unique');
            });
        }

        if (! Schema::hasTable('thesis_proposal_stages')) {
            Schema::create('thesis_proposal_stages', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique('tpg_name_unique');
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('thesis_proposal_stage_rules')) {
            Schema::create('thesis_proposal_stage_rules', function (Blueprint $table): void {
                $table->id();
                $table->string('unit_key', 60);
                $table->string('unit_label', 180);
                $table->string('thesis_type', 40)->default('skripsi');
                $table->unsignedSmallInteger('stage_count')->default(0);
                $table->string('description', 255)->nullable();
                $table->timestamps();

                $table->unique(['unit_key', 'thesis_type'], 'tpsr_unit_type_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('thesis_proposal_stage_rules');
        Schema::dropIfExists('thesis_proposal_stages');
        Schema::dropIfExists('thesis_proposal_supervisors');
        Schema::dropIfExists('thesis_proposals');
    }
};
