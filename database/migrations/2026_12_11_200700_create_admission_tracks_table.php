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
        Schema::create('admission_tracks', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('type', 30)->default('regular')->index();
            $table->foreignId('default_scholarship_id')
                ->nullable()
                ->constrained('finance_scholarships')
                ->nullOnDelete();
            $table->foreignId('registration_type_id')
                ->nullable()
                ->constrained('ref_registration_types')
                ->nullOnDelete();
            $table->boolean('is_fee_waived')->default(false);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_tracks');
    }
};
