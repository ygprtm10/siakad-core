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
        Schema::create('academic_credit_rules', function (Blueprint $table): void {
            $table->id();
            $table->decimal('min_gpa', 4, 2);
            $table->decimal('max_gpa', 4, 2);
            $table->unsignedTinyInteger('max_credits');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['min_gpa', 'max_gpa'], 'academic_credit_rules_gpa_range_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_credit_rules');
    }
};
