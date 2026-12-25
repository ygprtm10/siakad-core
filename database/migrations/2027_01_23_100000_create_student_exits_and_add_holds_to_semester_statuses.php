<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add 4 Cekal hold flags to student_semester_statuses and create
     * student_exit_batches and student_exits tables for Mahasiswa Keluar.
     */
    public function up(): void
    {
        if (Schema::hasTable('student_semester_statuses')) {
            Schema::table('student_semester_statuses', function (Blueprint $table): void {
                if (! Schema::hasColumn('student_semester_statuses', 'is_held_academic')) {
                    $table->boolean('is_held_academic')->default(false)->after('is_exceeding_study_limit');
                }
                if (! Schema::hasColumn('student_semester_statuses', 'is_held_finance')) {
                    $table->boolean('is_held_finance')->default(false)->after('is_held_academic');
                }
                if (! Schema::hasColumn('student_semester_statuses', 'is_held_library')) {
                    $table->boolean('is_held_library')->default(false)->after('is_held_finance');
                }
                if (! Schema::hasColumn('student_semester_statuses', 'is_held_student_affairs')) {
                    $table->boolean('is_held_student_affairs')->default(false)->after('is_held_library');
                }
            });
        }

        if (! Schema::hasTable('student_exit_batches')) {
            Schema::create('student_exit_batches', function (Blueprint $table): void {
                $table->id();
                $table->string('batch_code', 40)->unique('seb_batch_code_unique');
                $table->string('exit_status', 40);
                $table->string('sk_number', 100)->nullable();
                $table->date('sk_date')->nullable();
                $table->date('exit_date');
                $table->text('notes')->nullable();
                $table->unsignedInteger('total_students')->default(0);
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users', 'id', 'seb_user_fk')
                    ->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_exits')) {
            Schema::create('student_exits', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')
                    ->unique('se_student_unique')
                    ->constrained('academic_students', 'id', 'se_student_fk')
                    ->cascadeOnDelete();
                $table->foreignId('last_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'se_period_fk')
                    ->nullOnDelete();
                $table->string('exit_status', 40);
                $table->string('sk_number', 100)->nullable();
                $table->date('sk_date')->nullable();
                $table->date('exit_date')->nullable();
                $table->text('notes')->nullable();
                $table->string('attachment_path', 255)->nullable();
                $table->foreignId('student_exit_batch_id')
                    ->nullable()
                    ->constrained('student_exit_batches', 'id', 'se_batch_fk')
                    ->nullOnDelete();
                $table->string('previous_student_status', 30)->default('active');
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users', 'id', 'se_user_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['exit_status', 'last_academic_period_id'], 'se_status_period_idx');
            });
        }
    }

    /**
     * Reverse the migrations cleanly.
     */
    public function down(): void
    {
        if (Schema::hasTable('student_exits')) {
            Schema::dropIfExists('student_exits');
        }

        if (Schema::hasTable('student_exit_batches')) {
            Schema::dropIfExists('student_exit_batches');
        }

        if (Schema::hasTable('student_semester_statuses')) {
            $dropColumns = [];
            foreach (['is_held_academic', 'is_held_finance', 'is_held_library', 'is_held_student_affairs'] as $col) {
                if (Schema::hasColumn('student_semester_statuses', $col)) {
                    $dropColumns[] = $col;
                }
            }

            if ($dropColumns !== []) {
                Schema::table('student_semester_statuses', function (Blueprint $table) use ($dropColumns): void {
                    $table->dropColumn($dropColumns);
                });
            }
        }
    }
};
