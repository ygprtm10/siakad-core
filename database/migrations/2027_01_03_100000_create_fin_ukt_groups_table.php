<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fin_ukt_groups')) {
            return;
        }

        Schema::create('fin_ukt_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->boolean('is_kip_kuliah')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Preserve existing reference data on rollback.
    }
};
