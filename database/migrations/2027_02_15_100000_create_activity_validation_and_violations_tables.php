<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive schema for SIM Akademik Kemahasiswaan:
     * - Extend student_activity_ranks with is_system_default
     * - Create student_achievement_types (read-only Neo Feeder reference)
     * - Create student_violation_types
     * - Create student_violation_groups
     * - Create student_violation_sanctions
     * - Create student_violations
     */
    public function up(): void
    {
        if (Schema::hasTable('student_activity_ranks') && ! Schema::hasColumn('student_activity_ranks', 'is_system_default')) {
            Schema::table('student_activity_ranks', function (Blueprint $table): void {
                $table->boolean('is_system_default')->default(false)->after('sort_order');
            });
        }

        if (! Schema::hasTable('student_achievement_types')) {
            Schema::create('student_achievement_types', function (Blueprint $table): void {
                $table->string('code', 10)->primary();
                $table->string('name', 100);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_violation_types')) {
            Schema::create('student_violation_types', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique('svt_name_unique');
                $table->unsignedSmallInteger('min_point')->default(0);
                $table->unsignedSmallInteger('max_point')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_violation_groups')) {
            Schema::create('student_violation_groups', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('student_violation_type_id');
                $table->unsignedBigInteger('education_level_id');
                $table->string('name', 255);
                $table->unsignedSmallInteger('points')->default(0);
                $table->timestamps();

                $table->foreign('student_violation_type_id', 'svg_type_fk')
                    ->references('id')
                    ->on('student_violation_types')
                    ->restrictOnDelete();

                $table->foreign('education_level_id', 'svg_lvl_fk')
                    ->references('id')
                    ->on('ref_education_levels')
                    ->restrictOnDelete();

                $table->index(['student_violation_type_id', 'education_level_id'], 'svg_type_lvl_idx');
            });
        }

        if (! Schema::hasTable('student_violation_sanctions')) {
            Schema::create('student_violation_sanctions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('student_violation_type_id');
                $table->string('name', 255);
                $table->timestamps();

                $table->foreign('student_violation_type_id', 'svs_type_fk')
                    ->references('id')
                    ->on('student_violation_types')
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('student_violations')) {
            Schema::create('student_violations', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('ref_academic_period_id');
                $table->unsignedBigInteger('student_violation_type_id');
                $table->unsignedBigInteger('student_violation_group_id');
                $table->unsignedBigInteger('student_violation_sanction_id');
                $table->string('name', 255);
                $table->string('location', 255);
                $table->date('violation_date');
                $table->unsignedSmallInteger('points')->default(0);
                $table->string('supporting_file_path', 255)->nullable();
                $table->boolean('is_valid')->default(false);
                $table->unsignedBigInteger('validated_by')->nullable();
                $table->timestamp('validated_at')->nullable();
                $table->timestamps();

                $table->foreign('student_id', 'sv_stu_fk')
                    ->references('id')
                    ->on('academic_students')
                    ->cascadeOnDelete();

                $table->foreign('ref_academic_period_id', 'sv_ap_fk')
                    ->references('id')
                    ->on('ref_academic_periods')
                    ->restrictOnDelete();

                $table->foreign('student_violation_type_id', 'sv_type_fk')
                    ->references('id')
                    ->on('student_violation_types')
                    ->restrictOnDelete();

                $table->foreign('student_violation_group_id', 'sv_grp_fk')
                    ->references('id')
                    ->on('student_violation_groups')
                    ->restrictOnDelete();

                $table->foreign('student_violation_sanction_id', 'sv_sanc_fk')
                    ->references('id')
                    ->on('student_violation_sanctions')
                    ->restrictOnDelete();

                $table->foreign('validated_by', 'sv_val_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();

                $table->index(
                    ['ref_academic_period_id', 'student_violation_type_id', 'student_violation_group_id'],
                    'sv_filter_idx',
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_violations');
        Schema::dropIfExists('student_violation_sanctions');
        Schema::dropIfExists('student_violation_groups');
        Schema::dropIfExists('student_violation_types');
        Schema::dropIfExists('student_achievement_types');

        if (Schema::hasTable('student_activity_ranks') && Schema::hasColumn('student_activity_ranks', 'is_system_default')) {
            Schema::table('student_activity_ranks', function (Blueprint $table): void {
                $table->dropColumn('is_system_default');
            });
        }
    }
};
