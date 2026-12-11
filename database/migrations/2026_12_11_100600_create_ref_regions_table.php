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
        Schema::create('ref_regions', function (Blueprint $table): void {
            $table->id();
            $table->string('feeder_region_id', 20)->unique();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('ref_regions')
                ->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('level', 20)->index();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();

            $table->index(['parent_id', 'level'], 'ref_regions_parent_level_idx');
            $table->index(['level', 'name'], 'ref_regions_level_name_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_regions');
    }
};
