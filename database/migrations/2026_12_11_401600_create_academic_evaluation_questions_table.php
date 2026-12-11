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
        Schema::create('academic_evaluation_questions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('question_id_text', 500);
            $table->string('question_en_text', 500);
            $table->unsignedSmallInteger('sort_order')->default(1)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_evaluation_questions');
    }
};
