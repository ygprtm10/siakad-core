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
        if (! Schema::hasTable('letter_templates')) {
            Schema::create('letter_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('module', 30)->default('siakad')->index();
                $table->string('page_file', 80)->index();
                $table->string('unit_type', 30);
                $table->unsignedBigInteger('unit_id');
                $table->string('name', 180);
                $table->string('file_path', 255)->nullable();
                $table->string('original_filename', 255)->nullable();
                $table->foreignId('copied_from_template_id')
                    ->nullable()
                    ->constrained('letter_templates')
                    ->nullOnDelete();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(false)->index();
                $table->timestamps();

                $table->index(['unit_type', 'unit_id'], 'letter_templates_unit_idx');
            });
        }

        if (! Schema::hasTable('letter_template_numberings')) {
            Schema::create('letter_template_numberings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('letter_template_id')
                    ->constrained('letter_templates')
                    ->cascadeOnDelete();
                $table->string('numbering_type', 20)->default('manual');
                $table->string('number_format', 150)->nullable();
                $table->unsignedInteger('last_sequence')->default(0);
                $table->date('start_date');
                $table->timestamps();

                $table->index(['letter_template_id', 'start_date'], 'letter_template_numberings_tpl_date_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_template_numberings');
        Schema::dropIfExists('letter_templates');
    }
};
