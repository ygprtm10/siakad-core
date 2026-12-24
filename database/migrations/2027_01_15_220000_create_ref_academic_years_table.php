<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively create master reference table for Academic Years (Tahun Ajaran / ms-tahunajaran).
     *
     * SQLite and MySQL compatible with Schema::hasTable guard and explicit short index name.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_academic_years')) {
            Schema::create('ref_academic_years', function (Blueprint $table): void {
                $table->id();
                $table->string('year', 10)->unique('ray_year_unique');
                $table->string('name', 50);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migration safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_academic_years');
    }
};
