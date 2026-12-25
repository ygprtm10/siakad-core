<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create student_evaluation_snapshots and add transfer columns to academic_students.
     */
    public function up(): void
    {
        if (! Schema::hasTable('student_evaluation_snapshots')) {
            Schema::create('student_evaluation_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('ref_academic_period_id');
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('study_program_id');
                $table->string('entry_period_label', 40)->nullable();
                $table->unsignedTinyInteger('study_duration_semesters')->default(1);
                $table->unsignedTinyInteger('semester_number')->default(1);
                $table->unsignedSmallInteger('passed_credits')->default(0);
                $table->decimal('ipk', 4, 2)->default(0.00);
                $table->decimal('ips', 4, 2)->default(0.00);
                $table->decimal('attendance_pct', 5, 2)->default(0.00);
                $table->decimal('progress_score', 5, 2)->default(0.00);
                $table->string('evaluation_status', 40);
                $table->text('risk_notes')->nullable();
                $table->unsignedBigInteger('computed_by')->nullable();
                $table->timestamp('computed_at');
                $table->timestamps();

                $table->foreign('ref_academic_period_id', 'ses_period_fk')
                    ->references('id')
                    ->on('ref_academic_periods')
                    ->cascadeOnDelete();

                $table->foreign('student_id', 'ses_student_fk')
                    ->references('id')
                    ->on('academic_students')
                    ->cascadeOnDelete();

                $table->foreign('study_program_id', 'ses_prodi_fk')
                    ->references('id')
                    ->on('ref_study_programs')
                    ->cascadeOnDelete();

                $table->foreign('computed_by', 'ses_user_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();

                $table->unique(['ref_academic_period_id', 'student_id'], 'ses_period_student_unique');
                $table->index(['ref_academic_period_id', 'study_program_id', 'evaluation_status'], 'ses_period_prodi_status_idx');
            });
        }

        if (Schema::hasTable('academic_students')) {
            Schema::table('academic_students', function (Blueprint $table): void {
                if (! Schema::hasColumn('academic_students', 'transfer_type')) {
                    $table->string('transfer_type', 40)->nullable()->index('as_transfer_type_idx');
                }

                if (! Schema::hasColumn('academic_students', 'origin_university')) {
                    $table->string('origin_university', 150)->nullable();
                }

                if (! Schema::hasColumn('academic_students', 'origin_study_program')) {
                    $table->string('origin_study_program', 150)->nullable();
                }

                if (! Schema::hasColumn('academic_students', 'origin_ipk')) {
                    $table->decimal('origin_ipk', 4, 2)->nullable();
                }

                if (! Schema::hasColumn('academic_students', 'recognized_transfer_credits')) {
                    $table->unsignedSmallInteger('recognized_transfer_credits')->default(0);
                }

                if (! Schema::hasColumn('academic_students', 'previous_study_program_id')) {
                    $table->unsignedBigInteger('previous_study_program_id')->nullable();
                    $table->foreign('previous_study_program_id', 'as_prev_prodi_fk')
                        ->references('id')
                        ->on('ref_study_programs')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('academic_students', 'transferred_at')) {
                    $table->timestamp('transferred_at')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations safely.
     */
    public function down(): void
    {
        if (Schema::hasTable('academic_students')) {
            Schema::table('academic_students', function (Blueprint $table): void {
                if (Schema::hasColumn('academic_students', 'previous_study_program_id')) {
                    $table->dropForeign('as_prev_prodi_fk');
                }

                $columns = array_values(array_filter([
                    'transfer_type',
                    'origin_university',
                    'origin_study_program',
                    'origin_ipk',
                    'recognized_transfer_credits',
                    'previous_study_program_id',
                    'transferred_at',
                ], static fn (string $col): bool => Schema::hasColumn('academic_students', $col)));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        Schema::dropIfExists('student_evaluation_snapshots');
    }
};
