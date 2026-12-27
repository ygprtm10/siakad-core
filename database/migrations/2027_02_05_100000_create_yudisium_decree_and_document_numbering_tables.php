<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add normalized schema for SIM Akademik Perkuliahan > Data Yudisium:
     * - Create yudisium_decrees (Penetapan SK Yudisium)
     * - Extend yudisium_applications additively with decree linkage & document numbering fields
     *   (SK, Diploma/Ijasah, Transcript, PISN, Diploma Collection Date, SKPI).
     */
    public function up(): void
    {
        if (! Schema::hasTable('yudisium_decrees')) {
            Schema::create('yudisium_decrees', function (Blueprint $table): void {
                $table->id();
                $table->string('decree_number', 120)->unique('yd_decree_number_unique');
                $table->foreignId('yudisium_period_id')
                    ->nullable()
                    ->constrained('yudisium_periods', 'id', 'yd_yp_fk')
                    ->nullOnDelete();
                $table->foreignId('ref_academic_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods', 'id', 'yd_ap_fk')
                    ->nullOnDelete();
                $table->date('decree_date');
                $table->date('ceremony_date');
                $table->string('status', 20)->default('draft');
                $table->foreignId('finalized_by')
                    ->nullable()
                    ->constrained('users', 'id', 'yd_fin_user_fk')
                    ->nullOnDelete();
                $table->timestamp('finalized_at')->nullable();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users', 'id', 'yd_cre_user_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['ref_academic_period_id', 'yudisium_period_id', 'status'], 'yd_period_status_idx');
            });
        }

        if (Schema::hasTable('yudisium_applications')) {
            Schema::table('yudisium_applications', function (Blueprint $table): void {
                if (! Schema::hasColumn('yudisium_applications', 'yudisium_decree_id')) {
                    $table->foreignId('yudisium_decree_id')
                        ->nullable()
                        ->constrained('yudisium_decrees', 'id', 'ya_decree_fk')
                        ->nullOnDelete();
                    $table->index('yudisium_decree_id', 'ya_decree_idx');
                }

                if (! Schema::hasColumn('yudisium_applications', 'sk_number')) {
                    $table->string('sk_number', 120)->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'sk_date')) {
                    $table->date('sk_date')->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'graduation_date')) {
                    $table->date('graduation_date')->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'diploma_number')) {
                    $table->string('diploma_number', 120)->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'diploma_date')) {
                    $table->date('diploma_date')->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'transcript_number')) {
                    $table->string('transcript_number', 120)->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'transcript_date')) {
                    $table->date('transcript_date')->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'pisn_number')) {
                    $table->string('pisn_number', 120)->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'diploma_collected_at')) {
                    $table->date('diploma_collected_at')->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'skpi_number')) {
                    $table->string('skpi_number', 120)->nullable();
                }

                if (! Schema::hasColumn('yudisium_applications', 'skpi_date')) {
                    $table->date('skpi_date')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the yudisium decree and document numbering schema changes.
     */
    public function down(): void
    {
        if (Schema::hasTable('yudisium_applications')) {
            $columns = [
                'yudisium_decree_id',
                'sk_number',
                'sk_date',
                'graduation_date',
                'diploma_number',
                'diploma_date',
                'transcript_number',
                'transcript_date',
                'pisn_number',
                'diploma_collected_at',
                'skpi_number',
                'skpi_date',
            ];

            $existingColumns = array_values(array_filter(
                $columns,
                static fn (string $column): bool => Schema::hasColumn('yudisium_applications', $column),
            ));

            if ($existingColumns !== []) {
                Schema::table('yudisium_applications', function (Blueprint $table) use ($existingColumns): void {
                    if (in_array('yudisium_decree_id', $existingColumns, true) && DB::getDriverName() !== 'sqlite') {
                        $table->dropForeign('ya_decree_fk');
                        $table->dropIndex('ya_decree_idx');
                    }

                    $table->dropColumn($existingColumns);
                });
            }
        }

        Schema::dropIfExists('yudisium_decrees');
    }
};
