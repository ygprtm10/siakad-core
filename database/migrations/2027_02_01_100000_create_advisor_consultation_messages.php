<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor_consultation_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('advisor_consultation_id')->constrained('advisor_consultations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sender_role', 16);
            $table->text('body');
            $table->timestamps();
            $table->index(['advisor_consultation_id', 'id'], 'advisor_message_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor_consultation_messages');
    }
};
