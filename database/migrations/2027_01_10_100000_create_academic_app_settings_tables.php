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
        if (! Schema::hasTable('academic_app_settings')) {
            Schema::create('academic_app_settings', function (Blueprint $table): void {
                $table->id();
                $table->boolean('require_biodata_before_krs')->default(true);
                $table->boolean('show_thesis_grade_composition')->default(false);
                $table->boolean('lock_attendance_on_arrears')->default(false);
                $table->boolean('lock_lecture_schedule_edit')->default(true);
                $table->boolean('hide_thesis_exam_notes_between_examiners')->default(true);
                $table->boolean('auto_lecturer_attendance')->default(true);
                $table->boolean('allow_substitute_lecturer_attendance')->default(false);
                $table->string('transcript_grade_policy', 30)->default('best');
                $table->boolean('show_temp_transcript_number')->default(false);
                $table->boolean('show_student_points_in_graduation')->default(false);
                $table->string('ktm_front_bg_path', 255)->nullable();
                $table->string('ktm_back_bg_path', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('academic_attendance_allowed_ips')) {
            Schema::create('academic_attendance_allowed_ips', function (Blueprint $table): void {
                $table->id();
                $table->string('ip_address', 45)->unique();
                $table->string('description', 150)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_attendance_allowed_ips');
        Schema::dropIfExists('academic_app_settings');
    }
};
