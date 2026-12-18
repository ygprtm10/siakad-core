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
        if (! Schema::hasTable('broadcasts')) {
            Schema::create('broadcasts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('title', 255);
                $table->longText('content')->nullable();
                $table->boolean('send_email')->default(false);
                $table->json('recipient_roles')->nullable();
                $table->unsignedInteger('total_recipients')->default(0);
                $table->string('status', 30)->default('draft');
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index('status');
                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('letter_requests')) {
            Schema::create('letter_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->restrictOnDelete();
                $table->foreignId('letter_template_id')
                    ->nullable()
                    ->constrained('letter_templates')
                    ->nullOnDelete();
                $table->string('letter_type', 80)->default('surat_keterangan_aktif');
                $table->string('applicant_role', 20)->default('student');
                $table->foreignId('student_id')
                    ->nullable()
                    ->constrained('academic_students')
                    ->nullOnDelete();
                $table->foreignId('employee_id')
                    ->nullable()
                    ->constrained('academic_lecturers')
                    ->nullOnDelete();
                $table->string('applicant_code', 40)->nullable();
                $table->string('applicant_name', 150)->nullable();
                $table->string('unit_type', 30)->default('university');
                $table->unsignedBigInteger('unit_id');
                $table->timestamp('submitted_at')->useCurrent();
                $table->date('estimated_completion')->nullable();
                $table->string('letter_number', 120)->nullable();
                $table->boolean('is_validated')->default(false);
                $table->timestamp('validated_at')->nullable();
                $table->foreignId('validated_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('status', 30)->default('processing');
                $table->timestamp('completed_at')->nullable();
                $table->text('applicant_notes')->nullable();
                $table->text('admin_notes')->nullable();
                $table->string('attachment_path', 255)->nullable();
                $table->string('attachment_original_filename', 255)->nullable();
                $table->timestamps();

                $table->index('submitted_at');
                $table->index('status');
                $table->index('letter_type');
                $table->index(['unit_type', 'unit_id']);
                $table->index(['applicant_role', 'status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_requests');
        Schema::dropIfExists('broadcasts');
    }
};
