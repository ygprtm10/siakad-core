<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend existing academic_lecturers table to support full SIM Akademik
     * Portal > Pegawai (Employee) profiles without duplicating the lecturer table.
     *
     * SQLite + MySQL compatible.
     */
    public function up(): void
    {
        if (! Schema::hasTable('academic_lecturers')) {
            return;
        }

        $table = 'academic_lecturers';

        Schema::table($table, function (Blueprint $blueprint) use ($table): void {
            if (Schema::hasColumn($table, 'homebase_program_id')) {
                $blueprint->unsignedBigInteger('homebase_program_id')->nullable()->change();
            }

            if (Schema::hasColumn($table, 'back_title')) {
                $blueprint->string('back_title', 80)->nullable()->change();
            }

            if (Schema::hasColumn($table, 'nuptk')) {
                $blueprint->string('nuptk', 30)->nullable()->change();
            }

            // Identity fields
            if (! Schema::hasColumn($table, 'nip')) {
                $blueprint->string('nip', 30)->nullable()->unique();
            }

            if (! Schema::hasColumn($table, 'nidk')) {
                $blueprint->string('nidk', 20)->nullable();
            }

            if (! Schema::hasColumn($table, 'nupn')) {
                $blueprint->string('nupn', 30)->nullable();
            }

            if (! Schema::hasColumn($table, 'nbm')) {
                $blueprint->string('nbm', 30)->nullable();
            }

            if (! Schema::hasColumn($table, 'gender')) {
                $blueprint->string('gender', 10)->nullable();
            }

            if (! Schema::hasColumn($table, 'birth_place')) {
                $blueprint->string('birth_place', 120)->nullable();
            }

            if (! Schema::hasColumn($table, 'birth_date')) {
                $blueprint->date('birth_date')->nullable();
            }

            if (! Schema::hasColumn($table, 'religion_id')) {
                $blueprint->foreignId('religion_id')
                    ->nullable()
                    ->constrained('ref_religions')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn($table, 'photo_path')) {
                $blueprint->string('photo_path', 255)->nullable();
            }

            // Tab: Kontak
            if (! Schema::hasColumn($table, 'mobile_phone')) {
                $blueprint->string('mobile_phone', 30)->nullable();
            }

            if (! Schema::hasColumn($table, 'mobile_phone_ownership')) {
                $blueprint->string('mobile_phone_ownership', 50)->nullable();
            }

            if (! Schema::hasColumn($table, 'campus_email')) {
                $blueprint->string('campus_email', 150)->nullable();
            }

            if (! Schema::hasColumn($table, 'personal_email')) {
                $blueprint->string('personal_email', 150)->nullable();
            }

            if (! Schema::hasColumn($table, 'home_address')) {
                $blueprint->text('home_address')->nullable();
            }

            // Tab: Kepegawaian
            if (! Schema::hasColumn($table, 'homebase_type')) {
                $blueprint->string('homebase_type', 30)->default('study_program')->index();
            }

            if (! Schema::hasColumn($table, 'homebase_id')) {
                $blueprint->unsignedBigInteger('homebase_id')->nullable()->index();
            }

            if (! Schema::hasColumn($table, 'employee_status_id')) {
                $blueprint->foreignId('employee_status_id')
                    ->nullable()
                    ->constrained('ref_employee_active_statuses')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn($table, 'employee_type_id')) {
                $blueprint->foreignId('employee_type_id')
                    ->nullable()
                    ->constrained('ref_employee_types')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn($table, 'functional_position_id')) {
                $blueprint->foreignId('functional_position_id')
                    ->nullable()
                    ->constrained('ref_functional_positions')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn($table, 'rank_id')) {
                $blueprint->foreignId('rank_id')
                    ->nullable()
                    ->constrained('ref_rank_grades')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn($table, 'structural_position_id')) {
                $blueprint->foreignId('structural_position_id')
                    ->nullable()
                    ->constrained('ref_structural_positions')
                    ->nullOnDelete();
            }

            // Tab: Pembimbing
            if (! Schema::hasColumn($table, 'academic_advisor_quota')) {
                $blueprint->unsignedSmallInteger('academic_advisor_quota')->nullable();
            }

            if (! Schema::hasColumn($table, 'thesis_advisor_quota')) {
                $blueprint->unsignedSmallInteger('thesis_advisor_quota')->nullable();
            }

            // Metadata for Cetak Biodata
            if (! Schema::hasColumn($table, 'last_education_id')) {
                $blueprint->foreignId('last_education_id')
                    ->nullable()
                    ->constrained('ref_education_levels')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn($table, 'alma_mater_university')) {
                $blueprint->string('alma_mater_university', 150)->nullable();
            }

            if (! Schema::hasColumn($table, 'field_of_study')) {
                $blueprint->string('field_of_study', 150)->nullable();
            }
        });

        // Backfill homebase_type, homebase_id, campus_email, and nip for any pre-existing lecturer rows.
        DB::table($table)
            ->whereNull('homebase_id')
            ->whereNotNull('homebase_program_id')
            ->update([
                'homebase_type' => 'study_program',
                'homebase_id' => DB::raw('homebase_program_id'),
            ]);

        DB::table($table)
            ->whereNull('campus_email')
            ->whereNotNull('email')
            ->update([
                'campus_email' => DB::raw('email'),
            ]);

        DB::table($table)
            ->whereNull('nip')
            ->whereNotNull('nidn')
            ->update([
                'nip' => DB::raw('nidn'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Additive migration intentionally preserves existing academic_lecturers columns on rollback.
    }
};
