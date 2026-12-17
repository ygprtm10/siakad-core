<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create additive SIM Keuangan transaction reference tables:
     * fin_transaction_types, fin_transaction_groups, fin_frequencies, and fin_transaction_accounts.
     */
    public function up(): void
    {
        if (! Schema::hasTable('fin_transaction_types')) {
            Schema::create('fin_transaction_types', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 100);
                $table->string('number_format', 120);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('fin_transaction_groups')) {
            Schema::create('fin_transaction_groups', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('fin_transaction_type_id')
                    ->constrained('fin_transaction_types')
                    ->cascadeOnDelete();
                $table->string('code', 30);
                $table->string('name', 120);
                $table->string('user_type', 20)->default('student');
                $table->timestamps();

                $table->unique(
                    ['fin_transaction_type_id', 'code'],
                    'fin_transaction_groups_type_code_unique',
                );
            });
        }

        if (! Schema::hasTable('fin_frequencies')) {
            Schema::create('fin_frequencies', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 100);
                $table->unsignedSmallInteger('days_count')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('fin_transaction_accounts')) {
            Schema::create('fin_transaction_accounts', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 150);
                $table->foreignId('fin_transaction_group_id')
                    ->constrained('fin_transaction_groups')
                    ->restrictOnDelete();
                $table->string('neofeeder_fee_type', 30)->nullable();
                $table->foreignId('fin_frequency_id')
                    ->constrained('fin_frequencies')
                    ->restrictOnDelete();
                $table->string('auto_event', 80)->nullable();
                $table->boolean('applies_to_student')->default(true);
                $table->boolean('applies_to_applicant')->default(false);
                $table->boolean('generate_lecture')->default(true);
                $table->boolean('use_edufin')->default(true);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_transaction_accounts');
        Schema::dropIfExists('fin_frequencies');
        Schema::dropIfExists('fin_transaction_groups');
        Schema::dropIfExists('fin_transaction_types');
    }
};
