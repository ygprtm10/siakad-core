<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add normalized OBE outcome management tables (graduate profiles, university CPLs,
     * CPL performance indicators) and extend study_program_cpls additively.
     */
    public function up(): void
    {
        if (! Schema::hasTable('study_program_graduate_profiles')) {
            Schema::create('study_program_graduate_profiles', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_curriculum_id')
                    ->constrained('study_program_curricula', 'id', 'spgp_curriculum_fk')
                    ->cascadeOnDelete();
                $table->string('code', 30);
                $table->string('name', 180);
                $table->text('description_id');
                $table->text('description_en')->nullable();
                $table->text('profession');
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(
                    ['study_program_curriculum_id', 'code'],
                    'spgp_curr_code_unique',
                );
            });
        }

        if (! Schema::hasTable('university_cpls')) {
            Schema::create('university_cpls', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique('university_cpls_code_unique');
                $table->text('description_id');
                $table->text('description_en')->nullable();
                $table->decimal('target_score', 5, 2)->default(70.00);
                $table->string('category', 40)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('study_program_cpls')) {
            Schema::table('study_program_cpls', function (Blueprint $table): void {
                if (! Schema::hasColumn('study_program_cpls', 'category')) {
                    $table->string('category', 40)->nullable()->after('description_en');
                }

                if (! Schema::hasColumn('study_program_cpls', 'university_cpl_id')) {
                    $table->foreignId('university_cpl_id')
                        ->nullable()
                        ->after('category')
                        ->constrained('university_cpls', 'id', 'spcpl_univ_cpl_fk')
                        ->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('study_program_cpl_indicators')) {
            Schema::create('study_program_cpl_indicators', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_cpl_id')
                    ->constrained('study_program_cpls', 'id', 'spcpli_cpl_fk')
                    ->cascadeOnDelete();
                $table->string('code', 30);
                $table->text('description_id');
                $table->text('description_en')->nullable();
                $table->string('category', 40)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(
                    ['study_program_cpl_id', 'code'],
                    'spcpli_cpl_code_unique',
                );
            });
        }
    }

    /**
     * Reverse the outcome management tables and additive columns safely across SQLite and MySQL.
     */
    public function down(): void
    {
        Schema::dropIfExists('study_program_cpl_indicators');

        if (Schema::hasTable('study_program_cpls')) {
            if (Schema::hasColumn('study_program_cpls', 'university_cpl_id')) {
                Schema::table('study_program_cpls', function (Blueprint $table): void {
                    if (DB::getDriverName() !== 'sqlite') {
                        $table->dropForeign('spcpl_univ_cpl_fk');
                    }

                    $table->dropColumn('university_cpl_id');
                });
            }

            if (Schema::hasColumn('study_program_cpls', 'category')) {
                Schema::table('study_program_cpls', function (Blueprint $table): void {
                    $table->dropColumn('category');
                });
            }
        }

        Schema::dropIfExists('university_cpls');
        Schema::dropIfExists('study_program_graduate_profiles');
    }
};
