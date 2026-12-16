<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add SEVIMA higher-education detail columns to ref_study_programs idempotently.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return;
        }

        Schema::table('ref_study_programs', function (Blueprint $table): void {
            if (! Schema::hasColumn('ref_study_programs', 'name_en')) {
                $table->string('name_en', 180)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'short_name')) {
                $table->string('short_name', 80)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'degree_level')) {
                $table->string('degree_level', 20)->default('S1');
            }

            if (! Schema::hasColumn('ref_study_programs', 'established_period_id')) {
                $table->foreignId('established_period_id')
                    ->nullable()
                    ->constrained('ref_academic_periods')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('ref_study_programs', 'establishment_permit_number')) {
                $table->string('establishment_permit_number', 100)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'establishment_permit_date')) {
                $table->date('establishment_permit_date')->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'degree_title')) {
                $table->string('degree_title', 120)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'degree_short_title')) {
                $table->string('degree_short_title', 40)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'degree_title_en')) {
                $table->string('degree_title_en', 120)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'degree_short_title_en')) {
                $table->string('degree_short_title_en', 40)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }

            if (! Schema::hasColumn('ref_study_programs', 'is_active_in_spmb')) {
                $table->boolean('is_active_in_spmb')->default(true);
            }

            if (! Schema::hasColumn('ref_study_programs', 'is_lptk_registered')) {
                $table->boolean('is_lptk_registered')->default(false);
            }

            if (! Schema::hasColumn('ref_study_programs', 'head_of_program_name')) {
                $table->string('head_of_program_name', 150)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'secretary_of_program_name')) {
                $table->string('secretary_of_program_name', 150)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'min_graduation_credits')) {
                $table->unsignedSmallInteger('min_graduation_credits')->default(144);
            }

            if (! Schema::hasColumn('ref_study_programs', 'min_graduation_gpa')) {
                $table->decimal('min_graduation_gpa', 3, 2)->default(2.00);
            }

            if (! Schema::hasColumn('ref_study_programs', 'is_thesis_required')) {
                $table->boolean('is_thesis_required')->default(true);
            }

            if (! Schema::hasColumn('ref_study_programs', 'thesis_type')) {
                $table->string('thesis_type', 60)->default('Skripsi');
            }

            if (! Schema::hasColumn('ref_study_programs', 'transfer_credit_rule')) {
                $table->string('transfer_credit_rule', 150)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'max_thesis_supervisors')) {
                $table->unsignedTinyInteger('max_thesis_supervisors')->default(2);
            }

            if (! Schema::hasColumn('ref_study_programs', 'max_thesis_examiners')) {
                $table->unsignedTinyInteger('max_thesis_examiners')->default(3);
            }

            if (! Schema::hasColumn('ref_study_programs', 'previous_ips_period_mode')) {
                $table->string('previous_ips_period_mode', 60)->default('active_period');
            }

            if (! Schema::hasColumn('ref_study_programs', 'has_custom_grading_scale')) {
                $table->boolean('has_custom_grading_scale')->default(false);
            }

            if (! Schema::hasColumn('ref_study_programs', 'accreditation_agency')) {
                $table->string('accreditation_agency', 60)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'accreditation_rank')) {
                $table->string('accreditation_rank', 40)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'accreditation_score')) {
                $table->string('accreditation_score', 20)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'accreditation_decree_number')) {
                $table->string('accreditation_decree_number', 100)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'accreditation_decree_date')) {
                $table->date('accreditation_decree_date')->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'accreditation_valid_from')) {
                $table->date('accreditation_valid_from')->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'accreditation_valid_until')) {
                $table->date('accreditation_valid_until')->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'accreditation_certificate_path')) {
                $table->string('accreditation_certificate_path', 255)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'address')) {
                $table->text('address')->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'phone')) {
                $table->string('phone', 50)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'email')) {
                $table->string('email', 120)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'website')) {
                $table->string('website', 180)->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'description')) {
                $table->longText('description')->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'vision')) {
                $table->longText('vision')->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'mission')) {
                $table->longText('mission')->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'competencies')) {
                $table->longText('competencies')->nullable();
            }

            if (! Schema::hasColumn('ref_study_programs', 'learning_outcomes')) {
                $table->longText('learning_outcomes')->nullable();
            }
        });
    }

    /**
     * Reverse the additive study program columns safely.
     */
    public function down(): void
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return;
        }

        if (Schema::hasColumn('ref_study_programs', 'established_period_id')) {
            Schema::table('ref_study_programs', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('established_period_id');
            });
        }

        $droppable = array_values(array_filter([
            'name_en',
            'short_name',
            'establishment_permit_number',
            'establishment_permit_date',
            'degree_short_title',
            'degree_title_en',
            'degree_short_title_en',
            'is_active_in_spmb',
            'is_lptk_registered',
            'head_of_program_name',
            'secretary_of_program_name',
            'min_graduation_credits',
            'min_graduation_gpa',
            'is_thesis_required',
            'thesis_type',
            'transfer_credit_rule',
            'max_thesis_supervisors',
            'max_thesis_examiners',
            'previous_ips_period_mode',
            'has_custom_grading_scale',
            'accreditation_agency',
            'accreditation_rank',
            'accreditation_score',
            'accreditation_decree_number',
            'accreditation_decree_date',
            'accreditation_valid_from',
            'accreditation_valid_until',
            'accreditation_certificate_path',
            'address',
            'phone',
            'email',
            'website',
            'vision',
            'mission',
            'competencies',
            'learning_outcomes',
        ], static fn (string $column): bool => Schema::hasColumn('ref_study_programs', $column)));

        if ($droppable !== []) {
            Schema::table('ref_study_programs', function (Blueprint $table) use ($droppable): void {
                $table->dropColumn($droppable);
            });
        }
    }
};
