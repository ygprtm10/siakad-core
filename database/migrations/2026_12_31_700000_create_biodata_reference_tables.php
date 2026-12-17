<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively ensure canonical Biodata reference tables exist and carry required columns:
     * - Reuse ref_religions (add nullable unique code column backfilled from feeder_code)
     * - Reuse ref_occupations, ref_income_brackets, and ref_almamater_sizes without duplicating tables
     * - Create ref_ethnicities (Suku) while keeping academic_students.ethnicity intact
     *
     * Fully compatible with SQLite and MySQL.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_religions')) {
            Schema::create('ref_religions', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->nullable()->unique();
                $table->string('feeder_code', 10)->unique();
                $table->string('name', 100);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamp('feeder_synced_at')->nullable();
                $table->timestamps();
            });
        } else {
            $addedCodeColumn = false;

            if (! Schema::hasColumn('ref_religions', 'code')) {
                Schema::table('ref_religions', function (Blueprint $table): void {
                    $table->string('code', 10)->nullable()->after('id');
                });
                $addedCodeColumn = true;
            }

            if (! Schema::hasColumn('ref_religions', 'name')) {
                Schema::table('ref_religions', function (Blueprint $table): void {
                    $table->string('name', 100)->after('code');
                });
            }

            if (Schema::hasColumn('ref_religions', 'feeder_code')) {
                DB::table('ref_religions')
                    ->whereNull('code')
                    ->update(['code' => DB::raw('feeder_code')]);
            }

            if ($addedCodeColumn) {
                Schema::table('ref_religions', function (Blueprint $table): void {
                    $table->unique('code', 'ref_religions_code_unique');
                });
            }
        }

        if (! Schema::hasTable('ref_occupations')) {
            Schema::create('ref_occupations', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 120)->index();
                $table->timestamps();
            });
        } else {
            if (! Schema::hasColumn('ref_occupations', 'code')) {
                Schema::table('ref_occupations', function (Blueprint $table): void {
                    $table->string('code', 10)->nullable()->unique()->after('id');
                });
            }

            if (! Schema::hasColumn('ref_occupations', 'name')) {
                Schema::table('ref_occupations', function (Blueprint $table): void {
                    $table->string('name', 120)->after('code');
                });
            }
        }

        if (! Schema::hasTable('ref_income_brackets')) {
            Schema::create('ref_income_brackets', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 120)->index();
                $table->timestamps();
            });
        } else {
            if (! Schema::hasColumn('ref_income_brackets', 'code')) {
                Schema::table('ref_income_brackets', function (Blueprint $table): void {
                    $table->string('code', 10)->nullable()->unique()->after('id');
                });
            }

            if (! Schema::hasColumn('ref_income_brackets', 'name')) {
                Schema::table('ref_income_brackets', function (Blueprint $table): void {
                    $table->string('name', 120)->after('code');
                });
            }
        }

        if (! Schema::hasTable('ref_ethnicities')) {
            Schema::create('ref_ethnicities', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120)->unique();
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('ref_ethnicities', 'name')) {
            Schema::table('ref_ethnicities', function (Blueprint $table): void {
                $table->string('name', 120)->unique()->after('id');
            });
        }

        if (! Schema::hasTable('ref_almamater_sizes')) {
            Schema::create('ref_almamater_sizes', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 15)->unique();
                $table->string('name', 60)->index();
                $table->timestamps();
            });
        } else {
            if (! Schema::hasColumn('ref_almamater_sizes', 'code')) {
                Schema::table('ref_almamater_sizes', function (Blueprint $table): void {
                    $table->string('code', 15)->nullable()->unique()->after('id');
                });
            }

            if (! Schema::hasColumn('ref_almamater_sizes', 'name')) {
                Schema::table('ref_almamater_sizes', function (Blueprint $table): void {
                    $table->string('name', 60)->after('code');
                });
            }
        }
    }

    /**
     * Reverse only the additive changes introduced by this migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_ethnicities');

        if (Schema::hasTable('ref_religions') && Schema::hasColumn('ref_religions', 'code')) {
            Schema::table('ref_religions', function (Blueprint $table): void {
                $table->dropUnique('ref_religions_code_unique');
                $table->dropColumn('code');
            });
        }
    }
};
