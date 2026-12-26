<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecture_class_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lecture_class_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('instructions');
            $table->dateTime('due_at');
            $table->timestamps();
            $table->index(['lecture_class_id', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lecture_class_assignments');
    }
};
