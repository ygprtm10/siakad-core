<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the feeder_sync_batches table for tracking queued pull/push batch runs.
     */
    public function up(): void
    {
        Schema::create('feeder_sync_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('laravel_batch_id', 64)->nullable()->index();
            $table->foreignId('academic_period_id')
                ->nullable()
                ->constrained('ref_academic_periods')
                ->nullOnDelete();
            $table->string('entity_type', 50)->index();
            $table->string('direction', 10)->index();
            $table->unsignedInteger('total_records')->default(0);
            $table->unsignedInteger('success_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->string('status', 30)->default('queued')->index();
            $table->foreignId('triggered_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['entity_type', 'direction', 'status'], 'feeder_sync_batches_entity_dir_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feeder_sync_batches');
    }
};
