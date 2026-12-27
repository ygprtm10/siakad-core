<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create normalized foundation tables for SIM Akademik Perkuliahan > Data Yudisium:
     * - yudisium_periods
     * - yudisium_requirements
     * - yudisium_applications
     * - yudisium_application_documents
     */
    public function up(): void
    {
        if (! Schema::hasTable('yudisium_periods')) {
            Schema::create('yudisium_periods', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 40)->unique('yp_code_unique');
                $table->string('name', 150);
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'yp_period_fk')
                    ->restrictOnDelete();
                $table->date('registration_start_date');
                $table->date('registration_end_date');
                $table->date('yudisium_date')->nullable();
                $table->unsignedSmallInteger('min_passed_credits')->default(144);
                $table->decimal('min_ipk', 4, 2)->default(3.00);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['ref_academic_period_id', 'is_active'], 'yp_period_active_idx');
            });
        }

        if (! Schema::hasTable('yudisium_requirements')) {
            Schema::create('yudisium_requirements', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 255);
                $table->string('description', 255)->nullable();
                $table->boolean('is_required')->default(true);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(['is_active', 'sort_order'], 'yr_active_sort_idx');
            });
        }

        if (! Schema::hasTable('yudisium_applications')) {
            Schema::create('yudisium_applications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'ya_student_fk')
                    ->cascadeOnDelete();
                $table->foreignId('yudisium_period_id')
                    ->constrained('yudisium_periods', 'id', 'ya_period_fk')
                    ->restrictOnDelete();
                $table->string('verification_status', 30)->default('draft');
                $table->boolean('is_participant')->default(false);
                $table->boolean('is_eligible_snapshot')->default(false);
                $table->timestamp('registered_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('approved_by')
                    ->nullable()
                    ->constrained('users', 'id', 'ya_user_fk')
                    ->nullOnDelete();
                $table->string('ktp_file_path', 255)->nullable();
                $table->string('ktp_verification_status', 30)->default('draft');
                $table->timestamp('ktp_updated_at')->nullable();
                $table->string('photo_file_path', 255)->nullable();
                $table->string('photo_verification_status', 30)->default('draft');
                $table->timestamp('photo_updated_at')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'yudisium_period_id'], 'ya_student_period_unique');
                $table->index(['yudisium_period_id', 'verification_status', 'is_participant'], 'ya_period_status_idx');
            });
        }

        if (! Schema::hasTable('yudisium_application_documents')) {
            Schema::create('yudisium_application_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('yudisium_application_id')
                    ->constrained('yudisium_applications', 'id', 'yad_app_fk')
                    ->cascadeOnDelete();
                $table->foreignId('yudisium_requirement_id')
                    ->constrained('yudisium_requirements', 'id', 'yad_req_fk')
                    ->cascadeOnDelete();
                $table->string('file_path', 255)->nullable();
                $table->string('original_filename', 255)->nullable();
                $table->timestamp('file_updated_at')->nullable();
                $table->string('verification_status', 30)->default('draft');
                $table->text('revision_notes')->nullable();
                $table->timestamps();

                $table->unique(['yudisium_application_id', 'yudisium_requirement_id'], 'yad_app_req_unique');
            });
        }
    }

    /**
     * Reverse the yudisium foundation tables migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('yudisium_application_documents');
        Schema::dropIfExists('yudisium_applications');
        Schema::dropIfExists('yudisium_requirements');
        Schema::dropIfExists('yudisium_periods');
    }
};
