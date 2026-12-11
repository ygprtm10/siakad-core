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
        Schema::create('academic_students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('study_program_id')
                ->constrained('ref_study_programs')
                ->restrictOnDelete();
            $table->foreignId('curriculum_id')
                ->constrained('academic_curriculums')
                ->restrictOnDelete();
            $table->foreignId('entry_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->string('nim', 30)->unique();
            $table->string('full_name', 150);
            $table->string('national_id_number', 16)->nullable()->index();
            $table->string('national_student_id', 20)->nullable()->index();
            $table->string('gender', 10)->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->foreignId('religion_id')
                ->nullable()
                ->constrained('ref_religions')
                ->nullOnDelete();
            $table->string('mother_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->foreignId('province_region_id')
                ->nullable()
                ->constrained('ref_regions')
                ->nullOnDelete();
            $table->foreignId('regency_region_id')
                ->nullable()
                ->constrained('ref_regions')
                ->nullOnDelete();
            $table->foreignId('district_region_id')
                ->nullable()
                ->constrained('ref_regions')
                ->nullOnDelete();
            $table->string('feeder_region_id', 20)->nullable()->index();
            $table->string('village', 100)->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->text('street_address')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->foreignId('registration_type_id')
                ->nullable()
                ->constrained('ref_registration_types')
                ->nullOnDelete();
            $table->string('feeder_financing_code', 10)->default('1');
            $table->string('status', 20)->default('active')->index();
            $table->char('feeder_id', 36)->nullable()->unique();
            $table->char('feeder_registration_id', 36)->nullable()->unique();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();

            $table->index(['study_program_id', 'entry_period_id'], 'academic_students_program_period_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_students');
    }
};
