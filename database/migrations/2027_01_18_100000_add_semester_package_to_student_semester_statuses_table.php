<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add additive semester_package column (Semester Paket) to student_semester_statuses.
     * SQLite + MySQL compatible with Schema::hasColumn guard.
     */
    public function up(): void
    {
        if (! Schema::hasTable('student_semester_statuses')) {
            return;
        }

        if (! Schema::hasColumn('student_semester_statuses', 'semester_package')) {
            Schema::table('student_semester_statuses', function (Blueprint $table): void {
                $table->unsignedTinyInteger('semester_package')
                    ->nullable()
                    ->after('semester_number');
            });

            DB::table('student_semester_statuses')
                ->whereNull('semester_package')
                ->update(['semester_package' => DB::raw('semester_number')]);
        }
    }

    /**
     * Reverse the additive semester_package column safely when present.
     */
    public function down(): void
    {
        if (
            Schema::hasTable('student_semester_statuses')
            && Schema::hasColumn('student_semester_statuses', 'semester_package')
        ) {
            Schema::table('student_semester_statuses', function (Blueprint $table): void {
                $table->dropColumn('semester_package');
            });
        }
    }
};
