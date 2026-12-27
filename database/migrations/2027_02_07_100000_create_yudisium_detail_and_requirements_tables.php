<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive schema for SIM Akademik Perkuliahan > Data Yudisium completion:
     * - Extend yudisium_requirements with is_system_default
     * - Create yudisium_application_histories (Histori Perubahan)
     * - Create yudisium_pisn_import_logs (Daftar Proses Impor PISN)
     * - Create yudisium_period_requirements & yudisium_period_requirement_items (Syarat Yudisium Per Prodi)
     */
    public function up(): void
    {
        if (Schema::hasTable('yudisium_requirements') && ! Schema::hasColumn('yudisium_requirements', 'is_system_default')) {
            Schema::table('yudisium_requirements', function (Blueprint $table): void {
                $table->boolean('is_system_default')->default(false);
            });
        }

        if (! Schema::hasTable('yudisium_application_histories')) {
            Schema::create('yudisium_application_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('yudisium_application_id')
                    ->constrained('yudisium_applications', 'id', 'yah_app_fk')
                    ->cascadeOnDelete();
                $table->string('action_label', 60);
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained('users', 'id', 'yah_user_fk')
                    ->nullOnDelete();
                $table->string('user_name', 150)->nullable();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->timestamp('occurred_at');
                $table->timestamps();

                $table->index(['yudisium_application_id', 'occurred_at'], 'yah_app_time_idx');
            });
        }

        if (! Schema::hasTable('yudisium_pisn_import_logs')) {
            Schema::create('yudisium_pisn_import_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('yudisium_period_id')
                    ->nullable()
                    ->constrained('yudisium_periods', 'id', 'ypil_period_fk')
                    ->nullOnDelete();
                $table->string('unit_key', 60)->nullable();
                $table->timestamp('started_at');
                $table->timestamp('finished_at')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->unsignedInteger('total_rows')->default(0);
                $table->unsignedInteger('success_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->string('status', 30)->default('completed');
                $table->text('notes')->nullable();
                $table->json('error_details')->nullable();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users', 'id', 'ypil_user_fk')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['started_at', 'status'], 'ypil_started_status_idx');
            });
        }

        if (! Schema::hasTable('yudisium_period_requirements')) {
            Schema::create('yudisium_period_requirements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods', 'id', 'ypr_ap_fk')
                    ->restrictOnDelete();
                $table->string('unit_key', 60);
                $table->string('unit_label', 180);
                $table->timestamps();

                $table->unique(['ref_academic_period_id', 'unit_key'], 'ypr_period_unit_unique');
            });
        }

        if (! Schema::hasTable('yudisium_period_requirement_items')) {
            Schema::create('yudisium_period_requirement_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('yudisium_period_requirement_id')
                    ->constrained('yudisium_period_requirements', 'id', 'ypri_hdr_fk')
                    ->cascadeOnDelete();
                $table->foreignId('yudisium_requirement_id')
                    ->constrained('yudisium_requirements', 'id', 'ypri_req_fk')
                    ->restrictOnDelete();
                $table->boolean('requires_upload')->default(true);
                $table->boolean('is_required')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->timestamps();

                $table->unique(
                    ['yudisium_period_requirement_id', 'yudisium_requirement_id'],
                    'ypri_hdr_req_unique',
                );
            });
        }
    }

    /**
     * Reverse the additive yudisium detail & requirements schema changes.
     */
    public function down(): void
    {
        Schema::dropIfExists('yudisium_period_requirement_items');
        Schema::dropIfExists('yudisium_period_requirements');
        Schema::dropIfExists('yudisium_pisn_import_logs');
        Schema::dropIfExists('yudisium_application_histories');

        if (Schema::hasTable('yudisium_requirements') && Schema::hasColumn('yudisium_requirements', 'is_system_default')) {
            Schema::table('yudisium_requirements', static function (Blueprint $table): void {
                $table->dropColumn('is_system_default');
            });
        }
    }
};
