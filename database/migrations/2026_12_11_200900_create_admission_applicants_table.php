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
        Schema::create('admission_applicants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('admission_wave_id')
                ->constrained('admission_waves')
                ->restrictOnDelete();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->restrictOnDelete();
            $table->string('registration_number', 40)->unique();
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
            $table->string('email', 150)->nullable()->index();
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
            $table->string('high_school_name', 150)->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->foreignId('first_choice_program_id')
                ->nullable()
                ->constrained('ref_study_programs')
                ->nullOnDelete();
            $table->foreignId('second_choice_program_id')
                ->nullable()
                ->constrained('ref_study_programs')
                ->nullOnDelete();
            $table->foreignId('accepted_program_id')
                ->nullable()
                ->constrained('ref_study_programs')
                ->nullOnDelete();
            $table->decimal('selection_score', 6, 2)->nullable();
            $table->text('selection_notes')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('passed_at')->nullable();
            $table->boolean('is_reregistered')->default(false)->index();
            $table->timestamp('reregistered_at')->nullable();
            $table->string('nim', 30)->nullable()->unique();
            $table->timestamp('nim_generated_at')->nullable();
            $table->foreignId('student_id')
                ->nullable()
                ->unique()
                ->constrained('academic_students')
                ->nullOnDelete();
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();

            $table->index(['admission_wave_id', 'status'], 'admission_applicants_wave_status_idx');
            $table->index(['accepted_program_id', 'status'], 'admission_applicants_accepted_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_applicants');
    }
};
