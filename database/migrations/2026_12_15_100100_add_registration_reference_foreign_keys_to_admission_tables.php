<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add nullable relational foreign keys to admission_tracks and admission_track_study_programs
     * referencing the SPMB master reference tables while preserving existing legacy records.
     */
    public function up(): void
    {
        Schema::table('admission_tracks', function (Blueprint $table): void {
            $table->foreignId('ref_admission_wave_id')
                ->nullable()
                ->after('admission_wave_id')
                ->constrained('ref_admission_waves')
                ->nullOnDelete();
            $table->foreignId('ref_admission_track_id')
                ->nullable()
                ->after('ref_admission_wave_id')
                ->constrained('ref_admission_tracks')
                ->nullOnDelete();
            $table->foreignId('ref_learning_system_id')
                ->nullable()
                ->after('ref_admission_track_id')
                ->constrained('ref_learning_systems')
                ->nullOnDelete();
            $table->foreignId('ref_registration_type_id')
                ->nullable()
                ->after('ref_learning_system_id')
                ->constrained('ref_registration_types')
                ->nullOnDelete();
        });

        Schema::table('admission_track_study_programs', function (Blueprint $table): void {
            $table->foreignId('ref_program_type_id')
                ->nullable()
                ->after('ref_study_program_id')
                ->constrained('ref_program_types')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_track_study_programs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ref_program_type_id');
        });

        Schema::table('admission_tracks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ref_registration_type_id');
            $table->dropConstrainedForeignId('ref_learning_system_id');
            $table->dropConstrainedForeignId('ref_admission_track_id');
            $table->dropConstrainedForeignId('ref_admission_wave_id');
        });
    }
};
