<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create ref_study_concentrations and ref_university_education_levels,
     * and ensure ref_learning_systems carries is_active idempotently.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_study_concentrations')) {
            Schema::create('ref_study_concentrations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_study_program_id')
                    ->constrained('ref_study_programs')
                    ->cascadeOnDelete();
                $table->string('code', 30);
                $table->string('name', 150);
                $table->string('name_en', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['ref_study_program_id', 'code'], 'ref_study_concentrations_program_code_unique');
            });
        }

        if (! Schema::hasTable('ref_university_education_levels')) {
            Schema::create('ref_university_education_levels', function (Blueprint $table): void {
                $table->id();
                $table->string('degree_code', 20)->unique();
                $table->string('degree_name', 100);
                $table->unsignedTinyInteger('normal_study_semesters')->default(8);
                $table->unsignedTinyInteger('max_study_semesters')->default(14);
                $table->unsignedTinyInteger('max_leave_semesters')->default(4);
                $table->unsignedSmallInteger('max_rpl_transfer_credits')->default(100);
                $table->unsignedSmallInteger('min_graduation_credits')->default(144);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_learning_systems')) {
            Schema::create('ref_learning_systems', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 100);
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('ref_learning_systems', 'is_active')) {
            Schema::table('ref_learning_systems', function (Blueprint $table): void {
                $table->boolean('is_active')->default(true);
            });
        }
    }

    /**
     * Reverse the additive higher-education reference tables and columns safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_study_concentrations');
        Schema::dropIfExists('ref_university_education_levels');

        if (Schema::hasTable('ref_learning_systems') && Schema::hasColumn('ref_learning_systems', 'is_active')) {
            Schema::table('ref_learning_systems', function (Blueprint $table): void {
                $table->dropColumn('is_active');
            });
        }
    }
};
