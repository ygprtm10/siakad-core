<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create admission_track_study_programs table for study program quotas, passing grades, and NIM prefixes.
     */
    public function up(): void
    {
        Schema::create('admission_track_study_programs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->cascadeOnDelete();
            $table->foreignId('ref_study_program_id')
                ->constrained('ref_study_programs')
                ->cascadeOnDelete();
            $table->string('choice_type', 30)->default('Semua');
            $table->unsignedInteger('quota')->default(50);
            $table->decimal('passing_grade', 5, 2)->default(60.00);
            $table->string('nim_prefix', 20)->nullable();
            $table->unsignedSmallInteger('nim_sequence_digits')->default(3);
            $table->timestamps();

            $table->unique(
                ['admission_track_id', 'ref_study_program_id'],
                'admission_track_study_program_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_track_study_programs');
    }
};
