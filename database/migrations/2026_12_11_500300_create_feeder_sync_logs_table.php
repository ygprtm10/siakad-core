<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the feeder_sync_logs table for per-record Neo Feeder request/response and translated error logs.
     */
    public function up(): void
    {
        Schema::create('feeder_sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sync_batch_id')
                ->nullable()
                ->constrained('feeder_sync_batches')
                ->cascadeOnDelete();
            $table->string('batch_id', 64)->nullable()->index();
            $table->string('entity_type', 50)->index();
            $table->unsignedBigInteger('entity_id')->nullable()->index();
            $table->string('local_model_type', 150)->nullable();
            $table->string('action', 100)->index();
            $table->string('direction', 10)->index();
            $table->string('status', 20)->index();
            $table->json('raw_payload')->nullable();
            $table->json('raw_response')->nullable();
            $table->string('error_code', 50)->nullable()->index();
            $table->text('raw_error_message')->nullable();
            $table->string('translated_message_key', 150)->nullable();
            $table->text('translated_message')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();

            $table->index(['entity_type', 'entity_id'], 'feeder_sync_logs_entity_lookup_idx');
            $table->index(['sync_batch_id', 'status'], 'feeder_sync_logs_batch_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feeder_sync_logs');
    }
};
