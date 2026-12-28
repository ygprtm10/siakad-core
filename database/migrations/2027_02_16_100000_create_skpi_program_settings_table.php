<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive skpi_program_settings table for SIM Akademik
     * Kemahasiswaan > SKPI > Setting Informasi Prodi (SQLite + MySQL compatible).
     */
    public function up(): void
    {
        if (Schema::hasTable('skpi_program_settings')) {
            return;
        }

        Schema::create('skpi_program_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('study_program_id');
            $table->unsignedBigInteger('further_education_level_id')->nullable();
            $table->string('admission_requirements', 255);
            $table->string('admission_requirements_en', 255);
            $table->string('study_duration', 100);
            $table->string('education_type', 150);
            $table->string('education_type_en', 150);
            $table->string('further_education_type', 150);
            $table->string('further_education_type_en', 150);
            $table->string('kkni_level', 100)->nullable();
            $table->string('professional_status', 150)->nullable();
            $table->string('instruction_language', 150);
            $table->string('instruction_language_en', 150);
            $table->string('skpi_number_format', 150)->nullable();
            $table->longText('kkni_introduction');
            $table->longText('kkni_introduction_en');
            $table->longText('kkni_info');
            $table->longText('kkni_info_en');
            $table->longText('working_capability');
            $table->longText('working_capability_en')->nullable();
            $table->longText('knowledge_competency');
            $table->longText('knowledge_competency_en')->nullable();
            $table->longText('special_attitude');
            $table->longText('special_attitude_en')->nullable();
            $table->timestamps();

            $table->unique('study_program_id', 'skpi_prodi_uq');
            $table->foreign('study_program_id', 'skpi_prodi_fk')
                ->references('id')
                ->on('ref_study_programs')
                ->cascadeOnDelete();
            $table->foreign('further_education_level_id', 'skpi_further_lvl_fk')
                ->references('id')
                ->on('ref_education_levels')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migration cleanly.
     */
    public function down(): void
    {
        Schema::dropIfExists('skpi_program_settings');
    }
};
