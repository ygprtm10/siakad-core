<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive SIM Keuangan payment reference tables:
     * fin_payment_methods and fin_payment_channels.
     */
    public function up(): void
    {
        if (! Schema::hasTable('fin_payment_methods')) {
            Schema::create('fin_payment_methods', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 120);
                $table->string('provider', 20)->default('internal');
                $table->string('method_type', 20)->default('OFFLINE');
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_system')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(
                    ['provider', 'is_active', 'sort_order'],
                    'fin_payment_methods_provider_active_idx',
                );
            });
        }

        if (! Schema::hasTable('fin_payment_channels')) {
            Schema::create('fin_payment_channels', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('fin_payment_method_id')
                    ->constrained('fin_payment_methods')
                    ->cascadeOnDelete();
                $table->string('code', 40)->unique();
                $table->string('name', 120);
                $table->string('provider', 20)->default('midtrans');
                $table->string('channel_category', 30)->default('va');
                $table->string('logo_path', 255)->nullable();
                $table->string('account_number', 60)->nullable();
                $table->string('account_holder', 120)->nullable();
                $table->text('instructions')->nullable();
                $table->string('admin_fee_type', 15)->default('fixed');
                $table->decimal('admin_fee_value', 12, 2)->default(0.00);
                $table->decimal('min_amount', 14, 2)->nullable();
                $table->decimal('max_amount', 14, 2)->nullable();
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(
                    ['provider', 'is_active', 'sort_order'],
                    'fin_payment_channels_provider_active_idx',
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_payment_channels');
        Schema::dropIfExists('fin_payment_methods');
    }
};
