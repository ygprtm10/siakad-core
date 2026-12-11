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
                'degree_level' => 'S1',
                'short_summary' => 'Open admission pathway for high school graduates with fast online verification.',
                'default_scholarship_id' => null,
                'is_fee_waived' => false,
                'form_fee_override' => null,
                'brochure_url' => 'https://siakad.test/brochure/s1-regular-2026.pdf',
                'description' => 'Standard undergraduate admission track with online document review and rapid decision turnaround.',
            ],
            [
                'code' => 'SCHOLARSHIP',
                'name' => 'Institutional Scholarship Track',
                'type' => AdmissionTrackType::Scholarship,
                'degree_level' => 'S1',
                'short_summary' => 'Merit-based 50% scholarship pathway for top academic and non-academic achievers.',
                'default_scholarship_id' => $meritScholarship?->getKey(),
                'is_fee_waived' => false,
                'form_fee_override' => null,
                'brochure_url' => 'https://siakad.test/brochure/s1-scholarship-2026.pdf',
                'description' => 'Merit-based scholarship track with 50% discount on admission and semester tuition fees.',
            ],
            [
                'code' => 'KIPK',
                'name' => 'KIP-Kuliah Track',
                'type' => AdmissionTrackType::KipK,
                'degree_level' => 'S1',
                'short_summary' => '100% free registration and full tuition coverage under the national KIP-Kuliah program.',
                'default_scholarship_id' => $kipkScholarship?->getKey(),
                'is_fee_waived' => true,
                'form_fee_override' => 0.00,
                'brochure_url' => 'https://siakad.test/brochure/s1-kipk-2026.pdf',
                'description' => 'Government KIP-K track with 100% automatic fee waiver for eligible prospective students.',
            ],
            [
                'code' => 'POSTGRAD_REGULAR',
                'name' => 'Postgraduate Regular Track',
                'type' => AdmissionTrackType::Regular,
                'degree_level' => 'S2',
                'short_summary' => 'Flexible hybrid Master admission for professionals, researchers, and fresh S1 graduates.',
                'default_scholarship_id' => null,
                'is_fee_waived' => false,
                'form_fee_override' => 350000.00,
                'brochure_url' => 'https://siakad.test/brochure/s2-postgraduate-2026.pdf',
                'description' => 'Master degree admission track featuring executive evening and weekend schedules.',
            ],
        ];

        foreach ($tracks as $track) {
            AdmissionTrack::query()->updateOrCreate(
                ['code' => $track['code']],
                [
                    'name' => $track['name'],
                    'type' => $track['type'],
                    'degree_level' => $track['degree_level'],
                    'short_summary' => $track['short_summary'],
                    'default_scholarship_id' => $track['default_scholarship_id'],
                    'registration_type_id' => $newStudentRegType?->getKey(),
                    'is_fee_waived' => $track['is_fee_waived'],
                    'form_fee_override' => $track['form_fee_override'],
                    'brochure_url' => $track['brochure_url'],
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
                'name' => 'Wave 1 — Undergraduate 2026/2027',
                'wave_number' => 1,
                'degree_level' => 'S1',
                'short_summary' => 'Early undergraduate intake with Regular, Institutional Scholarship (50%), and free KIP-Kuliah pathways.',
                'brochure_url' => 'https://siakad.test/brochure/pmb-s1-2026-wave1.pdf',
                'start_date' => '2026-01-01',
                'end_date' => '2026-08-31',
                'registration_fee' => 250000.00,
                'reregistration_fee' => 1500000.00,
                'nim_prefix' => '{YYYY}{PROGRAM_CODE}',
                'nim_sequence_length' => 4,
                'is_active' => true,
            ],
        );

        AdmissionWave::query()->updateOrCreate(
            ['code' => 'WAVE-2026-S2-1'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'name' => 'Wave 1 — Postgraduate 2026/2027',
                'wave_number' => 2,
                'degree_level' => 'S2',
                'short_summary' => 'Master degree intake tailored for working professionals and academic researchers with hybrid classes.',
                'brochure_url' => 'https://siakad.test/brochure/pmb-s2-2026-wave1.pdf',
                'start_date' => '2026-02-01',
                'end_date' => '2026-08-31',
                'registration_fee' => 350000.00,
                'reregistration_fee' => 2000000.00,
                'nim_prefix' => '{YYYY}{PROGRAM_CODE}',
                'nim_sequence_length' => 4,
                'is_active' => true,
            ],
        );

        $studyPrograms = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->get();

        foreach ($studyPrograms as $program) {
            $requiredCredits = $program->degree_level === 'S2' ? 36 : 144;
            $mandatoryCredits = $program->degree_level === 'S2' ? 27 : 120;
            $electiveCredits = $program->degree_level === 'S2' ? 9 : 24;

            $curriculum = Curriculum::query()->withoutUnitScope()->updateOrCreate(
                ['code' => sprintf('CUR-%s-2026', $program->code)],
                [
                    'study_program_id' => $program->getKey(),
                    'academic_period_id' => $activePeriod->getKey(),
                    'name' => sprintf('%s Curriculum 2026', $program->name),
                    'total_credits_required' => $requiredCredits,
                    'mandatory_credits' => $mandatoryCredits,
                    'elective_credits' => $electiveCredits,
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
