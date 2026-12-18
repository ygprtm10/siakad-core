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
        if (Schema::hasTable('academic_unit_settings')) {
            Schema::table('academic_unit_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('academic_unit_settings', 'sort_order')) {
                    $table->unsignedInteger('sort_order')->default(0)->after('unit_id');
                    $table->index(
                        ['ref_academic_period_id', 'sort_order'],
                        'academic_unit_settings_period_sort_idx',
                    );
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('academic_unit_settings') && Schema::hasColumn('academic_unit_settings', 'sort_order')) {
            Schema::table('academic_unit_settings', function (Blueprint $table): void {
                $table->dropIndex('academic_unit_settings_period_sort_idx');
                $table->dropColumn('sort_order');
            });
        }
    }
};
