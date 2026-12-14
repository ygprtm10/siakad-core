<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add graduation, re-registration, NIM, and student-generation tracking columns
     * to admission_applicants and NIM sequence tracking to admission_track_study_programs.
     */
    public function up(): void
    {
        Schema::table('admission_applicants', function (Blueprint $table): void {
            if (! Schema::hasColumn('admission_applicants', 'is_reregistered')) {
                $table->boolean('is_reregistered')->default(false)->index();
            }

            if (! Schema::hasColumn('admission_applicants', 'reregistered_at')) {
                $table->timestamp('reregistered_at')->nullable();
            }

            if (! Schema::hasColumn('admission_applicants', 'nim')) {
                $table->string('nim', 40)->nullable()->unique();
            }

            if (! Schema::hasColumn('admission_applicants', 'is_student_generated')) {
                $table->boolean('is_student_generated')->default(false)->index();
            }

            if (! Schema::hasColumn('admission_applicants', 'student_generated_at')) {
                $table->timestamp('student_generated_at')->nullable();
            }
        });

        Schema::table('admission_track_study_programs', function (Blueprint $table): void {
            if (! Schema::hasColumn('admission_track_study_programs', 'nim_last_sequence')) {
                $table->unsignedInteger('nim_last_sequence')->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_track_study_programs', function (Blueprint $table): void {
            if (Schema::hasColumn('admission_track_study_programs', 'nim_last_sequence')) {
                $table->dropColumn('nim_last_sequence');
            }
        });

        Schema::table('admission_applicants', function (Blueprint $table): void {
            $dropColumns = [];

            if (Schema::hasColumn('admission_applicants', 'is_student_generated')) {
                $dropColumns[] = 'is_student_generated';
            }

            if (Schema::hasColumn('admission_applicants', 'student_generated_at')) {
                $dropColumns[] = 'student_generated_at';
            }

            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
