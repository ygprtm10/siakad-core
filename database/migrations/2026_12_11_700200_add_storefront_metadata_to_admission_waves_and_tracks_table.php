<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add public PMB storefront metadata columns to admission_waves and admission_tracks.
     */
    public function up(): void
    {
        Schema::table('admission_waves', function (Blueprint $table): void {
            $table->string('degree_level', 20)->nullable()->index()->after('wave_number');
            $table->text('short_summary')->nullable()->after('degree_level');
            $table->string('brochure_url', 255)->nullable()->after('short_summary');
        });

        Schema::table('admission_tracks', function (Blueprint $table): void {
            $table->string('degree_level', 20)->nullable()->index()->after('type');
            $table->text('short_summary')->nullable()->after('degree_level');
            $table->decimal('form_fee_override', 15, 2)->nullable()->after('is_fee_waived');
            $table->string('brochure_url', 255)->nullable()->after('description');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_waves', function (Blueprint $table): void {
            $table->dropIndex(['degree_level']);
            $table->dropColumn([
                'degree_level',
                'short_summary',
                'brochure_url',
            ]);
        });

        Schema::table('admission_tracks', function (Blueprint $table): void {
            $table->dropIndex(['degree_level']);
            $table->dropColumn([
                'degree_level',
                'short_summary',
                'form_fee_override',
                'brochure_url',
            ]);
        });
    }
};
