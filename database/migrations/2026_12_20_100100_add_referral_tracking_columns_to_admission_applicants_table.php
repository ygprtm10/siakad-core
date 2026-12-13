<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add nullable referrer and website referral tracking columns to admission_applicants
     * (SQLite and MySQL compatible).
     */
    public function up(): void
    {
        Schema::table('admission_applicants', function (Blueprint $table): void {
            if (! Schema::hasColumn('admission_applicants', 'ref_admission_referrer_id')) {
                $table->foreignId('ref_admission_referrer_id')
                    ->nullable()
                    ->after('admission_track_id')
                    ->constrained('ref_admission_referrers')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('admission_applicants', 'referral_code_used')) {
                $table->string('referral_code_used', 40)
                    ->nullable()
                    ->after('ref_admission_referrer_id')
                    ->index();
            }

            if (! Schema::hasColumn('admission_applicants', 'website_referral_code')) {
                $table->string('website_referral_code', 50)
                    ->nullable()
                    ->after('referral_code_used')
                    ->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_applicants', function (Blueprint $table): void {
            if (Schema::hasColumn('admission_applicants', 'ref_admission_referrer_id')) {
                $table->dropConstrainedForeignId('ref_admission_referrer_id');
            }

            $columnsToDrop = array_values(array_filter([
                'referral_code_used',
                'website_referral_code',
            ], static fn (string $column): bool => Schema::hasColumn('admission_applicants', $column)));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
