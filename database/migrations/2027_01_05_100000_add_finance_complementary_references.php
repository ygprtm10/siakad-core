<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fin_academic_rules')) {
            Schema::create('fin_academic_rules', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 150);
                $table->boolean('is_event')->default(false);
                $table->boolean('is_academic_rule')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('fin_partners')) {
            Schema::table('fin_partners', function (Blueprint $table): void {
                if (! Schema::hasColumn('fin_partners', 'city')) {
                    $table->string('city', 120)->nullable();
                }

                if (! Schema::hasColumn('fin_partners', 'phone')) {
                    $table->string('phone', 50)->nullable();
                }

                if (! Schema::hasColumn('fin_partners', 'email')) {
                    $table->string('email', 120)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Preserve system rules and partner contact data on rollback.
    }
};
