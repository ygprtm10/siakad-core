<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the admission_interests table for capturing prospective leads on closed admission tracks.
     */
    public function up(): void
    {
        Schema::create('admission_interests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->cascadeOnDelete();
            $table->string('full_name', 150);
            $table->string('whatsapp_number', 30);
            $table->string('email', 150)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('school_origin', 150);
            $table->string('degree_level', 20);
            $table->string('planned_entry_year', 20);
            $table->foreignId('first_study_program_id')
                ->nullable()
                ->constrained('ref_study_programs')
                ->nullOnDelete();
            $table->foreignId('second_study_program_id')
                ->nullable()
                ->constrained('ref_study_programs')
                ->nullOnDelete();
            $table->boolean('consent_given')->default(true);
            $table->timestamps();

            $table->index(['admission_track_id', 'created_at'], 'admission_interests_track_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_interests');
    }
};
