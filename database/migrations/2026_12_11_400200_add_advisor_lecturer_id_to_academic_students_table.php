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
        Schema::table('academic_students', function (Blueprint $table): void {
            $table->foreignId('advisor_lecturer_id')
                ->nullable()
                ->after('entry_period_id')
                ->constrained('academic_lecturers')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('academic_students', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('advisor_lecturer_id');
        });
    }
};
