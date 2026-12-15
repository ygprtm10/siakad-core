<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $rolesTable = (string) config('permission.table_names.roles', 'roles');

        if (! Schema::hasTable($rolesTable)) {
            return;
        }

        Schema::table($rolesTable, function (Blueprint $table) use ($rolesTable): void {
            if (! Schema::hasColumn($rolesTable, 'code')) {
                $table->string('code', 30)->nullable()->unique();
            }

            if (! Schema::hasColumn($rolesTable, 'display_name')) {
                $table->string('display_name', 120)->nullable();
            }

            if (! Schema::hasColumn($rolesTable, 'admin_level')) {
                $table->string('admin_level', 40)->default('non_admin');
            }

            if (! Schema::hasColumn($rolesTable, 'has_live_chat')) {
                $table->boolean('has_live_chat')->default(true);
            }

            if (! Schema::hasColumn($rolesTable, 'is_system')) {
                $table->boolean('is_system')->default(false);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $rolesTable = (string) config('permission.table_names.roles', 'roles');

        if (! Schema::hasTable($rolesTable)) {
            return;
        }

        if (Schema::hasColumn($rolesTable, 'code')) {
            Schema::table($rolesTable, function (Blueprint $table): void {
                $table->dropUnique(['code']);
            });
        }

        $columnsToDrop = array_values(array_filter(
            ['code', 'display_name', 'admin_level', 'has_live_chat', 'is_system'],
            static fn (string $column): bool => Schema::hasColumn($rolesTable, $column),
        ));

        if ($columnsToDrop === []) {
            return;
        }

        Schema::table($rolesTable, function (Blueprint $table) use ($columnsToDrop): void {
            $table->dropColumn($columnsToDrop);
        });
    }
};
