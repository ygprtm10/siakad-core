<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('final_thesis_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('revision')->default(0);
            $table->json('configuration');
            $table->timestamps();
        });
        DB::table('final_thesis_settings')->insert(['id' => 1, 'configuration' => '{}', 'created_at' => now()]);
        Schema::table('final_theses', function (Blueprint $table): void {
            $table->json('element_scores')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('final_theses', fn (Blueprint $table) => $table->dropColumn('element_scores'));
        Schema::dropIfExists('final_thesis_settings');
    }
};
