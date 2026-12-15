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
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 60)->nullable()->unique();
            }

            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable();
            }

            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->index();
            }

            if (! Schema::hasColumn('users', 'expired_at')) {
                $table->date('expired_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'is_email_valid')) {
                $table->boolean('is_email_valid')->default(false);
            }

            if (! Schema::hasColumn('users', 'default_password_plain')) {
                $table->text('default_password_plain')->nullable();
            }

            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columnsToDrop = array_values(array_filter(
            ['phone', 'expired_at', 'is_email_valid', 'default_password_plain', 'last_login_ip'],
            static fn (string $column): bool => Schema::hasColumn('users', $column),
        ));

        if ($columnsToDrop === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($columnsToDrop): void {
            $table->dropColumn($columnsToDrop);
        });
    }
};
