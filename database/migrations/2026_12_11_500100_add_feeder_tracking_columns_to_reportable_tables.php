<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Neo Feeder tracking columns to reportable academic entities that do not yet have them.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('academic_curriculum_courses', 'feeder_id')) {
            Schema::table('academic_curriculum_courses', function (Blueprint $table): void {
                $table->uuid('feeder_id')->nullable()->index();
                $table->timestamp('feeder_synced_at')->nullable();
            });
        }

        if (! Schema::hasColumn('academic_study_plan_items', 'feeder_id')) {
            Schema::table('academic_study_plan_items', function (Blueprint $table): void {
                $table->uuid('feeder_id')->nullable()->index();
                $table->timestamp('feeder_synced_at')->nullable();
            });
        }

        if (! Schema::hasColumn('academic_student_activities', 'feeder_id')) {
            Schema::table('academic_student_activities', function (Blueprint $table): void {
                $table->uuid('feeder_id')->nullable()->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('academic_student_activities', 'feeder_id')) {
            Schema::table('academic_student_activities', function (Blueprint $table): void {
                $table->dropColumn('feeder_id');
            });
        }

        if (Schema::hasColumn('academic_study_plan_items', 'feeder_id')) {
            Schema::table('academic_study_plan_items', function (Blueprint $table): void {
                $table->dropColumn(['feeder_id', 'feeder_synced_at']);
            });
        }

        if (Schema::hasColumn('academic_curriculum_courses', 'feeder_id')) {
            Schema::table('academic_curriculum_courses', function (Blueprint $table): void {
                $table->dropColumn(['feeder_id', 'feeder_synced_at']);
            });
        }
    }
};
