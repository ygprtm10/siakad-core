<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create master reference tables for SPMB Registration (Waves, Tracks, Learning Systems, and Program Types).
     */
    public function up(): void
    {
        Schema::create('ref_admission_waves', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('ref_admission_tracks', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->foreignId('ref_registration_type_id')
                ->nullable()
                ->constrained('ref_registration_types')
                ->nullOnDelete();
            $table->string('description', 100)->nullable();
            $table->string('track_group', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('ref_learning_systems', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('description', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('ref_program_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->boolean('is_ipc')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_program_types');
        Schema::dropIfExists('ref_learning_systems');
        Schema::dropIfExists('ref_admission_tracks');
        Schema::dropIfExists('ref_admission_waves');
    }
};
