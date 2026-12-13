<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create supporting tables for registration period tariffs, questionnaires, and required documents.
     */
    public function up(): void
    {
        Schema::create('admission_track_tariffs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->cascadeOnDelete();
            $table->string('program_type', 50);
            $table->unsignedTinyInteger('choice_count')->default(1);
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('admission_track_questionnaires', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->cascadeOnDelete();
            $table->string('question', 255);
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('admission_track_document_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_track_id')
                ->constrained('admission_tracks')
                ->cascadeOnDelete();
            $table->foreignId('document_type_id')
                ->constrained('admission_document_types')
                ->cascadeOnDelete();
            $table->boolean('is_required')->default(true);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['admission_track_id', 'document_type_id'],
                'admission_track_document_type_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_track_document_types');
        Schema::dropIfExists('admission_track_questionnaires');
        Schema::dropIfExists('admission_track_tariffs');
    }
};
