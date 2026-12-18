<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive tables for SIM Akademik Setting > Kuesioner Layanan
     * (categories, answer types, answer options, questionnaires, and questions).
     */
    public function up(): void
    {
        if (! Schema::hasTable('service_questionnaire_categories')) {
            Schema::create('service_questionnaire_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 180)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('service_questionnaire_answer_types')) {
            Schema::create('service_questionnaire_answer_types', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 180)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('service_questionnaire_answer_options')) {
            Schema::create('service_questionnaire_answer_options', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('answer_type_id')
                    ->constrained('service_questionnaire_answer_types')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->string('label', 180);
                $table->decimal('score', 6, 2)->default(0);
                $table->timestamps();

                $table->index(['answer_type_id', 'sort_order'], 'sq_answer_options_type_order_idx');
            });
        }

        if (! Schema::hasTable('service_questionnaires')) {
            Schema::create('service_questionnaires', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 180)->unique();
                $table->foreignId('answer_type_id')
                    ->constrained('service_questionnaire_answer_types')
                    ->restrictOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('service_questionnaire_questions')) {
            Schema::create('service_questionnaire_questions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('questionnaire_id')
                    ->constrained('service_questionnaires')
                    ->cascadeOnDelete();
                $table->foreignId('category_id')
                    ->constrained('service_questionnaire_categories')
                    ->restrictOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->text('question_text');
                $table->string('question_type', 20)->default('choice');
                $table->timestamps();

                $table->index(['questionnaire_id', 'sort_order'], 'sq_questions_questionnaire_order_idx');
            });
        }
    }

    /**
     * Reverse the migrations in dependency order.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_questionnaire_questions');
        Schema::dropIfExists('service_questionnaires');
        Schema::dropIfExists('service_questionnaire_answer_options');
        Schema::dropIfExists('service_questionnaire_answer_types');
        Schema::dropIfExists('service_questionnaire_categories');
    }
};
