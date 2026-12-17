<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively create canonical SIM Akademik Data Pelengkap > Mahasiswa reference tables:
     * - ref_student_statuses (Status Mahasiswa)
     * - ref_residence_types (Jenis Tinggal)
     * - ref_transportations (Transportasi)
     * - ref_special_needs (Kebutuhan Khusus)
     *
     * Existing columns on academic_students (status_code, residence_status, transportation,
     * special_needs) are intentionally kept intact. SQLite + MySQL compatible.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_student_statuses')) {
            Schema::create('ref_student_statuses', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 120)->index();
                $table->boolean('can_be_requested')->default(false);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_attending_lecture')->default(false);
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        } else {
            Schema::table('ref_student_statuses', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_student_statuses', 'code')) {
                    $table->string('code', 10)->unique()->after('id');
                }
                if (! Schema::hasColumn('ref_student_statuses', 'name')) {
                    $table->string('name', 120)->after('code');
                }
                if (! Schema::hasColumn('ref_student_statuses', 'can_be_requested')) {
                    $table->boolean('can_be_requested')->default(false)->after('name');
                }
                if (! Schema::hasColumn('ref_student_statuses', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('can_be_requested');
                }
                if (! Schema::hasColumn('ref_student_statuses', 'is_attending_lecture')) {
                    $table->boolean('is_attending_lecture')->default(false)->after('is_active');
                }
                if (! Schema::hasColumn('ref_student_statuses', 'is_system')) {
                    $table->boolean('is_system')->default(false)->after('is_attending_lecture');
                }
            });
        }

        if (! Schema::hasTable('ref_residence_types')) {
            Schema::create('ref_residence_types', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 100)->index();
                $table->timestamps();
            });
        } else {
            Schema::table('ref_residence_types', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_residence_types', 'code')) {
                    $table->string('code', 10)->unique()->after('id');
                }
                if (! Schema::hasColumn('ref_residence_types', 'name')) {
                    $table->string('name', 100)->after('code');
                }
            });
        }

        if (! Schema::hasTable('ref_transportations')) {
            Schema::create('ref_transportations', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 100)->index();
                $table->timestamps();
            });
        } else {
            Schema::table('ref_transportations', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_transportations', 'code')) {
                    $table->string('code', 10)->unique()->after('id');
                }
                if (! Schema::hasColumn('ref_transportations', 'name')) {
                    $table->string('name', 100)->after('code');
                }
            });
        }

        if (! Schema::hasTable('ref_special_needs')) {
            Schema::create('ref_special_needs', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 120)->index();
                $table->timestamps();
            });
        } else {
            Schema::table('ref_special_needs', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_special_needs', 'code')) {
                    $table->string('code', 10)->unique()->after('id');
                }
                if (! Schema::hasColumn('ref_special_needs', 'name')) {
                    $table->string('name', 120)->after('code');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_special_needs');
        Schema::dropIfExists('ref_transportations');
        Schema::dropIfExists('ref_residence_types');
        Schema::dropIfExists('ref_student_statuses');
    }
};
