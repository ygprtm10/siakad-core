<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add public PMB storefront marketing metadata columns to ref_study_programs.
     */
    public function up(): void
    {
        Schema::table('ref_study_programs', function (Blueprint $table): void {
            $table->string('slug', 120)->nullable()->unique()->after('name');
            $table->string('degree_title', 50)->nullable()->after('degree_level');
            $table->string('study_duration', 50)->nullable()->after('degree_title');
            $table->unsignedSmallInteger('total_credits')->default(144)->after('study_duration');
            $table->string('learning_system', 100)->nullable()->after('accreditation');
            $table->text('short_career_summary')->nullable()->after('learning_system');
            $table->longText('description')->nullable()->after('short_career_summary');
            $table->longText('curriculum_overview')->nullable()->after('description');
            $table->longText('career_prospects')->nullable()->after('curriculum_overview');
            $table->longText('admission_requirements')->nullable()->after('career_prospects');
            $table->longText('tuition_overview')->nullable()->after('admission_requirements');
            $table->string('hero_image_path', 255)->nullable()->after('tuition_overview');
            $table->boolean('is_featured')->default(true)->index()->after('hero_image_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ref_study_programs', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropIndex(['is_featured']);
            $table->dropColumn([
                'slug',
                'degree_title',
                'study_duration',
                'total_credits',
                'learning_system',
                'short_career_summary',
                'description',
                'curriculum_overview',
                'career_prospects',
                'admission_requirements',
                'tuition_overview',
                'hero_image_path',
                'is_featured',
            ]);
        });
    }
};
