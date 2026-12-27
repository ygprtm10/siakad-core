<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_forum_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lecture_class_id')->constrained('lecture_classes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('class_forum_posts')->cascadeOnDelete();
            $table->string('title', 160)->nullable();
            $table->text('body');
            $table->index(['lecture_class_id', 'parent_id', 'id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_forum_posts');
    }
};
