<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend ref_academic_activities and ref_academic_calendars
     * for SIM Akademik Portal > Kegiatan (SQLite + MySQL compatible).
     */
    public function up(): void
    {
        if (Schema::hasTable('ref_academic_activities')) {
            Schema::table('ref_academic_activities', function (Blueprint $table): void {
                if (! Schema::hasColumn('ref_academic_activities', 'background_color')) {
                    $table->string('background_color', 20)->nullable()->after('name');
                }
            });
        }

        if (! Schema::hasTable('ref_academic_calendars')) {
            Schema::create('ref_academic_calendars', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ref_academic_period_id')
                    ->constrained('ref_academic_periods')
                    ->restrictOnDelete();
                $table->foreignId('ref_academic_activity_id')
                    ->constrained('ref_academic_activities')
                    ->restrictOnDelete();
                $table->date('start_date');
                $table->date('end_date');
                $table->string('description', 255)->nullable();
                $table->string('notes', 255)->nullable();
                $table->boolean('is_holiday')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['ref_academic_period_id', 'start_date', 'end_date'], 'ref_acad_cal_period_dates_idx');
            });

            return;
        }

        Schema::table('ref_academic_calendars', function (Blueprint $table): void {
            if (! Schema::hasColumn('ref_academic_calendars', 'description')) {
                $table->string('description', 255)->nullable()->after('end_date');
            }

            if (! Schema::hasColumn('ref_academic_calendars', 'is_holiday')) {
                $table->boolean('is_holiday')->default(false)->after('description');
            }
        });

        // Backfill description from legacy notes column when empty.
        if (Schema::hasColumn('ref_academic_calendars', 'notes') && Schema::hasColumn('ref_academic_calendars', 'description')) {
            DB::table('ref_academic_calendars')
                ->whereNull('description')
                ->whereNotNull('notes')
                ->update(['description' => DB::raw('notes')]);
        }
    }

    /**
     * Reverse only the additive columns introduced by this migration.
     */
    public function down(): void
    {
        if (Schema::hasTable('ref_academic_calendars')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('ref_academic_calendars', 'is_holiday') ? 'is_holiday' : null,
                Schema::hasColumn('ref_academic_calendars', 'description') ? 'description' : null,
            ]));

            if ($columns !== []) {
                Schema::table('ref_academic_calendars', function (Blueprint $table) use ($columns): void {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
