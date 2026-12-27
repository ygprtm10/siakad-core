<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend graduation_groups and create normalized tables for:
     * 1. Perkuliahan > Data Wisuda > Periode Wisuda > Kelompok Wisuda
     *    - graduation_groups (invitations_per_participant, seat_capacity, persons_per_invitation)
     *    - graduation_group_study_programs
     * 2. Perkuliahan > Data Wisuda > Peserta Wisuda
     *    - graduation_participants
     * 3. Perkuliahan > Semester Pendek > Konfigurasi Semester Pendek
     *    - short_semester_configs
     *    - short_semester_config_systems
     */
    public function up(): void
    {
        if (Schema::hasTable('graduation_groups')) {
            Schema::table('graduation_groups', function (Blueprint $table): void {
                if (! Schema::hasColumn('graduation_groups', 'invitations_per_participant')) {
                    $table->unsignedSmallInteger('invitations_per_participant')->default(2);
                }

                if (! Schema::hasColumn('graduation_groups', 'seat_capacity')) {
                    $table->unsignedInteger('seat_capacity')->default(0);
                }

                if (! Schema::hasColumn('graduation_groups', 'persons_per_invitation')) {
                    $table->unsignedSmallInteger('persons_per_invitation')->default(1);
                }
            });
        }

        if (! Schema::hasTable('graduation_group_study_programs')) {
            Schema::create('graduation_group_study_programs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('graduation_group_id')
                    ->constrained('graduation_groups', 'id', 'ggsp_grp_fk')
                    ->cascadeOnDelete();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs', 'id', 'ggsp_prodi_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['graduation_group_id', 'study_program_id'],
                    'ggsp_unique',
                );
            });
        }

        if (! Schema::hasTable('graduation_participants')) {
            Schema::create('graduation_participants', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('graduation_period_id')
                    ->constrained('graduation_periods', 'id', 'gpart_gp_fk')
                    ->cascadeOnDelete();
                $table->foreignId('graduation_group_id')
                    ->nullable()
                    ->constrained('graduation_groups', 'id', 'gpart_gg_fk')
                    ->nullOnDelete();
                $table->foreignId('yudisium_application_id')
                    ->constrained('yudisium_applications', 'id', 'gpart_ya_fk')
                    ->cascadeOnDelete();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'gpart_stu_fk')
                    ->cascadeOnDelete();
                $table->boolean('agrees_to_attend')->default(false);
                $table->boolean('is_validated')->default(false);
                $table->timestamp('validated_at')->nullable();
                $table->foreignId('validated_by')
                    ->nullable()
                    ->constrained('users', 'id', 'gpart_val_user_fk')
                    ->nullOnDelete();
                $table->boolean('is_present')->default(false);
                $table->unsignedSmallInteger('invitations_count')->default(0);
                $table->unsignedSmallInteger('extra_invitations_count')->default(0);
                $table->timestamps();

                $table->unique(
                    ['graduation_period_id', 'student_id'],
                    'gpart_gp_student_unique',
                );
                $table->index(['graduation_period_id', 'graduation_group_id'], 'gpart_gp_gg_idx');
                $table->index(['yudisium_application_id'], 'gpart_ya_idx');
            });
        }

        if (! Schema::hasTable('short_semester_configs')) {
            Schema::create('short_semester_configs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs', 'id', 'ssc_prodi_fk')
                    ->cascadeOnDelete();
                $table->boolean('is_open')->default(false);
                $table->string('course_scope', 30)->nullable();
                $table->timestamps();

                $table->unique(['study_program_id'], 'ssc_prodi_unique');
                $table->index(['is_open', 'course_scope'], 'ssc_open_scope_idx');
            });
        }

        if (! Schema::hasTable('short_semester_config_systems')) {
            Schema::create('short_semester_config_systems', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('short_semester_config_id')
                    ->constrained('short_semester_configs', 'id', 'sscs_cfg_fk')
                    ->cascadeOnDelete();
                $table->foreignId('lecture_system_id')
                    ->constrained('ref_learning_systems', 'id', 'sscs_ls_fk')
                    ->cascadeOnDelete();
                $table->decimal('tariff_amount', 14, 2)->nullable();
                $table->timestamps();

                $table->unique(
                    ['short_semester_config_id', 'lecture_system_id'],
                    'sscs_cfg_ls_unique',
                );
            });
        }
    }

    /**
     * Safely reverse additive tables and columns.
     */
    public function down(): void
    {
        Schema::dropIfExists('short_semester_config_systems');
        Schema::dropIfExists('short_semester_configs');
        Schema::dropIfExists('graduation_participants');
        Schema::dropIfExists('graduation_group_study_programs');

        if (Schema::hasTable('graduation_groups')) {
            Schema::table('graduation_groups', function (Blueprint $table): void {
                $columns = array_values(array_filter(
                    ['invitations_per_participant', 'seat_capacity', 'persons_per_invitation'],
                    static fn (string $column): bool => Schema::hasColumn('graduation_groups', $column),
                ));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
