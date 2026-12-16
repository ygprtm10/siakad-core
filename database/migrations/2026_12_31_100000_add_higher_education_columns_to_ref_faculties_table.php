<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add SEVIMA higher-education detail columns to ref_faculties idempotently.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_faculties')) {
            return;
        }

        Schema::table('ref_faculties', function (Blueprint $table): void {
            if (! Schema::hasColumn('ref_faculties', 'name_en')) {
                $table->string('name_en', 180)->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'short_name')) {
                $table->string('short_name', 80)->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'address')) {
                $table->text('address')->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'phone')) {
                $table->string('phone', 50)->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'established_period_id')) {
                $table->foreignId('established_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('ref_faculties', 'establishment_permit_number')) {
                $table->string('establishment_permit_number', 100)->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'establishment_permit_date')) {
                $table->date('establishment_permit_date')->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'dean_name')) {
                $table->string('dean_name', 150)->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'vice_dean_1_name')) {
                $table->string('vice_dean_1_name', 150)->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'vice_dean_2_name')) {
                $table->string('vice_dean_2_name', 150)->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'vice_dean_3_name')) {
                $table->string('vice_dean_3_name', 150)->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'vice_dean_4_name')) {
                $table->string('vice_dean_4_name', 150)->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'vision')) {
                $table->longText('vision')->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'mission')) {
                $table->longText('mission')->nullable();
            }

            if (! Schema::hasColumn('ref_faculties', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });
    }

    /**
     * Reverse the additive faculty columns safely.
     */
    public function down(): void
    {
        if (! Schema::hasTable('ref_faculties')) {
            return;
        }

        if (Schema::hasColumn('ref_faculties', 'established_period_id')) {
            Schema::table('ref_faculties', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('established_period_id');
            });
        }

        $droppable = array_values(array_filter([
            'name_en',
            'address',
            'phone',
            'establishment_permit_number',
            'establishment_permit_date',
            'dean_name',
            'vice_dean_1_name',
            'vice_dean_2_name',
            'vice_dean_3_name',
            'vice_dean_4_name',
            'vision',
            'mission',
        ], static fn (string $column): bool => Schema::hasColumn('ref_faculties', $column)));

        if ($droppable !== []) {
            Schema::table('ref_faculties', function (Blueprint $table) use ($droppable): void {
                $table->dropColumn($droppable);
            });
        }
    }
};
