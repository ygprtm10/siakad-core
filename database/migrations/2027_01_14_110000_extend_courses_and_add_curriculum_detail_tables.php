<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend academic_courses & course_rps additively and create normalized tables for
     * RPS developers, course lecturers, study program CPLs, course CPL mappings, and CPMKs.
     */
    public function up(): void
    {
        if (Schema::hasTable('academic_courses')) {
            Schema::table('academic_courses', function (Blueprint $table): void {
                if (! Schema::hasColumn('academic_courses', 'name_en')) {
                    $table->string('name_en', 180)->nullable()->after('name');
                }

                if (! Schema::hasColumn('academic_courses', 'sks_face_to_face')) {
                    $table->decimal('sks_face_to_face', 4, 2)->default(0.00)->after('credits');
                }

                if (! Schema::hasColumn('academic_courses', 'sks_practicum')) {
                    $table->decimal('sks_practicum', 4, 2)->default(0.00)->after('sks_face_to_face');
                }

                if (! Schema::hasColumn('academic_courses', 'sks_field_practice')) {
                    $table->decimal('sks_field_practice', 4, 2)->default(0.00)->after('sks_practicum');
                }

                if (! Schema::hasColumn('academic_courses', 'sks_simulation')) {
                    $table->decimal('sks_simulation', 4, 2)->default(0.00)->after('sks_field_practice');
                }

                if (! Schema::hasColumn('academic_courses', 'course_cluster')) {
                    $table->string('course_cluster', 150)->nullable()->after('course_group_id');
                }

                if (! Schema::hasColumn('academic_courses', 'is_mku')) {
                    $table->boolean('is_mku')->default(false)->after('is_active');
                }

                if (! Schema::hasColumn('academic_courses', 'has_sap')) {
                    $table->boolean('has_sap')->default(false)->after('is_mku');
                }

                if (! Schema::hasColumn('academic_courses', 'has_syllabus')) {
                    $table->boolean('has_syllabus')->default(false)->after('has_sap');
                }

                if (! Schema::hasColumn('academic_courses', 'has_teaching_material')) {
                    $table->boolean('has_teaching_material')->default(false)->after('has_syllabus');
                }

                if (! Schema::hasColumn('academic_courses', 'has_textbook')) {
                    $table->boolean('has_textbook')->default(false)->after('has_teaching_material');
                }

                if (! Schema::hasColumn('academic_courses', 'default_semester')) {
                    $table->unsignedTinyInteger('default_semester')->nullable()->after('has_textbook');
                }

                if (! Schema::hasColumn('academic_courses', 'is_locked_in_curriculum')) {
                    $table->boolean('is_locked_in_curriculum')->default(false)->after('default_semester');
                }
            });

            DB::table('academic_courses')
                ->where('sks_face_to_face', 0)
                ->where('sks_practicum', 0)
                ->where('sks_field_practice', 0)
                ->where('sks_simulation', 0)
                ->where('credits', '>', 0)
                ->update([
                    'sks_face_to_face' => DB::raw('CASE WHEN theory_credits > 0 THEN theory_credits ELSE credits END'),
                    'sks_practicum' => DB::raw('practice_credits'),
                ]);
        }

        if (! Schema::hasTable('course_rps_developers')) {
            Schema::create('course_rps_developers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('course_id')
                    ->constrained('academic_courses')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers')
                    ->restrictOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['course_id', 'employee_id'], 'course_rps_developers_course_employee_unique');
            });
        }

        if (! Schema::hasTable('course_lecturers')) {
            Schema::create('course_lecturers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('course_id')
                    ->constrained('academic_courses')
                    ->cascadeOnDelete();
                $table->foreignId('employee_id')
                    ->constrained('academic_lecturers')
                    ->restrictOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['course_id', 'employee_id'], 'course_lecturers_course_employee_unique');
            });
        }

        if (! Schema::hasTable('study_program_cpls')) {
            Schema::create('study_program_cpls', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs')
                    ->cascadeOnDelete();
                $table->string('curriculum_year', 10)->index();
                $table->string('code', 30);
                $table->text('description_id');
                $table->text('description_en')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(
                    ['study_program_id', 'curriculum_year', 'code'],
                    'study_program_cpls_program_year_code_unique',
                );
            });
        }

        if (! Schema::hasTable('course_cpl_mappings')) {
            Schema::create('course_cpl_mappings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('course_id')
                    ->constrained('academic_courses')
                    ->cascadeOnDelete();
                $table->foreignId('study_program_cpl_id')
                    ->constrained('study_program_cpls')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['course_id', 'study_program_cpl_id'],
                    'course_cpl_mappings_course_cpl_unique',
                );
            });
        }

        if (! Schema::hasTable('course_cpmks')) {
            Schema::create('course_cpmks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('course_id')
                    ->constrained('academic_courses')
                    ->cascadeOnDelete();
                $table->string('code', 30);
                $table->text('description_id');
                $table->text('description_en')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(['course_id', 'code'], 'course_cpmks_course_code_unique');
            });
        }

        if (Schema::hasTable('course_rps')) {
            Schema::table('course_rps', function (Blueprint $table): void {
                if (! Schema::hasColumn('course_rps', 'rps_version')) {
                    $table->string('rps_version', 50)->nullable()->after('compiled_date');
                }

                if (! Schema::hasColumn('course_rps', 'document_path')) {
                    $table->string('document_path', 255)->nullable()->after('hardware_media');
                }

                if (! Schema::hasColumn('course_rps', 'document_original_filename')) {
                    $table->string('document_original_filename', 255)->nullable()->after('document_path');
                }
            });
        }
    }

    /**
     * Reverse the new curriculum detail tables and additive columns safely.
     */
    public function down(): void
    {
        if (Schema::hasTable('course_rps')) {
            Schema::table('course_rps', function (Blueprint $table): void {
                foreach (['document_original_filename', 'document_path', 'rps_version'] as $column) {
                    if (Schema::hasColumn('course_rps', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        Schema::dropIfExists('course_cpmks');
        Schema::dropIfExists('course_cpl_mappings');
        Schema::dropIfExists('study_program_cpls');
        Schema::dropIfExists('course_lecturers');
        Schema::dropIfExists('course_rps_developers');

        if (Schema::hasTable('academic_courses')) {
            Schema::table('academic_courses', function (Blueprint $table): void {
                foreach ([
                    'is_locked_in_curriculum',
                    'default_semester',
                    'has_textbook',
                    'has_teaching_material',
                    'has_syllabus',
                    'has_sap',
                    'is_mku',
                    'course_cluster',
                    'sks_simulation',
                    'sks_field_practice',
                    'sks_practicum',
                    'sks_face_to_face',
                    'name_en',
                ] as $column) {
                    if (Schema::hasColumn('academic_courses', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
