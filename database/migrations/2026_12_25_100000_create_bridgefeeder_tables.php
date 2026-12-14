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
        Schema::create('bridgefeeder_connections', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->default('Neo Feeder PDDikti');
            $table->string('endpoint_url', 255);
            $table->string('username', 120);
            $table->text('encrypted_password')->nullable();
            $table->string('mode', 20)->default('sandbox');
            $table->boolean('cascade_delete_class')->default(true);
            $table->timestamp('last_tested_at')->nullable();
            $table->unsignedInteger('last_latency_ms')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bridgefeeder_program_mappings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ref_study_program_id')
                ->unique()
                ->constrained('ref_study_programs')
                ->cascadeOnDelete();
            $table->string('feeder_prodi_id', 64)->nullable();
            $table->string('feeder_prodi_code', 30)->nullable();
            $table->string('feeder_prodi_name', 150)->nullable();
            $table->boolean('is_connected')->default(false);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bridgefeeder_source_mappings', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 50)->index();
            $table->string('siakad_code', 50);
            $table->string('siakad_label', 150);
            $table->string('feeder_code', 50)->nullable();
            $table->string('feeder_label', 150)->nullable();
            $table->boolean('is_mapped')->default(false);
            $table->timestamps();

            $table->unique(['category', 'siakad_code'], 'bf_source_cat_code_unique');
        });

        Schema::create('bridgefeeder_records', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 50)->index();
            $table->foreignId('ref_academic_period_id')
                ->nullable()
                ->constrained('ref_academic_periods')
                ->nullOnDelete();
            $table->foreignId('ref_study_program_id')
                ->nullable()
                ->constrained('ref_study_programs')
                ->nullOnDelete();
            $table->string('siakad_source_id', 64)->index();
            $table->string('feeder_id', 64)->nullable()->index();
            $table->string('record_code', 80);
            $table->string('record_title', 200);
            $table->json('payload')->nullable();
            $table->string('sync_status', 30)->default('ready');
            $table->string('validation_message', 255)->nullable();
            $table->timestamp('last_downloaded_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['entity_type', 'siakad_source_id'], 'bf_records_entity_source_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bridgefeeder_records');
        Schema::dropIfExists('bridgefeeder_source_mappings');
        Schema::dropIfExists('bridgefeeder_program_mappings');
        Schema::dropIfExists('bridgefeeder_connections');
    }
};
