<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create ref_countries table and extend ref_regions with country_code,
     * geographic coordinates (latitude/longitude), and DTPK flag.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_countries')) {
            Schema::create('ref_countries', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 120)->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('ref_regions')) {
            Schema::table('ref_regions', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_regions', 'country_code')) {
                    $table->string('country_code', 10)->default('IDN')->index();
                }

                if (! Schema::hasColumn('ref_regions', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable();
                }

                if (! Schema::hasColumn('ref_regions', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable();
                }

                if (! Schema::hasColumn('ref_regions', 'is_dtpk')) {
                    $table->boolean('is_dtpk')->default(false);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('ref_regions')) {
            if (Schema::hasColumn('ref_regions', 'country_code')) {
                Schema::table('ref_regions', function (Blueprint $table): void {
                    $table->dropIndex(['country_code']);
                });
            }

            $columnsToDrop = array_values(array_filter(
                ['country_code', 'latitude', 'longitude', 'is_dtpk'],
                static fn (string $column): bool => Schema::hasColumn('ref_regions', $column),
            ));

            if ($columnsToDrop !== []) {
                Schema::table('ref_regions', function (Blueprint $table) use ($columnsToDrop): void {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }

        Schema::dropIfExists('ref_countries');
    }
};
