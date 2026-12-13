<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add complete SEVIMA Data Periode fields (Pelengkap, Pengaturan, and 8 Keterangan rich-text templates)
     * to admission_tracks.
     */
    public function up(): void
    {
        Schema::table('admission_tracks', function (Blueprint $table): void {
            // Pelengkap
            $table->date('start_date')->nullable()->after('selection_process_type');
            $table->date('end_date')->nullable()->after('start_date');
            $table->boolean('is_paid')->default(true)->after('reregistration_end_date');
            $table->unsignedSmallInteger('reregistration_reminder_days')->nullable()->after('max_unique_nik');
            $table->unsignedSmallInteger('max_kipk_points')->default(0)->after('reregistration_reminder_days');

            // Pengaturan
            $table->unsignedSmallInteger('max_entry_year')->nullable()->after('allows_referral');
            $table->unsignedSmallInteger('max_graduation_year')->nullable()->after('max_entry_year');
            $table->date('min_birth_date')->nullable()->after('max_graduation_year');
            $table->date('max_birth_date')->nullable()->after('min_birth_date');
            $table->boolean('show_quota')->default(true)->after('max_birth_date');
            $table->boolean('show_pesantren_data')->default(false)->after('show_quota');
            $table->boolean('show_selection_score')->default(false)->after('show_pesantren_data');
            $table->date('score_announcement_date')->nullable()->after('show_selection_score');
            $table->string('score_announcement_time', 10)->nullable()->after('score_announcement_date');
            $table->date('acceptance_announcement_date')->nullable()->after('score_announcement_time');
            $table->string('acceptance_announcement_time', 10)->nullable()->after('acceptance_announcement_date');
            $table->boolean('can_edit_biodata')->default(true)->after('acceptance_announcement_time');
            $table->boolean('can_change_program')->default(false)->after('can_edit_biodata');
            $table->boolean('can_choose_same_program')->default(false)->after('can_change_program');
            $table->boolean('can_choose_same_faculty')->default(true)->after('can_choose_same_program');
            $table->boolean('allows_voucher')->default(false)->after('can_choose_same_faculty');
            $table->boolean('opens_scholarship')->default(false)->after('allows_voucher');
            $table->boolean('generate_selection_invoice_on_finalization')->default(false)->after('opens_scholarship');
            $table->boolean('auto_pass_selection')->default(false)->after('generate_selection_invoice_on_finalization');

            // Keterangan (8 Rich-Text Templates)
            $table->longText('track_detail_info')->nullable()->after('notes');
            $table->longText('finalization_info')->nullable()->after('track_detail_info');
            $table->longText('registration_proof_info')->nullable()->after('finalization_info');
            $table->longText('exam_card_location_info')->nullable()->after('registration_proof_info');
            $table->longText('exam_card_lateness_info')->nullable()->after('exam_card_location_info');
            $table->longText('exam_card_notes_info')->nullable()->after('exam_card_lateness_info');
            $table->longText('accepted_info')->nullable()->after('exam_card_notes_info');
            $table->longText('rejected_info')->nullable()->after('accepted_info');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_tracks', function (Blueprint $table): void {
            $table->dropColumn([
                'start_date',
                'end_date',
                'is_paid',
                'reregistration_reminder_days',
                'max_kipk_points',
                'max_entry_year',
                'max_graduation_year',
                'min_birth_date',
                'max_birth_date',
                'show_quota',
                'show_pesantren_data',
                'show_selection_score',
                'score_announcement_date',
                'score_announcement_time',
                'acceptance_announcement_date',
                'acceptance_announcement_time',
                'can_edit_biodata',
                'can_change_program',
                'can_choose_same_program',
                'can_choose_same_faculty',
                'allows_voucher',
                'opens_scholarship',
                'generate_selection_invoice_on_finalization',
                'auto_pass_selection',
                'track_detail_info',
                'finalization_info',
                'registration_proof_info',
                'exam_card_location_info',
                'exam_card_lateness_info',
                'exam_card_notes_info',
                'accepted_info',
                'rejected_info',
            ]);
        });
    }
};
