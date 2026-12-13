<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add One Day Service contact tracking columns to admission_interests (SQLite & MySQL compatible).
     */
    public function up(): void
    {
        Schema::table('admission_interests', function (Blueprint $table): void {
            if (! Schema::hasColumn('admission_interests', 'is_contacted')) {
                $table->boolean('is_contacted')->default(false)->after('consent_given')->index();
            }

            if (! Schema::hasColumn('admission_interests', 'contacted_at')) {
                $table->timestamp('contacted_at')->nullable()->after('is_contacted');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_interests', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['contacted_at', 'is_contacted'],
                static fn (string $column): bool => Schema::hasColumn('admission_interests', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
