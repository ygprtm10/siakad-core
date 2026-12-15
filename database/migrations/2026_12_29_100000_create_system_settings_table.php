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
        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('group', 50)->index();
            $table->string('key', 100)->unique();
            $table->string('name', 180);
            $table->longText('value')->nullable();
            $table->string('input_type', 30)->default('text');
            $table->json('options')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->string('work_unit_code', 30)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
