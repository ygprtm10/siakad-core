<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add additive columns to yudisium_applications supporting
     * SIM Akademik Perkuliahan > Data Yudisium > Daftar Yudisium / Tambah Peserta:
     * - is_diploma_collected (tracks diploma collection status for Excel import & reports)
     * - graduation_predicate (stores resolved graduation predicate e.g. Dengan Pujian)
     */
    public function up(): void
    {
        if (! Schema::hasTable('yudisium_applications')) {
            return;
        }

        Schema::table('yudisium_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('yudisium_applications', 'is_diploma_collected')) {
                $table->boolean('is_diploma_collected')->default(false);
            }

            if (! Schema::hasColumn('yudisium_applications', 'graduation_predicate')) {
                $table->string('graduation_predicate', 80)->nullable();
            }
        });
    }

    /**
     * Reverse the additive yudisium participant columns.
     */
    public function down(): void
    {
        if (! Schema::hasTable('yudisium_applications')) {
            return;
        }

        $columns = array_values(array_filter(
            ['is_diploma_collected', 'graduation_predicate'],
            static fn (string $column): bool => Schema::hasColumn('yudisium_applications', $column),
        ));

        if ($columns !== []) {
            Schema::table('yudisium_applications', static function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
