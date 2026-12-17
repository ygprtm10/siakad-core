<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the final 2 additive lecture reference tables under Data Pelengkap > Perkuliahan
     * idempotently (SQLite + MySQL compatible).
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_required_elective_groups')) {
            Schema::create('ref_required_elective_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique();
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('ref_required_elective_groups', 'name')) {
            Schema::table('ref_required_elective_groups', function (Blueprint $table): void {
                $table->string('name', 150)->unique();
            });
        }

        if (! Schema::hasTable('ref_supporting_activity_types')) {
            Schema::create('ref_supporting_activity_types', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 150);
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        } else {
            Schema::table('ref_supporting_activity_types', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_supporting_activity_types', 'code')) {
                    $table->string('code', 10)->unique();
                }

                if (! Schema::hasColumn('ref_supporting_activity_types', 'name')) {
                    $table->string('name', 150);
                }

                if (! Schema::hasColumn('ref_supporting_activity_types', 'is_system')) {
                    $table->boolean('is_system')->default(false);
                }
            });
        }
    }

    /**
     * Reverse the final additive lecture reference tables safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_supporting_activity_types');
        Schema::dropIfExists('ref_required_elective_groups');
    }
};
