<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the admission_faqs table for dynamic PMB FAQs managed in /admission.
     */
    public function up(): void
    {
        Schema::create('admission_faqs', function (Blueprint $table): void {
            $table->id();
            $table->string('question', 255);
            $table->longText('answer');
            $table->string('category', 80)->default('General')->index();
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_faqs');
    }
};
