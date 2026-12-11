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
        Schema::create('admission_waves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_period_id')
                ->constrained('ref_academic_periods')
                ->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->unsignedSmallInteger('wave_number')->default(1);
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('registration_fee', 15, 2)->default(0);
            $table->decimal('reregistration_fee', 15, 2)->default(0);
            $table->string('nim_prefix', 30)->nullable();
            $table->unsignedTinyInteger('nim_sequence_length')->default(4);
            $table->unsignedInteger('nim_last_sequence')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['academic_period_id', 'is_active'], 'admission_waves_period_active_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_waves');
    }
};
