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
        Schema::create('ref_academic_periods', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->string('academic_year', 9)->index();
            $table->unsignedTinyInteger('semester_type')->index();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamp('study_plan_start_at')->nullable();
            $table->timestamp('study_plan_end_at')->nullable();
            $table->timestamp('grading_end_at')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->string('feeder_id', 20)->nullable()->index();
            $table->timestamp('feeder_synced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_academic_periods');
    }
};
