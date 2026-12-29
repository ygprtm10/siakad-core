<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized tables for SIM Akademik Kemahasiswaan > Aktivitas:
     * - student_activity_types
     * - student_activity_levels
     * - student_activity_ranks
     * - student_activity_document_types
     * - student_activity_groups
     * - student_activities
     * - student_activity_supervisors
     */
    public function up(): void
    {
        if (! Schema::hasTable('student_activity_types')) {
            Schema::create('student_activity_types', function (Blueprint $table): void {
                $table->string('code', 10)->primary();
                $table->string('name', 150);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_activity_levels')) {
            Schema::create('student_activity_levels', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique('sal_code_unique');
                $table->string('name', 100);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_activity_ranks')) {
            Schema::create('student_activity_ranks', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique('sar_code_unique');
                $table->string('name', 100);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_activity_document_types')) {
            Schema::create('student_activity_document_types', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique('sadt_code_unique');
                $table->string('name', 150);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_activity_groups')) {
            Schema::create('student_activity_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('activity_type_code', 10);
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('name', 255);
                $table->string('name_en', 255)->nullable();
                $table->unsignedSmallInteger('points')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedTinyInteger('depth')->default(0);
                $table->unsignedInteger('sort_order')->default(1);
                $table->timestamps();

                $table->foreign('activity_type_code', 'sag_type_fk')
                    ->references('code')
                    ->on('student_activity_types')
                    ->restrictOnDelete();

                $table->foreign('parent_id', 'sag_parent_fk')
                    ->references('id')
                    ->on('student_activity_groups')
                    ->restrictOnDelete();

                $table->index(['activity_type_code', 'parent_id', 'sort_order'], 'sag_tree_idx');
            });
        }

        if (! Schema::hasTable('student_activities')) {
            Schema::create('student_activities', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('student_activity_group_id');
                $table->string('activity_type_code', 10);
                $table->unsignedBigInteger('ref_academic_period_id');
                $table->string('name', 255);
                $table->string('name_en', 255)->nullable();
                $table->unsignedBigInteger('student_activity_level_id');
                $table->unsignedBigInteger('student_activity_rank_id')->nullable();
                $table->boolean('is_academic')->default(true);
                $table->string('role_title', 150)->nullable();
                $table->string('location', 255)->nullable();
                $table->text('organizer')->nullable();
                $table->date('start_date');
                $table->date('end_date');
                $table->unsignedBigInteger('student_activity_document_type_id');
                $table->string('sk_number', 120)->nullable();
                $table->date('sk_date')->nullable();
                $table->string('document_file_path', 255)->nullable();
                $table->date('submitted_at');
                $table->unsignedSmallInteger('points')->default(0);
                $table->unsignedTinyInteger('validation_status')->default(0);
                $table->boolean('show_in_skpi')->default(false);
                $table->unsignedBigInteger('validator_user_id')->nullable();
                $table->string('validator_name', 150)->nullable();
                $table->timestamp('validated_at')->nullable();
                $table->text('notes')->nullable();
                $table->string('document_link', 500)->nullable();
                $table->timestamps();

                $table->foreign('student_id', 'sact_stu_fk')
                    ->references('id')
                    ->on('academic_students')
                    ->cascadeOnDelete();

                $table->foreign('student_activity_group_id', 'sact_grp_fk')
                    ->references('id')
                    ->on('student_activity_groups')
                    ->restrictOnDelete();

                $table->foreign('activity_type_code', 'sact_type_fk')
                    ->references('code')
                    ->on('student_activity_types')
                    ->restrictOnDelete();

                $table->foreign('ref_academic_period_id', 'sact_ap_fk')
                    ->references('id')
                    ->on('ref_academic_periods')
                    ->restrictOnDelete();

                $table->foreign('student_activity_level_id', 'sact_lvl_fk')
                    ->references('id')
                    ->on('student_activity_levels')
                    ->restrictOnDelete();

                $table->foreign('student_activity_rank_id', 'sact_rnk_fk')
                    ->references('id')
                    ->on('student_activity_ranks')
                    ->nullOnDelete();

                $table->foreign('student_activity_document_type_id', 'sact_doc_fk')
                    ->references('id')
                    ->on('student_activity_document_types')
                    ->restrictOnDelete();

                $table->foreign('validator_user_id', 'sact_val_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();

                $table->index(['ref_academic_period_id', 'activity_type_code', 'validation_status'], 'sact_filter_idx');
            });
        }

        if (! Schema::hasTable('student_activity_supervisors')) {
            Schema::create('student_activity_supervisors', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('student_activity_id');
                $table->unsignedBigInteger('employee_id');
                $table->unsignedTinyInteger('sort_order')->default(1);
                $table->timestamps();

                $table->foreign('student_activity_id', 'sactsup_act_fk')
                    ->references('id')
                    ->on('student_activities')
                    ->cascadeOnDelete();

                $table->foreign('employee_id', 'sactsup_emp_fk')
                    ->references('id')
                    ->on('academic_lecturers')
                    ->cascadeOnDelete();

                $table->unique(['student_activity_id', 'employee_id'], 'sactsup_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_activity_supervisors');
        Schema::dropIfExists('student_activities');
        Schema::dropIfExists('student_activity_groups');
        Schema::dropIfExists('student_activity_document_types');
        Schema::dropIfExists('student_activity_ranks');
        Schema::dropIfExists('student_activity_levels');
        Schema::dropIfExists('student_activity_types');
    }
};
