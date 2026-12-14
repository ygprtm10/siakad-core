<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add UKT group determination and KIP-Kuliah evaluation columns to admission_applicants.
     */
    public function up(): void
    {
        Schema::table('admission_applicants', function (Blueprint $table): void {
            $table->unsignedSmallInteger('ukt_accepted_docs')->default(0);
            $table->decimal('ukt_score', 6, 2)->nullable();
            $table->string('ukt_group_name', 80)->nullable();
            $table->decimal('ukt_amount', 15, 2)->nullable();
            $table->boolean('is_ukt_validated')->default(false)->index();
            $table->boolean('is_kipk_applicant')->default(false)->index();
            $table->unsignedSmallInteger('kipk_accepted_docs')->default(0);
            $table->decimal('kipk_score', 6, 2)->nullable();
            $table->string('kipk_status', 30)->default('pending')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admission_applicants', function (Blueprint $table): void {
            $table->dropColumn([
                'ukt_accepted_docs',
                'ukt_score',
                'ukt_group_name',
                'ukt_amount',
                'is_ukt_validated',
                'is_kipk_applicant',
                'kipk_accepted_docs',
                'kipk_score',
                'kipk_status',
            ]);
        });
    }
};
