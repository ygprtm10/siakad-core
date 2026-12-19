<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create ref_curriculum_years and curriculum_mandatory_elective_groups tables,
     * and additively extend university_cpls with curriculum_year and faculty_id
     * (SQLite + MySQL compatible, explicit short FK and index names under 64 chars).
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_curriculum_years')) {
            Schema::create('ref_curriculum_years', function (Blueprint $table): void {
                $table->id();
                $table->string('year', 10)->unique('rcy_year_unique');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->foreignId('effective_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'rcy_effective_period_fk')
                    ->nullOnDelete();
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('ref_curriculum_years', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_curriculum_years', 'year')) {
                    $table->string('year', 10)->unique('rcy_year_unique');
                }

                if (! Schema::hasColumn('ref_curriculum_years', 'start_date')) {
                    $table->date('start_date')->nullable();
                }

                if (! Schema::hasColumn('ref_curriculum_years', 'end_date')) {
                    $table->date('end_date')->nullable();
                }

                if (! Schema::hasColumn('ref_curriculum_years', 'effective_academic_period_id')) {
                    $table->foreignId('effective_academic_period_id')
                        ->nullable()
                        ->constrained('ref_academic_periods', 'id', 'rcy_effective_period_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('ref_curriculum_years', 'description')) {
                    $table->string('description', 255)->nullable();
                }
            });
        }

        if (! Schema::hasTable('curriculum_mandatory_elective_groups')) {
            Schema::create('curriculum_mandatory_elective_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('curriculum_year', 10)->index('cmeg_curriculum_year_idx');
                $table->foreignId('course_group_id')
                    ->constrained('ref_required_elective_groups', 'id', 'cmeg_group_fk')
                    ->restrictOnDelete();
                $table->foreignId('course_id')
                    ->constrained('academic_courses', 'id', 'cmeg_course_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['curriculum_year', 'course_group_id', 'course_id'],
                    'cmeg_unique_mapping',
                );
            });
        }

        if (Schema::hasTable('university_cpls')) {
            $addedCurriculumYear = ! Schema::hasColumn('university_cpls', 'curriculum_year');
            $addedFacultyId = ! Schema::hasColumn('university_cpls', 'faculty_id');

            if ($addedCurriculumYear || $addedFacultyId) {
                Schema::table('university_cpls', function (Blueprint $table) use ($addedCurriculumYear, $addedFacultyId): void {
                    if ($addedCurriculumYear) {
                        $table->string('curriculum_year', 10)
                            ->nullable()
                            ->after('id')
                            ->index('ucpl_curriculum_year_idx');
                    }

                    if ($addedFacultyId) {
                        $table->foreignId('faculty_id')
                            ->nullable()
                            ->after('curriculum_year')
                            ->constrained('ref_faculties', 'id', 'ucpl_faculty_fk')
                            ->nullOnDelete();
                    }
                });
            }

            if ($this->hasIndex('university_cpls', 'university_cpls_code_unique')) {
                Schema::table('university_cpls', function (Blueprint $table): void {
                    $table->dropUnique('university_cpls_code_unique');
                });
            }

            if (! $this->hasIndex('university_cpls', 'ucpl_year_code_unique')) {
                Schema::table('university_cpls', function (Blueprint $table): void {
                    $table->unique(['curriculum_year', 'code'], 'ucpl_year_code_unique');
                });
            }
        }
    }

    /**
     * Reverse the additive tables and columns safely across SQLite and MySQL.
     */
    public function down(): void
    {
        if (Schema::hasTable('university_cpls')) {
            if ($this->hasIndex('university_cpls', 'ucpl_year_code_unique')) {
                Schema::table('university_cpls', function (Blueprint $table): void {
                    $table->dropUnique('ucpl_year_code_unique');
                });
            }

            if (Schema::hasColumn('university_cpls', 'faculty_id')) {
                Schema::table('university_cpls', function (Blueprint $table): void {
                    if (DB::getDriverName() !== 'sqlite') {
                        $table->dropForeign('ucpl_faculty_fk');
                    }

                    $table->dropColumn('faculty_id');
                });
            }

            if (Schema::hasColumn('university_cpls', 'curriculum_year')) {
                if ($this->hasIndex('university_cpls', 'ucpl_curriculum_year_idx')) {
                    Schema::table('university_cpls', function (Blueprint $table): void {
                        $table->dropIndex('ucpl_curriculum_year_idx');
                    });
                }

                Schema::table('university_cpls', function (Blueprint $table): void {
                    $table->dropColumn('curriculum_year');
                });
            }
        }

        Schema::dropIfExists('curriculum_mandatory_elective_groups');
        Schema::dropIfExists('ref_curriculum_years');
    }

    /**
     * Inspect whether a named index exists on a table across SQLite and MySQL.
     */
    private function hasIndex(string $tableName, string $indexName): bool
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $indexes = DB::select(sprintf("PRAGMA index_list('%s')", str_replace("'", "''", $tableName)));

            foreach ($indexes as $index) {
                if ((string) ($index->name ?? '') === $indexName) {
                    return true;
                }
            }

            return false;
        }

        $indexes = DB::select(
            'SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$tableName, $indexName],
        );

        return $indexes !== [];
    }
};
