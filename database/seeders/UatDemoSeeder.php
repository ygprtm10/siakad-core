<?php

namespace Database\Seeders;

use App\Enums\ApplicantStatus;
use App\Enums\AttendanceStatus;
use App\Enums\CourseType;
use App\Enums\DayOfWeek;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\FeederFinancingCode;
use App\Enums\FinalProjectStatus;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\KipkPassingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RequirementVerificationStatus;
use App\Enums\SelectionPassingStatus;
use App\Enums\SelectionRequirementInputType;
use App\Enums\SemesterType;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Models\Academic\Attendance;
use App\Models\Academic\ClassLecturer;
use App\Models\Academic\ClassMeeting;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\CurriculumCourse;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\EvaluationResponse;
use App\Models\Academic\FinalProject;
use App\Models\Academic\FinalProjectLog;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudentStudyStopRequest;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Admission\AdmissionApplicantSelection;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackProgramType;
use App\Models\Admission\AdmissionTrackQuestionnaire;
use App\Models\Admission\AdmissionTrackRequirement;
use App\Models\Admission\AdmissionTrackSelection;
use App\Models\Admission\AdmissionTrackSelectionComposition;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Admission\AdmissionTrackTariff;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Admission\ApplicantDocument;
use App\Models\Admission\DocumentType;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Models\Finance\Scholarship;
use App\Models\Finance\StudentScholarship;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefAlmamaterSize;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefIncomeBracket;
use App\Models\Reference\RefInstitutionType;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\RefQuestionnaireQuestion;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSchool;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionRequirement;
use App\Models\Reference\RefSelectionType;
use App\Models\Reference\RefUniversity;
use App\Models\Reference\RefUniversityStudyProgram;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\GradeCalculationService;
use App\Services\Academic\StudentSemesterRecalculationService;
use App\Services\Gate\UnitScopeService;
use App\Services\Gate\WorkUnitSyncService;
use App\Settings\CampusSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Dedicated, idempotent UAT demo seeder provisioning accounts and realistic end-to-end
 * scenarios across all four Filament panels (/admin, /lecturer, /student, /admission).
 *
 * Intentionally NOT called from DatabaseSeeder so production seeding stays clean.
 * Run manually via: php artisan db:seed --class=UatDemoSeeder
 */
class UatDemoSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'password';

    /**
     * Run the UAT demo database seeds.
     */
    public function run(): void
    {
        // Ensure baseline roles, references, regions, admission, finance, and academic master data exist.
        $this->call([
            DatabaseSeeder::class,
            RegionSeeder::class,
            SpmbBiodataReferenceSeeder::class,
            SpmbComplementaryReferenceSeeder::class,
        ]);

        $superAdmin = $this->ensureSuperAdminVerified();
        $studyPrograms = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->get()->keyBy('code');

        /** @var StudyProgram $programA */
        $programA = $studyPrograms->get('IF') ?? StudyProgram::query()->withoutUnitScope()->firstOrFail();
        /** @var StudyProgram|null $programB */
        $programB = $studyPrograms->get('SI');

        $allProgramIds = $studyPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();

        $periods = $this->seedAcademicPeriods();
        $activePeriod = $periods['20261'];

        $admins = $this->seedScopedAdmins($programA, $allProgramIds);
        $lecturers = $this->ensureLecturers($programA, $programB);

        $coursesAndClasses = $this->seedCoursesAndActiveClasses($programA, $programB, $periods, $lecturers);

        $this->seedStudentsAndAcademicScenarios(
            $superAdmin,
            $programA,
            $periods,
            $activePeriod,
            $lecturers,
            $coursesAndClasses,
        );

        $this->seedApplicants($admins['admission'], $programA, $programB);
        $this->seedSpmbPeriodSettingsDemo($programA, $programB);
        $this->seedSpmbSelectionReferenceDemo();
        $this->seedSpmbSelectionOperationsDemo($admins['admission']);
        $this->call(SpmbGraduationOperationSeeder::class);
        $this->seedSpmbEducationReferenceDemo();
        $this->seedStorefrontSettings();
        $this->call(BridgefeederSeeder::class);
        $this->call(SystemSettingSeeder::class);
        app(WorkUnitSyncService::class)->sync();

        $this->printCredentialsSummary($programA);
    }

    /**
     * Ensure rich UAT demo records for SPMB Period Settings (Sebaran Prodi, Tariffs, and Questionnaires).
     */
    private function seedSpmbPeriodSettingsDemo(StudyProgram $programA, ?StudyProgram $programB): void
    {
        $scholarshipTrack = AdmissionTrack::query()->where('code', 'SCHOLARSHIP')->first();

        if ($scholarshipTrack === null) {
            return;
        }

        $refWave = RefAdmissionWave::query()->where('code', '1')->first();
        $refTrack = RefAdmissionTrack::query()->where('code', '2')->first();
        $refLearningSystem = RefLearningSystem::query()->where('code', '1')->first();
        $refRegistrationType = RegistrationType::query()->where('feeder_code', '1')->first();
        $ipaProgramType = RefProgramType::query()->where('code', 'IPA')->first();
        $ipsProgramType = RefProgramType::query()->where('code', 'IPS')->first();
        $ipcProgramType = RefProgramType::query()->where('code', 'IPC')->first();

        $scholarshipTrack->update([
            'ref_admission_wave_id' => $refWave?->getKey(),
            'ref_admission_track_id' => $refTrack?->getKey(),
            'ref_learning_system_id' => $refLearningSystem?->getKey(),
            'ref_registration_type_id' => $refRegistrationType?->getKey(),
            'opens_scholarship' => true,
            'allows_voucher' => true,
            'show_quota' => true,
            'show_selection_score' => true,
            'track_detail_info' => '<p><strong>Beasiswa Institusi 50% UKT</strong> — Evaluasi nilai rapor dan portofolio prestasi akademik/non-akademik.</p>',
            'registration_proof_info' => '<p>Gunakan <strong>ID Pendaftar</strong> pada bukti ini untuk melengkapi portofolio beasiswa di Portal Pendaftar.</p>',
            'accepted_info' => '<p><strong>Selamat Penerima Beasiswa!</strong> Potongan 50% UKT otomatis diterapkan pada tagihan daftar ulang Anda.</p>',
            'rejected_info' => '<p>Mohon maaf, kuota Beasiswa Institusi telah terpenuhi. Anda dipersilakan mendaftar melalui Jalur Reguler yang masih dibuka.</p>',
        ]);

        if ($ipaProgramType !== null) {
            AdmissionTrackProgramType::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_program_type_id' => $ipaProgramType->getKey(),
                ],
                [
                    'max_program_choices' => 2,
                    'mandatory_program_choices' => 1,
                    'notes' => 'Pilihan program studi kelompok IPA Beasiswa',
                ],
            );
        }

        if ($ipsProgramType !== null) {
            AdmissionTrackProgramType::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_program_type_id' => $ipsProgramType->getKey(),
                ],
                [
                    'max_program_choices' => 2,
                    'mandatory_program_choices' => 1,
                    'notes' => 'Pilihan program studi kelompok IPS Beasiswa',
                ],
            );
        }

        if ($ipcProgramType !== null) {
            AdmissionTrackProgramType::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_program_type_id' => $ipcProgramType->getKey(),
                ],
                [
                    'max_program_choices' => 3,
                    'mandatory_program_choices' => 2,
                    'notes' => 'Pilihan lintas jurusan IPC Beasiswa',
                ],
            );
        }

        AdmissionTrackStudyProgram::query()->updateOrCreate(
            [
                'admission_track_id' => $scholarshipTrack->getKey(),
                'ref_study_program_id' => $programA->getKey(),
            ],
            [
                'ref_program_type_id' => $ipaProgramType?->getKey(),
                'choice_type' => $ipaProgramType?->code ?? 'IPA',
                'quota' => 30,
                'passing_grade' => 78.00,
                'nim_prefix' => '2026B'.$programA->code,
                'nim_sequence_digits' => 3,
            ],
        );

        if ($programB !== null) {
            AdmissionTrackStudyProgram::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_study_program_id' => $programB->getKey(),
                ],
                [
                    'ref_program_type_id' => $ipcProgramType?->getKey(),
                    'choice_type' => $ipcProgramType?->code ?? 'IPC',
                    'quota' => 25,
                    'passing_grade' => 75.00,
                    'nim_prefix' => '2026B'.$programB->code,
                    'nim_sequence_digits' => 3,
                ],
            );
        }

        if ($ipaProgramType !== null) {
            AdmissionTrackTariff::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_program_type_id' => $ipaProgramType->getKey(),
                ],
                [
                    'program_type' => $ipaProgramType->name,
                    'choice_count' => 1,
                    'amount' => 150000.00,
                    'end_date' => $scholarshipTrack->end_date?->toDateString(),
                ],
            );
        }

        if ($ipsProgramType !== null) {
            AdmissionTrackTariff::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_program_type_id' => $ipsProgramType->getKey(),
                ],
                [
                    'program_type' => $ipsProgramType->name,
                    'choice_count' => 1,
                    'amount' => 150000.00,
                    'end_date' => $scholarshipTrack->end_date?->toDateString(),
                ],
            );
        }

        $admSelection = RefSelectionType::query()->where('code', 'ADM')->first();
        $raporSelection = RefSelectionType::query()->where('code', 'RAPOR')->first();
        $wkSelection = RefSelectionType::query()->where('code', 'WK')->first();

        if ($admSelection !== null) {
            AdmissionTrackSelection::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_study_program_id' => $programA->getKey(),
                    'ref_selection_type_id' => $admSelection->getKey(),
                ],
                [
                    'sequence_order' => 1,
                    'weight_percentage' => 40.00,
                    'start_date' => $scholarshipTrack->start_date?->toDateString(),
                    'end_date' => $scholarshipTrack->end_date?->toDateString(),
                ],
            );
        }

        if ($raporSelection !== null) {
            AdmissionTrackSelection::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_study_program_id' => $programA->getKey(),
                    'ref_selection_type_id' => $raporSelection->getKey(),
                ],
                [
                    'sequence_order' => 2,
                    'weight_percentage' => 60.00,
                    'start_date' => $scholarshipTrack->start_date?->toDateString(),
                    'end_date' => $scholarshipTrack->end_date?->toDateString(),
                ],
            );
        }

        if ($programB !== null && $wkSelection !== null) {
            AdmissionTrackSelection::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_study_program_id' => $programB->getKey(),
                    'ref_selection_type_id' => $wkSelection->getKey(),
                ],
                [
                    'sequence_order' => 1,
                    'weight_percentage' => 100.00,
                    'start_date' => $scholarshipTrack->start_date?->toDateString(),
                    'end_date' => $scholarshipTrack->end_date?->toDateString(),
                ],
            );
        }

        $comp02 = RefSelectionComposition::query()->where('code', '02')->first();
        $comp03 = RefSelectionComposition::query()->where('code', '03')->first();
        $tpaSelection = RefSelectionType::query()->where('code', 'TPA')->first();

        if ($tpaSelection !== null && $ipaProgramType !== null && $comp02 !== null && $comp03 !== null) {
            AdmissionTrackSelectionComposition::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_selection_type_id' => $tpaSelection->getKey(),
                    'ref_program_type_id' => $ipaProgramType->getKey(),
                    'ref_selection_composition_id' => $comp02->getKey(),
                ],
                ['weight_percentage' => 50.00],
            );
            AdmissionTrackSelectionComposition::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_selection_type_id' => $tpaSelection->getKey(),
                    'ref_program_type_id' => $ipaProgramType->getKey(),
                    'ref_selection_composition_id' => $comp03->getKey(),
                ],
                ['weight_percentage' => 50.00],
            );
        }

        $admReqType = RefRequirementType::query()->where('code', 'ADM')->first();
        $aktaReq = RefSelectionRequirement::query()->where('code', 'AKTA')->first();

        if ($admReqType !== null && $aktaReq !== null) {
            AdmissionTrackRequirement::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_requirement_type_id' => $admReqType->getKey(),
                    'ref_selection_requirement_id' => $aktaReq->getKey(),
                ],
                [
                    'is_mandatory' => true,
                    'requires_upload' => true,
                    'document_count' => 1,
                ],
            );
        }

        $pesantrenQuestion = RefQuestionnaireQuestion::query()->where('code', '10')->first();

        if ($pesantrenQuestion !== null) {
            AdmissionTrackQuestionnaire::query()->updateOrCreate(
                [
                    'admission_track_id' => $scholarshipTrack->getKey(),
                    'ref_questionnaire_question_id' => $pesantrenQuestion->getKey(),
                ],
                [
                    'question' => $pesantrenQuestion->question,
                    'is_required' => $pesantrenQuestion->is_required,
                    'sort_order' => 4,
                ],
            );
        }
    }

    /**
     * Ensure rich idempotent UAT demo records for SPMB Selection Requirements (Option Choice & UKT stage).
     */
    private function seedSpmbSelectionReferenceDemo(): void
    {
        $uktType = RefRequirementType::query()->where('code', 'UKT')->first();

        if ($uktType === null) {
            return;
        }

        /** @var RefSelectionRequirement $incomeCategory */
        $incomeCategory = RefSelectionRequirement::query()->updateOrCreate(
            ['code' => 'UKT_INC'],
            [
                'name' => 'Kategori Penghasilan Orang Tua',
                'requirement_input_type' => SelectionRequirementInputType::OptionChoice->value,
                'ref_requirement_type_id' => $uktType->getKey(),
                'requirement_group' => null,
                'points' => 20.00,
                'choice_options' => [
                    '< Rp 2.000.000',
                    'Rp 2.000.000 - Rp 5.000.000',
                    '> Rp 5.000.000',
                ],
            ],
        );

        $incomeCategory->requirementTypes()->sync([
            $uktType->getKey() => ['is_required' => true],
        ]);
    }

    /**
     * Ensure UAT demo applicants have realistic SPMB selection scores and ADM/UKT/BM requirement records.
     */
    private function seedSpmbSelectionOperationsDemo(User $admissionAdmin): void
    {
        $readyApplicant = Applicant::query()->where('registration_number', 'PMB-2026-UAT-0002')->first();

        if ($readyApplicant === null) {
            return;
        }

        $admSel = RefSelectionType::query()->where('code', 'ADM')->first();
        $tpaSel = RefSelectionType::query()->where('code', 'TPA')->first();
        $admReqType = RefRequirementType::query()->where('code', 'ADM')->first();
        $uktReqType = RefRequirementType::query()->where('code', 'UKT')->first();
        $aktaReq = RefSelectionRequirement::query()->where('code', 'AKTA')->first();
        $uktIncReq = RefSelectionRequirement::query()->where('code', 'UKT_INC')->first();

        if ($admSel !== null) {
            AdmissionApplicantSelection::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $readyApplicant->getKey(),
                    'ref_selection_type_id' => $admSel->getKey(),
                ],
                [
                    'exam_number' => 'UAT260002',
                    'score' => 95.00,
                    'passing_status' => SelectionPassingStatus::Passed,
                    'notes' => 'Berkas administrasi lengkap dan sah.',
                ],
            );
        }

        if ($tpaSel !== null) {
            AdmissionApplicantSelection::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $readyApplicant->getKey(),
                    'ref_selection_type_id' => $tpaSel->getKey(),
                ],
                [
                    'exam_number' => 'UAT260002',
                    'score' => 89.50,
                    'passing_status' => SelectionPassingStatus::Passed,
                    'notes' => 'Nilai TPA di atas passing grade Informatika.',
                ],
            );
        }

        if ($admReqType !== null && $aktaReq !== null) {
            AdmissionApplicantRequirement::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $readyApplicant->getKey(),
                    'ref_selection_requirement_id' => $aktaReq->getKey(),
                ],
                [
                    'ref_requirement_type_id' => $admReqType->getKey(),
                    'file_path' => 'spmb/requirements/uat-0002-akta.pdf',
                    'verification_status' => RequirementVerificationStatus::Accepted,
                    'requirement_points' => 25.00,
                    'choice_points' => 0.00,
                    'notes' => 'Akta kelahiran terverifikasi.',
                    'verified_by' => $admissionAdmin->getKey(),
                    'verified_at' => now()->subDays(4),
                ],
            );
        }

        if ($uktReqType !== null && $uktIncReq !== null) {
            AdmissionApplicantRequirement::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $readyApplicant->getKey(),
                    'ref_selection_requirement_id' => $uktIncReq->getKey(),
                ],
                [
                    'ref_requirement_type_id' => $uktReqType->getKey(),
                    'selected_option' => 'Rp 2.000.000 - Rp 5.000.000',
                    'verification_status' => RequirementVerificationStatus::Accepted,
                    'requirement_points' => 20.00,
                    'choice_points' => 25.00,
                    'notes' => 'Data ekonomi orang tua valid.',
                    'verified_by' => $admissionAdmin->getKey(),
                    'verified_at' => now()->subDays(4),
                ],
            );

            $readyApplicant->forceFill([
                'ukt_accepted_docs' => 1,
                'ukt_score' => 45.00,
                'ukt_group_name' => 'Kelompok UKT 3',
                'ukt_amount' => 2500000.00,
                'is_ukt_validated' => true,
                'kipk_status' => KipkPassingStatus::Pending,
            ])->save();
        }
    }

    /**
     * Ensure rich idempotent UAT demo records for SPMB Education master references.
     */
    private function seedSpmbEducationReferenceDemo(): void
    {
        $masterLevel = RefEducationLevel::query()->where('code', 'S2')->first();
        $bachelorLevel = RefEducationLevel::query()->where('code', 'S1')->first();

        if ($masterLevel !== null) {
            RefInstitutionType::query()->updateOrCreate(
                [
                    'ref_education_level_id' => $masterLevel->getKey(),
                    'name' => 'Pascasarjana Reguler',
                ],
                [],
            );
        }

        RefSchool::query()->updateOrCreate(
            ['npsn' => '20219327'],
            [
                'province_id' => '32',
                'regency_id' => '3273',
                'school_type' => 'SMA',
                'name' => 'SMA Negeri 3 Bandung',
                'address' => 'Jl. Belitung No. 8, Merdeka, Sumur Bandung, Kota Bandung',
                'rt' => '002',
                'rw' => '004',
                'postal_code' => '40113',
                'phone' => '(022) 4235154',
                'email' => 'info@sman3bandung.sch.id',
                'website' => 'https://sman3bandung.sch.id',
                'accreditation' => 'A',
            ],
        );

        /** @var RefUniversity $untan */
        $untan = RefUniversity::query()->updateOrCreate(
            ['code' => '001022'],
            [
                'name' => 'Universitas Tanjungpura',
                'address' => 'Jl. Prof. Dr. H. Hadari Nawawi, Bansir Laut, Pontianak Tenggara, Kota Pontianak',
                'phone' => '(0561) 739630',
                'is_pmb_partner' => true,
            ],
        );

        RefUniversityStudyProgram::query()->updateOrCreate(
            [
                'ref_university_id' => $untan->getKey(),
                'code' => '55201',
            ],
            [
                'name' => 'Informatika',
                'ref_education_level_id' => $bachelorLevel?->getKey(),
                'address' => 'Fakultas Teknik, Kampus Universitas Tanjungpura, Pontianak',
                'phone' => '(0561) 740186',
            ],
        );

        RefUniversityStudyProgram::query()->updateOrCreate(
            [
                'ref_university_id' => $untan->getKey(),
                'code' => '55101',
            ],
            [
                'name' => 'Magister Ilmu Komputer',
                'ref_education_level_id' => $masterLevel?->getKey(),
                'address' => 'Program Pascasarjana, Universitas Tanjungpura, Pontianak',
                'phone' => '(0561) 740186',
            ],
        );
    }

    /**
     * Ensure public PMB storefront settings have rich demo copy, brochure URL, and WhatsApp support contact.
     */
    private function seedStorefrontSettings(): void
    {
        $settings = app(CampusSettings::class);
        $settings->pmb_hero_headline = 'Build a Future-Ready Career with Accredited Degree Programs';
        $settings->pmb_hero_subheadline = 'Discover Undergraduate (S1) and Master (S2) programs, compare flexible scholarship and KIP-Kuliah admission tracks, and complete your online registration in 3 simple steps.';
        $settings->pmb_brochure_url = 'https://siakad.test/brochure/pmb-2026-2027.pdf';
        $settings->pmb_whatsapp_number = '6281200008899';
        $settings->save();
    }

    /**
     * Ensure the default superadmin account has email_verified_at set and known password.
     */
    private function ensureSuperAdminVerified(): User
    {
        /** @var User $superAdmin */
        $superAdmin = User::query()->firstOrCreate(
            ['email' => 'superadmin@siakad.test'],
            [
                'name' => 'Super Administrator',
                'username' => 'superadmin',
                'password' => Hash::make(self::DEMO_PASSWORD),
                'locale' => 'id',
                'is_active' => true,
            ],
        );

        $superAdmin->forceFill([
            'is_active' => true,
            'email_verified_at' => $superAdmin->email_verified_at ?? now(),
        ])->save();

        if (! $superAdmin->hasRole(UserRole::SuperAdmin->value)) {
            $superAdmin->assignRole(UserRole::SuperAdmin->value);
        }

        return $superAdmin;
    }

    /**
     * Ensure historical semesters (for 8-semester final student transcript) and open KRS window on 20261.
     *
     * @return array<string, AcademicPeriod>
     */
    private function seedAcademicPeriods(): array
    {
        $historicalDefinitions = [
            ['code' => '20222', 'name' => '2022/2023 Even Semester', 'academic_year' => '2022/2023', 'semester_type' => SemesterType::Even, 'start_date' => '2023-02-01', 'end_date' => '2023-06-30'],
            ['code' => '20231', 'name' => '2023/2024 Odd Semester', 'academic_year' => '2023/2024', 'semester_type' => SemesterType::Odd, 'start_date' => '2023-09-01', 'end_date' => '2024-01-31'],
            ['code' => '20232', 'name' => '2023/2024 Even Semester', 'academic_year' => '2023/2024', 'semester_type' => SemesterType::Even, 'start_date' => '2024-02-01', 'end_date' => '2024-06-30'],
            ['code' => '20241', 'name' => '2024/2025 Odd Semester', 'academic_year' => '2024/2025', 'semester_type' => SemesterType::Odd, 'start_date' => '2024-09-01', 'end_date' => '2025-01-31'],
            ['code' => '20242', 'name' => '2024/2025 Even Semester', 'academic_year' => '2024/2025', 'semester_type' => SemesterType::Even, 'start_date' => '2025-02-01', 'end_date' => '2025-06-30'],
        ];

        foreach ($historicalDefinitions as $item) {
            AcademicPeriod::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'academic_year' => $item['academic_year'],
                    'semester_type' => $item['semester_type'],
                    'start_date' => $item['start_date'],
                    'end_date' => $item['end_date'],
                    'feeder_id' => $item['code'],
                    'is_active' => false,
                ],
            );
        }

        // Guarantee 20261 is the active period with an open KRS window for manual UAT.
        AcademicPeriod::query()->where('code', '!=', '20261')->update(['is_active' => false]);

        AcademicPeriod::query()->updateOrCreate(
            ['code' => '20261'],
            [
                'name' => '2026/2027 Odd Semester',
                'academic_year' => '2026/2027',
                'semester_type' => SemesterType::Odd,
                'start_date' => '2026-09-01',
                'end_date' => '2027-01-31',
                'study_plan_start_at' => now()->subDays(14),
                'study_plan_end_at' => now()->addDays(60),
                'grading_end_at' => now()->addDays(120),
                'feeder_id' => '20261',
                'is_active' => true,
            ],
        );

        /** @var array<string, AcademicPeriod> $periods */
        $periods = AcademicPeriod::query()
            ->whereIn('code', ['20222', '20231', '20232', '20241', '20242', '20251', '20252', '20261'])
            ->get()
            ->keyBy('code')
            ->all();

        return $periods;
    }

    /**
     * Seed scoped administrative demo accounts for /admin panel testing.
     *
     * @param  array<int, int>  $allProgramIds
     * @return array{academic: User, admission: User, finance: User}
     */
    private function seedScopedAdmins(StudyProgram $programA, array $allProgramIds): array
    {
        $unitScopeService = app(UnitScopeService::class);

        $academicAdmin = $this->upsertDemoUser(
            email: 'academic.ti@siakad.test',
            username: 'academic.ti',
            name: 'Academic Admin (Informatics)',
            role: UserRole::AcademicAdmin,
        );
        // Strictly scope academic.ti@siakad.test ONLY to Study Program A (IF / Informatics).
        $unitScopeService->syncStudyPrograms($academicAdmin, [(int) $programA->getKey()]);

        $admissionAdmin = $this->upsertDemoUser(
            email: 'admission@siakad.test',
            username: 'admission.admin',
            name: 'Admission Administrator',
            role: UserRole::AdmissionAdmin,
        );
        $unitScopeService->syncStudyPrograms($admissionAdmin, $allProgramIds);

        $financeAdmin = $this->upsertDemoUser(
            email: 'finance@siakad.test',
            username: 'finance.admin',
            name: 'Finance Administrator',
            role: UserRole::FinanceAdmin,
        );
        $unitScopeService->syncStudyPrograms($financeAdmin, $allProgramIds);

        return [
            'academic' => $academicAdmin,
            'admission' => $admissionAdmin,
            'finance' => $financeAdmin,
        ];
    }

    /**
     * Reuse and verify the 2 baseline lecturers from AcademicSeeder for PA advising and teaching.
     *
     * @return array{budi: Lecturer, siti: Lecturer}
     */
    private function ensureLecturers(StudyProgram $programA, ?StudyProgram $programB): array
    {
        $budiUser = $this->upsertDemoUser(
            email: 'budi.santoso@siakad.test',
            username: '0101018501',
            name: 'Budi Santoso',
            role: UserRole::Lecturer,
        );

        /** @var Lecturer $budi */
        $budi = Lecturer::query()->withoutUnitScope()->updateOrCreate(
            ['nidn' => '0101018501'],
            [
                'user_id' => $budiUser->getKey(),
                'homebase_program_id' => $programA->getKey(),
                'nuptk' => '1234567890123451',
                'full_name' => 'Budi Santoso',
                'front_title' => 'Dr.',
                'back_title' => 'M.Kom.',
                'email' => 'budi.santoso@siakad.test',
                'phone' => '081200001001',
                'is_active' => true,
            ],
        );

        $sitiUser = $this->upsertDemoUser(
            email: 'siti.rahmawati@siakad.test',
            username: '0102028602',
            name: 'Siti Rahmawati',
            role: UserRole::Lecturer,
        );

        /** @var Lecturer $siti */
        $siti = Lecturer::query()->withoutUnitScope()->updateOrCreate(
            ['nidn' => '0102028602'],
            [
                'user_id' => $sitiUser->getKey(),
                'homebase_program_id' => ($programB ?? $programA)->getKey(),
                'nuptk' => '1234567890123452',
                'full_name' => 'Siti Rahmawati',
                'front_title' => null,
                'back_title' => 'M.T.',
                'email' => 'siti.rahmawati@siakad.test',
                'phone' => '081200001002',
                'is_active' => true,
            ],
        );

        return [
            'budi' => $budi,
            'siti' => $siti,
        ];
    }

    /**
     * Seed Study Program A (IF) full 8-semester course catalog (147 SKS), active 20261 classes,
     * and Study Program B (SI) isolation classes so unit scope filtering is immediately verifiable.
     *
     * @param  array<string, AcademicPeriod>  $periods
     * @param  array{budi: Lecturer, siti: Lecturer}  $lecturers
     * @return array{
     *     courses: array<string, Course>,
     *     active_classes: array<string, CourseClass>,
     *     semester_course_plan: array<string, list<string>>
     * }
     */
    private function seedCoursesAndActiveClasses(
        StudyProgram $programA,
        ?StudyProgram $programB,
        array $periods,
        array $lecturers,
    ): array {
        $curriculumIf = Curriculum::query()->withoutUnitScope()->where('code', 'CUR-IF-2026')->first();
        $classrooms = RefClassroom::query()->get()->keyBy('code');
        $room101 = $classrooms->get('R101') ?? $classrooms->first();
        $room102 = $classrooms->get('R102') ?? $room101;
        $lab01 = $classrooms->get('LAB-IF1') ?? $room101;

        // 48 Informatics courses distributed across 8 semesters totaling 147 SKS (>= 144 required for Judicium).
        $catalog = [
            // Semester 1 (20222): 18 SKS
            ['code' => 'IF101', 'name' => 'Algorithms & Programming', 'theory' => 2, 'practice' => 1, 'sem' => 1, 'type' => CourseType::Mandatory],
            ['code' => 'IF102', 'name' => 'Discrete Mathematics', 'theory' => 3, 'practice' => 0, 'sem' => 1, 'type' => CourseType::Mandatory],
            ['code' => 'IF103', 'name' => 'Calculus I', 'theory' => 3, 'practice' => 0, 'sem' => 1, 'type' => CourseType::Mandatory],
            ['code' => 'IF104', 'name' => 'Introduction to Computing', 'theory' => 3, 'practice' => 0, 'sem' => 1, 'type' => CourseType::Mandatory],
            ['code' => 'IF105', 'name' => 'Digital Logic Design', 'theory' => 2, 'practice' => 1, 'sem' => 1, 'type' => CourseType::Mandatory],
            ['code' => 'IF106', 'name' => 'Academic English & Writing', 'theory' => 3, 'practice' => 0, 'sem' => 1, 'type' => CourseType::Mandatory],

            // Semester 2 (20231): 18 SKS
            ['code' => 'IF201', 'name' => 'Data Structures', 'theory' => 2, 'practice' => 1, 'sem' => 2, 'type' => CourseType::Mandatory],
            ['code' => 'IF202', 'name' => 'Database Systems', 'theory' => 2, 'practice' => 1, 'sem' => 2, 'type' => CourseType::Mandatory],
            ['code' => 'IF203', 'name' => 'Linear Algebra', 'theory' => 3, 'practice' => 0, 'sem' => 2, 'type' => CourseType::Mandatory],
            ['code' => 'IF204', 'name' => 'Computer Organization & Architecture', 'theory' => 3, 'practice' => 0, 'sem' => 2, 'type' => CourseType::Mandatory],
            ['code' => 'IF205', 'name' => 'Object-Oriented Programming', 'theory' => 2, 'practice' => 1, 'sem' => 2, 'type' => CourseType::Mandatory],
            ['code' => 'IF206', 'name' => 'Probability & Statistics', 'theory' => 3, 'practice' => 0, 'sem' => 2, 'type' => CourseType::Mandatory],

            // Semester 3 (20232): 21 SKS
            ['code' => 'IF301', 'name' => 'Operating Systems', 'theory' => 2, 'practice' => 1, 'sem' => 3, 'type' => CourseType::Mandatory],
            ['code' => 'IF302', 'name' => 'Computer Networks', 'theory' => 2, 'practice' => 1, 'sem' => 3, 'type' => CourseType::Mandatory],
            ['code' => 'IF303', 'name' => 'Algorithm Analysis & Design', 'theory' => 3, 'practice' => 0, 'sem' => 3, 'type' => CourseType::Mandatory],
            ['code' => 'IF304', 'name' => 'Web Application Development', 'theory' => 2, 'practice' => 1, 'sem' => 3, 'type' => CourseType::Mandatory],
            ['code' => 'IF305', 'name' => 'Human-Computer Interaction', 'theory' => 3, 'practice' => 0, 'sem' => 3, 'type' => CourseType::Mandatory],
            ['code' => 'IF306', 'name' => 'Automata & Formal Languages', 'theory' => 3, 'practice' => 0, 'sem' => 3, 'type' => CourseType::Mandatory],
            ['code' => 'IF307', 'name' => 'Advanced Database Administration', 'theory' => 2, 'practice' => 1, 'sem' => 3, 'type' => CourseType::Mandatory],

            // Semester 4 (20241): 21 SKS
            ['code' => 'IF311', 'name' => 'Software Engineering', 'theory' => 3, 'practice' => 0, 'sem' => 4, 'type' => CourseType::Mandatory],
            ['code' => 'IF312', 'name' => 'Artificial Intelligence', 'theory' => 2, 'practice' => 1, 'sem' => 4, 'type' => CourseType::Mandatory],
            ['code' => 'IF313', 'name' => 'Mobile Application Development', 'theory' => 2, 'practice' => 1, 'sem' => 4, 'type' => CourseType::Mandatory],
            ['code' => 'IF314', 'name' => 'Information Security Fundamentals', 'theory' => 3, 'practice' => 0, 'sem' => 4, 'type' => CourseType::Mandatory],
            ['code' => 'IF315', 'name' => 'Distributed Systems', 'theory' => 3, 'practice' => 0, 'sem' => 4, 'type' => CourseType::Mandatory],
            ['code' => 'IF316', 'name' => 'Numerical Methods', 'theory' => 3, 'practice' => 0, 'sem' => 4, 'type' => CourseType::Mandatory],
            ['code' => 'IF317', 'name' => 'Enterprise Systems Integration', 'theory' => 3, 'practice' => 0, 'sem' => 4, 'type' => CourseType::Mandatory],

            // Semester 5 (20242): 21 SKS
            ['code' => 'IF321', 'name' => 'Machine Learning', 'theory' => 2, 'practice' => 1, 'sem' => 5, 'type' => CourseType::Mandatory],
            ['code' => 'IF322', 'name' => 'Software Architecture & Patterns', 'theory' => 3, 'practice' => 0, 'sem' => 5, 'type' => CourseType::Mandatory],
            ['code' => 'IF323', 'name' => 'Data Warehousing & BI', 'theory' => 3, 'practice' => 0, 'sem' => 5, 'type' => CourseType::Mandatory],
            ['code' => 'IF324', 'name' => 'Network Security & Cryptography', 'theory' => 3, 'practice' => 0, 'sem' => 5, 'type' => CourseType::Mandatory],
            ['code' => 'IF325', 'name' => 'Compiler Construction', 'theory' => 3, 'practice' => 0, 'sem' => 5, 'type' => CourseType::Mandatory],
            ['code' => 'IF326', 'name' => 'DevOps & Continuous Delivery', 'theory' => 2, 'practice' => 1, 'sem' => 5, 'type' => CourseType::Elective],
            ['code' => 'IF327', 'name' => 'Microservices Engineering', 'theory' => 2, 'practice' => 1, 'sem' => 5, 'type' => CourseType::Elective],

            // Semester 6 (20251): 18 SKS
            ['code' => 'IF401', 'name' => 'Data Mining & Analytics', 'theory' => 3, 'practice' => 0, 'sem' => 6, 'type' => CourseType::Mandatory],
            ['code' => 'IF402', 'name' => 'IT Project Management', 'theory' => 3, 'practice' => 0, 'sem' => 6, 'type' => CourseType::Mandatory],
            ['code' => 'IF403', 'name' => 'Research Methodology in Computing', 'theory' => 3, 'practice' => 0, 'sem' => 6, 'type' => CourseType::Mandatory],
            ['code' => 'IF404', 'name' => 'Computer Vision', 'theory' => 2, 'practice' => 1, 'sem' => 6, 'type' => CourseType::Elective],
            ['code' => 'IF405', 'name' => 'Natural Language Processing', 'theory' => 3, 'practice' => 0, 'sem' => 6, 'type' => CourseType::Elective],
            ['code' => 'IF406', 'name' => 'Cybersecurity Operations', 'theory' => 3, 'practice' => 0, 'sem' => 6, 'type' => CourseType::Elective],

            // Semester 7 (20252): 18 SKS
            ['code' => 'IF411', 'name' => 'Industrial Internship', 'theory' => 0, 'practice' => 4, 'sem' => 7, 'type' => CourseType::Mandatory],
            ['code' => 'IF412', 'name' => 'Capstone Software Project', 'theory' => 1, 'practice' => 3, 'sem' => 7, 'type' => CourseType::Mandatory],
            ['code' => 'IF413', 'name' => 'Professional Ethics & Cyber Law', 'theory' => 2, 'practice' => 0, 'sem' => 7, 'type' => CourseType::Mandatory],
            ['code' => 'IF414', 'name' => 'Technology Entrepreneurship', 'theory' => 2, 'practice' => 0, 'sem' => 7, 'type' => CourseType::Mandatory],
            ['code' => 'IF415', 'name' => 'Thesis Proposal Seminar', 'theory' => 3, 'practice' => 0, 'sem' => 7, 'type' => CourseType::Mandatory],
            ['code' => 'IF416', 'name' => 'High-Performance Computing', 'theory' => 3, 'practice' => 0, 'sem' => 7, 'type' => CourseType::Elective],

            // Semester 8 (20261 - Active): 12 SKS (Total = 18+18+21+21+21+18+18+12 = 147 SKS)
            ['code' => 'IF491', 'name' => 'Cloud Architecture & Infrastructure', 'theory' => 2, 'practice' => 1, 'sem' => 8, 'type' => CourseType::Elective],
            ['code' => 'IF492', 'name' => 'Software Quality Assurance', 'theory' => 3, 'practice' => 0, 'sem' => 8, 'type' => CourseType::Elective],
            ['code' => 'IF499', 'name' => 'Undergraduate Thesis', 'theory' => 0, 'practice' => 6, 'sem' => 8, 'type' => CourseType::FinalProject],
        ];

        $courses = [];
        $semesterToPeriod = [
            1 => '20222',
            2 => '20231',
            3 => '20232',
            4 => '20241',
            5 => '20242',
            6 => '20251',
            7 => '20252',
            8 => '20261',
        ];
        $semesterCoursePlan = [];

        foreach ($catalog as $item) {
            /** @var Course $course */
            $course = Course::query()->withoutUnitScope()->updateOrCreate(
                [
                    'study_program_id' => $programA->getKey(),
                    'code' => $item['code'],
                ],
                [
                    'name' => $item['name'],
                    'theory_credits' => $item['theory'],
                    'practice_credits' => $item['practice'],
                    'total_credits' => $item['theory'] + $item['practice'],
                    'course_type' => $item['type'],
                    'is_active' => true,
                ],
            );

            $courses[$item['code']] = $course;
            $periodCode = $semesterToPeriod[$item['sem']];
            $semesterCoursePlan[$periodCode][] = $item['code'];

            if ($curriculumIf !== null) {
                CurriculumCourse::query()->updateOrCreate(
                    [
                        'curriculum_id' => $curriculumIf->getKey(),
                        'course_id' => $course->getKey(),
                    ],
                    [
                        'semester_number' => $item['sem'],
                        'is_mandatory' => $item['type'] !== CourseType::Elective,
                    ],
                );
            }
        }

        // Seed active 20261 classes for Study Program A (IF) across non-overlapping time slots.
        $activePeriod = $periods['20261'];
        $activeClassConfigs = [
            'IF101' => ['name' => 'A', 'day' => DayOfWeek::Monday, 'start' => '08:00:00', 'end' => '10:30:00', 'room' => $room101, 'lecturer' => $lecturers['budi']],
            'IF102' => ['name' => 'A', 'day' => DayOfWeek::Tuesday, 'start' => '08:00:00', 'end' => '10:30:00', 'room' => $room102, 'lecturer' => $lecturers['siti']],
            'IF201' => ['name' => 'A', 'day' => DayOfWeek::Wednesday, 'start' => '08:00:00', 'end' => '10:30:00', 'room' => $lab01, 'lecturer' => $lecturers['budi']],
            'IF202' => ['name' => 'A', 'day' => DayOfWeek::Thursday, 'start' => '08:00:00', 'end' => '10:30:00', 'room' => $lab01, 'lecturer' => $lecturers['siti']],
            'IF491' => ['name' => 'A', 'day' => DayOfWeek::Monday, 'start' => '13:00:00', 'end' => '15:30:00', 'room' => $lab01, 'lecturer' => $lecturers['budi']],
            'IF492' => ['name' => 'A', 'day' => DayOfWeek::Tuesday, 'start' => '13:00:00', 'end' => '15:30:00', 'room' => $room101, 'lecturer' => $lecturers['siti']],
            'IF499' => ['name' => 'A', 'day' => DayOfWeek::Friday, 'start' => '09:00:00', 'end' => '11:30:00', 'room' => $room102, 'lecturer' => $lecturers['budi']],
        ];

        $activeClasses = [];

        foreach ($activeClassConfigs as $courseCode => $config) {
            $course = $courses[$courseCode];

            $courseClass = $this->upsertCourseClassWithLecturer(
                period: $activePeriod,
                program: $programA,
                course: $course,
                className: $config['name'],
                day: $config['day'],
                startTime: $config['start'],
                endTime: $config['end'],
                classroom: $config['room'],
                lecturer: $config['lecturer'],
            );

            $activeClasses[$courseCode] = $courseClass;
        }

        // Seed Study Program B (SI) courses and an active class to make unit-scope isolation visible for academic.ti.
        if ($programB !== null) {
            $curriculumSi = Curriculum::query()->withoutUnitScope()->where('code', 'CUR-SI-2026')->first();

            $siCourses = [
                ['code' => 'SI101', 'name' => 'Enterprise Information Systems', 'theory' => 3, 'practice' => 0, 'sem' => 1],
                ['code' => 'SI102', 'name' => 'Business Process Modeling', 'theory' => 2, 'practice' => 1, 'sem' => 1],
            ];

            foreach ($siCourses as $siCourseData) {
                /** @var Course $siCourse */
                $siCourse = Course::query()->withoutUnitScope()->updateOrCreate(
                    [
                        'study_program_id' => $programB->getKey(),
                        'code' => $siCourseData['code'],
                    ],
                    [
                        'name' => $siCourseData['name'],
                        'theory_credits' => $siCourseData['theory'],
                        'practice_credits' => $siCourseData['practice'],
                        'total_credits' => $siCourseData['theory'] + $siCourseData['practice'],
                        'course_type' => CourseType::Mandatory,
                        'is_active' => true,
                    ],
                );

                if ($curriculumSi !== null) {
                    CurriculumCourse::query()->updateOrCreate(
                        [
                            'curriculum_id' => $curriculumSi->getKey(),
                            'course_id' => $siCourse->getKey(),
                        ],
                        [
                            'semester_number' => $siCourseData['sem'],
                            'is_mandatory' => true,
                        ],
                    );
                }

                if ($siCourseData['code'] === 'SI101') {
                    $this->upsertCourseClassWithLecturer(
                        period: $activePeriod,
                        program: $programB,
                        course: $siCourse,
                        className: 'A',
                        day: DayOfWeek::Thursday,
                        startTime: '13:00:00',
                        endTime: '15:30:00',
                        classroom: $room102,
                        lecturer: $lecturers['siti'],
                    );
                }
            }
        }

        return [
            'courses' => $courses,
            'active_classes' => $activeClasses,
            'semester_course_plan' => $semesterCoursePlan,
        ];
    }

    /**
     * Seed the 4 demo students and all finance, KRS, attendance, grading, EDOM, thesis, and Judicium scenarios.
     *
     * @param  array<string, AcademicPeriod>  $periods
     * @param  array{budi: Lecturer, siti: Lecturer}  $lecturers
     * @param  array{
     *     courses: array<string, Course>,
     *     active_classes: array<string, CourseClass>,
     *     semester_course_plan: array<string, list<string>>
     * }  $coursesAndClasses
     */
    private function seedStudentsAndAcademicScenarios(
        User $superAdmin,
        StudyProgram $programA,
        array $periods,
        AcademicPeriod $activePeriod,
        array $lecturers,
        array $coursesAndClasses,
    ): void {
        $curriculumIf = Curriculum::query()->withoutUnitScope()->where('code', 'CUR-IF-2026')->firstOrFail();
        $islamReligion = Religion::query()->where('feeder_code', '1')->first();
        $newRegType = RegistrationType::query()->where('feeder_code', '1')->first();
        $uktFeeType = FeeType::query()->where('code', 'UKT')->firstOrFail();
        $graduationFeeType = FeeType::query()->where('code', 'GRADUATION')->first();
        $kipkScholarship = Scholarship::query()->where('code', 'KIPK_100')->firstOrFail();
        $regionSet = $this->resolveDefaultRegionHierarchy('3173010'); // DKI Jakarta -> Kota Jakarta Pusat -> Gambir
        $gradeService = app(GradeCalculationService::class);

        // 1. student.unpaid@siakad.test — Unpaid UKT invoice => Blocked from KRS.
        $unpaidUser = $this->upsertDemoUser(
            email: 'student.unpaid@siakad.test',
            username: '2026IF0001',
            name: 'Andi Pratama (Unpaid)',
            role: UserRole::Student,
        );

        $unpaidStudent = $this->upsertStudentProfile(
            user: $unpaidUser,
            nim: '2026IF0001',
            fullName: 'Andi Pratama',
            nik: '3171011205080001',
            nisn: '0081000001',
            gender: Gender::Male,
            birthPlace: 'Jakarta',
            birthDate: '2008-05-12',
            motherName: 'Sri Wahyuni',
            phone: '081300001001',
            program: $programA,
            curriculum: $curriculumIf,
            entryPeriod: $activePeriod,
            advisor: $lecturers['budi'],
            religion: $islamReligion,
            registrationType: $newRegType,
            regionSet: $regionSet,
            financingCode: FeederFinancingCode::SelfFunded->value,
        );

        Invoice::query()->updateOrCreate(
            ['invoice_number' => 'INV-UAT-UNPAID-20261'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'fee_type_id' => $uktFeeType->getKey(),
                'blocking_stage' => FeeBlockingStage::StudyPlan,
                'student_id' => $unpaidStudent->getKey(),
                'scholarship_id' => null,
                'gross_amount' => 4000000.00,
                'discount_amount' => 0.00,
                'net_amount' => 4000000.00,
                'admin_fee' => 0.00,
                'total_payable' => 4000000.00,
                'due_date' => now()->addDays(14)->toDateString(),
                'status' => InvoiceStatus::Unpaid,
                'paid_at' => null,
            ],
        );

        // 2. student.paid@siakad.test — Paid UKT, enrolled in active classes, grades ready, EDOM pending => KHS locked until EDOM completed.
        $paidUser = $this->upsertDemoUser(
            email: 'student.paid@siakad.test',
            username: '2025IF0002',
            name: 'Citra Lestari (Paid)',
            role: UserRole::Student,
        );

        $paidStudent = $this->upsertStudentProfile(
            user: $paidUser,
            nim: '2025IF0002',
            fullName: 'Citra Lestari',
            nik: '3171022108070002',
            nisn: '0071000002',
            gender: Gender::Female,
            birthPlace: 'Bandung',
            birthDate: '2007-08-21',
            motherName: 'Ratna Dewi',
            phone: '081300001002',
            program: $programA,
            curriculum: $curriculumIf,
            entryPeriod: $periods['20252'],
            advisor: $lecturers['budi'],
            religion: $islamReligion,
            registrationType: $newRegType,
            regionSet: $regionSet,
            financingCode: FeederFinancingCode::SelfFunded->value,
        );

        $paidInvoice = Invoice::query()->updateOrCreate(
            ['invoice_number' => 'INV-UAT-PAID-20261'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'fee_type_id' => $uktFeeType->getKey(),
                'blocking_stage' => FeeBlockingStage::StudyPlan,
                'student_id' => $paidStudent->getKey(),
                'scholarship_id' => null,
                'gross_amount' => 4000000.00,
                'discount_amount' => 0.00,
                'net_amount' => 4000000.00,
                'admin_fee' => 0.00,
                'total_payable' => 4000000.00,
                'due_date' => now()->subDays(5)->toDateString(),
                'status' => InvoiceStatus::Paid,
                'paid_at' => now()->subDays(6),
            ],
        );

        $this->upsertVerifiedPayment($paidInvoice, $superAdmin, 'PAY-UAT-PAID-20261', 'Verified UKT tuition payment for 20261.');

        // Prior semester 20252 grades so IF101 prerequisite for IF201 is satisfied and previous IPS exists.
        $paidPriorPlan = StudyPlan::query()->updateOrCreate(
            [
                'student_id' => $paidStudent->getKey(),
                'academic_period_id' => $periods['20252']->getKey(),
            ],
            [
                'max_credits_allowed' => 20,
                'total_credits' => 6,
                'status' => StudyPlanStatus::Approved,
                'submitted_at' => now()->subMonths(5),
                'approved_by' => $lecturers['budi']->user_id,
                'approved_at' => now()->subMonths(5)->addDay(),
            ],
        );

        $priorClassIf101 = $this->upsertCourseClassWithLecturer(
            period: $periods['20252'],
            program: $programA,
            course: $coursesAndClasses['courses']['IF101'],
            className: 'A',
            day: DayOfWeek::Monday,
            startTime: '08:00:00',
            endTime: '10:30:00',
            classroom: RefClassroom::query()->where('code', 'R101')->first(),
            lecturer: $lecturers['budi'],
        );
        $priorClassIf102 = $this->upsertCourseClassWithLecturer(
            period: $periods['20252'],
            program: $programA,
            course: $coursesAndClasses['courses']['IF102'],
            className: 'A',
            day: DayOfWeek::Tuesday,
            startTime: '08:00:00',
            endTime: '10:30:00',
            classroom: RefClassroom::query()->where('code', 'R102')->first(),
            lecturer: $lecturers['siti'],
        );

        $this->upsertGradedStudyPlanItem($paidPriorPlan, $priorClassIf101, 95, 88, 86, 90, 89.10, 'A', 4.00, true, $lecturers['budi']->user_id);
        $this->upsertGradedStudyPlanItem($paidPriorPlan, $priorClassIf102, 90, 82, 80, 84, 83.00, 'A-', 3.75, true, $lecturers['siti']->user_id);
        $gradeService->syncStudentActivity($paidStudent, $periods['20252']);

        // Active 20261 approved StudyPlan enrolled in IF201-A & IF202-A with grades populated (unlocked for lecturer grading UAT)
        // and NO EDOM responses yet so KHS starts locked until EDOM is completed in /student.
        $paidActivePlan = StudyPlan::query()->updateOrCreate(
            [
                'student_id' => $paidStudent->getKey(),
                'academic_period_id' => $activePeriod->getKey(),
            ],
            [
                'max_credits_allowed' => 24,
                'total_credits' => 6,
                'status' => StudyPlanStatus::Approved,
                'submitted_at' => now()->subDays(10),
                'approved_by' => $lecturers['budi']->user_id,
                'approved_at' => now()->subDays(9),
            ],
        );

        $classIf201 = $coursesAndClasses['active_classes']['IF201'];
        $classIf202 = $coursesAndClasses['active_classes']['IF202'];

        $this->upsertGradedStudyPlanItem($paidActivePlan, $classIf201, 100, 86, 88, 87, 88.40, 'A', 4.00, false, null);
        $this->upsertGradedStudyPlanItem($paidActivePlan, $classIf202, 100, 80, 82, 82, 83.40, 'A-', 3.75, false, null);
        $this->seedClassMeetingsAndAttendance($classIf201, $lecturers['budi'], [$paidStudent], 4);
        $this->seedClassMeetingsAndAttendance($classIf202, $lecturers['siti'], [$paidStudent], 4);
        $gradeService->syncStudentActivity($paidStudent, $activePeriod);

        // 3. student.kipk@siakad.test — Full Scholarship / KIP-K with waived invoice & id_pembiayaan = 3.
        $kipkUser = $this->upsertDemoUser(
            email: 'student.kipk@siakad.test',
            username: '2026IF0003',
            name: 'Dewi Anggraini (KIP-K)',
            role: UserRole::Student,
        );

        $kipkStudent = $this->upsertStudentProfile(
            user: $kipkUser,
            nim: '2026IF0003',
            fullName: 'Dewi Anggraini',
            nik: '3273011503080003',
            nisn: '0081000003',
            gender: Gender::Female,
            birthPlace: 'Yogyakarta',
            birthDate: '2008-03-15',
            motherName: 'Siti Aminah',
            phone: '081300001003',
            program: $programA,
            curriculum: $curriculumIf,
            entryPeriod: $activePeriod,
            advisor: $lecturers['siti'],
            religion: $islamReligion,
            registrationType: $newRegType,
            regionSet: $this->resolveDefaultRegionHierarchy('046001'), // DI Yogyakarta -> Kota Yogyakarta -> Gondokusuman
            financingCode: FeederFinancingCode::FullScholarship->value, // '3' (id_pembiayaan = 3)
        );

        StudentScholarship::query()->updateOrCreate(
            [
                'scholarship_id' => $kipkScholarship->getKey(),
                'student_id' => $kipkStudent->getKey(),
                'start_period_id' => $activePeriod->getKey(),
            ],
            [
                'end_period_id' => null,
                'is_active' => true,
                'notes' => 'KIP-Kuliah full tuition waiver recipient (Neo Feeder id_pembiayaan = 3).',
            ],
        );

        Invoice::query()->updateOrCreate(
            ['invoice_number' => 'INV-UAT-KIPK-20261'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'fee_type_id' => $uktFeeType->getKey(),
                'blocking_stage' => FeeBlockingStage::StudyPlan,
                'student_id' => $kipkStudent->getKey(),
                'scholarship_id' => $kipkScholarship->getKey(),
                'gross_amount' => 4000000.00,
                'discount_amount' => 4000000.00,
                'net_amount' => 0.00,
                'admin_fee' => 0.00,
                'total_payable' => 0.00,
                'due_date' => now()->addDays(14)->toDateString(),
                'status' => InvoiceStatus::Waived,
                'paid_at' => now()->subDays(3),
                'waived_by' => $superAdmin->getKey(),
                'waived_reason' => 'Full 100% KIP-Kuliah tuition waiver (id_pembiayaan = 3).',
            ],
        );

        // Give KIP-K student a Draft StudyPlan with IF101-A so they can test adding classes & submitting KRS to PA Siti Rahmawati.
        $kipkDraftPlan = StudyPlan::query()->updateOrCreate(
            [
                'student_id' => $kipkStudent->getKey(),
                'academic_period_id' => $activePeriod->getKey(),
            ],
            [
                'max_credits_allowed' => 20,
                'total_credits' => 3,
                'status' => StudyPlanStatus::Draft,
            ],
        );

        StudyPlanItem::query()->updateOrCreate(
            [
                'study_plan_id' => $kipkDraftPlan->getKey(),
                'course_class_id' => $coursesAndClasses['active_classes']['IF101']->getKey(),
            ],
            [
                'course_id' => $coursesAndClasses['courses']['IF101']->getKey(),
                'credits' => (int) $coursesAndClasses['courses']['IF101']->total_credits,
            ],
        );

        // 4. student.final@siakad.test — Final-semester student (147 SKS, completed grades, passing thesis, EDOM done) ready for Judicium + all 4 PDFs.
        $finalUser = $this->upsertDemoUser(
            email: 'student.final@siakad.test',
            username: '2022IF0004',
            name: 'Raka Wijaya (Final)',
            role: UserRole::Student,
        );

        $finalStudent = $this->upsertStudentProfile(
            user: $finalUser,
            nim: '2022IF0004',
            fullName: 'Raka Wijaya',
            nik: '3273020411040004',
            nisn: '0041000004',
            gender: Gender::Male,
            birthPlace: 'Bandung',
            birthDate: '2004-11-04',
            motherName: 'Endang Kusuma',
            phone: '081300001004',
            program: $programA,
            curriculum: $curriculumIf,
            entryPeriod: $periods['20222'],
            advisor: $lecturers['budi'],
            religion: $islamReligion,
            registrationType: $newRegType,
            regionSet: $this->resolveDefaultRegionHierarchy('3273020'), // Jawa Barat -> Kota Bandung -> Coblong
            financingCode: FeederFinancingCode::SelfFunded->value,
        );

        $finalUktInvoice = Invoice::query()->updateOrCreate(
            ['invoice_number' => 'INV-UAT-FINAL-UKT-20261'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'fee_type_id' => $uktFeeType->getKey(),
                'blocking_stage' => FeeBlockingStage::StudyPlan,
                'student_id' => $finalStudent->getKey(),
                'gross_amount' => 4000000.00,
                'discount_amount' => 0.00,
                'net_amount' => 4000000.00,
                'admin_fee' => 0.00,
                'total_payable' => 4000000.00,
                'due_date' => now()->subDays(10)->toDateString(),
                'status' => InvoiceStatus::Paid,
                'paid_at' => now()->subDays(12),
            ],
        );
        $this->upsertVerifiedPayment($finalUktInvoice, $superAdmin, 'PAY-UAT-FINAL-UKT-20261', 'Verified final-semester UKT payment.');

        if ($graduationFeeType !== null) {
            $finalGradInvoice = Invoice::query()->updateOrCreate(
                ['invoice_number' => 'INV-UAT-FINAL-GRAD-20261'],
                [
                    'academic_period_id' => $activePeriod->getKey(),
                    'fee_type_id' => $graduationFeeType->getKey(),
                    'blocking_stage' => FeeBlockingStage::Graduation,
                    'student_id' => $finalStudent->getKey(),
                    'gross_amount' => 1500000.00,
                    'discount_amount' => 0.00,
                    'net_amount' => 1500000.00,
                    'admin_fee' => 0.00,
                    'total_payable' => 1500000.00,
                    'due_date' => now()->subDays(5)->toDateString(),
                    'status' => InvoiceStatus::Paid,
                    'paid_at' => now()->subDays(7),
                ],
            );
            $this->upsertVerifiedPayment($finalGradInvoice, $superAdmin, 'PAY-UAT-FINAL-GRAD-20261', 'Verified Judicium and graduation fee payment.');
        }

        // Seed 8 semesters of approved, graded, locked StudyPlans totaling 147 SKS.
        $room101 = RefClassroom::query()->where('code', 'R101')->first();
        $scoreProfiles = [
            ['att' => 100, 'asg' => 90, 'mid' => 88, 'fin' => 92, 'num' => 91.20, 'letter' => 'A', 'point' => 4.00],
            ['att' => 95, 'asg' => 84, 'mid' => 82, 'fin' => 85, 'num' => 84.90, 'letter' => 'A-', 'point' => 3.75],
            ['att' => 92, 'asg' => 80, 'mid' => 78, 'fin' => 80, 'num' => 80.60, 'letter' => 'A-', 'point' => 3.75],
            ['att' => 90, 'asg' => 76, 'mid' => 75, 'fin' => 78, 'num' => 77.90, 'letter' => 'B+', 'point' => 3.50],
        ];
        $courseIndex = 0;

        foreach ($coursesAndClasses['semester_course_plan'] as $rawPeriodCode => $courseCodes) {
            $periodCode = (string) $rawPeriodCode;
            $period = $periods[$periodCode];
            $totalCredits = 0;

            foreach ($courseCodes as $code) {
                $totalCredits += (int) $coursesAndClasses['courses'][$code]->total_credits;
            }

            $plan = StudyPlan::query()->updateOrCreate(
                [
                    'student_id' => $finalStudent->getKey(),
                    'academic_period_id' => $period->getKey(),
                ],
                [
                    'max_credits_allowed' => 24,
                    'total_credits' => $totalCredits,
                    'status' => StudyPlanStatus::Approved,
                    'submitted_at' => $period->start_date?->copy()->addDays(2) ?? now()->subDays(15),
                    'approved_by' => $lecturers['budi']->user_id,
                    'approved_at' => $period->start_date?->copy()->addDays(3) ?? now()->subDays(14),
                ],
            );

            foreach ($courseCodes as $slot => $code) {
                $course = $coursesAndClasses['courses'][$code];
                $assignedLecturer = ($courseIndex % 2 === 0) ? $lecturers['budi'] : $lecturers['siti'];

                if ($periodCode === '20261' && isset($coursesAndClasses['active_classes'][$code])) {
                    $courseClass = $coursesAndClasses['active_classes'][$code];
                } else {
                    $day = DayOfWeek::from(($slot % 5) + 1);
                    $courseClass = $this->upsertCourseClassWithLecturer(
                        period: $period,
                        program: $programA,
                        course: $course,
                        className: 'A',
                        day: $day,
                        startTime: '08:00:00',
                        endTime: '10:30:00',
                        classroom: $room101,
                        lecturer: $assignedLecturer,
                    );
                }

                $profile = $code === 'IF499'
                    ? ['att' => 100, 'asg' => 92, 'mid' => 90, 'fin' => 94, 'num' => 93.00, 'letter' => 'A', 'point' => 4.00]
                    : $scoreProfiles[$courseIndex % count($scoreProfiles)];

                $this->upsertGradedStudyPlanItem(
                    studyPlan: $plan,
                    courseClass: $courseClass,
                    attendanceScore: $profile['att'],
                    assignmentScore: $profile['asg'],
                    midtermScore: $profile['mid'],
                    finalScore: $profile['fin'],
                    numericScore: $profile['num'],
                    gradeLetter: $profile['letter'],
                    gradePoint: $profile['point'],
                    locked: true,
                    lockedByUserId: $assignedLecturer->user_id,
                );

                // Seed 100% attendance and submitted EDOM on active 20261 classes so Exam Card PDF & KHS PDF work immediately.
                if ($periodCode === '20261') {
                    $this->seedClassMeetingsAndAttendance($courseClass, $assignedLecturer, [$finalStudent], 4);
                    $this->seedCompletedEvaluation($activePeriod, $finalStudent, $courseClass, $assignedLecturer);
                }

                $courseIndex++;
            }

            $gradeService->syncStudentActivity($finalStudent, $period);
        }

        // Seed passing Thesis (FinalProject) + verified supervision logs for student.final@siakad.test.
        /** @var FinalProject $finalProject */
        $finalProject = FinalProject::query()->updateOrCreate(
            [
                'student_id' => $finalStudent->getKey(),
                'academic_period_id' => $activePeriod->getKey(),
            ],
            [
                'title' => 'Designing a Resilient Microservices-Based Academic Information System Compliant with PDDikti Neo Feeder Standards',
                'abstract' => 'This undergraduate thesis designs and evaluates a config-driven modular monolith architecture for higher education academic governance, financial auto-blocking, and automated Neo Feeder synchronization.',
                'first_supervisor_id' => $lecturers['budi']->getKey(),
                'second_supervisor_id' => $lecturers['siti']->getKey(),
                'first_examiner_id' => $lecturers['siti']->getKey(),
                'second_examiner_id' => $lecturers['budi']->getKey(),
                'defense_date' => now()->subDays(4)->toDateString(),
                'final_score' => 90.00,
                'grade_letter' => 'A',
                'grade_point' => 4.00,
                'is_passing' => true,
                'status' => FinalProjectStatus::Passed,
                'approved_by' => $superAdmin->getKey(),
                'approved_at' => now()->subMonths(2),
            ],
        );

        FinalProjectLog::query()->updateOrCreate(
            [
                'final_project_id' => $finalProject->getKey(),
                'guidance_date' => now()->subDays(25)->toDateString(),
            ],
            [
                'lecturer_id' => $lecturers['budi']->getKey(),
                'notes' => 'Reviewed Chapters I-III, system architecture diagrams, and Neo Feeder entity mapping strategy.',
                'is_verified' => true,
                'verified_at' => now()->subDays(24),
            ],
        );

        FinalProjectLog::query()->updateOrCreate(
            [
                'final_project_id' => $finalProject->getKey(),
                'guidance_date' => now()->subDays(10)->toDateString(),
            ],
            [
                'lecturer_id' => $lecturers['siti']->getKey(),
                'notes' => 'Approved final manuscript, test suite verification results, and defense presentation slides.',
                'is_verified' => true,
                'verified_at' => now()->subDays(9),
            ],
        );

        // Seed idempotent per-semester status snapshots and sample study stop requests for demo students.
        $this->seedStudentSemesterStatusesAndStopRequests(
            unpaidStudent: $unpaidStudent,
            paidStudent: $paidStudent,
            kipkStudent: $kipkStudent,
            finalStudent: $finalStudent,
            periods: $periods,
            activePeriod: $activePeriod,
            lecturers: $lecturers,
            semesterCoursePlan: $coursesAndClasses['semester_course_plan'],
        );
    }

    /**
     * Idempotently populate initial StudentSemesterStatus rows and sample StudentStudyStopRequest rows.
     *
     * @param  array<string, AcademicPeriod>  $periods
     * @param  array{budi: Lecturer, siti: Lecturer}  $lecturers
     * @param  array<string, list<string>>  $semesterCoursePlan
     */
    private function seedStudentSemesterStatusesAndStopRequests(
        Student $unpaidStudent,
        Student $paidStudent,
        Student $kipkStudent,
        Student $finalStudent,
        array $periods,
        AcademicPeriod $activePeriod,
        array $lecturers,
        array $semesterCoursePlan,
    ): void {
        $recalculationService = app(StudentSemesterRecalculationService::class);

        // 1. Andi Pratama (2026IF0001): 20261, Smt 1, Aktif, 20 SKS + pending Cuti request
        StudentSemesterStatus::query()->updateOrCreate(
            [
                'student_id' => $unpaidStudent->getKey(),
                'ref_academic_period_id' => $activePeriod->getKey(),
            ],
            [
                'semester_number' => 1,
                'status_code' => StudentStatusCode::Active->value,
                'academic_advisor_id' => $lecturers['budi']->user_id,
                'semester_credits' => 20,
                'ips' => 0.00,
                'attempted_credits' => 20,
                'total_credits' => 20,
                'passed_credits' => 0,
                'total_ipk' => 0.00,
                'passed_ipk' => 0.00,
                'sk_number' => 'SK-AKTIF/20261/0001',
                'sk_date' => '2026-09-01',
                'notes' => $lecturers['budi']->display_name,
            ],
        );
        $recalculationService->recalculateForStudent($unpaidStudent);

        StudentStudyStopRequest::query()->updateOrCreate(
            [
                'student_id' => $unpaidStudent->getKey(),
                'ref_academic_period_id' => $activePeriod->getKey(),
                'request_type' => 'Cuti',
                'requested_at' => '2026-09-10',
            ],
            [
                'is_advisor_approved' => true,
                'is_dean_approved' => false,
                'reason' => 'Pengajuan cuti sementara karena kendala keluarga.',
            ],
        );

        // 2. Citra Lestari (2025IF0002): 20252 (Smt 1) & 20261 (Smt 2) recalculated from KRS grades + approved Cuti history
        foreach (['20252' => 1, '20261' => 2] as $periodCode => $smtNumber) {
            if (! isset($periods[$periodCode])) {
                continue;
            }

            StudentSemesterStatus::query()->updateOrCreate(
                [
                    'student_id' => $paidStudent->getKey(),
                    'ref_academic_period_id' => $periods[$periodCode]->getKey(),
                ],
                [
                    'semester_number' => $smtNumber,
                    'status_code' => StudentStatusCode::Active->value,
                    'academic_advisor_id' => $lecturers['budi']->user_id,
                    'notes' => $lecturers['budi']->display_name,
                ],
            );
        }
        $recalculationService->recalculateForStudent($paidStudent);

        StudentStudyStopRequest::query()->updateOrCreate(
            [
                'student_id' => $paidStudent->getKey(),
                'ref_academic_period_id' => $activePeriod->getKey(),
                'request_type' => 'Cuti',
                'requested_at' => '2026-08-15',
            ],
            [
                'is_advisor_approved' => true,
                'is_dean_approved' => true,
                'reason' => 'Riwayat pengajuan cuti akademik yang telah disetujui.',
            ],
        );

        // 3. Dewi Anggraini (2026IF0003): 20261, Smt 1, Aktif, 20 SKS
        StudentSemesterStatus::query()->updateOrCreate(
            [
                'student_id' => $kipkStudent->getKey(),
                'ref_academic_period_id' => $activePeriod->getKey(),
            ],
            [
                'semester_number' => 1,
                'status_code' => StudentStatusCode::Active->value,
                'academic_advisor_id' => $lecturers['siti']->user_id,
                'semester_credits' => 20,
                'ips' => 0.00,
                'attempted_credits' => 20,
                'total_credits' => 20,
                'passed_credits' => 0,
                'total_ipk' => 0.00,
                'passed_ipk' => 0.00,
                'notes' => $lecturers['siti']->display_name,
            ],
        );
        $recalculationService->recalculateForStudent($kipkStudent);

        // 4. Raka Wijaya (2022IF0004): 8 chronological semesters recalculated from 147 SKS graded KRS records
        $semesterIndex = 1;
        foreach (array_keys($semesterCoursePlan) as $rawPeriodCode) {
            $periodCode = (string) $rawPeriodCode;

            if (! isset($periods[$periodCode])) {
                continue;
            }

            StudentSemesterStatus::query()->updateOrCreate(
                [
                    'student_id' => $finalStudent->getKey(),
                    'ref_academic_period_id' => $periods[$periodCode]->getKey(),
                ],
                [
                    'semester_number' => $semesterIndex,
                    'status_code' => StudentStatusCode::Active->value,
                    'academic_advisor_id' => $lecturers['budi']->user_id,
                    'notes' => $lecturers['budi']->display_name,
                ],
            );

            $semesterIndex++;
        }
        $recalculationService->recalculateForStudent($finalStudent);
    }

    /**
     * Seed the 2 demo admission applicants (draft + ready for Generate NIM & Generate Student).
     */
    private function seedApplicants(User $admissionAdmin, StudyProgram $programA, ?StudyProgram $programB): void
    {
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $islamReligion = Religion::query()->where('feeder_code', '1')->first();
        $formFeeType = FeeType::query()->where('code', 'ADM_FORM')->firstOrFail();
        $reregFeeType = FeeType::query()->where('code', 'ADM_REREG')->firstOrFail();
        $regionBandung = $this->resolveDefaultRegionHierarchy('3273020'); // Jawa Barat -> Kota Bandung -> Coblong

        // 1. applicant.draft@siakad.test — Draft applicant with empty cascading regions to test /admission form.
        $draftUser = $this->upsertDemoUser(
            email: 'applicant.draft@siakad.test',
            username: 'applicant.draft',
            name: 'Fajar Nugroho (Draft)',
            role: UserRole::Applicant,
        );

        /** @var Applicant $draftApplicant */
        $draftApplicant = Applicant::query()->updateOrCreate(
            ['registration_number' => 'PMB-2026-UAT-0001'],
            [
                'user_id' => $draftUser->getKey(),
                'admission_wave_id' => $wave->getKey(),
                'admission_track_id' => $regularTrack->getKey(),
                'full_name' => 'Fajar Nugroho',
                'national_id_number' => '3174011806080011',
                'national_student_id' => '0082000011',
                'gender' => Gender::Male,
                'birth_place' => 'Jakarta',
                'birth_date' => '2008-06-18',
                'religion_id' => $islamReligion?->getKey(),
                'mother_name' => 'Wulan Sari',
                'phone' => '081400001001',
                'email' => 'applicant.draft@siakad.test',
                // Deliberately null so UAT tester exercises Province -> Regency -> District cascading ref_regions.
                'province_region_id' => null,
                'regency_region_id' => null,
                'district_region_id' => null,
                'feeder_region_id' => null,
                'village' => 'Kelurahan Menteng',
                'rt' => '003',
                'rw' => '005',
                'street_address' => 'Jl. Diponegoro No. 18',
                'postal_code' => '10310',
                'high_school_name' => 'SMA Negeri 1 Jakarta',
                'graduation_year' => 2026,
                'first_choice_program_id' => $programA->getKey(),
                'second_choice_program_id' => $programB?->getKey(),
                'status' => ApplicantStatus::Draft,
                'is_reregistered' => false,
            ],
        );

        Invoice::query()->updateOrCreate(
            ['invoice_number' => 'INV-UAT-ADM-DRAFT-FORM'],
            [
                'academic_period_id' => $wave->academic_period_id,
                'fee_type_id' => $formFeeType->getKey(),
                'blocking_stage' => FeeBlockingStage::AdmissionForm,
                'applicant_id' => $draftApplicant->getKey(),
                'gross_amount' => (float) $wave->registration_fee,
                'discount_amount' => 0.00,
                'net_amount' => (float) $wave->registration_fee,
                'admin_fee' => 0.00,
                'total_payable' => (float) $wave->registration_fee,
                'due_date' => now()->addDays(14)->toDateString(),
                'status' => InvoiceStatus::Unpaid,
                'paid_at' => null,
            ],
        );

        // 2. applicant.ready@siakad.test — Passed, verified documents, paid re-registration => ready in /admin for Generate NIM & Generate Student.
        $readyUser = $this->upsertDemoUser(
            email: 'applicant.ready@siakad.test',
            username: 'applicant.ready',
            name: 'Nadia Kusuma (Ready)',
            role: UserRole::Applicant,
        );

        /** @var Applicant $readyApplicant */
        $readyApplicant = Applicant::query()->updateOrCreate(
            ['registration_number' => 'PMB-2026-UAT-0002'],
            [
                'user_id' => $readyUser->getKey(),
                'admission_wave_id' => $wave->getKey(),
                'admission_track_id' => $regularTrack->getKey(),
                'full_name' => 'Nadia Kusuma',
                'national_id_number' => '3273052209080022',
                'national_student_id' => '0082000022',
                'gender' => Gender::Female,
                'birth_place' => 'Bandung',
                'birth_date' => '2008-09-22',
                'religion_id' => $islamReligion?->getKey(),
                'mother_name' => 'Lina Marlina',
                'phone' => '081400001002',
                'email' => 'applicant.ready@siakad.test',
                'province_region_id' => $regionBandung['province_id'],
                'regency_region_id' => $regionBandung['regency_id'],
                'district_region_id' => $regionBandung['district_id'],
                'feeder_region_id' => $regionBandung['feeder_region_id'],
                'village' => 'Kelurahan Dago',
                'rt' => '002',
                'rw' => '004',
                'street_address' => 'Jl. Ir. H. Juanda No. 112',
                'postal_code' => '40135',
                'high_school_name' => 'SMA Negeri 3 Bandung',
                'graduation_year' => 2026,
                'first_choice_program_id' => $programA->getKey(),
                'second_choice_program_id' => $programB?->getKey(),
                'accepted_program_id' => $programA->getKey(),
                'selection_score' => 89.50,
                'selection_notes' => 'Passed regular admission selection and completed re-registration.',
                'status' => ApplicantStatus::Passed,
                'submitted_at' => now()->subDays(10),
                'verified_at' => now()->subDays(8),
                'verified_by' => $admissionAdmin->getKey(),
                'passed_at' => now()->subDays(6),
                'is_reregistered' => true,
                'reregistered_at' => now()->subDays(2),
                'nim' => null,
                'nim_generated_at' => null,
                'student_id' => null,
                'enrolled_at' => null,
            ],
        );

        // Verify all required registration and re-registration documents for applicant.ready.
        $allDocTypes = DocumentType::query()->where('is_active', true)->get();

        foreach ($allDocTypes as $docType) {
            ApplicantDocument::query()->updateOrCreate(
                [
                    'applicant_id' => $readyApplicant->getKey(),
                    'document_type_id' => $docType->getKey(),
                ],
                [
                    'file_path' => sprintf('admission-documents/uat-%s.pdf', strtolower($docType->code)),
                    'original_file_name' => sprintf('uat-%s.pdf', strtolower($docType->code)),
                    'verification_status' => DocumentVerificationStatus::Verified,
                    'rejection_note' => null,
                    'verified_by' => $admissionAdmin->getKey(),
                    'verified_at' => now()->subDays(3),
                ],
            );
        }

        $readyFormInvoice = Invoice::query()->updateOrCreate(
            ['invoice_number' => 'INV-UAT-ADM-READY-FORM'],
            [
                'academic_period_id' => $wave->academic_period_id,
                'fee_type_id' => $formFeeType->getKey(),
                'blocking_stage' => FeeBlockingStage::AdmissionForm,
                'applicant_id' => $readyApplicant->getKey(),
                'gross_amount' => (float) $wave->registration_fee,
                'discount_amount' => 0.00,
                'net_amount' => (float) $wave->registration_fee,
                'admin_fee' => 0.00,
                'total_payable' => (float) $wave->registration_fee,
                'due_date' => now()->subDays(9)->toDateString(),
                'status' => InvoiceStatus::Paid,
                'paid_at' => now()->subDays(10),
            ],
        );
        $this->upsertVerifiedPayment($readyFormInvoice, $admissionAdmin, 'PAY-UAT-ADM-READY-FORM', 'Verified admission registration form fee.');

        $readyReregInvoice = Invoice::query()->updateOrCreate(
            ['invoice_number' => 'INV-UAT-ADM-READY-REREG'],
            [
                'academic_period_id' => $wave->academic_period_id,
                'fee_type_id' => $reregFeeType->getKey(),
                'blocking_stage' => FeeBlockingStage::Reregistration,
                'applicant_id' => $readyApplicant->getKey(),
                'gross_amount' => (float) $wave->reregistration_fee,
                'discount_amount' => 0.00,
                'net_amount' => (float) $wave->reregistration_fee,
                'admin_fee' => 0.00,
                'total_payable' => (float) $wave->reregistration_fee,
                'due_date' => now()->subDays(1)->toDateString(),
                'status' => InvoiceStatus::Paid,
                'paid_at' => now()->subDays(2),
            ],
        );
        $this->upsertVerifiedPayment($readyReregInvoice, $admissionAdmin, 'PAY-UAT-ADM-READY-REREG', 'Verified re-registration fee payment.');
    }

    /**
     * Idempotently upsert a demo User account with verified email, active flag, password, and single primary role.
     */
    private function upsertDemoUser(string $email, string $username, string $name, UserRole $role): User
    {
        $user = User::query()
            ->where('email', $email)
            ->orWhere('username', $username)
            ->first();

        if ($user === null) {
            $user = new User;
        }

        $user->forceFill([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make(self::DEMO_PASSWORD),
            'locale' => 'id',
            'is_active' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $user->syncRoles([$role->value]);

        return $user->refresh();
    }

    /**
     * Idempotently upsert an enrolled academic student master profile.
     *
     * @param  array{province_id: int|null, regency_id: int|null, district_id: int|null, feeder_region_id: string|null}  $regionSet
     */
    private function upsertStudentProfile(
        User $user,
        string $nim,
        string $fullName,
        string $nik,
        string $nisn,
        Gender $gender,
        string $birthPlace,
        string $birthDate,
        string $motherName,
        string $phone,
        StudyProgram $program,
        Curriculum $curriculum,
        AcademicPeriod $entryPeriod,
        Lecturer $advisor,
        ?Religion $religion,
        ?RegistrationType $registrationType,
        array $regionSet,
        string $financingCode,
    ): Student {
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->first();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->first();
        $almamaterSize = RefAlmamaterSize::query()->where('code', 'L')->first();
        $studentOccupation = RefOccupation::query()->where('code', '6')->first();
        $fatherOccupation = RefOccupation::query()->where('code', '15')->first();
        $motherOccupation = RefOccupation::query()->where('code', '2')->first();
        $guardianOccupation = RefOccupation::query()->where('code', '7')->first();
        $studentIncome = RefIncomeBracket::query()->where('code', '6')->first();
        $parentIncome = RefIncomeBracket::query()->where('code', '3')->first();
        $originSchool = RefSchool::query()->where('npsn', '20100216')->first() ?? RefSchool::query()->first();

        $cohortYear = preg_match('/^(\d{4})/', (string) $entryPeriod->code, $matches) === 1
            ? (int) $matches[1]
            : 2026;

        $isSenior = $cohortYear <= 2022;
        $isMid = $cohortYear === 2025;
        $currentSemester = $isSenior ? 8 : ($isMid ? 3 : 1);
        $totalCredits = $isSenior ? 147 : ($isMid ? 42 : 18);
        $gpa = $isSenior ? 3.82 : ($isMid ? 3.65 : 3.40);

        $schoolProvince = $originSchool !== null && filled($originSchool->province_id)
            ? Region::query()->where('feeder_region_id', $originSchool->province_id)->first()
            : null;
        $schoolRegency = $originSchool !== null && filled($originSchool->regency_id)
            ? Region::query()->where('feeder_region_id', $originSchool->regency_id)->first()
            : null;

        /** @var Student $student */
        $student = Student::query()->withoutUnitScope()->updateOrCreate(
            ['nim' => $nim],
            [
                'user_id' => $user->getKey(),
                'study_program_id' => $program->getKey(),
                'ref_study_program_id' => $program->getKey(),
                'curriculum_id' => $curriculum->getKey(),
                'entry_period_id' => $entryPeriod->getKey(),
                'entry_period_code' => $entryPeriod->code,
                'cohort_year' => $cohortYear,
                'curriculum_year' => '2026',
                'concentration' => 'Rekayasa Perangkat Lunak',
                'learning_system' => 'Reguler',
                'class_group' => 'A',
                'advisor_lecturer_id' => $advisor->getKey(),
                'full_name' => $fullName,
                'admission_track_id' => $regularTrack?->getKey(),
                'admission_wave_id' => $wave?->getKey(),
                'entry_date' => sprintf('%d-09-01', $cohortYear),
                'reregistration_date' => sprintf('%d-08-18', $cohortYear),
                'special_needs' => 'Tidak Ada',
                'status' => StudentStatus::Active,
                'status_code' => 'A',
                'is_biodata_valid' => true,
                'campus_name' => 'Kampus Utama',
                'current_semester' => $currentSemester,
                'total_credits' => $totalCredits,
                'gpa' => $gpa,
                'national_id_number' => $nik,
                'nik' => $nik,
                'national_student_id' => $nisn,
                'nisn' => $nisn,
                'gender' => $gender,
                'birth_place' => $birthPlace,
                'birth_date' => $birthDate,
                'religion_id' => $religion?->getKey(),
                'ref_religion_id' => $religion?->getKey(),
                'ethnicity' => 'Indonesia',
                'weight_kg' => $gender === Gender::Male ? 64.50 : 52.00,
                'height_cm' => $gender === Gender::Male ? 171.00 : 160.50,
                'blood_type' => 'O',
                'transportation' => 'Sepeda Motor',
                'phone' => $phone,
                'mobile_phone' => $phone,
                'phone_ownership' => 'Milik Sendiri',
                'email' => $user->email,
                'campus_email' => $user->email,
                'personal_email' => str_replace('@siakad.test', '@gmail.com', $user->email),
                'citizenship' => 'Indonesia',
                'family_card_number' => substr($nik, 0, 12).'9901',
                'marital_status' => 'Belum Menikah',
                'ref_almamater_size_id' => $almamaterSize?->getKey(),
                'ref_occupation_id' => $studentOccupation?->getKey(),
                'employer_name' => null,
                'ref_income_bracket_id' => $studentIncome?->getKey(),
                'bank_account_number' => '1400'.substr(preg_replace('/\D/', '', $nim) ?: '20260001', 0, 10),
                'bank_account_name' => $fullName,
                'bank_name' => 'Bank Mandiri',
                'province_region_id' => $regionSet['province_id'],
                'regency_region_id' => $regionSet['regency_id'],
                'district_region_id' => $regionSet['district_id'],
                'feeder_region_id' => $regionSet['feeder_region_id'],
                'village' => 'Kelurahan Kampus',
                'rt' => '001',
                'rw' => '002',
                'street_address' => 'Jl. Pendidikan Tinggi No. 10',
                'postal_code' => '10110',
                'ktp_address' => 'Jl. Pendidikan Tinggi No. 10',
                'ktp_rt' => '001',
                'ktp_rw' => '002',
                'ktp_hamlet' => 'Dusun Krajan',
                'ktp_village' => 'Kelurahan Kampus',
                'ktp_province_id' => $regionSet['province_id'],
                'ktp_regency_id' => $regionSet['regency_id'],
                'ktp_district_id' => $regionSet['district_id'],
                'ktp_postal_code' => '10110',
                'domicile_same_as_ktp' => true,
                'residence_status' => 'Bersama Orang Tua',
                'father_name' => 'Hendra '.$fullName,
                'father_nik' => substr($nik, 0, 12).'0011',
                'father_birth_date' => '1976-04-12',
                'father_life_status' => 'Hidup',
                'father_kinship_status' => 'Kandung',
                'father_education_level' => 'S1',
                'father_ref_occupation_id' => $fatherOccupation?->getKey(),
                'father_ref_income_bracket_id' => $parentIncome?->getKey(),
                'father_address' => 'Jl. Pendidikan Tinggi No. 10',
                'father_phone' => '081200090001',
                'father_email' => 'ayah.'.strtolower($nim).'@example.test',
                'father_can_login' => false,
                'mother_name' => $motherName,
                'mother_nik' => substr($nik, 0, 12).'0012',
                'mother_birth_date' => '1979-08-24',
                'mother_life_status' => 'Hidup',
                'mother_kinship_status' => 'Kandung',
                'mother_education_level' => 'SMA',
                'mother_ref_occupation_id' => $motherOccupation?->getKey(),
                'mother_ref_income_bracket_id' => $studentIncome?->getKey(),
                'mother_address' => 'Jl. Pendidikan Tinggi No. 10',
                'mother_phone' => '081200090002',
                'mother_email' => 'ibu.'.strtolower($nim).'@example.test',
                'mother_can_login' => false,
                'guardian_name' => 'Slamet Riyadi',
                'guardian_nik' => substr($nik, 0, 12).'0013',
                'guardian_birth_date' => '1972-02-10',
                'guardian_life_status' => 'Hidup',
                'guardian_kinship_status' => 'Kandung',
                'guardian_education_level' => 'S1',
                'guardian_occupation_id' => $guardianOccupation?->getKey(),
                'guardian_income_bracket_id' => $parentIncome?->getKey(),
                'guardian_address' => 'Jl. Pendidikan Tinggi No. 12',
                'guardian_phone' => '081200090003',
                'guardian_email' => 'wali.'.strtolower($nim).'@example.test',
                'guardian_can_login' => false,
                'origin_education_level' => 'SMA',
                'school_province_id' => $schoolProvince?->getKey() ?? $regionSet['province_id'],
                'school_regency_id' => $schoolRegency?->getKey() ?? $regionSet['regency_id'],
                'ref_school_id' => $originSchool?->getKey(),
                'school_address' => $originSchool?->address ?? 'Jl. Budi Utomo No. 7, Jakarta Pusat',
                'school_phone' => $originSchool?->phone ?? '(021) 3865001',
                'diploma_number' => 'DN-Ma/13/'.substr($nisn, -6),
                'registration_type_id' => $registrationType?->getKey(),
                'ref_registration_type_id' => $registrationType?->getKey(),
                'feeder_financing_code' => $financingCode,
            ],
        );

        return $student;
    }

    /**
     * Idempotently create a course class section and attach its primary teaching lecturer.
     */
    private function upsertCourseClassWithLecturer(
        AcademicPeriod $period,
        StudyProgram $program,
        Course $course,
        string $className,
        DayOfWeek $day,
        string $startTime,
        string $endTime,
        ?RefClassroom $classroom,
        Lecturer $lecturer,
    ): CourseClass {
        /** @var CourseClass $courseClass */
        $courseClass = CourseClass::query()->withoutUnitScope()->updateOrCreate(
            [
                'academic_period_id' => $period->getKey(),
                'course_id' => $course->getKey(),
                'name' => $className,
            ],
            [
                'study_program_id' => $program->getKey(),
                'ref_classroom_id' => $classroom?->getKey(),
                'capacity' => 40,
                'day_of_week' => $day,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'is_active' => true,
            ],
        );

        ClassLecturer::query()->updateOrCreate(
            [
                'course_class_id' => $courseClass->getKey(),
                'lecturer_id' => $lecturer->getKey(),
            ],
            [
                'is_primary' => true,
                'credit_allocation' => (float) $course->total_credits,
                'planned_meetings' => 16,
                'actual_meetings' => 4,
            ],
        );

        return $courseClass;
    }

    /**
     * Idempotently upsert a graded StudyPlanItem record.
     */
    private function upsertGradedStudyPlanItem(
        StudyPlan $studyPlan,
        CourseClass $courseClass,
        float $attendanceScore,
        float $assignmentScore,
        float $midtermScore,
        float $finalScore,
        float $numericScore,
        string $gradeLetter,
        float $gradePoint,
        bool $locked,
        ?int $lockedByUserId,
    ): StudyPlanItem {
        $courseClass->loadMissing('course');

        /** @var StudyPlanItem $item */
        $item = StudyPlanItem::query()->updateOrCreate(
            [
                'study_plan_id' => $studyPlan->getKey(),
                'course_class_id' => $courseClass->getKey(),
            ],
            [
                'course_id' => $courseClass->course_id,
                'credits' => (int) ($courseClass->course?->total_credits ?? 3),
                'attendance_score' => $attendanceScore,
                'assignment_score' => $assignmentScore,
                'midterm_score' => $midtermScore,
                'final_score' => $finalScore,
                'numeric_score' => $numericScore,
                'grade_letter' => $gradeLetter,
                'grade_point' => $gradePoint,
                'is_passing' => $gradePoint >= 2.00,
                'is_grade_locked' => $locked,
                'grade_locked_at' => $locked ? now()->subDays(2) : null,
                'grade_locked_by' => $locked ? $lockedByUserId : null,
            ],
        );

        return $item;
    }

    /**
     * Idempotently seed class meetings (BAP) and Present attendances so Exam Card eligibility (>= 75%) passes.
     *
     * @param  list<Student>  $students
     */
    private function seedClassMeetingsAndAttendance(
        CourseClass $courseClass,
        Lecturer $lecturer,
        array $students,
        int $meetingCount = 4,
    ): void {
        for ($i = 1; $i <= $meetingCount; $i++) {
            /** @var ClassMeeting $meeting */
            $meeting = ClassMeeting::query()->updateOrCreate(
                [
                    'course_class_id' => $courseClass->getKey(),
                    'meeting_number' => $i,
                ],
                [
                    'lecturer_id' => $lecturer->getKey(),
                    'meeting_date' => now()->subWeeks($meetingCount - $i + 1)->toDateString(),
                    'topic' => sprintf('Session %d — Core Concepts & Guided Practice', $i),
                    'notes' => 'Delivered lecture materials and verified attendance.',
                ],
            );

            foreach ($students as $student) {
                Attendance::query()->updateOrCreate(
                    [
                        'class_meeting_id' => $meeting->getKey(),
                        'student_id' => $student->getKey(),
                    ],
                    [
                        'status' => AttendanceStatus::Present,
                        'notes' => null,
                    ],
                );
            }
        }
    }

    /**
     * Idempotently seed a completed EDOM EvaluationResponse for a student and class.
     */
    private function seedCompletedEvaluation(
        AcademicPeriod $period,
        Student $student,
        CourseClass $courseClass,
        Lecturer $lecturer,
    ): void {
        $questions = EvaluationQuestion::query()->activeOrdered()->get();
        $answers = [];

        foreach ($questions as $question) {
            $answers[$question->getKey()] = 5;
        }

        EvaluationResponse::query()->updateOrCreate(
            [
                'academic_period_id' => $period->getKey(),
                'student_id' => $student->getKey(),
                'course_class_id' => $courseClass->getKey(),
            ],
            [
                'lecturer_id' => $lecturer->getKey(),
                'answers' => $answers,
                'average_score' => 5.00,
                'comment' => 'Clear explanations and structured practical guidance.',
                'submitted_at' => now()->subDays(1),
            ],
        );
    }

    /**
     * Idempotently create a verified manual-transfer payment record for a paid invoice.
     */
    private function upsertVerifiedPayment(Invoice $invoice, User $verifier, string $orderRef, string $notes): void
    {
        Payment::query()->updateOrCreate(
            ['midtrans_order_id' => $orderRef],
            [
                'invoice_id' => $invoice->getKey(),
                'payment_method' => PaymentMethod::ManualTransfer,
                'amount_paid' => (float) $invoice->net_amount,
                'admin_fee_paid' => (float) $invoice->admin_fee,
                'proof_file_path' => sprintf('payment-proofs/%s.pdf', strtolower($orderRef)),
                'status' => PaymentStatus::Verified,
                'verified_by' => $verifier->getKey(),
                'verified_at' => $invoice->paid_at ?? now(),
                'notes' => $notes,
            ],
        );
    }

    /**
     * Resolve province, regency, district IDs and feeder_region_id from a district feeder code.
     *
     * @return array{province_id: int|null, regency_id: int|null, district_id: int|null, feeder_region_id: string|null}
     */
    private function resolveDefaultRegionHierarchy(string $districtFeederCode): array
    {
        $district = Region::query()
            ->with('parent.parent')
            ->where('feeder_region_id', $districtFeederCode)
            ->first();

        return [
            'province_id' => $district?->parent?->parent?->getKey(),
            'regency_id' => $district?->parent?->getKey(),
            'district_id' => $district?->getKey(),
            'feeder_region_id' => $district?->feeder_region_id,
        ];
    }

    /**
     * Print a formatted summary table of all UAT demo credentials in the Artisan console.
     */
    private function printCredentialsSummary(StudyProgram $programA): void
    {
        if ($this->command === null) {
            return;
        }

        $this->command->newLine();
        $this->command->info('UAT Demo Accounts Ready (Password for all accounts: '.self::DEMO_PASSWORD.')');
        $this->command->table(
            ['Panel', 'Email', 'Username', 'Password', 'Role / Scope', 'UAT Scenario'],
            [
                ['/admin', 'superadmin@siakad.test', 'superadmin', self::DEMO_PASSWORD, 'super_admin (Full)', 'System governance, Impersonate, Settings, Master Refs'],
                ['/academic', 'academic.ti@siakad.test', 'academic.ti', self::DEMO_PASSWORD, 'academic_admin ('.$programA->code.' only)', 'Unit-scope isolation: sees IF only, hidden SI'],
                ['/admission', 'admission@siakad.test', 'admission.admin', self::DEMO_PASSWORD, 'admission_admin (All)', 'Verify applicants, Generate NIM & Generate Student'],
                ['/finance', 'finance@siakad.test', 'finance.admin', self::DEMO_PASSWORD, 'finance_admin (All)', 'Invoices, Split Installment, Manual Proof Approval'],
                ['/academic', 'budi.santoso@siakad.test', '0101018501', self::DEMO_PASSWORD, 'lecturer (PA + IF)', 'PA Advising, BAP/Attendance, Grid Grading, Thesis Supv'],
                ['/academic', 'siti.rahmawati@siakad.test', '0102028602', self::DEMO_PASSWORD, 'lecturer (PA + SI/IF)', 'PA for KIP-K, Active IF/SI Classes, Thesis Exam'],
                ['/student', 'student.unpaid@siakad.test', '2026IF0001', self::DEMO_PASSWORD, 'student (Regular)', 'Unpaid UKT => Blocked from KRS, Billing UAT'],
                ['/student', 'student.paid@siakad.test', '2025IF0002', self::DEMO_PASSWORD, 'student (Regular)', 'Paid UKT, Approved KRS, EDOM => KHS Unlock & PDF'],
                ['/student', 'student.kipk@siakad.test', '2026IF0003', self::DEMO_PASSWORD, 'student (KIP-K, id=3)', 'Waived UKT, id_pembiayaan=3, Draft KRS ready'],
                ['/student', 'student.final@siakad.test', '2022IF0004', self::DEMO_PASSWORD, 'student (Final)', '147 SKS, Passed Thesis, Judicium & All 4 PDFs'],
                ['/spmbfront', 'applicant.draft@siakad.test', 'applicant.draft', self::DEMO_PASSWORD, 'applicant (Draft)', 'Cascading ref_regions & Registration Form UAT'],
                ['/spmbfront', 'applicant.ready@siakad.test', 'applicant.ready', self::DEMO_PASSWORD, 'applicant (Passed)', 'Verified docs + Paid Rereg => Ready for NIM/Enroll'],
            ],
        );
    }
}
