<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively add is_krs_edited flag to lecture_class_enrollments for Sunting KRS tracking.
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards.
     */
    public function up(): void
    {
        if (Schema::hasTable('lecture_class_enrollments') && ! Schema::hasColumn('lecture_class_enrollments', 'is_krs_edited')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                $table->boolean('is_krs_edited')->default(false);
            });
        }
    }

    /**
     * Reverse the additive is_krs_edited column safely.
     */
    public function down(): void
    {
        if (Schema::hasTable('lecture_class_enrollments') && Schema::hasColumn('lecture_class_enrollments', 'is_krs_edited')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                $table->dropColumn('is_krs_edited');
            });
        }
    }
};
