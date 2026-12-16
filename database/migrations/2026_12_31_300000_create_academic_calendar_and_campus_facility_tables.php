<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive academic calendar, department, campus location, and building tables,
     * and extend ref_education_levels with higher-education metadata idempotently
     * (SQLite + MySQL compatible).
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_academic_calendars')) {
            Schema::create('ref_academic_calendars', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->cascadeOnDelete();
                $table->foreignId('ref_academic_activity_id')
                    ->constrained('ref_academic_activities')
                    ->cascadeOnDelete();
                $table->date('start_date');
                $table->date('end_date');
                $table->string('notes', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_education_levels')) {
            Schema::create('ref_education_levels', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 120);
                $table->string('name_en', 120)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->boolean('is_higher_education')->default(false);
                $table->boolean('is_postgraduate')->default(false);
                $table->boolean('is_rpl_eligible')->default(false);
                $table->timestamps();
            });
        } else {
            Schema::table('ref_education_levels', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_education_levels', 'name_en')) {
                    $table->string('name_en', 120)->nullable()->after('name');
                }

                if (! Schema::hasColumn('ref_education_levels', 'is_higher_education')) {
                    $table->boolean('is_higher_education')->default(false)->after('sort_order');
                }

                if (! Schema::hasColumn('ref_education_levels', 'is_postgraduate')) {
                    $table->boolean('is_postgraduate')->default(false)->after('is_higher_education');
                }

                if (! Schema::hasColumn('ref_education_levels', 'is_rpl_eligible')) {
                    $table->boolean('is_rpl_eligible')->default(false)->after('is_postgraduate');
                }
            });
        }

        if (! Schema::hasTable('ref_departments')) {
            Schema::create('ref_departments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_faculty_id')
                    ->constrained('ref_faculties')
                    ->cascadeOnDelete();
                $table->string('code', 30)->unique();
                $table->string('name', 150);
                $table->string('name_en', 150)->nullable();
                $table->string('short_name', 80)->nullable();
                $table->text('address')->nullable();
                $table->string('phone', 50)->nullable();
                $table->foreignId('established_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods')
                    ->nullOnDelete();
                $table->string('establishment_permit_number', 100)->nullable();
                $table->date('establishment_permit_date')->nullable();
                $table->string('head_of_department_name', 150)->nullable();
                $table->string('secretary_of_department_name', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Create ref_campus_locations before ref_buildings so foreign keys resolve cleanly.
        if (! Schema::hasTable('ref_campus_locations')) {
            Schema::create('ref_campus_locations', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 150);
                $table->text('address')->nullable();
                $table->string('phone', 50)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_buildings')) {
            Schema::create('ref_buildings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_campus_location_id')
                    ->constrained('ref_campus_locations')
                    ->cascadeOnDelete();
                $table->string('code', 30)->unique();
                $table->string('name', 150);
                $table->text('address')->nullable();
                $table->string('phone', 50)->nullable();
                $table->unsignedSmallInteger('floors_count')->default(1);
                $table->unsignedSmallInteger('rooms_count')->default(0);
                $table->string('latitude', 30);
                $table->string('longitude', 30);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the additive tables and columns safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_buildings');
        Schema::dropIfExists('ref_campus_locations');
        Schema::dropIfExists('ref_departments');
        Schema::dropIfExists('ref_academic_calendars');

        if (Schema::hasTable('ref_education_levels')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('ref_education_levels', 'is_rpl_eligible') ? 'is_rpl_eligible' : null,
                Schema::hasColumn('ref_education_levels', 'is_postgraduate') ? 'is_postgraduate' : null,
                Schema::hasColumn('ref_education_levels', 'is_higher_education') ? 'is_higher_education' : null,
                Schema::hasColumn('ref_education_levels', 'name_en') ? 'name_en' : null,
            ]));

            if ($columns !== []) {
                Schema::table('ref_education_levels', function (Blueprint $table) use ($columns): void {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
