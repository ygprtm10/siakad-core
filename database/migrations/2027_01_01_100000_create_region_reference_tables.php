<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend ref_countries with emis_code and create canonical
     * ref_provinces, ref_cities, and ref_districts tables shared across all panels.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_countries')) {
            Schema::create('ref_countries', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 120)->index();
                $table->string('emis_code', 30)->nullable();
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('ref_countries', 'emis_code')) {
            Schema::table('ref_countries', function (Blueprint $table): void {
                $table->string('emis_code', 30)->nullable();
            });
        }

        if (! Schema::hasTable('ref_provinces')) {
            Schema::create('ref_provinces', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_country_id')
                    ->nullable()
                    ->constrained('ref_countries')
                    ->nullOnDelete();
                $table->string('code', 10)->unique();
                $table->string('name', 120)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_cities')) {
            Schema::create('ref_cities', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_province_id')
                    ->constrained('ref_provinces')
                    ->cascadeOnDelete();
                $table->string('code', 15)->unique();
                $table->string('name', 150)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_districts')) {
            Schema::create('ref_districts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_city_id')
                    ->constrained('ref_cities')
                    ->cascadeOnDelete();
                $table->string('code', 20)->unique();
                $table->string('name', 150)->index();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations without dropping the pre-existing ref_countries table.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_districts');
        Schema::dropIfExists('ref_cities');
        Schema::dropIfExists('ref_provinces');

        if (Schema::hasTable('ref_countries') && Schema::hasColumn('ref_countries', 'emis_code')) {
            Schema::table('ref_countries', function (Blueprint $table): void {
                $table->dropColumn('emis_code');
            });
        }
    }
};
