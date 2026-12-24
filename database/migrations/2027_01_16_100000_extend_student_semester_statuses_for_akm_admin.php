<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Additive extension of student_semester_statuses (AKM / Aktivitas Kuliah Mahasiswa)
     * to power SIM Akademik Perkuliahan > Administrasi > Status Semester and
     * Laporan > Administrasi reports while keeping existing columns fully intact.
     */
    public function up(): void
    {
        if (! Schema::hasTable('student_semester_statuses')) {
            Schema::create('student_semester_statuses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->constrained('academic_students', 'id', 'sss_student_fk')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'sss_period_fk')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('semester_number')->default(1);
                $table->string('status_code', 10)->default('N');
                $table->string('status', 30)->default('inactive');
                $table->string('krs_status', 30)->default('not_submitted');
                $table->boolean('is_taking_thesis')->default(false);
                $table->foreignId('academic_advisor_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->unsignedSmallInteger('semester_credits')->default(0);
                $table->decimal('ips', 4, 2)->default(0.00);
                $table->decimal('ipk', 4, 2)->default(0.00);
                $table->unsignedSmallInteger('attempted_credits')->default(0);
                $table->unsignedSmallInteger('total_credits')->default(0);
                $table->unsignedSmallInteger('passed_credits')->default(0);
                $table->unsignedSmallInteger('max_credit_limit')->default(24);
                $table->decimal('total_ipk', 4, 2)->default(0.00);
                $table->decimal('passed_ipk', 4, 2)->default(0.00);
                $table->boolean('is_akm_mismatched')->default(false);
                $table->boolean('is_exceeding_study_limit')->default(false);
                $table->string('sk_number', 100)->nullable();
                $table->date('sk_date')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'ref_academic_period_id'], 'sss_student_period_unique');
                $table->index(['ref_academic_period_id', 'status'], 'sss_period_status_idx');
            });

            return;
        }

        $tableName = 'student_semester_statuses';
        $addedStatusColumn = ! Schema::hasColumn($tableName, 'status');

        Schema::table($tableName, function (Blueprint $table) use ($tableName, $addedStatusColumn): void {
            if ($addedStatusColumn) {
                $table->string('status', 30)->default('inactive')->after('status_code');
            }
            if (! Schema::hasColumn($tableName, 'krs_status')) {
                $table->string('krs_status', 30)->default('not_submitted')->after('status');
            }
            if (! Schema::hasColumn($tableName, 'is_taking_thesis')) {
                $table->boolean('is_taking_thesis')->default(false)->after('krs_status');
            }
            if (! Schema::hasColumn($tableName, 'ipk')) {
                $table->decimal('ipk', 4, 2)->default(0.00)->after('ips');
            }
            if (! Schema::hasColumn($tableName, 'max_credit_limit')) {
                $table->unsignedSmallInteger('max_credit_limit')->default(24)->after('total_credits');
            }
            if (! Schema::hasColumn($tableName, 'is_akm_mismatched')) {
                $table->boolean('is_akm_mismatched')->default(false)->after('max_credit_limit');
            }
            if (! Schema::hasColumn($tableName, 'is_exceeding_study_limit')) {
                $table->boolean('is_exceeding_study_limit')->default(false)->after('is_akm_mismatched');
            }

            if ($addedStatusColumn) {
                $table->index(['ref_academic_period_id', 'status'], 'sss_period_status_idx');
            }
        });

        // Backfill canonical status slug and ipk from existing status_code and total_ipk columns.
        if (Schema::hasColumn($tableName, 'status') && Schema::hasColumn($tableName, 'status_code')) {
            DB::table($tableName)->where('status_code', 'A')->update(['status' => 'active']);
            DB::table($tableName)->where('status_code', 'N')->update(['status' => 'inactive']);
            DB::table($tableName)->where('status_code', 'C')->update(['status' => 'leave']);
            DB::table($tableName)->where('status_code', 'G')->update(['status' => 'double_degree']);
            DB::table($tableName)->where('status_code', 'KM')->update(['status' => 'impactful_campus']);
            DB::table($tableName)->whereIn('status_code', ['D', 'P'])->update(['status' => 'dropout']);
            DB::table($tableName)->whereIn('status_code', ['K', 'H', 'W', 'M', 'T', 'F', 'PN'])->update(['status' => 'withdrawn']);
            DB::table($tableName)->where('status_code', 'L')->update(['status' => 'graduated']);
        }

        if (Schema::hasColumn($tableName, 'ipk') && Schema::hasColumn($tableName, 'total_ipk')) {
            DB::table($tableName)->update(['ipk' => DB::raw('total_ipk')]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Additive extension intentionally preserves existing student_semester_statuses rows.
    }
};
