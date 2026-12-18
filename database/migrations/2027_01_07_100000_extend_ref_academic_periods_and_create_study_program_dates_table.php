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
        if (Schema::hasTable('ref_academic_periods')) {
            Schema::table('ref_academic_periods', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_academic_periods', 'short_name')) {
                    $table->string('short_name', 30)->nullable()->after('name');
                }

                if (! Schema::hasColumn('ref_academic_periods', 'lecture_start_date')) {
                    $table->date('lecture_start_date')->nullable()->after('end_date');
                }

                if (! Schema::hasColumn('ref_academic_periods', 'lecture_end_date')) {
                    $table->date('lecture_end_date')->nullable()->after('lecture_start_date');
                }

                if (! Schema::hasColumn('ref_academic_periods', 'midterm_start_date')) {
                    $table->date('midterm_start_date')->nullable()->after('lecture_end_date');
                }

                if (! Schema::hasColumn('ref_academic_periods', 'midterm_end_date')) {
                    $table->date('midterm_end_date')->nullable()->after('midterm_start_date');
                }

                if (! Schema::hasColumn('ref_academic_periods', 'final_exam_start_date')) {
                    $table->date('final_exam_start_date')->nullable()->after('midterm_end_date');
                }

                if (! Schema::hasColumn('ref_academic_periods', 'final_exam_end_date')) {
                    $table->date('final_exam_end_date')->nullable()->after('final_exam_start_date');
                }

                if (! Schema::hasColumn('ref_academic_periods', 'exam_chairperson_id')) {
                    $table->foreignId('exam_chairperson_id')
                        ->nullable()
                        ->after('final_exam_end_date')
                        ->constrained('academic_lecturers')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('ref_academic_periods', 'meeting_count')) {
                    $table->unsignedSmallInteger('meeting_count')->nullable()->default(16)->after('exam_chairperson_id');
                }

                if (! Schema::hasColumn('ref_academic_periods', 'min_attendance_percent')) {
                    $table->decimal('min_attendance_percent', 5, 2)->nullable()->after('meeting_count');
                }

                if (! Schema::hasColumn('ref_academic_periods', 'service_questionnaire_id')) {
                    $table->unsignedBigInteger('service_questionnaire_id')->nullable()->after('min_attendance_percent');
                }
            });
        }

        if (! Schema::hasTable('ref_academic_period_study_programs')) {
            Schema::create('ref_academic_period_study_programs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->cascadeOnDelete();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs')
                    ->cascadeOnDelete();
                $table->date('lecture_start_date')->nullable();
                $table->date('lecture_end_date')->nullable();
                $table->timestamps();

                $table->unique(['ref_academic_period_id', 'study_program_id'], 'ref_acad_period_sp_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_academic_period_study_programs');

        if (Schema::hasTable('ref_academic_periods')) {
            if (Schema::hasColumn('ref_academic_periods', 'exam_chairperson_id')) {
                Schema::table('ref_academic_periods', function (Blueprint $table): void {
                    $table->dropConstrainedForeignId('exam_chairperson_id');
                });
            }

            $columnsToDrop = array_values(array_filter([
                'short_name',
                'lecture_start_date',
                'lecture_end_date',
                'midterm_start_date',
                'midterm_end_date',
                'final_exam_start_date',
                'final_exam_end_date',
                'meeting_count',
                'min_attendance_percent',
                'service_questionnaire_id',
            ], static fn (string $column): bool => Schema::hasColumn('ref_academic_periods', $column)));

            if ($columnsToDrop !== []) {
                Schema::table('ref_academic_periods', function (Blueprint $table) use ($columnsToDrop): void {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }
    }
};
