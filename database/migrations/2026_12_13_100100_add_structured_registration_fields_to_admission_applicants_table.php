<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add structured registration form fields to admission_applicants (SQLite & MySQL compatible).
     */
    public function up(): void
    {
        Schema::table('admission_applicants', function (Blueprint $table): void {
            if (! Schema::hasColumn('admission_applicants', 'nationality')) {
                $table->string('nationality', 60)->default('Indonesia')->after('birth_date');
            }

            if (! Schema::hasColumn('admission_applicants', 'school_province_id')) {
                $table->string('school_province_id', 20)->nullable()->after('postal_code');
            }

            if (! Schema::hasColumn('admission_applicants', 'school_regency_id')) {
                $table->string('school_regency_id', 20)->nullable()->after('school_province_id');
            }

            if (! Schema::hasColumn('admission_applicants', 'school_type')) {
                $table->string('school_type', 50)->nullable()->after('school_regency_id');
            }

            if (! Schema::hasColumn('admission_applicants', 'school_npsn_name')) {
                $table->string('school_npsn_name', 150)->nullable()->after('school_type');
            }

            if (! Schema::hasColumn('admission_applicants', 'school_major')) {
                $table->string('school_major', 80)->nullable()->after('school_npsn_name');
            }

            if (! Schema::hasColumn('admission_applicants', 'second_study_program_id')) {
                $table->foreignId('second_study_program_id')
                    ->nullable()
                    ->after('second_choice_program_id')
                    ->constrained('ref_study_programs')
                    ->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_applicants', function (Blueprint $table): void {
            if (Schema::hasColumn('admission_applicants', 'second_study_program_id')) {
                $table->dropConstrainedForeignId('second_study_program_id');
            }

            $columnsToDrop = array_values(array_filter([
                'nationality',
                'school_province_id',
                'school_regency_id',
                'school_type',
                'school_npsn_name',
                'school_major',
            ], static fn (string $column): bool => Schema::hasColumn('admission_applicants', $column)));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
