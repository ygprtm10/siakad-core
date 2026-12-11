<?php

namespace Database\Seeders;

use App\Enums\DiscountType;
use App\Enums\FeeBlockingStage;
use App\Enums\FeederFinancingCode;
use App\Models\Finance\FeeSchedule;
use App\Models\Finance\FeeType;
use App\Models\Finance\Scholarship;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds Stage 3 student finance fee types, scholarships, and baseline cohort tariff schedules.
 */
class FinanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedFeeTypes();
        $this->seedScholarships();
        $this->seedFeeSchedules();
    }

    /**
     * Seed student academic fee types (UKT/SPP, Midterm/Final Exam, Graduation).
     */
    private function seedFeeTypes(): void
    {
        $feeTypes = [
            [
                'code' => 'UKT',
                'name' => 'Semester Tuition Fee (UKT/SPP)',
                'blocking_stage' => FeeBlockingStage::StudyPlan,
            ],
            [
                'code' => 'MIDTERM_EXAM',
                'name' => 'Midterm Examination Fee',
                'blocking_stage' => FeeBlockingStage::MidtermExam,
            ],
            [
                'code' => 'FINAL_EXAM',
                'name' => 'Final Examination Fee',
                'blocking_stage' => FeeBlockingStage::FinalExam,
            ],
            [
                'code' => 'GRADUATION',
                'name' => 'Graduation & Yudisium Fee',
                'blocking_stage' => FeeBlockingStage::Graduation,
            ],
        ];

        foreach ($feeTypes as $item) {
            FeeType::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'blocking_stage' => $item['blocking_stage'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed additional fixed-discount scholarship alongside Stage 2 Merit 50% and KIP-K 100% schemes.
     */
    private function seedScholarships(): void
    {
        Scholarship::query()->updateOrCreate(
            ['code' => 'FOUNDATION_1M'],
            [
                'name' => 'Foundation Fixed Grant (IDR 1,000,000)',
                'discount_type' => DiscountType::Fixed,
                'discount_value' => 1000000.00,
                'feeder_financing_code' => FeederFinancingCode::PartialScholarship->value,
                'is_active' => true,
            ],
        );
    }

    /**
     * Seed baseline cohort UKT/SPP tariff schedules for all active study programs.
     */
    private function seedFeeSchedules(): void
    {
        $uktFeeType = FeeType::query()->where('code', 'UKT')->first();
        $finalExamFeeType = FeeType::query()->where('code', 'FINAL_EXAM')->first();
        $activePeriod = AcademicPeriod::query()->active()->first()
            ?? AcademicPeriod::query()->latest('code')->first();

        if ($uktFeeType === null || $activePeriod === null) {
            return;
        }

        $cohortYear = preg_match('/^(\d{4})/', (string) $activePeriod->code, $matches) === 1
            ? (int) $matches[1]
            : (int) now()->format('Y');

        $studyPrograms = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->get();

        foreach ($studyPrograms as $program) {
            FeeSchedule::query()->updateOrCreate(
                [
                    'fee_type_id' => $uktFeeType->getKey(),
                    'study_program_id' => $program->getKey(),
                    'cohort_year' => $cohortYear,
                    'academic_period_id' => null,
                ],
                [
                    'amount' => 4000000.00,
                    'is_active' => true,
                    'notes' => 'Default cohort semester tuition tariff.',
                ],
            );

            if ($finalExamFeeType !== null) {
                FeeSchedule::query()->updateOrCreate(
                    [
                        'fee_type_id' => $finalExamFeeType->getKey(),
                        'study_program_id' => $program->getKey(),
                        'cohort_year' => $cohortYear,
                        'academic_period_id' => $activePeriod->getKey(),
                    ],
                    [
                        'amount' => 500000.00,
                        'is_active' => true,
                        'notes' => 'Default active period final exam fee.',
                    ],
                );
            }
        }
    }
}
