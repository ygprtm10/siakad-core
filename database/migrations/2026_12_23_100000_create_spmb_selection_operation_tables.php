<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create SPMB selection operation tables storing per-applicant selection stage scores
     * and per-applicant selection requirement verifications.
     */
    public function up(): void
    {
        Schema::create('admission_applicant_selections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_applicant_id')
                ->constrained('admission_applicants')
                ->cascadeOnDelete();
            $table->foreignId('ref_selection_type_id')
                ->constrained('ref_selection_types')
                ->cascadeOnDelete();
            $table->string('exam_number', 40)->nullable()->index();
            $table->decimal('score', 6, 2)->nullable();
            $table->json('composition_scores')->nullable();
            $table->string('passing_status', 30)->default('pending')->index();
            $table->string('document_path', 255)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['admission_applicant_id', 'ref_selection_type_id'],
                'adm_app_selections_unique',
            );
        });

        Schema::create('admission_applicant_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_applicant_id')
                ->constrained('admission_applicants')
                ->cascadeOnDelete();
            $table->foreignId('ref_requirement_type_id')
                ->constrained('ref_requirement_types')
                ->cascadeOnDelete();
            $table->foreignId('ref_selection_requirement_id')
                ->constrained('ref_selection_requirements')
                ->cascadeOnDelete();
            $table->string('file_path', 255)->nullable();
            $table->string('selected_option', 150)->nullable();
            $table->string('verification_status', 30)->default('pending')->index();
            $table->decimal('requirement_points', 6, 2)->default(0.00);
            $table->decimal('choice_points', 6, 2)->default(0.00);
            $table->string('notes', 255)->nullable();
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['admission_applicant_id', 'ref_selection_requirement_id'],
                'adm_app_requirements_unique',
            );
            $table->index(
                ['admission_applicant_id', 'ref_requirement_type_id'],
                'adm_app_requirements_type_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_applicant_requirements');
        Schema::dropIfExists('admission_applicant_selections');
    }
};
