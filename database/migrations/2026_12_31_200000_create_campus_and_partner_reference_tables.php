<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive campus and external partner reference tables idempotently
     * (SQLite + MySQL compatible).
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_classrooms')) {
            Schema::create('ref_classrooms', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_work_unit_id')
                    ->nullable()
                    ->constrained('ref_work_units')
                    ->nullOnDelete();
                $table->string('code', 30)->unique();
                $table->string('name', 120);
                $table->string('location', 120)->nullable();
                $table->unsignedSmallInteger('capacity')->default(40);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_academic_activities')) {
            Schema::create('ref_academic_activities', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 120);
                $table->string('background_color', 20)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_external_universities')) {
            Schema::create('ref_external_universities', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 180);
                $table->text('address')->nullable();
                $table->string('phone', 60)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_institutions')) {
            Schema::create('ref_institutions', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 200);
                $table->string('phone', 60)->nullable();
                $table->text('address');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ref_institution_contacts')) {
            Schema::create('ref_institution_contacts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_institution_id')
                    ->constrained('ref_institutions')
                    ->cascadeOnDelete();
                $table->string('employee_name', 150);
                $table->string('front_title', 40)->nullable();
                $table->string('back_title', 60)->nullable();
                $table->string('gender', 1)->default('L');
                $table->foreignId('ref_religion_id')
                    ->nullable()
                    ->constrained('ref_religions')
                    ->nullOnDelete();
                $table->string('phone', 50);
                $table->string('alt_phone', 50)->nullable();
                $table->string('email', 120)->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_supervisor')->default(true);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the additive campus and external partner reference tables safely.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_institution_contacts');
        Schema::dropIfExists('ref_institutions');
        Schema::dropIfExists('ref_external_universities');
        Schema::dropIfExists('ref_academic_activities');
        Schema::dropIfExists('ref_classrooms');
    }
};
