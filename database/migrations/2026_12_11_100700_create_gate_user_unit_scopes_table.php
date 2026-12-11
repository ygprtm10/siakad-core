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
        Schema::create('gate_user_unit_scopes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('study_program_id')
                ->constrained('ref_study_programs')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(
                ['user_id', 'study_program_id'],
                'gate_user_unit_scopes_user_program_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gate_user_unit_scopes');
    }
};
