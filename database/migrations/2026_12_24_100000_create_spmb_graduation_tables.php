<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create SPMB graduation tables for per-choice program recommendations
     * and cancelled NIM tracking (SEVIMA list_kelulusan & ms_batalnim).
     */
    public function up(): void
    {
        Schema::create('admission_applicant_choices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_applicant_id')
                ->constrained('admission_applicants')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('choice_number');
            $table->foreignId('ref_study_program_id')
                ->constrained('ref_study_programs')
                ->cascadeOnDelete();
            $table->decimal('final_score', 6, 2)->nullable();
            $table->string('recommendation_status', 30)->default('pending')->index();
            $table->boolean('is_reserve')->default(false);
            $table->boolean('is_validated')->default(false)->index();
            $table->boolean('is_email_sent')->default(false)->index();
            $table->timestamps();

            $table->unique(
                ['admission_applicant_id', 'choice_number'],
                'adm_app_choices_unique',
            );
            $table->index(
                ['ref_study_program_id', 'recommendation_status'],
                'adm_app_choices_program_status_idx',
            );
        });

        Schema::create('admission_cancelled_nims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->nullable()
                ->constrained('admission_tracks')
                ->nullOnDelete();
            $table->foreignId('ref_study_program_id')
                ->constrained('ref_study_programs')
                ->cascadeOnDelete();
            $table->string('nim', 40)->unique();
            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(
                ['admission_track_id', 'ref_study_program_id'],
                'adm_cancelled_nims_track_prog_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_cancelled_nims');
        Schema::dropIfExists('admission_applicant_choices');
    }
};
