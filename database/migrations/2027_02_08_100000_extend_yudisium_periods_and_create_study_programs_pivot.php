<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend yudisium_periods with status & auto_graduation_predicate
     * and create the yudisium_period_study_programs pivot table (Sebaran Program Studi).
     */
    public function up(): void
    {
        if (Schema::hasTable('yudisium_periods')) {
            Schema::table('yudisium_periods', function (Blueprint $table): void {
                if (! Schema::hasColumn('yudisium_periods', 'status')) {
                    $table->string('status', 30)->default('published');
                }

                if (! Schema::hasColumn('yudisium_periods', 'auto_graduation_predicate')) {
                    $table->boolean('auto_graduation_predicate')->default(true);
                }
            });
        }

        if (! Schema::hasTable('yudisium_period_study_programs')) {
            Schema::create('yudisium_period_study_programs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('yudisium_period_id')
                    ->constrained('yudisium_periods', 'id', 'ypsp_period_fk')
                    ->cascadeOnDelete();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs', 'id', 'ypsp_prodi_fk')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['yudisium_period_id', 'study_program_id'], 'ypsp_period_prodi_unique');
            });
        }
    }

    /**
     * Reverse the additive yudisium period extensions and pivot table.
     */
    public function down(): void
    {
        Schema::dropIfExists('yudisium_period_study_programs');

        if (Schema::hasTable('yudisium_periods')) {
            Schema::table('yudisium_periods', function (Blueprint $table): void {
                if (Schema::hasColumn('yudisium_periods', 'auto_graduation_predicate')) {
                    $table->dropColumn('auto_graduation_predicate');
                }

                if (Schema::hasColumn('yudisium_periods', 'status')) {
                    $table->dropColumn('status');
                }
            });
        }
    }
};
