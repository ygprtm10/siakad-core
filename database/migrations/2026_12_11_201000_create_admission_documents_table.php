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
        Schema::create('admission_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('applicant_id')
                ->constrained('admission_applicants')
                ->cascadeOnDelete();
            $table->foreignId('document_type_id')
                ->constrained('admission_document_types')
                ->restrictOnDelete();
            $table->string('file_path', 255);
            $table->string('original_file_name', 255)->nullable();
            $table->string('verification_status', 20)->default('pending')->index();
            $table->text('rejection_note')->nullable();
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['applicant_id', 'document_type_id'], 'admission_documents_applicant_type_uq');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_documents');
    }
};
