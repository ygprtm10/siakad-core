<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('final_theses', function (Blueprint $table): void {
            $table->json('exam_requirements')->nullable();
            $table->index(['exam_room_id', 'exam_date'], 'ft_room_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('final_theses', function (Blueprint $table): void {
            $table->dropIndex('ft_room_date_idx');
            $table->dropColumn('exam_requirements');
        });
    }
};
