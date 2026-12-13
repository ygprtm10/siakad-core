<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add additive SEVIMA SPMB public storefront metadata columns to admission_waves and admission_tracks.
     */
    public function up(): void
    {
        Schema::table('admission_waves', function (Blueprint $table): void {
            $table->date('start_lecture_date')->nullable()->after('end_date');
            $table->text('selection_schedule')->nullable()->after('short_summary');
        });

        Schema::table('admission_tracks', function (Blueprint $table): void {
            $table->string('learning_system', 120)->nullable()->after('degree_level');
            $table->boolean('is_promo')->default(false)->index()->after('is_fee_waived');
            $table->boolean('is_kipk')->default(false)->index()->after('is_promo');
            $table->string('promo_label', 100)->nullable()->after('is_kipk');
            $table->text('benefits')->nullable()->after('description');
            $table->text('requirements')->nullable()->after('benefits');
            $table->text('selection_schedule')->nullable()->after('requirements');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_waves', function (Blueprint $table): void {
            $table->dropColumn([
                'start_lecture_date',
                'selection_schedule',
            ]);
        });

        Schema::table('admission_tracks', function (Blueprint $table): void {
            $table->dropIndex(['is_promo']);
            $table->dropIndex(['is_kipk']);
            $table->dropColumn([
                'learning_system',
                'is_promo',
                'is_kipk',
                'promo_label',
                'benefits',
                'requirements',
                'selection_schedule',
            ]);
        });
    }
};

