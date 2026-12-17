<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the 9 additive lecture reference tables under Data Pelengkap > Perkuliahan
     * idempotently (SQLite + MySQL compatible).
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_course_types')) {
            Schema::create('ref_course_types', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 120);
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_course_groups')) {
            Schema::create('ref_course_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 150);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_science_fields')) {
            Schema::create('ref_science_fields', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 180);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_grade_components')) {
            Schema::create('ref_grade_components', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 120);
                $table->string('short_name', 30)->nullable();
                $table->string('component_group', 60)->nullable();
                $table->string('evaluation_method', 120)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_class_sections')) {
            Schema::create('ref_class_sections', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 100);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_time_slots')) {
            Schema::create('ref_time_slots', function (Blueprint $table): void {
                $table->id();
                $table->string('slot_time', 5)->unique();
                $table->string('time_period', 20)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_attendance_statuses')) {
            Schema::create('ref_attendance_statuses', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 80);
                $table->boolean('is_counted_present')->default(false);
                $table->boolean('applies_to_lecturer')->default(false);
                $table->boolean('applies_to_student')->default(true);
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_meeting_types')) {
            Schema::create('ref_meeting_types', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 100);
                $table->string('short_name', 20)->nullable();
                $table->boolean('is_exam')->default(false);
                $table->boolean('counts_as_meeting')->default(true);
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_lecture_groups')) {
            Schema::create('ref_lecture_groups', function (Blueprint $table): void {
                $table->id();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->string('name', 120);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the additive lecture reference tables safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_lecture_groups');
        Schema::dropIfExists('ref_meeting_types');
        Schema::dropIfExists('ref_attendance_statuses');
        Schema::dropIfExists('ref_time_slots');
        Schema::dropIfExists('ref_class_sections');
        Schema::dropIfExists('ref_grade_components');
        Schema::dropIfExists('ref_science_fields');
        Schema::dropIfExists('ref_course_groups');
        Schema::dropIfExists('ref_course_types');
    }
};
