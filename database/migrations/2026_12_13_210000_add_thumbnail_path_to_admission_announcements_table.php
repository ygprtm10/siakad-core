<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add nullable thumbnail_path column to admission_announcements (SQLite & MySQL compatible).
     */
    public function up(): void
    {
        Schema::table('admission_announcements', function (Blueprint $table): void {
            if (! Schema::hasColumn('admission_announcements', 'thumbnail_path')) {
                $table->string('thumbnail_path', 255)->nullable()->after('excerpt');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_announcements', function (Blueprint $table): void {
            if (Schema::hasColumn('admission_announcements', 'thumbnail_path')) {
                $table->dropColumn('thumbnail_path');
            }
        });
    }
};
