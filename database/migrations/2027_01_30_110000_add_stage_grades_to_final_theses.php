<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('final_theses', function (Blueprint $table): void {
            $table->json('stage_grades')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('final_theses', function (Blueprint $table): void {
            $table->dropColumn('stage_grades');
        });
    }
};
