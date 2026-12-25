<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized tables backing the 4 SIM Akademik ThesisProposalResource sub-navigation pages:
     * - thesis_proposal_supervisions
     * - thesis_proposal_consultation_messages
     * - thesis_proposal_exam_requirements
     * - thesis_proposal_requirement_checks
     * - thesis_proposal_exams
     * - thesis_proposal_exam_examiners
     */
    public function up(): void
    {
        if (! Schema::hasTable('thesis_proposal_supervisions')) {
            Schema::create('thesis_proposal_supervisions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_id')
                    ->constrained('thesis_proposals', 'id', 'tpsu_proposal_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->nullable()
                    ->constrained('academic_lecturers', 'id', 'tpsu_emp_fk')
                    ->nullOnDelete();
                $table->unsignedSmallInteger('supervision_number');
                $table->date('supervision_date');
                $table->string('topic', 255);
                $table->longText('discussion')->nullable();
                $table->boolean('is_approved')->default(false);
                $table->timestamp('approved_at')->nullable();
                $table->json('supporting_links')->nullable();
                $table->json('supporting_attachments')->nullable();
                $table->timestamps();

                $table->index(['thesis_proposal_id', 'supervision_number'], 'tpsu_proposal_num_idx');
            });
        }

        if (! Schema::hasTable('thesis_proposal_consultation_messages')) {
            Schema::create('thesis_proposal_consultation_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_supervision_id')
                    ->constrained('thesis_proposal_supervisions', 'id', 'tpcm_sup_fk')
                    ->cascadeOnDelete();
                $table->string('sender_role', 20)->default('student');
                $table->string('sender_name', 150);
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained('users', 'id', 'tpcm_user_fk')
                    ->nullOnDelete();
                $table->text('message');
                $table->timestamp('sent_at');
                $table->timestamps();

                $table->index(['thesis_proposal_supervision_id', 'sent_at'], 'tpcm_sup_sent_idx');
            });
        }

        if (! Schema::hasTable('thesis_proposal_exam_requirements')) {
            Schema::create('thesis_proposal_exam_requirements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_stage_id')
                    ->constrained('thesis_proposal_stages', 'id', 'tper_stage_fk')
                    ->cascadeOnDelete();
                $table->string('name', 255);
                $table->string('description', 255)->nullable();
                $table->boolean('is_required')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(['thesis_proposal_stage_id', 'sort_order'], 'tper_stage_sort_idx');
            });
        }

        if (! Schema::hasTable('thesis_proposal_requirement_checks')) {
            Schema::create('thesis_proposal_requirement_checks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_id')
                    ->constrained('thesis_proposals', 'id', 'tprc_proposal_fk')
                    ->cascadeOnDelete();
                $table->foreignId('thesis_proposal_exam_requirement_id')
                    ->constrained('thesis_proposal_exam_requirements', 'id', 'tprc_req_fk')
                    ->cascadeOnDelete();
                $table->string('file_path', 255)->nullable();
                $table->string('link_url', 500)->nullable();
                $table->boolean('is_validated')->default(false);
                $table->date('validated_at')->nullable();
                $table->foreignId('validated_by')
                    ->nullable()
                    ->constrained('users', 'id', 'tprc_user_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(
                    ['thesis_proposal_id', 'thesis_proposal_exam_requirement_id'],
                    'tprc_proposal_req_unique',
                );
            });
        }

        if (! Schema::hasTable('thesis_proposal_exams')) {
            Schema::create('thesis_proposal_exams', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_id')
                    ->constrained('thesis_proposals', 'id', 'tpex_proposal_fk')
                    ->cascadeOnDelete();
                $table->foreignId('thesis_proposal_stage_id')
                    ->constrained('thesis_proposal_stages', 'id', 'tpex_stage_fk')
                    ->restrictOnDelete();
                $table->boolean('is_retake')->default(false);
                $table->string('room_type', 20)->default('offline');
                $table->date('exam_date');
                $table->string('start_time', 5);
                $table->string('end_time', 5);
                $table->foreignId('room_id')
                    ->nullable()
                    ->constrained('ref_classrooms', 'id', 'tpex_room_fk')
                    ->nullOnDelete();
                $table->string('meeting_url', 500)->nullable();
                $table->json('examiner_notes')->nullable();
                $table->json('supervisor_notes')->nullable();
                $table->timestamps();

                $table->index(['exam_date', 'room_id'], 'tpex_date_room_idx');
            });
        }

        if (! Schema::hasTable('thesis_proposal_exam_examiners')) {
            Schema::create('thesis_proposal_exam_examiners', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('thesis_proposal_exam_id')
                    ->constrained('thesis_proposal_exams', 'id', 'tpee_exam_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers', 'id', 'tpee_emp_fk')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['thesis_proposal_exam_id', 'employee_id'], 'tpee_exam_emp_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('thesis_proposal_exam_examiners');
        Schema::dropIfExists('thesis_proposal_exams');
        Schema::dropIfExists('thesis_proposal_requirement_checks');
        Schema::dropIfExists('thesis_proposal_exam_requirements');
        Schema::dropIfExists('thesis_proposal_consultation_messages');
        Schema::dropIfExists('thesis_proposal_supervisions');
    }
};
