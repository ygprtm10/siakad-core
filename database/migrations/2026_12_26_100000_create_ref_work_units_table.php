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
        if (Schema::hasTable('ref_work_units')) {
            return;
        }

        Schema::create('ref_work_units', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 180);
            $table->string('short_name', 80)->nullable();
            $table->string('name_en', 180)->nullable();
            $table->string('parent_code', 30)->nullable()->index();
            $table->string('unit_level', 30)->index();
            $table->foreignId('ref_faculty_id')
                ->nullable()
                ->constrained('ref_faculties')
                ->nullOnDelete();
            $table->foreignId('ref_study_program_id')
                ->nullable()
                ->constrained('ref_study_programs')
                ->nullOnDelete();
            $table->boolean('is_academic')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_work_units');
    }
};
