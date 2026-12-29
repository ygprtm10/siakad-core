<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized tables for SIM Akademik Perkuliahan > Kegiatan Pendukung:
     * - supporting_activities
     * - supporting_activity_study_programs
     * - supporting_activity_participants
     * - supporting_activity_supervisors
     * - supporting_activity_logs
     */
    public function up(): void
    {
        if (! Schema::hasTable('supporting_activities')) {
            Schema::create('supporting_activities', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('ref_academic_period_id');
                $table->string('unit_key', 60);
                $table->string('unit_label', 180);
                $table->string('activity_type_code', 20);
                $table->string('name', 255);
                $table->string('name_en', 255)->nullable();
                $table->string('group_name', 120)->nullable();
                $table->string('institution_name', 255);
                $table->text('institution_address');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('sk_number', 120)->nullable();
                $table->date('sk_date')->nullable();
                $table->timestamps();

                $table->foreign('ref_academic_period_id', 'sa_period_fk')
                    ->references('id')
                    ->on('ref_academic_periods')
                    ->restrictOnDelete();

                $table->index(['ref_academic_period_id', 'activity_type_code'], 'sa_period_type_idx');
            });
        }

        if (! Schema::hasTable('supporting_activity_study_programs')) {
            Schema::create('supporting_activity_study_programs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('supporting_activity_id');
                $table->unsignedBigInteger('study_program_id');
                $table->timestamps();

                $table->foreign('supporting_activity_id', 'sasp_act_fk')
                    ->references('id')
                    ->on('supporting_activities')
                    ->cascadeOnDelete();

                $table->foreign('study_program_id', 'sasp_prodi_fk')
                    ->references('id')
                    ->on('ref_study_programs')
                    ->cascadeOnDelete();

                $table->unique(['supporting_activity_id', 'study_program_id'], 'sasp_act_prodi_unique');
            });
        }

        if (! Schema::hasTable('supporting_activity_participants')) {
            Schema::create('supporting_activity_participants', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('supporting_activity_id');
                $table->unsignedBigInteger('student_id');
                $table->boolean('is_leader')->default(false);
                $table->timestamps();

                $table->foreign('supporting_activity_id', 'sap_act_fk')
                    ->references('id')
                    ->on('supporting_activities')
                    ->cascadeOnDelete();

                $table->foreign('student_id', 'sap_student_fk')
                    ->references('id')
                    ->on('academic_students')
                    ->cascadeOnDelete();

                $table->unique(['supporting_activity_id', 'student_id'], 'sap_act_student_unique');
            });
        }

        if (! Schema::hasTable('supporting_activity_supervisors')) {
            Schema::create('supporting_activity_supervisors', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('supporting_activity_id');
                $table->string('supervisor_type', 30)->default('academic');
                $table->unsignedBigInteger('employee_id')->nullable();
                $table->string('name', 180);
                $table->string('phone', 40)->nullable();
                $table->string('email', 150)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->foreign('supporting_activity_id', 'sas_act_fk')
                    ->references('id')
                    ->on('supporting_activities')
                    ->cascadeOnDelete();

                $table->foreign('employee_id', 'sas_emp_fk')
                    ->references('id')
                    ->on('academic_lecturers')
                    ->nullOnDelete();

                $table->index(['supporting_activity_id', 'sort_order'], 'sas_act_order_idx');
            });
        }

        if (! Schema::hasTable('supporting_activity_logs')) {
            Schema::create('supporting_activity_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('supporting_activity_id');
                $table->unsignedBigInteger('supporting_activity_supervisor_id');
                $table->unsignedBigInteger('author_user_id')->nullable();
                $table->string('author_name', 150);
                $table->date('activity_date');
                $table->string('topic', 255)->nullable();
                $table->longText('description')->nullable();
                $table->json('supporting_links')->nullable();
                $table->json('supporting_attachments')->nullable();
                $table->timestamps();

                $table->foreign('supporting_activity_id', 'sal_act_fk')
                    ->references('id')
                    ->on('supporting_activities')
                    ->cascadeOnDelete();

                $table->foreign('supporting_activity_supervisor_id', 'sal_sup_fk')
                    ->references('id')
                    ->on('supporting_activity_supervisors')
                    ->restrictOnDelete();

                $table->foreign('author_user_id', 'sal_user_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();

                $table->index(['supporting_activity_id', 'activity_date'], 'sal_act_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('supporting_activity_logs');
        Schema::dropIfExists('supporting_activity_supervisors');
        Schema::dropIfExists('supporting_activity_participants');
        Schema::dropIfExists('supporting_activity_study_programs');
        Schema::dropIfExists('supporting_activities');
    }
};
