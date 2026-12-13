<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive SPMB Complementary master reference tables:
     * ref_exam_rooms (Ruang), ref_admission_referrers (Pemberi Rekomendasi),
     * and ref_referral_websites (Referensi Website).
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_exam_rooms')) {
            Schema::create('ref_exam_rooms', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 100)->index();
                $table->unsignedSmallInteger('capacity')->default(20);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_admission_referrers')) {
            Schema::create('ref_admission_referrers', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->index();
                $table->string('phone', 30)->nullable();
                $table->foreignId('ref_school_id')
                    ->nullable()
                    ->constrained('ref_schools')
                    ->nullOnDelete();
                $table->string('referral_code', 40)->unique();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_referral_websites')) {
            Schema::create('ref_referral_websites', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 120)->index();
                $table->string('website_url', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_referral_websites');
        Schema::dropIfExists('ref_admission_referrers');
        Schema::dropIfExists('ref_exam_rooms');
    }
};
