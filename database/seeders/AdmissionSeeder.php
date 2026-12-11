<?php

namespace Database\Seeders;

use App\Enums\AdmissionDocumentStage;
use App\Enums\AdmissionTrackType;
use App\Enums\DiscountType;
use App\Enums\FeeBlockingStage;
use App\Models\Academic\Curriculum;
use App\Models\Academic\StudyProgramSetting;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\DocumentType;
use App\Models\Finance\FeeType;
use App\Models\Finance\Scholarship;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds Stage 2 admission waves, tracks, document types, fee types, scholarships, and default curriculums.
 */
class AdmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedFeeTypes();
        $this->seedScholarships();
        $this->seedTracks();
        $this->seedDocumentTypes();
        $this->seedWavesAndCurriculums();
    }

    /**
     * Seed baseline finance fee types used during Admission.
     */
    private function seedFeeTypes(): void
    {
        $feeTypes = [
            [
                'code' => 'ADM_FORM',
                'name' => 'Admission Registration Form Fee',
                'blocking_stage' => FeeBlockingStage::AdmissionForm,
            ],
            [
                'code' => 'ADM_REREG',
                'name' => 'Admission Re-Registration Fee',
                'blocking_stage' => FeeBlockingStage::Reregistration,
            ],
        ];

        foreach ($feeTypes as $feeType) {
            FeeType::query()->updateOrCreate(
                ['code' => $feeType['code']],
                [
                    'name' => $feeType['name'],
                    'blocking_stage' => $feeType['blocking_stage'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed structured scholarships and KIP-K schemes aligned with Neo Feeder financing codes.
     */
    private function seedScholarships(): void
    {
        $scholarships = [
            [
                'code' => 'MERIT_50',
                'name' => 'Merit Scholarship 50%',
                'discount_type' => DiscountType::Percentage,
                'discount_value' => 50.00,
                'feeder_financing_code' => '2',
            ],
            [
                'code' => 'KIPK_100',
                'name' => 'KIP-Kuliah (Full Waiver)',
                'discount_type' => DiscountType::Percentage,
                'discount_value' => 100.00,
                'feeder_financing_code' => '3',
            ],
        ];

        foreach ($scholarships as $scholarship) {
            Scholarship::query()->updateOrCreate(
                ['code' => $scholarship['code']],
                [
                    'name' => $scholarship['name'],
                    'discount_type' => $scholarship['discount_type'],
                    'discount_value' => $scholarship['discount_value'],
                    'feeder_financing_code' => $scholarship['feeder_financing_code'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed admission tracks: Regular, Scholarship, and KIP-K.
     */
    private function seedTracks(): void
    {
        $newStudentRegType = RegistrationType::query()->where('feeder_code', '1')->first();
        $meritScholarship = Scholarship::query()->where('code', 'MERIT_50')->first();
        $kipkScholarship = Scholarship::query()->where('code', 'KIPK_100')->first();

        $tracks = [
            [
                'code' => 'REGULAR',
                'name' => 'Regular Track',
                'type' => AdmissionTrackType::Regular,
                'default_scholarship_id' => null,
                'is_fee_waived' => false,
                'description' => 'Standard undergraduate admission track.',
            ],
            [
                'code' => 'SCHOLARSHIP',
                'name' => 'Institutional Scholarship Track',
                'type' => AdmissionTrackType::Scholarship,
                'default_scholarship_id' => $meritScholarship?->getKey(),
                'is_fee_waived' => false,
                'description' => 'Merit-based scholarship track with partial tuition and re-registration discount.',
            ],
            [
                'code' => 'KIPK',
                'name' => 'KIP-Kuliah Track',
                'type' => AdmissionTrackType::KipK,
                'default_scholarship_id' => $kipkScholarship?->getKey(),
                'is_fee_waived' => true,
                'description' => 'Government KIP-K track with 100% fee waiver.',
            ],
        ];

        foreach ($tracks as $track) {
            AdmissionTrack::query()->updateOrCreate(
                ['code' => $track['code']],
                [
                    'name' => $track['name'],
                    'type' => $track['type'],
                    'default_scholarship_id' => $track['default_scholarship_id'],
                    'registration_type_id' => $newStudentRegType?->getKey(),
                    'is_fee_waived' => $track['is_fee_waived'],
                    'description' => $track['description'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed required registration and re-registration document types.
     */
    private function seedDocumentTypes(): void
    {
        $documentTypes = [
            [
                'code' => 'ID_CARD',
                'name' => 'National ID Card (KTP)',
                'stage' => AdmissionDocumentStage::Registration,
                'is_required' => true,
            ],
            [
                'code' => 'FAMILY_CARD',
                'name' => 'Family Card (KK)',
                'stage' => AdmissionDocumentStage::Registration,
                'is_required' => true,
            ],
            [
                'code' => 'DIPLOMA',
                'name' => 'High School Diploma / Graduation Certificate',
                'stage' => AdmissionDocumentStage::Reregistration,
                'is_required' => true,
            ],
            [
                'code' => 'STATEMENT_LETTER',
                'name' => 'Signed Student Integrity Statement Letter',
                'stage' => AdmissionDocumentStage::Reregistration,
                'is_required' => true,
            ],
        ];

        foreach ($documentTypes as $type) {
            DocumentType::query()->updateOrCreate(
                ['code' => $type['code']],
                [
                    'name' => $type['name'],
                    'stage' => $type['stage'],
                    'is_required' => $type['is_required'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed default admission waves and default study program curriculums for the active period.
     */
    private function seedWavesAndCurriculums(): void
    {
        $activePeriod = AcademicPeriod::query()->active()->first()
            ?? AcademicPeriod::query()->latest('code')->first();

        if ($activePeriod === null) {
            return;
        }

        AdmissionWave::query()->updateOrCreate(
            ['code' => 'WAVE-2026-1'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'name' => 'Wave 1 — 2026/2027',
                'wave_number' => 1,
                'start_date' => '2026-01-01',
                'end_date' => '2026-05-31',
                'registration_fee' => 250000.00,
                'reregistration_fee' => 1500000.00,
                'nim_prefix' => '{YYYY}{PROGRAM_CODE}',
                'nim_sequence_length' => 4,
                'is_active' => true,
            ],
        );

        $studyPrograms = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->get();

        foreach ($studyPrograms as $program) {
            $curriculum = Curriculum::query()->withoutUnitScope()->updateOrCreate(
                ['code' => sprintf('CUR-%s-2026', $program->code)],
                [
                    'study_program_id' => $program->getKey(),
                    'academic_period_id' => $activePeriod->getKey(),
                    'name' => sprintf('%s Curriculum 2026', $program->name),
                    'total_credits_required' => 144,
                    'mandatory_credits' => 120,
                    'elective_credits' => 24,
                    'is_active' => true,
                ],
            );

            StudyProgramSetting::query()->withoutUnitScope()->updateOrCreate(
                [
                    'study_program_id' => $program->getKey(),
                    'academic_period_id' => $activePeriod->getKey(),
                ],
                [
                    'default_new_student_curriculum_id' => $curriculum->getKey(),
                ],
            );
        }
    }
}
