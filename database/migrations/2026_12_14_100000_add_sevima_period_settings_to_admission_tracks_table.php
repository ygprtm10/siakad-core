<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add SEVIMA SPMB period settings metadata columns to admission_tracks.
     */
    public function up(): void
    {
        Schema::table('admission_tracks', function (Blueprint $table): void {
            $table->foreignId('admission_wave_id')
                ->nullable()
                ->after('id')
                ->constrained('admission_waves')
                ->nullOnDelete();
            $table->string('registration_type_label', 60)->default('Peserta Didik Baru')->after('learning_system');
            $table->string('education_level_label', 100)->default('Sarjana (S1)')->after('registration_type_label');
            $table->string('selection_process_type', 50)->default('Seleksi Bersama')->after('education_level_label');
            $table->date('finalization_end_date')->nullable()->after('selection_process_type');
            $table->date('reregistration_start_date')->nullable()->after('finalization_end_date');
            $table->date('reregistration_end_date')->nullable()->after('reregistration_start_date');
            $table->unsignedSmallInteger('va_expiry_days')->default(14)->after('reregistration_end_date');
            $table->unsignedSmallInteger('max_unique_nik')->default(2)->after('va_expiry_days');
            $table->string('applicant_code_prefix', 20)->nullable()->after('max_unique_nik');
            $table->unsignedSmallInteger('applicant_code_digits')->default(3)->after('applicant_code_prefix');
            $table->string('exam_number_prefix', 20)->nullable()->after('applicant_code_digits');
            $table->unsignedSmallInteger('exam_number_digits')->default(3)->after('exam_number_prefix');
            $table->unsignedSmallInteger('sort_order')->default(1)->after('exam_number_digits');
            $table->boolean('has_concentration')->default(false)->after('sort_order');
            $table->boolean('uses_report_card_scoring')->default(false)->after('has_concentration');
            $table->boolean('allows_referral')->default(true)->after('uses_report_card_scoring');
            $table->text('notes')->nullable()->after('allows_referral');
            $table->json('program_types')->nullable()->after('notes');
            $table->json('selection_stages')->nullable()->after('program_types');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_tracks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('admission_wave_id');
            $table->dropColumn([
                'registration_type_label',
                'education_level_label',
                'selection_process_type',
                'finalization_end_date',
                'reregistration_start_date',
                'reregistration_end_date',
                'va_expiry_days',
                'max_unique_nik',
                'applicant_code_prefix',
                'applicant_code_digits',
                'exam_number_prefix',
                'exam_number_digits',
                'sort_order',
                'has_concentration',
                'uses_report_card_scoring',
                'allows_referral',
                'notes',
                'program_types',
                'selection_stages',
            ]);
        });
    }
};
