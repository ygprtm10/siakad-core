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
        if (! Schema::hasTable('academic_students')) {
            return;
        }

        $table = 'academic_students';

        Schema::table($table, function (Blueprint $blueprint) use ($table): void {
            // Academic & Header columns
            if (! Schema::hasColumn($table, 'photo_path')) {
                $blueprint->string('photo_path', 255)->nullable();
            }
            if (! Schema::hasColumn($table, 'ref_study_program_id')) {
                $blueprint->foreignId('ref_study_program_id')->nullable()->constrained('ref_study_programs')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'concentration')) {
                $blueprint->string('concentration', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'entry_period_code')) {
                $blueprint->string('entry_period_code', 20)->nullable()->index();
            }
            if (! Schema::hasColumn($table, 'cohort_year')) {
                $blueprint->unsignedSmallInteger('cohort_year')->nullable()->index();
            }
            if (! Schema::hasColumn($table, 'curriculum_year')) {
                $blueprint->string('curriculum_year', 20)->nullable()->index();
            }
            if (! Schema::hasColumn($table, 'learning_system')) {
                $blueprint->string('learning_system', 100)->nullable()->index();
            }
            if (! Schema::hasColumn($table, 'class_group')) {
                $blueprint->string('class_group', 100)->nullable();
            }
            if (! Schema::hasColumn($table, 'ref_registration_type_id')) {
                $blueprint->foreignId('ref_registration_type_id')->nullable()->constrained('ref_registration_types')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'admission_track_id')) {
                $blueprint->foreignId('admission_track_id')->nullable()->constrained('admission_tracks')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'admission_wave_id')) {
                $blueprint->foreignId('admission_wave_id')->nullable()->constrained('admission_waves')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'entry_date')) {
                $blueprint->date('entry_date')->nullable();
            }
            if (! Schema::hasColumn($table, 'reregistration_date')) {
                $blueprint->date('reregistration_date')->nullable();
            }
            if (! Schema::hasColumn($table, 'special_needs')) {
                $blueprint->string('special_needs', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'status_code')) {
                $blueprint->string('status_code', 10)->default('A')->index();
            }
            if (! Schema::hasColumn($table, 'is_biodata_valid')) {
                $blueprint->boolean('is_biodata_valid')->default(false);
            }
            if (! Schema::hasColumn($table, 'campus_name')) {
                $blueprint->string('campus_name', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'current_semester')) {
                $blueprint->unsignedTinyInteger('current_semester')->default(1);
            }
            if (! Schema::hasColumn($table, 'total_credits')) {
                $blueprint->unsignedSmallInteger('total_credits')->default(0);
            }
            if (! Schema::hasColumn($table, 'gpa')) {
                $blueprint->decimal('gpa', 3, 2)->default(0.00);
            }

            // Tab 1: General Info (Umum, Kontak, Administrasi, Pekerjaan, Bank)
            if (! Schema::hasColumn($table, 'ref_religion_id')) {
                $blueprint->foreignId('ref_religion_id')->nullable()->constrained('ref_religions')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'ethnicity')) {
                $blueprint->string('ethnicity', 100)->nullable();
            }
            if (! Schema::hasColumn($table, 'weight_kg')) {
                $blueprint->decimal('weight_kg', 5, 2)->nullable();
            }
            if (! Schema::hasColumn($table, 'height_cm')) {
                $blueprint->decimal('height_cm', 5, 2)->nullable();
            }
            if (! Schema::hasColumn($table, 'blood_type')) {
                $blueprint->string('blood_type', 5)->nullable();
            }
            if (! Schema::hasColumn($table, 'transportation')) {
                $blueprint->string('transportation', 100)->nullable();
            }
            if (! Schema::hasColumn($table, 'mobile_phone')) {
                $blueprint->string('mobile_phone', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'phone_ownership')) {
                $blueprint->string('phone_ownership', 50)->nullable();
            }
            if (! Schema::hasColumn($table, 'campus_email')) {
                $blueprint->string('campus_email', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'personal_email')) {
                $blueprint->string('personal_email', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'citizenship')) {
                $blueprint->string('citizenship', 100)->default('Indonesia');
            }
            if (! Schema::hasColumn($table, 'nik')) {
                $blueprint->string('nik', 25)->nullable()->index();
            }
            if (! Schema::hasColumn($table, 'passport_number')) {
                $blueprint->string('passport_number', 50)->nullable();
            }
            if (! Schema::hasColumn($table, 'family_card_number')) {
                $blueprint->string('family_card_number', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'npwp')) {
                $blueprint->string('npwp', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'kps_number')) {
                $blueprint->string('kps_number', 50)->nullable();
            }
            if (! Schema::hasColumn($table, 'marital_status')) {
                $blueprint->string('marital_status', 50)->nullable();
            }
            if (! Schema::hasColumn($table, 'ref_almamater_size_id')) {
                $blueprint->foreignId('ref_almamater_size_id')->nullable()->constrained('ref_almamater_sizes')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'birth_certificate_path')) {
                $blueprint->string('birth_certificate_path', 255)->nullable();
            }
            if (! Schema::hasColumn($table, 'ref_occupation_id')) {
                $blueprint->foreignId('ref_occupation_id')->nullable()->constrained('ref_occupations')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'employer_name')) {
                $blueprint->string('employer_name', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'ref_income_bracket_id')) {
                $blueprint->foreignId('ref_income_bracket_id')->nullable()->constrained('ref_income_brackets')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'bank_account_number')) {
                $blueprint->string('bank_account_number', 50)->nullable();
            }
            if (! Schema::hasColumn($table, 'bank_account_name')) {
                $blueprint->string('bank_account_name', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'bank_name')) {
                $blueprint->string('bank_name', 100)->nullable();
            }

            // Tab 2: Domicile (KTP & Domisili)
            if (! Schema::hasColumn($table, 'ktp_address')) {
                $blueprint->text('ktp_address')->nullable();
            }
            if (! Schema::hasColumn($table, 'ktp_rt')) {
                $blueprint->string('ktp_rt', 10)->nullable();
            }
            if (! Schema::hasColumn($table, 'ktp_rw')) {
                $blueprint->string('ktp_rw', 10)->nullable();
            }
            if (! Schema::hasColumn($table, 'ktp_hamlet')) {
                $blueprint->string('ktp_hamlet', 100)->nullable();
            }
            if (! Schema::hasColumn($table, 'ktp_village')) {
                $blueprint->string('ktp_village', 100)->nullable();
            }
            if (! Schema::hasColumn($table, 'ktp_province_id')) {
                $blueprint->foreignId('ktp_province_id')->nullable()->constrained('ref_regions')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'ktp_regency_id')) {
                $blueprint->foreignId('ktp_regency_id')->nullable()->constrained('ref_regions')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'ktp_district_id')) {
                $blueprint->foreignId('ktp_district_id')->nullable()->constrained('ref_regions')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'ktp_postal_code')) {
                $blueprint->string('ktp_postal_code', 10)->nullable();
            }
            if (! Schema::hasColumn($table, 'domicile_same_as_ktp')) {
                $blueprint->boolean('domicile_same_as_ktp')->default(true);
            }
            if (! Schema::hasColumn($table, 'domicile_address')) {
                $blueprint->text('domicile_address')->nullable();
            }
            if (! Schema::hasColumn($table, 'domicile_rt')) {
                $blueprint->string('domicile_rt', 10)->nullable();
            }
            if (! Schema::hasColumn($table, 'domicile_rw')) {
                $blueprint->string('domicile_rw', 10)->nullable();
            }
            if (! Schema::hasColumn($table, 'domicile_hamlet')) {
                $blueprint->string('domicile_hamlet', 100)->nullable();
            }
            if (! Schema::hasColumn($table, 'domicile_village')) {
                $blueprint->string('domicile_village', 100)->nullable();
            }
            if (! Schema::hasColumn($table, 'domicile_province_id')) {
                $blueprint->foreignId('domicile_province_id')->nullable()->constrained('ref_regions')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'domicile_regency_id')) {
                $blueprint->foreignId('domicile_regency_id')->nullable()->constrained('ref_regions')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'domicile_district_id')) {
                $blueprint->foreignId('domicile_district_id')->nullable()->constrained('ref_regions')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'domicile_postal_code')) {
                $blueprint->string('domicile_postal_code', 10)->nullable();
            }
            if (! Schema::hasColumn($table, 'residence_status')) {
                $blueprint->string('residence_status', 100)->nullable();
            }

            // Tab 3: Parents (Father & Mother)
            if (! Schema::hasColumn($table, 'father_name')) {
                $blueprint->string('father_name', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'father_nik')) {
                $blueprint->string('father_nik', 25)->nullable();
            }
            if (! Schema::hasColumn($table, 'father_birth_date')) {
                $blueprint->date('father_birth_date')->nullable();
            }
            if (! Schema::hasColumn($table, 'father_life_status')) {
                $blueprint->string('father_life_status', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'father_kinship_status')) {
                $blueprint->string('father_kinship_status', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'father_education_level')) {
                $blueprint->string('father_education_level', 50)->nullable();
            }
            if (! Schema::hasColumn($table, 'father_ref_occupation_id')) {
                $blueprint->foreignId('father_ref_occupation_id')->nullable()->constrained('ref_occupations')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'father_ref_income_bracket_id')) {
                $blueprint->foreignId('father_ref_income_bracket_id')->nullable()->constrained('ref_income_brackets')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'father_address')) {
                $blueprint->text('father_address')->nullable();
            }
            if (! Schema::hasColumn($table, 'father_phone')) {
                $blueprint->string('father_phone', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'father_email')) {
                $blueprint->string('father_email', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'father_can_login')) {
                $blueprint->boolean('father_can_login')->default(false);
            }

            if (! Schema::hasColumn($table, 'mother_name')) {
                $blueprint->string('mother_name', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'mother_nik')) {
                $blueprint->string('mother_nik', 25)->nullable();
            }
            if (! Schema::hasColumn($table, 'mother_birth_date')) {
                $blueprint->date('mother_birth_date')->nullable();
            }
            if (! Schema::hasColumn($table, 'mother_life_status')) {
                $blueprint->string('mother_life_status', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'mother_kinship_status')) {
                $blueprint->string('mother_kinship_status', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'mother_education_level')) {
                $blueprint->string('mother_education_level', 50)->nullable();
            }
            if (! Schema::hasColumn($table, 'mother_ref_occupation_id')) {
                $blueprint->foreignId('mother_ref_occupation_id')->nullable()->constrained('ref_occupations')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'mother_ref_income_bracket_id')) {
                $blueprint->foreignId('mother_ref_income_bracket_id')->nullable()->constrained('ref_income_brackets')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'mother_address')) {
                $blueprint->text('mother_address')->nullable();
            }
            if (! Schema::hasColumn($table, 'mother_phone')) {
                $blueprint->string('mother_phone', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'mother_email')) {
                $blueprint->string('mother_email', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'mother_can_login')) {
                $blueprint->boolean('mother_can_login')->default(false);
            }

            // Tab 4: Guardian (Wali)
            if (! Schema::hasColumn($table, 'guardian_name')) {
                $blueprint->string('guardian_name', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'guardian_nik')) {
                $blueprint->string('guardian_nik', 25)->nullable();
            }
            if (! Schema::hasColumn($table, 'guardian_birth_date')) {
                $blueprint->date('guardian_birth_date')->nullable();
            }
            if (! Schema::hasColumn($table, 'guardian_life_status')) {
                $blueprint->string('guardian_life_status', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'guardian_kinship_status')) {
                $blueprint->string('guardian_kinship_status', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'guardian_education_level')) {
                $blueprint->string('guardian_education_level', 50)->nullable();
            }
            if (! Schema::hasColumn($table, 'guardian_occupation_id')) {
                $blueprint->foreignId('guardian_occupation_id')->nullable()->constrained('ref_occupations')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'guardian_income_bracket_id')) {
                $blueprint->foreignId('guardian_income_bracket_id')->nullable()->constrained('ref_income_brackets')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'guardian_address')) {
                $blueprint->text('guardian_address')->nullable();
            }
            if (! Schema::hasColumn($table, 'guardian_phone')) {
                $blueprint->string('guardian_phone', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'guardian_email')) {
                $blueprint->string('guardian_email', 150)->nullable();
            }
            if (! Schema::hasColumn($table, 'guardian_can_login')) {
                $blueprint->boolean('guardian_can_login')->default(false);
            }

            // Tab 5: Origin School (Sekolah)
            if (! Schema::hasColumn($table, 'origin_education_level')) {
                $blueprint->string('origin_education_level', 50)->nullable();
            }
            if (! Schema::hasColumn($table, 'school_province_id')) {
                $blueprint->foreignId('school_province_id')->nullable()->constrained('ref_regions')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'school_regency_id')) {
                $blueprint->foreignId('school_regency_id')->nullable()->constrained('ref_regions')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'ref_school_id')) {
                $blueprint->foreignId('ref_school_id')->nullable()->constrained('ref_schools')->nullOnDelete();
            }
            if (! Schema::hasColumn($table, 'school_address')) {
                $blueprint->text('school_address')->nullable();
            }
            if (! Schema::hasColumn($table, 'school_phone')) {
                $blueprint->string('school_phone', 30)->nullable();
            }
            if (! Schema::hasColumn($table, 'diploma_number')) {
                $blueprint->string('diploma_number', 100)->nullable();
            }
            if (! Schema::hasColumn($table, 'nisn')) {
                $blueprint->string('nisn', 25)->nullable()->index();
            }
            if (! Schema::hasColumn($table, 'diploma_file_path')) {
                $blueprint->string('diploma_file_path', 255)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Additive migration intentionally preserves existing student columns on rollback.
    }
};
