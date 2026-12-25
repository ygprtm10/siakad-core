<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add stage_snapshots column to final_theses and create normalized tables for
     * SIM Akademik Perkuliahan > Data Tugas Akhir > Bimbingan:
     * - final_thesis_supervisions
     * - final_thesis_consultation_messages
     */
    public function up(): void
    {
        if (Schema::hasTable('final_theses') && ! Schema::hasColumn('final_theses', 'stage_snapshots')) {
            Schema::table('final_theses', function (Blueprint $table): void {
                $table->json('stage_snapshots')->nullable()->after('current_stage_name');
            });
        }

        if (! Schema::hasTable('final_thesis_supervisions')) {
            Schema::create('final_thesis_supervisions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_id')
                    ->constrained('final_theses', 'id', 'ftsu_thesis_fk')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->nullable()
                    ->constrained('academic_lecturers', 'id', 'ftsu_emp_fk')
                    ->nullOnDelete();
                $table->string('stage_name', 120);
                $table->unsignedSmallInteger('supervision_number')->default(1);
                $table->date('supervision_date');
                $table->string('topic', 255);
                $table->longText('description')->nullable();
                $table->boolean('is_approved')->default(false);
                $table->timestamp('approved_at')->nullable();
                $table->json('supporting_links')->nullable();
                $table->json('supporting_attachments')->nullable();
                $table->timestamps();

                $table->index(['final_thesis_id', 'supervision_number'], 'ftsu_thesis_num_idx');
            });
        }

        if (! Schema::hasTable('final_thesis_consultation_messages')) {
            Schema::create('final_thesis_consultation_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('final_thesis_supervision_id')
                    ->constrained('final_thesis_supervisions', 'id', 'ftcm_sup_fk')
                    ->cascadeOnDelete();
                $table->string('sender_role', 20)->default('student');
                $table->string('sender_name', 150);
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained('users', 'id', 'ftcm_user_fk')
                    ->nullOnDelete();
                $table->text('message');
                $table->timestamp('sent_at');
                $table->timestamps();

                $table->index(['final_thesis_supervision_id', 'sent_at'], 'ftcm_sup_sent_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('final_thesis_consultation_messages');
        Schema::dropIfExists('final_thesis_supervisions');

        if (Schema::hasTable('final_theses') && Schema::hasColumn('final_theses', 'stage_snapshots')) {
            Schema::table('final_theses', function (Blueprint $table): void {
                $table->dropColumn('stage_snapshots');
            });
        }
    }
};
