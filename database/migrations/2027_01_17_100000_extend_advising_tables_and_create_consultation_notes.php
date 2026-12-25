<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive schema extensions for SIM Akademik Perkuliahan > Administrasi > Pembimbing Akademik
     * (list-mhspa) and Laporan > Dosen reports.
     *
     * Note on existing columns:
     * - academic_students already holds advisor_lecturer_id (FK -> academic_lecturers) and address fields;
     *   we add address, academic_advisor_id (FK -> academic_lecturers), and activity_points additively.
     * - student_semester_statuses already holds academic_advisor_id (FK -> users) asserted by existing
     *   Portal > Mahasiswa > Status Semester tests; we preserve it and add advisor_employee_id
     *   (FK -> academic_lecturers, short FK 'sss_advisor_fk'), advisor_sk_number, advisor_sk_date,
     *   student_activity_points, is_krs_submitted, and is_krs_approved additively.
     */
    public function up(): void
    {
        if (Schema::hasTable('academic_students')) {
            Schema::table('academic_students', function (Blueprint $table): void {
                if (! Schema::hasColumn('academic_students', 'address')) {
                    $table->text('address')->nullable();
                }

                if (! Schema::hasColumn('academic_students', 'academic_advisor_id')) {
                    $table->foreignId('academic_advisor_id')
                        ->nullable()
                        ->constrained('academic_lecturers', 'id', 'stu_advisor_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('academic_students', 'activity_points')) {
                    $table->decimal('activity_points', 6, 2)->nullable();
                }
            });

            if (Schema::hasColumn('academic_students', 'academic_advisor_id') && Schema::hasColumn('academic_students', 'advisor_lecturer_id')) {
                DB::table('academic_students')
                    ->whereNull('academic_advisor_id')
                    ->whereNotNull('advisor_lecturer_id')
                    ->update(['academic_advisor_id' => DB::raw('advisor_lecturer_id')]);
            }

            if (Schema::hasColumn('academic_students', 'address')) {
                DB::table('academic_students')
                    ->whereNull('address')
                    ->whereNotNull('domicile_address')
                    ->update(['address' => DB::raw('domicile_address')]);

                DB::table('academic_students')
                    ->whereNull('address')
                    ->whereNotNull('ktp_address')
                    ->update(['address' => DB::raw('ktp_address')]);

                DB::table('academic_students')
                    ->whereNull('address')
                    ->whereNotNull('street_address')
                    ->update(['address' => DB::raw('street_address')]);
            }
        }

        if (Schema::hasTable('student_semester_statuses')) {
            Schema::table('student_semester_statuses', function (Blueprint $table): void {
                if (! Schema::hasColumn('student_semester_statuses', 'advisor_employee_id')) {
                    $table->foreignId('advisor_employee_id')
                        ->nullable()
                        ->constrained('academic_lecturers', 'id', 'sss_advisor_fk')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('student_semester_statuses', 'advisor_sk_number')) {
                    $table->string('advisor_sk_number', 100)->nullable();
                }

                if (! Schema::hasColumn('student_semester_statuses', 'advisor_sk_date')) {
                    $table->date('advisor_sk_date')->nullable();
                }

                if (! Schema::hasColumn('student_semester_statuses', 'student_activity_points')) {
                    $table->decimal('student_activity_points', 6, 2)->nullable();
                }

                if (! Schema::hasColumn('student_semester_statuses', 'is_krs_submitted')) {
                    $table->boolean('is_krs_submitted')->default(false);
                }

                if (! Schema::hasColumn('student_semester_statuses', 'is_krs_approved')) {
                    $table->boolean('is_krs_approved')->default(false);
                }
            });

            if (Schema::hasColumn('student_semester_statuses', 'krs_status')) {
                DB::table('student_semester_statuses')
                    ->where('krs_status', 'approved')
                    ->update([
                        'is_krs_submitted' => true,
                        'is_krs_approved' => true,
                    ]);

                DB::table('student_semester_statuses')
                    ->where('krs_status', 'pending')
                    ->update([
                        'is_krs_submitted' => true,
                        'is_krs_approved' => false,
                    ]);
            }

            if (
                Schema::hasColumn('student_semester_statuses', 'advisor_employee_id')
                && Schema::hasTable('academic_lecturers')
                && Schema::hasColumn('student_semester_statuses', 'academic_advisor_id')
            ) {
                $lecturerByUser = DB::table('academic_lecturers')
                    ->whereNotNull('user_id')
                    ->pluck('id', 'user_id');

                foreach ($lecturerByUser as $userId => $lecturerId) {
                    DB::table('student_semester_statuses')
                        ->whereNull('advisor_employee_id')
                        ->where('academic_advisor_id', $userId)
                        ->update(['advisor_employee_id' => $lecturerId]);
                }
            }
        }

        if (! Schema::hasTable('student_consultation_notes')) {
            Schema::create('student_consultation_notes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_semester_status_id')
                    ->constrained('student_semester_statuses', 'id', 'scn_sss_fk')
                    ->cascadeOnDelete();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'scn_student_fk')
                    ->cascadeOnDelete();
                $table->foreignId('advisor_employee_id')
                    ->nullable()
                    ->constrained('academic_lecturers', 'id', 'scn_advisor_fk')
                    ->nullOnDelete();
                $table->date('consultation_date');
                $table->text('notes');
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users', 'id', 'scn_user_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['student_semester_status_id', 'consultation_date'], 'scn_sss_date_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_consultation_notes');
    }
};
