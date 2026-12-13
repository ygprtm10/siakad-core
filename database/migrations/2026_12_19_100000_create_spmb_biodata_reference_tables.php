<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive SPMB Biodata master reference tables:
     * ref_occupations, ref_income_brackets, and ref_almamater_sizes.
     * Existing ref_religions is reused directly without duplication.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_occupations')) {
            Schema::create('ref_occupations', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 120)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_income_brackets')) {
            Schema::create('ref_income_brackets', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 120)->index();
                $table->unsignedSmallInteger('kipk_points')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_almamater_sizes')) {
            Schema::create('ref_almamater_sizes', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 60)->index();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_almamater_sizes');
        Schema::dropIfExists('ref_income_brackets');
        Schema::dropIfExists('ref_occupations');
    }
};
