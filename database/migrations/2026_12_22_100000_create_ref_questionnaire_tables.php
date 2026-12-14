<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create master questionnaire question bank and answer option tables for SPMB.
     */
    public function up(): void
    {
        Schema::create('ref_questionnaire_questions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('question', 255);
            $table->decimal('points', 6, 2)->default(0.00);
            $table->string('answer_type', 30)->default('single_choice');
            $table->boolean('is_required')->default(true);
            $table->timestamps();
        });

        Schema::create('ref_questionnaire_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ref_questionnaire_question_id')
                ->constrained('ref_questionnaire_questions')
                ->cascadeOnDelete();
            $table->string('code', 20)->nullable();
            $table->string('answer_text', 255);
            $table->decimal('points', 6, 2)->default(0.00);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_questionnaire_answers');
        Schema::dropIfExists('ref_questionnaire_questions');
    }
};
