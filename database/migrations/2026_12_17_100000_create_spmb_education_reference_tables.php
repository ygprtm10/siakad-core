<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create master reference tables for SPMB Education:
     * Education Levels, Institution Types, Schools, Universities,
     * and University Study Programs.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_education_levels')) {
            Schema::create('ref_education_levels', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 100);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_institution_types')) {
            Schema::create('ref_institution_types', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_education_level_id')
                    ->constrained('ref_education_levels')
                    ->cascadeOnDelete();
                $table->string('name', 100);
                $table->timestamps();

                $table->index(['ref_education_level_id', 'name'], 'ref_institution_types_level_name_idx');
            });
        }

        if (! Schema::hasTable('ref_schools')) {
            Schema::create('ref_schools', function (Blueprint $table): void {
                $table->id();
                $table->string('npsn', 20)->unique();
                $table->string('province_id', 20)->nullable()->index();
                $table->string('regency_id', 20)->nullable()->index();
                $table->string('school_type', 40)->default('SMA');
                $table->string('name', 180)->index();
                $table->string('address', 255);
                $table->string('rt', 10)->nullable();
                $table->string('rw', 10)->nullable();
                $table->string('postal_code', 10)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('website', 150)->nullable();
                $table->string('accreditation', 30)->nullable();
                $table->timestamps();

                $table->index(['province_id', 'regency_id'], 'ref_schools_province_regency_idx');
            });
        }

        if (! Schema::hasTable('ref_universities')) {
            Schema::create('ref_universities', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 180)->index();
                $table->string('address', 255)->nullable();
                $table->string('phone', 50)->nullable();
                $table->boolean('is_pmb_partner')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_university_study_programs')) {
            Schema::create('ref_university_study_programs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_university_id')
                    ->constrained('ref_universities')
                    ->cascadeOnDelete();
                $table->string('code', 20);
                $table->string('name', 150);
                $table->foreignId('ref_education_level_id')
                    ->nullable()
                    ->constrained('ref_education_levels')
                    ->nullOnDelete();
                $table->string('address', 255)->nullable();
                $table->string('phone', 50)->nullable();
                $table->timestamps();

                $table->unique(
                    ['ref_university_id', 'code'],
                    'ref_univ_study_programs_univ_code_unique',
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_university_study_programs');
        Schema::dropIfExists('ref_universities');
        Schema::dropIfExists('ref_schools');
        Schema::dropIfExists('ref_institution_types');
        Schema::dropIfExists('ref_education_levels');
    }
};
