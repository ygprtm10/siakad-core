<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create master reference tables for SPMB Selection:
     * Selection Types, Selection Compositions, Requirement Types,
     * Selection Requirements (with stage mappings), School Subjects,
     * and Report Card Assessments.
     */
    public function up(): void
    {
        Schema::create('ref_selection_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->string('passing_basis', 30)->default('score');
            $table->boolean('is_mandatory')->default(false);
            $table->boolean('uses_room')->default(false);
            $table->boolean('is_test_free')->default(false);
            $table->boolean('is_cbt')->default(false);
            $table->boolean('requires_scheduled_upload')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('ref_selection_compositions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->timestamps();
        });

        Schema::create('ref_requirement_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->json('requirement_groups')->nullable();
            $table->timestamps();
        });

        Schema::create('ref_selection_requirements', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->nullable();
            $table->string('name', 180);
            $table->string('requirement_input_type', 30)->default('file_upload');
            $table->foreignId('ref_requirement_type_id')
                ->nullable()
                ->constrained('ref_requirement_types')
                ->nullOnDelete();
            $table->string('requirement_group', 100)->nullable();
            $table->decimal('points', 6, 2)->default(0.00);
            $table->json('choice_options')->nullable();
            $table->string('template_path', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('ref_requirement_type_mappings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ref_selection_requirement_id')
                ->constrained('ref_selection_requirements')
                ->cascadeOnDelete();
            $table->foreignId('ref_requirement_type_id')
                ->constrained('ref_requirement_types')
                ->cascadeOnDelete();
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->unique(
                ['ref_selection_requirement_id', 'ref_requirement_type_id'],
                'ref_req_type_mappings_unique',
            );
        });

        Schema::create('ref_school_subjects', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->timestamps();
        });

        Schema::create('ref_report_card_assessments', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->string('assessment_category', 50);
            $table->foreignId('ref_school_subject_id')
                ->nullable()
                ->constrained('ref_school_subjects')
                ->nullOnDelete();
            $table->text('scoring_notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_report_card_assessments');
        Schema::dropIfExists('ref_school_subjects');
        Schema::dropIfExists('ref_requirement_type_mappings');
        Schema::dropIfExists('ref_selection_requirements');
        Schema::dropIfExists('ref_requirement_types');
        Schema::dropIfExists('ref_selection_compositions');
        Schema::dropIfExists('ref_selection_types');
    }
};
