<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive SPMB broadcast and broadcast recipient tables.
     */
    public function up(): void
    {
        Schema::create('admission_broadcasts', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 255);
            $table->longText('body');
            $table->boolean('send_email')->default(true);
            $table->string('status', 30)->default('in_progress');
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('admission_broadcast_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_broadcast_id')
                ->constrained('admission_broadcasts')
                ->cascadeOnDelete();
            $table->string('recipient_type', 30);
            $table->unsignedBigInteger('recipient_id');
            $table->string('recipient_code', 50)->nullable();
            $table->string('recipient_name', 150);
            $table->string('recipient_email', 150)->nullable();
            $table->string('delivery_status', 30)->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['admission_broadcast_id', 'recipient_type', 'recipient_id'],
                'admission_broadcast_recipients_unique',
            );
            $table->index(['admission_broadcast_id', 'delivery_status'], 'admission_broadcast_recipients_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_broadcast_recipients');
        Schema::dropIfExists('admission_broadcasts');
    }
};
