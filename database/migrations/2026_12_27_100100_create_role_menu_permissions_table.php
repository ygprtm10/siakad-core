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
        if (Schema::hasTable('role_menu_permissions')) {
            return;
        }

        $rolesTable = (string) config('permission.table_names.roles', 'roles');

        Schema::create('role_menu_permissions', function (Blueprint $table) use ($rolesTable): void {
            $table->id();
            $table->foreignId('role_id')->constrained($rolesTable)->cascadeOnDelete();
            $table->string('panel_id', 40)->index();
            $table->string('menu_group', 100)->nullable();
            $table->string('menu_key', 150);
            $table->string('menu_label', 150);
            $table->boolean('is_group_header')->default(false);
            $table->boolean('show_in_menu')->default(false);
            $table->boolean('can_read')->default(false);
            $table->boolean('can_insert')->default(false);
            $table->boolean('can_update')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->boolean('can_validate')->default(false);
            $table->boolean('can_other')->default(false);
            $table->timestamps();

            $table->unique(
                ['role_id', 'panel_id', 'menu_key'],
                'role_menu_permissions_role_panel_key_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_menu_permissions');
    }
};
