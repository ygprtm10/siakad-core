<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend final_thesis_stage_rule_items with evaluator composition
     * columns so Komposisi Nilai Tugas Akhir reads structured composition data now
     * and is immediately ready for edit mode in the next phase.
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards.
     */
    public function up(): void
    {
        if (! Schema::hasTable('final_thesis_stage_rule_items')) {
            return;
        }

        Schema::table('final_thesis_stage_rule_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('final_thesis_stage_rule_items', 'use_supervisor_role')) {
                $table->boolean('use_supervisor_role')->default(false);
            }

            if (! Schema::hasColumn('final_thesis_stage_rule_items', 'supervisor_role_weight')) {
                $table->decimal('supervisor_role_weight', 5, 2)->nullable();
            }

            if (! Schema::hasColumn('final_thesis_stage_rule_items', 'supervisor_portions')) {
                $table->json('supervisor_portions')->nullable();
            }

            if (! Schema::hasColumn('final_thesis_stage_rule_items', 'supervisor_components')) {
                $table->json('supervisor_components')->nullable();
            }

            if (! Schema::hasColumn('final_thesis_stage_rule_items', 'use_examiner_role')) {
                $table->boolean('use_examiner_role')->default(false);
            }

            if (! Schema::hasColumn('final_thesis_stage_rule_items', 'examiner_role_weight')) {
                $table->decimal('examiner_role_weight', 5, 2)->nullable();
            }

            if (! Schema::hasColumn('final_thesis_stage_rule_items', 'examiner_portions')) {
                $table->json('examiner_portions')->nullable();
            }

            if (! Schema::hasColumn('final_thesis_stage_rule_items', 'examiner_components')) {
                $table->json('examiner_components')->nullable();
            }
        });
    }

    /**
     * Reverse the additive evaluator composition columns.
     */
    public function down(): void
    {
        if (! Schema::hasTable('final_thesis_stage_rule_items')) {
            return;
        }

        Schema::table('final_thesis_stage_rule_items', function (Blueprint $table): void {
            $cols = array_values(array_filter(
                [
                    'use_supervisor_role',
                    'supervisor_role_weight',
                    'supervisor_portions',
                    'supervisor_components',
                    'use_examiner_role',
                    'examiner_role_weight',
                    'examiner_portions',
                    'examiner_components',
                ],
                static fn (string $col): bool => Schema::hasColumn('final_thesis_stage_rule_items', $col),
            ));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
