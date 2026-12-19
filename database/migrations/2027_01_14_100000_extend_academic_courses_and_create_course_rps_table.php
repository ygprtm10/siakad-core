<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend academic_courses additively for SIM Akademik Perkuliahan > Manajemen Kurikulum
     * and create the course_rps table for RPS Excel import and fill-status tracking.
     */
    public function up(): void
    {
        if (Schema::hasTable('academic_courses')) {
            Schema::table('academic_courses', function (Blueprint $table): void {
                if (! Schema::hasColumn('academic_courses', 'curriculum_year')) {
                    $table->string('curriculum_year', 10)->default('2026')->index()->after('study_program_id');
                }

                if (! Schema::hasColumn('academic_courses', 'credits')) {
                    $table->decimal('credits', 5, 2)->default(0.00)->after('total_credits');
                }

                if (! Schema::hasColumn('academic_courses', 'course_type_id')) {
                    $table->foreignId('course_type_id')
                        ->nullable()
                        ->after('course_type')
                        ->constrained('ref_course_types')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('academic_courses', 'course_group_id')) {
                    $table->foreignId('course_group_id')
                        ->nullable()
                        ->after('course_type_id')
                        ->constrained('ref_course_groups')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('academic_courses', 'coordinator_id')) {
                    $table->foreignId('coordinator_id')
                        ->nullable()
                        ->after('course_group_id')
                        ->constrained('academic_lecturers')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('academic_courses', 'has_cpl')) {
                    $table->boolean('has_cpl')->default(false)->after('is_active');
                }

                if (! Schema::hasColumn('academic_courses', 'has_cpmk')) {
                    $table->boolean('has_cpmk')->default(false)->after('has_cpl');
                }
            });

            DB::table('academic_courses')
                ->where('credits', 0)
                ->where('total_credits', '>', 0)
                ->update(['credits' => DB::raw('total_credits')]);

            Schema::table('academic_courses', function (Blueprint $table): void {
                if (Schema::hasIndex('academic_courses', 'academic_courses_program_code_unique')) {
                    $table->dropUnique('academic_courses_program_code_unique');
                }

                if (! Schema::hasIndex('academic_courses', 'academic_courses_year_code_program_unique')) {
                    $table->unique(
                        ['curriculum_year', 'code', 'study_program_id'],
                        'academic_courses_year_code_program_unique',
                    );
                }
            });
        }

        if (! Schema::hasTable('course_rps')) {
            Schema::create('course_rps', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('course_id')
                    ->unique()
                    ->constrained('academic_courses')
                    ->cascadeOnDelete();
                $table->date('compiled_date');
                $table->text('description_id');
                $table->text('description_en')->nullable();
                $table->text('objectives');
                $table->text('learning_materials')->nullable();
                $table->text('primary_references')->nullable();
                $table->text('secondary_references')->nullable();
                $table->text('software_media')->nullable();
                $table->text('hardware_media')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the course_rps table and additive academic_courses columns safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_rps');

        if (Schema::hasTable('academic_courses')) {
            Schema::table('academic_courses', function (Blueprint $table): void {
                if (Schema::hasIndex('academic_courses', 'academic_courses_year_code_program_unique')) {
                    $table->dropUnique('academic_courses_year_code_program_unique');
                }

                if (Schema::hasColumn('academic_courses', 'coordinator_id')) {
                    $table->dropConstrainedForeignId('coordinator_id');
                }

                if (Schema::hasColumn('academic_courses', 'course_group_id')) {
                    $table->dropConstrainedForeignId('course_group_id');
                }

                if (Schema::hasColumn('academic_courses', 'course_type_id')) {
                    $table->dropConstrainedForeignId('course_type_id');
                }

                foreach (['has_cpmk', 'has_cpl', 'credits', 'curriculum_year'] as $column) {
                    if (Schema::hasColumn('academic_courses', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
