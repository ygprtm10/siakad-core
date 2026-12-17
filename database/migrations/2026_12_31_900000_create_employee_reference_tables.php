<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively create canonical SIM Akademik Data Pelengkap > Pegawai reference tables:
     * - ref_employee_types (Jenis Pegawai)
     * - ref_rank_grades (Golongan/Pangkat)
     * - ref_functional_positions (Jabatan Fungsional)
     * - ref_structural_positions (Jabatan Struktural)
     * - ref_lecturer_predicates (Predikat Pegawai / Predikat Dosen)
     * - ref_honor_types (Jenis Honor)
     *
     * SQLite + MySQL compatible.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_employee_types')) {
            Schema::create('ref_employee_types', function (Blueprint $table): void {
                $table->id();
                $table->string('position_type', 30)->default('lecturer')->index();
                $table->string('code', 20)->unique();
                $table->string('name', 120)->index();
                $table->timestamps();
            });
        } else {
            Schema::table('ref_employee_types', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_employee_types', 'position_type')) {
                    $table->string('position_type', 30)->default('lecturer')->index()->after('id');
                }
                if (! Schema::hasColumn('ref_employee_types', 'code')) {
                    $table->string('code', 20)->unique()->after('position_type');
                }
                if (! Schema::hasColumn('ref_employee_types', 'name')) {
                    $table->string('name', 120)->index()->after('code');
                }
            });
        }

        if (! Schema::hasTable('ref_rank_grades')) {
            Schema::create('ref_rank_grades', function (Blueprint $table): void {
                $table->id();
                $table->string('rank_code', 15)->unique();
                $table->string('name', 120)->index();
                $table->unsignedSmallInteger('sort_order')->default(0)->index();
                $table->timestamps();
            });
        } else {
            Schema::table('ref_rank_grades', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_rank_grades', 'rank_code')) {
                    $table->string('rank_code', 15)->unique()->after('id');
                }
                if (! Schema::hasColumn('ref_rank_grades', 'name')) {
                    $table->string('name', 120)->index()->after('rank_code');
                }
                if (! Schema::hasColumn('ref_rank_grades', 'sort_order')) {
                    $table->unsignedSmallInteger('sort_order')->default(0)->index()->after('name');
                }
            });
        }

        if (! Schema::hasTable('ref_functional_positions')) {
            Schema::create('ref_functional_positions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_employee_type_id')
                    ->nullable()
                    ->constrained('ref_employee_types')
                    ->restrictOnDelete();
                $table->string('code', 20)->unique();
                $table->string('name', 150)->index();
                $table->unsignedSmallInteger('max_credits')->default(0);
                $table->timestamps();
            });
        } else {
            Schema::table('ref_functional_positions', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_functional_positions', 'ref_employee_type_id')) {
                    $table->foreignId('ref_employee_type_id')
                        ->nullable()
                        ->constrained('ref_employee_types')
                        ->restrictOnDelete()
                        ->after('id');
                }
                if (! Schema::hasColumn('ref_functional_positions', 'code')) {
                    $table->string('code', 20)->unique()->after('ref_employee_type_id');
                }
                if (! Schema::hasColumn('ref_functional_positions', 'name')) {
                    $table->string('name', 150)->index()->after('code');
                }
                if (! Schema::hasColumn('ref_functional_positions', 'max_credits')) {
                    $table->unsignedSmallInteger('max_credits')->default(0)->after('name');
                }
            });
        }

        if (! Schema::hasTable('ref_structural_positions')) {
            Schema::create('ref_structural_positions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('parent_id')
                    ->nullable()
                    ->constrained('ref_structural_positions')
                    ->nullOnDelete();
                $table->string('code', 30)->unique();
                $table->string('name', 180)->index();
                $table->unsignedSmallInteger('sort_order')->default(0)->index();
                $table->timestamps();
            });
        } else {
            Schema::table('ref_structural_positions', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_structural_positions', 'parent_id')) {
                    $table->foreignId('parent_id')
                        ->nullable()
                        ->constrained('ref_structural_positions')
                        ->nullOnDelete()
                        ->after('id');
                }
                if (! Schema::hasColumn('ref_structural_positions', 'code')) {
                    $table->string('code', 30)->unique()->after('parent_id');
                }
                if (! Schema::hasColumn('ref_structural_positions', 'name')) {
                    $table->string('name', 180)->index()->after('code');
                }
                if (! Schema::hasColumn('ref_structural_positions', 'sort_order')) {
                    $table->unsignedSmallInteger('sort_order')->default(0)->index()->after('name');
                }
            });
        }

        if (! Schema::hasTable('ref_lecturer_predicates')) {
            Schema::create('ref_lecturer_predicates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->cascadeOnDelete();
                $table->string('code', 20);
                $table->string('name', 120);
                $table->string('name_en', 120)->nullable();
                $table->decimal('min_score', 6, 2)->default(0.00);
                $table->decimal('max_score', 6, 2)->default(0.00);
                $table->timestamps();

                $table->unique(['ref_academic_period_id', 'code'], 'ref_lecturer_predicates_period_code_unique');
            });
        } else {
            Schema::table('ref_lecturer_predicates', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_lecturer_predicates', 'ref_academic_period_id')) {
                    $table->foreignId('ref_academic_period_id')
                        ->constrained('ref_academic_periods')
                        ->cascadeOnDelete()
                        ->after('id');
                }
                if (! Schema::hasColumn('ref_lecturer_predicates', 'code')) {
                    $table->string('code', 20)->after('ref_academic_period_id');
                }
                if (! Schema::hasColumn('ref_lecturer_predicates', 'name')) {
                    $table->string('name', 120)->after('code');
                }
                if (! Schema::hasColumn('ref_lecturer_predicates', 'name_en')) {
                    $table->string('name_en', 120)->nullable()->after('name');
                }
                if (! Schema::hasColumn('ref_lecturer_predicates', 'min_score')) {
                    $table->decimal('min_score', 6, 2)->default(0.00)->after('name_en');
                }
                if (! Schema::hasColumn('ref_lecturer_predicates', 'max_score')) {
                    $table->decimal('max_score', 6, 2)->default(0.00)->after('min_score');
                }
            });
        }

        if (! Schema::hasTable('ref_honor_types')) {
            Schema::create('ref_honor_types', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 120)->index();
                $table->timestamps();
            });
        } else {
            Schema::table('ref_honor_types', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_honor_types', 'code')) {
                    $table->string('code', 30)->unique()->after('id');
                }
                if (! Schema::hasColumn('ref_honor_types', 'name')) {
                    $table->string('name', 120)->index()->after('code');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_honor_types');
        Schema::dropIfExists('ref_lecturer_predicates');
        Schema::dropIfExists('ref_structural_positions');
        Schema::dropIfExists('ref_functional_positions');
        Schema::dropIfExists('ref_rank_grades');
        Schema::dropIfExists('ref_employee_types');
    }
};
