<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive master tables closing out SIM Akademik Perkuliahan > Data Tugas Akhir:
     * 1. final_thesis_grade_elements (Unsur Nilai Tugas Akhir — ms-refnilaiskripsi)
     * 2. thesis_requirement_references (Referensi Syarat TA/Proposal — ms-refsyaratskripsi)
     *
     * SQLite and MySQL compatible with Schema::hasTable guards and short explicit index names.
     */
    public function up(): void
    {
        if (! Schema::hasTable('final_thesis_grade_elements')) {
            Schema::create('final_thesis_grade_elements', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique('ftge_code_unique');
                $table->string('name', 150);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('thesis_requirement_references')) {
            Schema::create('thesis_requirement_references', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 255)->unique('trr_name_unique');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['is_active', 'name'], 'trr_active_name_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('thesis_requirement_references');
        Schema::dropIfExists('final_thesis_grade_elements');
    }
};
