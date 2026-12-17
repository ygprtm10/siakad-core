<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively create the final two SIM Akademik Data Pelengkap > Pegawai reference tables:
     * - ref_honor_rates (Tarif Honor)
     * - ref_employee_active_statuses (Status Keaktifan)
     *
     * SQLite + MySQL compatible.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_honor_rates')) {
            Schema::create('ref_honor_rates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_honor_type_id')
                    ->constrained('ref_honor_types')
                    ->restrictOnDelete();
                $table->foreignId('ref_employee_type_id')
                    ->constrained('ref_employee_types')
                    ->restrictOnDelete();
                $table->foreignId('ref_functional_position_id')
                    ->nullable()
                    ->constrained('ref_functional_positions')
                    ->nullOnDelete();
                $table->foreignId('ref_structural_position_id')
                    ->nullable()
                    ->constrained('ref_structural_positions')
                    ->nullOnDelete();
                $table->foreignId('ref_education_level_id')
                    ->nullable()
                    ->constrained('ref_education_levels')
                    ->nullOnDelete();
                $table->decimal('rate_amount', 14, 2)->default(0.00);
                $table->timestamps();
            });
        } else {
            Schema::table('ref_honor_rates', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_honor_rates', 'ref_honor_type_id')) {
                    $table->foreignId('ref_honor_type_id')
                        ->constrained('ref_honor_types')
                        ->restrictOnDelete()
                        ->after('id');
                }
                if (! Schema::hasColumn('ref_honor_rates', 'ref_employee_type_id')) {
                    $table->foreignId('ref_employee_type_id')
                        ->constrained('ref_employee_types')
                        ->restrictOnDelete()
                        ->after('ref_honor_type_id');
                }
                if (! Schema::hasColumn('ref_honor_rates', 'ref_functional_position_id')) {
                    $table->foreignId('ref_functional_position_id')
                        ->nullable()
                        ->constrained('ref_functional_positions')
                        ->nullOnDelete()
                        ->after('ref_employee_type_id');
                }
                if (! Schema::hasColumn('ref_honor_rates', 'ref_structural_position_id')) {
                    $table->foreignId('ref_structural_position_id')
                        ->nullable()
                        ->constrained('ref_structural_positions')
                        ->nullOnDelete()
                        ->after('ref_functional_position_id');
                }
                if (! Schema::hasColumn('ref_honor_rates', 'ref_education_level_id')) {
                    $table->foreignId('ref_education_level_id')
                        ->nullable()
                        ->constrained('ref_education_levels')
                        ->nullOnDelete()
                        ->after('ref_structural_position_id');
                }
                if (! Schema::hasColumn('ref_honor_rates', 'rate_amount')) {
                    $table->decimal('rate_amount', 14, 2)
                        ->default(0.00)
                        ->after('ref_education_level_id');
                }
            });
        }

        if (! Schema::hasTable('ref_employee_active_statuses')) {
            Schema::create('ref_employee_active_statuses', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 120)->index();
                $table->boolean('is_exit_status')->default(false);
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        } else {
            Schema::table('ref_employee_active_statuses', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_employee_active_statuses', 'code')) {
                    $table->string('code', 10)->unique()->after('id');
                }
                if (! Schema::hasColumn('ref_employee_active_statuses', 'name')) {
                    $table->string('name', 120)->index()->after('code');
                }
                if (! Schema::hasColumn('ref_employee_active_statuses', 'is_exit_status')) {
                    $table->boolean('is_exit_status')->default(false)->after('name');
                }
                if (! Schema::hasColumn('ref_employee_active_statuses', 'is_system')) {
                    $table->boolean('is_system')->default(false)->after('is_exit_status');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_employee_active_statuses');
        Schema::dropIfExists('ref_honor_rates');
    }
};
