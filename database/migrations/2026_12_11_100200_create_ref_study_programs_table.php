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
        Schema::create('ref_study_programs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('faculty_id')
                ->constrained('ref_faculties')
                ->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->string('degree_level', 20)->index();
            $table->string('accreditation', 30)->nullable();
            $table->char('feeder_id', 36)->nullable()->unique();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_study_programs');
    }
};
