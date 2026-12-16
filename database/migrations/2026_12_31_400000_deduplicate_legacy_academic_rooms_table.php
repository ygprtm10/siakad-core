<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Re-wire academic_course_classes from legacy academic_rooms (room_id) to canonical
     * SEVIMA ref_classrooms (ref_classroom_id) and drop the obsolete academic_rooms table
     * (SQLite + MySQL compatible).
     */
    public function up(): void
    {
        if (Schema::hasTable('academic_course_classes')) {
            if (! Schema::hasColumn('academic_course_classes', 'ref_classroom_id') && Schema::hasTable('ref_classrooms')) {
                Schema::table('academic_course_classes', function (Blueprint $table): void {
                    $table->foreignId('ref_classroom_id')
                        ->nullable()
                        ->after('course_id')
                        ->constrained('ref_classrooms')
                        ->nullOnDelete();
                });
            }

            if (
                Schema::hasColumn('academic_course_classes', 'room_id')
                && Schema::hasColumn('academic_course_classes', 'ref_classroom_id')
                && Schema::hasTable('academic_rooms')
                && Schema::hasTable('ref_classrooms')
            ) {
                $this->migrateLegacyRoomReferences();
            }

            if (Schema::hasColumn('academic_course_classes', 'room_id')) {
                $driver = Schema::getConnection()->getDriverName();

                if ($driver === 'sqlite') {
                    $this->rebuildCourseClassesTableWithoutRoomIdOnSqlite();
                } else {
                    Schema::disableForeignKeyConstraints();

                    try {
                        Schema::table('academic_course_classes', function (Blueprint $table): void {
                            $table->dropConstrainedForeignId('room_id');
                        });
                    } finally {
                        Schema::enableForeignKeyConstraints();
                    }
                }
            }
        }

        Schema::disableForeignKeyConstraints();

        try {
            Schema::dropIfExists('academic_rooms');
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Reverse the cleanup migration by restoring academic_rooms and academic_course_classes.room_id.
     */
    public function down(): void
    {
        if (! Schema::hasTable('academic_rooms')) {
            Schema::create('academic_rooms', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 100);
                $table->string('building', 100)->nullable();
                $table->unsignedSmallInteger('capacity')->default(40);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('academic_course_classes') && ! Schema::hasColumn('academic_course_classes', 'room_id')) {
            Schema::table('academic_course_classes', function (Blueprint $table): void {
                $table->foreignId('room_id')
                    ->nullable()
                    ->after('course_id')
                    ->constrained('academic_rooms')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('academic_course_classes') && Schema::hasColumn('academic_course_classes', 'ref_classroom_id')) {
            $driver = Schema::getConnection()->getDriverName();

            if ($driver === 'sqlite') {
                $this->rebuildCourseClassesTableWithoutRefClassroomIdOnSqlite();
            } else {
                Schema::disableForeignKeyConstraints();

                try {
                    Schema::table('academic_course_classes', function (Blueprint $table): void {
                        $table->dropConstrainedForeignId('ref_classroom_id');
                    });
                } finally {
                    Schema::enableForeignKeyConstraints();
                }
            }
        }
    }

    /**
     * Preserve existing room assignments by matching or copying academic_rooms into ref_classrooms
     * and backfilling academic_course_classes.ref_classroom_id.
     */
    private function migrateLegacyRoomReferences(): void
    {
        $legacyRooms = DB::table('academic_rooms')->get();
        $legacyToCanonical = [];

        foreach ($legacyRooms as $legacyRoom) {
            $canonicalId = DB::table('ref_classrooms')
                ->where('code', $legacyRoom->code)
                ->value('id');

            if ($canonicalId === null) {
                $canonicalId = DB::table('ref_classrooms')->insertGetId([
                    'ref_work_unit_id' => null,
                    'code' => $legacyRoom->code,
                    'name' => $legacyRoom->name,
                    'location' => $legacyRoom->building,
                    'capacity' => $legacyRoom->capacity ?? 40,
                    'is_active' => (bool) ($legacyRoom->is_active ?? true),
                    'created_at' => $legacyRoom->created_at ?? now(),
                    'updated_at' => $legacyRoom->updated_at ?? now(),
                ]);
            }

            $legacyToCanonical[(int) $legacyRoom->id] = (int) $canonicalId;
        }

        foreach ($legacyToCanonical as $legacyId => $canonicalId) {
            DB::table('academic_course_classes')
                ->where('room_id', $legacyId)
                ->whereNull('ref_classroom_id')
                ->update(['ref_classroom_id' => $canonicalId]);
        }
    }

    /**
     * Safely drop the foreign-key-constrained room_id column on SQLite via table rebuild.
     */
    private function rebuildCourseClassesTableWithoutRoomIdOnSqlite(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::dropIfExists('academic_course_classes_new');

            Schema::create('academic_course_classes_new', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->restrictOnDelete();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs')
                    ->restrictOnDelete();
                $table->foreignId('course_id')
                    ->constrained('academic_courses')
                    ->restrictOnDelete();
                $table->foreignId('ref_classroom_id')
                    ->nullable()
                    ->constrained('ref_classrooms')
                    ->nullOnDelete();
                $table->string('name', 50);
                $table->unsignedSmallInteger('capacity')->default(40);
                $table->unsignedTinyInteger('day_of_week')->nullable();
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->json('grade_weights')->nullable();
                $table->boolean('is_active')->default(true);
                $table->char('feeder_id', 36)->nullable()->unique();
                $table->timestamp('feeder_synced_at')->nullable();
                $table->timestamps();
            });

            DB::statement(
                'INSERT INTO academic_course_classes_new (
                    id, academic_period_id, study_program_id, course_id, ref_classroom_id,
                    name, capacity, day_of_week, start_time, end_time, grade_weights,
                    is_active, feeder_id, feeder_synced_at, created_at, updated_at
                )
                SELECT
                    id, academic_period_id, study_program_id, course_id, ref_classroom_id,
                    name, capacity, day_of_week, start_time, end_time, grade_weights,
                    is_active, feeder_id, feeder_synced_at, created_at, updated_at
                FROM academic_course_classes'
            );

            Schema::drop('academic_course_classes');
            Schema::rename('academic_course_classes_new', 'academic_course_classes');

            Schema::table('academic_course_classes', function (Blueprint $table): void {
                $table->index('day_of_week');
                $table->index('is_active');
                $table->unique(['academic_period_id', 'course_id', 'name'], 'academic_course_classes_period_course_name_unique');
                $table->index(['academic_period_id', 'study_program_id'], 'academic_course_classes_period_program_idx');
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Safely drop the foreign-key-constrained ref_classroom_id column on SQLite during rollback.
     */
    private function rebuildCourseClassesTableWithoutRefClassroomIdOnSqlite(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::dropIfExists('academic_course_classes_old');

            Schema::create('academic_course_classes_old', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->restrictOnDelete();
                $table->foreignId('study_program_id')
                    ->constrained('ref_study_programs')
                    ->restrictOnDelete();
                $table->foreignId('course_id')
                    ->constrained('academic_courses')
                    ->restrictOnDelete();
                $table->foreignId('room_id')
                    ->nullable()
                    ->constrained('academic_rooms')
                    ->nullOnDelete();
                $table->string('name', 50);
                $table->unsignedSmallInteger('capacity')->default(40);
                $table->unsignedTinyInteger('day_of_week')->nullable();
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->json('grade_weights')->nullable();
                $table->boolean('is_active')->default(true);
                $table->char('feeder_id', 36)->nullable()->unique();
                $table->timestamp('feeder_synced_at')->nullable();
                $table->timestamps();
            });

            DB::statement(
                'INSERT INTO academic_course_classes_old (
                    id, academic_period_id, study_program_id, course_id, room_id,
                    name, capacity, day_of_week, start_time, end_time, grade_weights,
                    is_active, feeder_id, feeder_synced_at, created_at, updated_at
                )
                SELECT
                    id, academic_period_id, study_program_id, course_id, room_id,
                    name, capacity, day_of_week, start_time, end_time, grade_weights,
                    is_active, feeder_id, feeder_synced_at, created_at, updated_at
                FROM academic_course_classes'
            );

            Schema::drop('academic_course_classes');
            Schema::rename('academic_course_classes_old', 'academic_course_classes');

            Schema::table('academic_course_classes', function (Blueprint $table): void {
                $table->index('day_of_week');
                $table->index('is_active');
                $table->unique(['academic_period_id', 'course_id', 'name'], 'academic_course_classes_period_course_name_unique');
                $table->index(['academic_period_id', 'study_program_id'], 'academic_course_classes_period_program_idx');
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
};
