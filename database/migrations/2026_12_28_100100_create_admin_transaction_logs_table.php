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
        Schema::create('admin_transaction_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('transaction_type', 60)->index();
            $table->string('transaction_code', 120)->index();
            $table->string('ip_address', 45)->nullable();
            $table->longText('request_payload')->nullable();
            $table->longText('response_payload')->nullable();
            $table->boolean('is_success')->default(true);
            $table->decimal('execution_time_seconds', 8, 4)->default(0.0000);
            $table->timestamp('executed_at')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_transaction_logs');
    }
};
