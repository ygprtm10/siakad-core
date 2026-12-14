<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend registration period tariff/questionnaire tables and create relational
     * tables for selection stages, selection compositions, and registration requirements.
     */
    public function up(): void
    {
        Schema::table('admission_track_tariffs', function (Blueprint $table): void {
            if (! Schema::hasColumn('admission_track_tariffs', 'ref_program_type_id')) {
                $table->foreignId('ref_program_type_id')
                    ->nullable()
                    ->after('admission_track_id')
                    ->constrained('ref_program_types')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('admission_track_tariffs', 'end_date')) {
                $table->date('end_date')
                    ->nullable()
                    ->after('amount');
            }
        });

        Schema::create('admission_track_selections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->cascadeOnDelete();
            $table->foreignId('ref_study_program_id')
                ->constrained('ref_study_programs')
                ->cascadeOnDelete();
            $table->foreignId('ref_selection_type_id')
                ->constrained('ref_selection_types')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence_order')->default(1);
            $table->decimal('weight_percentage', 5, 2)->default(100.00);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();

            $table->unique(
                ['admission_track_id', 'ref_study_program_id', 'ref_selection_type_id'],
                'adm_track_selections_unique',
            );
        });

        Schema::create('admission_track_selection_compositions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->cascadeOnDelete();
            $table->foreignId('ref_selection_type_id')
                ->constrained('ref_selection_types')
                ->cascadeOnDelete();
            $table->foreignId('ref_program_type_id')
                ->constrained('ref_program_types')
                ->cascadeOnDelete();
            $table->foreignId('ref_selection_composition_id')
                ->constrained('ref_selection_compositions')
                ->cascadeOnDelete();
            $table->decimal('weight_percentage', 5, 2)->default(100.00);
            $table->timestamps();

            $table->unique(
                [
                    'admission_track_id',
                    'ref_selection_type_id',
                    'ref_program_type_id',
                    'ref_selection_composition_id',
                ],
                'adm_track_sel_comp_unique',
            );
        });

        Schema::create('admission_track_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->cascadeOnDelete();
            $table->foreignId('ref_requirement_type_id')
                ->constrained('ref_requirement_types')
                ->cascadeOnDelete();
            $table->foreignId('ref_selection_requirement_id')
                ->constrained('ref_selection_requirements')
                ->cascadeOnDelete();
            $table->boolean('is_mandatory')->default(true);
            $table->boolean('requires_upload')->default(true);
            $table->unsignedTinyInteger('document_count')->nullable();
            $table->timestamps();

            $table->unique(
                ['admission_track_id', 'ref_requirement_type_id', 'ref_selection_requirement_id'],
                'adm_track_requirements_unique',
            );
        });

        Schema::table('admission_track_questionnaires', function (Blueprint $table): void {
            if (! Schema::hasColumn('admission_track_questionnaires', 'ref_questionnaire_question_id')) {
                $table->foreignId('ref_questionnaire_question_id')
                    ->nullable()
                    ->after('admission_track_id')
                    ->constrained('ref_questionnaire_questions')
                    ->cascadeOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_track_questionnaires', function (Blueprint $table): void {
            if (Schema::hasColumn('admission_track_questionnaires', 'ref_questionnaire_question_id')) {
                $table->dropConstrainedForeignId('ref_questionnaire_question_id');
            }
        });

        Schema::dropIfExists('admission_track_requirements');
        Schema::dropIfExists('admission_track_selection_compositions');
        Schema::dropIfExists('admission_track_selections');

        Schema::table('admission_track_tariffs', function (Blueprint $table): void {
            if (Schema::hasColumn('admission_track_tariffs', 'end_date')) {
                $table->dropColumn('end_date');
            }

            if (Schema::hasColumn('admission_track_tariffs', 'ref_program_type_id')) {
                $table->dropConstrainedForeignId('ref_program_type_id');
            }
        });
    }
};
