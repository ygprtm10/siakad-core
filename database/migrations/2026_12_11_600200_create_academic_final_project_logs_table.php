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
        Schema::create('academic_final_project_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('final_project_id')
                ->constrained('academic_final_projects')
                ->cascadeOnDelete();
            $table->foreignId('lecturer_id')
                ->constrained('academic_lecturers')
                ->cascadeOnDelete();
            $table->date('guidance_date');
            $table->text('notes');
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['final_project_id', 'guidance_date'], 'academic_fp_logs_project_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_final_project_logs');
    }
};
