<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend lecture_classes with grade publication and batch audit timestamps,
     * and create lecture_class_evaluation_components for class-level grade composition.
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards
     * and explicit short FK and index names under 64 chars.
     */
    public function up(): void
    {
        if (Schema::hasTable('lecture_classes')) {
            Schema::table('lecture_classes', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecture_classes', 'is_grade_published')) {
                    $table->boolean('is_grade_published')->default(false)->after('is_grade_locked');
                }

                if (! Schema::hasColumn('lecture_classes', 'grade_locked_at')) {
                    $table->timestamp('grade_locked_at')->nullable()->after('is_grade_published');
                }

                if (! Schema::hasColumn('lecture_classes', 'grade_published_at')) {
                    $table->timestamp('grade_published_at')->nullable()->after('grade_locked_at');
                }

                if (! Schema::hasColumn('lecture_classes', 'grades_recalculated_at')) {
                    $table->timestamp('grades_recalculated_at')->nullable()->after('grade_published_at');
                }
            });
        }

        if (! Schema::hasTable('lecture_class_evaluation_components')) {
            Schema::create('lecture_class_evaluation_components', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lecture_class_id')
                    ->constrained('lecture_classes', 'id', 'lcec_class_fk')
                    ->cascadeOnDelete();
                $table->foreignId('grade_element_id')
                    ->constrained('ref_grade_components', 'id', 'lcec_grade_element_fk')
                    ->restrictOnDelete();
                $table->string('evaluation_type_code', 40)->nullable();
                $table->decimal('weight', 5, 2)->default(0.00);
                $table->boolean('is_passing_requirement')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(['lecture_class_id', 'sort_order'], 'lcec_class_idx');
            });
        }
    }

    /**
     * Reverse the lecture class evaluation components table and added lecture_classes columns.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecture_class_evaluation_components');

        if (Schema::hasTable('lecture_classes')) {
            $columnsToDrop = [];

            foreach (['is_grade_published', 'grade_locked_at', 'grade_published_at', 'grades_recalculated_at'] as $column) {
                if (Schema::hasColumn('lecture_classes', $column)) {
                    $columnsToDrop[] = $column;
                }
            }

            if ($columnsToDrop !== []) {
                Schema::table('lecture_classes', function (Blueprint $table) use ($columnsToDrop): void {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }
    }
};
