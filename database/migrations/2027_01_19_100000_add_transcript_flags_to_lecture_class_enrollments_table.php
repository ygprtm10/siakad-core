<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively add finalization and transcript inclusion flags to lecture_class_enrollments
     * powering Portal > Mahasiswa > Kartu Hasil Studi, Transkrip, and Finalisasi MK.
     *
     * SQLite and MySQL compatible with Schema::hasTable and Schema::hasColumn guards.
     */
    public function up(): void
    {
        if (! Schema::hasTable('lecture_class_enrollments')) {
            return;
        }

        if (! Schema::hasColumn('lecture_class_enrollments', 'is_used_in_transcript')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                $table->boolean('is_used_in_transcript')->default(true);
            });
        }

        if (! Schema::hasColumn('lecture_class_enrollments', 'is_in_transcript')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                $table->boolean('is_in_transcript')->default(false);
            });
        }
    }

    /**
     * Reverse the additive transcript flags safely.
     */
    public function down(): void
    {
        if (! Schema::hasTable('lecture_class_enrollments')) {
            return;
        }

        if (Schema::hasColumn('lecture_class_enrollments', 'is_in_transcript')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                $table->dropColumn('is_in_transcript');
            });
        }

        if (Schema::hasColumn('lecture_class_enrollments', 'is_used_in_transcript')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                $table->dropColumn('is_used_in_transcript');
            });
        }
    }
};
