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
        Schema::create('academic_lecturers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('homebase_program_id')
                ->constrained('ref_study_programs')
                ->restrictOnDelete();
            $table->string('nidn', 20)->nullable()->unique();
            $table->string('nuptk', 20)->nullable()->unique();
            $table->string('full_name', 150);
            $table->string('front_title', 50)->nullable();
            $table->string('back_title', 50)->nullable();
            $table->string('national_id_number', 16)->nullable()->index();
            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->char('feeder_id', 36)->nullable()->unique();
            $table->char('feeder_assignment_id', 36)->nullable()->index();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_lecturers');
    }
};
