<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('university_profiles')) {
            return;
        }

        Schema::create('university_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('unit_code', 30)->unique();
            $table->string('name', 180);
            $table->string('name_en', 180)->nullable();
            $table->string('short_name', 60)->nullable();
            $table->string('institution_type', 40)->default('universitas');
            $table->foreignId('ref_supervising_institution_id')
                ->nullable()
                ->constrained('ref_supervising_institutions')
                ->nullOnDelete();
            $table->foreignId('established_period_id')
                ->nullable()
                ->constrained('ref_academic_periods')
                ->nullOnDelete();
            $table->string('establishment_decree_number', 100)->nullable();
            $table->date('establishment_decree_date')->nullable();
            $table->string('rector_name', 150)->nullable();
            $table->string('vice_rector_1_name', 150)->nullable();
            $table->string('vice_rector_2_name', 150)->nullable();
            $table->string('vice_rector_3_name', 150)->nullable();
            $table->string('vice_rector_4_name', 150)->nullable();
            $table->string('accreditation_agency', 80)->default('BAN-PT');
            $table->string('accreditation_rank', 40)->nullable();
            $table->string('accreditation_score', 20)->nullable();
            $table->string('accreditation_decree_number', 100)->nullable();
            $table->date('accreditation_decree_date')->nullable();
            $table->date('accreditation_valid_from')->nullable();
            $table->date('accreditation_valid_until')->nullable();
            $table->string('accreditation_certificate_path', 255)->nullable();
            $table->longText('vision')->nullable();
            $table->longText('mission')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('website', 180)->nullable();
            $table->string('fax', 50)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('university_profiles');
    }
};
