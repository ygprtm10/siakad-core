<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend lecture_class_enrollments for Sunting KRS and create normalized
     * student_admission_profiles (Riwayat Pendaftaran) and student_graduations (Wisuda) tables.
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards and short FK names.
     */
    public function up(): void
    {
        if (Schema::hasTable('lecture_class_enrollments')) {
            Schema::table('lecture_class_enrollments', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_class_enrollments', 'is_krs_edited')) {
                    $table->boolean('is_krs_edited')->default(false);
                }

                if (! Schema::hasColumn('lecture_class_enrollments', 'is_grade_deferred')) {
                    $table->boolean('is_grade_deferred')->default(false);
                }

                if (! Schema::hasColumn('lecture_class_enrollments', 'is_grade_locked_override')) {
                    $table->boolean('is_grade_locked_override')->nullable();
                }
            });
        }

        if (! Schema::hasTable('student_admission_profiles')) {
            Schema::create('student_admission_profiles', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('student_id')->unique('sap_student_uq');
                $table->string('applicant_code', 40)->nullable();
                $table->string('program_type', 40)->nullable();
                $table->string('admission_period_label', 60)->nullable();
                $table->timestamp('registered_at')->nullable();
                $table->timestamp('account_activated_at')->nullable();
                $table->boolean('is_account_active')->default(true);
                $table->boolean('is_finalized')->default(true);
                $table->boolean('is_online_registration')->default(true);
                $table->boolean('is_kip_recipient')->default(false);
                $table->string('recommender_name', 150)->nullable();

                // Tab Pelengkap
                $table->string('nik', 30)->nullable();
                $table->string('kk_number', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('telephone', 30)->nullable();
                $table->string('mobile_phone', 30)->nullable();
                $table->string('nisn', 30)->nullable();
                $table->string('npsn', 30)->nullable();

                // Tab Domisili
                $table->text('address')->nullable();
                $table->string('rt', 10)->nullable();
                $table->string('rw', 10)->nullable();
                $table->string('hamlet', 100)->nullable();
                $table->string('regency_city', 120)->nullable();
                $table->string('country', 80)->default('IDN - Indonesia');
                $table->string('postal_code', 15)->nullable();

                // Tab Pesantren
                $table->boolean('has_pesantren_history')->default(false);
                $table->string('pesantren_name', 150)->nullable();
                $table->unsignedTinyInteger('pesantren_duration_years')->nullable();
                $table->text('pesantren_address')->nullable();

                // Tab Pekerjaan
                $table->string('occupation', 100)->nullable();
                $table->string('workplace', 150)->nullable();

                $table->timestamps();

                $table->foreign('student_id', 'sap_student_fk')
                    ->references('id')
                    ->on('academic_students')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('student_graduations')) {
            Schema::create('student_graduations', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('student_id')->unique('sg_student_uq');
                $table->string('graduation_period_name', 120);
                $table->string('session_group', 80)->nullable();
                $table->date('graduation_date')->nullable();
                $table->string('venue', 200)->nullable();
                $table->string('seat_number', 30)->nullable();
                $table->date('registered_at')->nullable();
                $table->string('yudisium_period_name', 120)->nullable();
                $table->string('yudisium_sk_number', 100)->nullable();
                $table->date('graduated_at')->nullable();
                $table->string('graduation_predicate', 80)->nullable();
                $table->string('gown_size', 10)->nullable();
                $table->unsignedTinyInteger('invitation_count')->default(2);
                $table->string('attendance_status', 30)->default('confirmed');
                $table->string('validation_status', 30)->default('valid');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('student_id', 'sg_student_fk')
                    ->references('id')
                    ->on('academic_students')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations cleanly.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_graduations');
        Schema::dropIfExists('student_admission_profiles');

        if (Schema::hasTable('lecture_class_enrollments')) {
            $dropCols = array_values(array_filter([
                Schema::hasColumn('lecture_class_enrollments', 'is_grade_deferred') ? 'is_grade_deferred' : null,
                Schema::hasColumn('lecture_class_enrollments', 'is_grade_locked_override') ? 'is_grade_locked_override' : null,
            ]));

            if ($dropCols !== []) {
                Schema::table('lecture_class_enrollments', function (Blueprint $table) use ($dropCols): void {
                    $table->dropColumn($dropCols);
                });
            }
        }
    }
};
