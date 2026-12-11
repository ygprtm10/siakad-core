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
        Schema::create('academic_graduations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')
                ->unique()
                ->constrained('academic_students')
                ->cascadeOnDelete();
            $table->foreignId('academic_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->string('exit_type', 25)->default('graduated')->index();
            $table->string('status', 25)->default('pending')->index();
            $table->string('decree_number', 100)->nullable();
            $table->date('decree_date')->nullable();
            $table->date('graduation_date')->nullable();
            $table->string('national_diploma_number', 100)->nullable();
            $table->boolean('library_cleared')->default(false);
            $table->boolean('finance_cleared')->default(false);
            $table->decimal('final_gpa', 4, 2)->default(0.00);
            $table->unsignedSmallInteger('total_credits')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->char('feeder_id', 36)->nullable()->index();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_graduations');
    }
};
