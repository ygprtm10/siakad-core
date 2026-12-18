<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively create announcements, announcement_recipients, and advisor_consultations tables
     * for SIM Akademik (/academic) Portal > Pengumuman and Portal > Konsultasi.
     *
     * SQLite + MySQL compatible.
     */
    public function up(): void
    {
        if (! Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('author_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('author_display', 150)->nullable();
                $table->string('unit_type', 30)->default('university');
                $table->unsignedBigInteger('unit_id');
                $table->string('title', 255);
                $table->longText('content')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('image_original_filename', 255)->nullable();
                $table->string('file_path', 255)->nullable();
                $table->string('file_original_filename', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_priority')->default(false);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->index(['is_priority', 'published_at'], 'idx_announcements_priority_published');
                $table->index(['is_active', 'is_priority'], 'idx_announcements_active_priority');
                $table->index(['unit_type', 'unit_id'], 'idx_announcements_unit');
            });
        }

        if (! Schema::hasTable('announcement_recipients')) {
            Schema::create('announcement_recipients', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('announcement_id')
                    ->constrained('announcements')
                    ->cascadeOnDelete();
                $table->string('recipient_role', 50);
                $table->timestamps();

                $table->unique(['announcement_id', 'recipient_role'], 'uq_announcement_recipients_role');
            });
        }

        if (! Schema::hasTable('advisor_consultations')) {
            Schema::create('advisor_consultations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods')
                    ->nullOnDelete();
                $table->foreignId('student_id')
                    ->nullable()
                    ->constrained('academic_students')
                    ->nullOnDelete();
                $table->string('student_nim', 30)->nullable();
                $table->string('student_name', 150)->nullable();
                $table->foreignId('employee_id')
                    ->nullable()
                    ->constrained('academic_lecturers')
                    ->nullOnDelete();
                $table->string('advisor_nip', 30)->nullable();
                $table->string('advisor_name', 150)->nullable();
                $table->string('topic', 255);
                $table->timestamp('last_post_at')->nullable();
                $table->boolean('is_krs_approved')->default(false);
                $table->string('status', 30)->default('not_started');
                $table->timestamps();

                $table->index('last_post_at', 'idx_advisor_consultations_last_post');
                $table->index(['ref_academic_period_id', 'status'], 'idx_advisor_consultations_period_status');
                $table->index('student_id', 'idx_advisor_consultations_student');
                $table->index('employee_id', 'idx_advisor_consultations_employee');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('advisor_consultations');
        Schema::dropIfExists('announcement_recipients');
        Schema::dropIfExists('announcements');
    }
};
