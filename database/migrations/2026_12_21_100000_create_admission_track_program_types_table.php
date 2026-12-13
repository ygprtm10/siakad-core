<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create admission_track_program_types table (SEVIMA ms_jenispilihan) storing
     * allowed program types and study program choice limits per registration period.
     */
    public function up(): void
    {
        Schema::create('admission_track_program_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->cascadeOnDelete();
            $table->foreignId('ref_program_type_id')
                ->constrained('ref_program_types')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('max_program_choices')->default(2);
            $table->unsignedTinyInteger('mandatory_program_choices')->default(1);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['admission_track_id', 'ref_program_type_id'],
                'admission_track_program_types_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_track_program_types');
    }
};
