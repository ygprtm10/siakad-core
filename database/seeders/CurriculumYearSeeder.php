<?php

namespace Database\Seeders;

use App\Models\Academic\CurriculumLevelCreditLimit;
use App\Models\Academic\CurriculumLevelGradeScale;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefRequiredElectiveGroup;
use App\Models\Reference\RefUniversityEducationLevel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently seeds master Curriculum Years (ref_curriculum_years, 2017..2026) and
 * baseline sample Mandatory Elective Course Groups (ref_required_elective_groups),
 * while keeping curriculum_mandatory_elective_groups empty initially so Set Grup MK Wajib Pilihan
 * opens cleanly with "Data kosong" ready for interactive assignment.
 */
class CurriculumYearSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Schema::hasTable('ref_curriculum_years')) {
            $periodByCode = [];
            $periodByName = [];

            if (Schema::hasTable('ref_academic_periods')) {
                AcademicPeriod::query()
                    ->get(['id', 'code', 'name'])
                    ->each(static function (AcademicPeriod $period) use (&$periodByCode, &$periodByName): void {
                        $periodByCode[trim((string) $period->code)] = (int) $period->getKey();
                        $periodByName[mb_strtolower(trim((string) $period->name))] = (int) $period->getKey();
                    });
            }

            $rows = [
                [
                    'year' => '2026',
                    'start_date' => '2026-09-01',
                    'end_date' => '2027-02-28',
                    'period_code' => '20261',
                    'period_name' => '2026 Ganjil',
                    'description' => 'Kurikulum OBE',
                ],
                [
                    'year' => '2025',
                    'start_date' => '2025-09-15',
                    'end_date' => '2026-01-24',
                    'period_code' => '20251',
                    'period_name' => '2025 Ganjil',
                    'description' => '2025',
                ],
                [
                    'year' => '2024',
                    'start_date' => '2024-09-02',
                    'end_date' => '2025-07-31',
                    'period_code' => '20241',
                    'period_name' => '2024 Ganjil',
                    'description' => '2024',
                ],
                [
                    'year' => '2023',
                    'start_date' => '2023-09-18',
                    'end_date' => '2024-07-06',
                    'period_code' => '20231',
                    'period_name' => '2023 Ganjil',
                    'description' => '2023',
                ],
                [
                    'year' => '2022',
                    'start_date' => '2022-09-26',
                    'end_date' => '2023-01-31',
                    'period_code' => '20221',
                    'period_name' => '2022 Ganjil',
                    'description' => '2022',
                ],
                [
                    'year' => '2021',
                    'start_date' => null,
                    'end_date' => null,
                    'period_code' => null,
                    'period_name' => null,
                    'description' => '2021',
                ],
                [
                    'year' => '2020',
                    'start_date' => null,
                    'end_date' => null,
                    'period_code' => null,
                    'period_name' => null,
                    'description' => '2020',
                ],
                [
                    'year' => '2019',
                    'start_date' => null,
                    'end_date' => null,
                    'period_code' => null,
                    'period_name' => null,
                    'description' => '2019',
                ],
                [
                    'year' => '2018',
                    'start_date' => '2018-07-01',
                    'end_date' => '2020-07-01',
                    'period_code' => null,
                    'period_name' => null,
                    'description' => '2018',
                ],
                [
                    'year' => '2017',
                    'start_date' => null,
                    'end_date' => null,
                    'period_code' => null,
                    'period_name' => null,
                    'description' => '2017',
                ],
            ];

            foreach ($rows as $row) {
                $effectivePeriodId = null;

                if ($row['period_code'] !== null && isset($periodByCode[$row['period_code']])) {
                    $effectivePeriodId = $periodByCode[$row['period_code']];
                } elseif ($row['period_name'] !== null && isset($periodByName[mb_strtolower($row['period_name'])])) {
                    $effectivePeriodId = $periodByName[mb_strtolower($row['period_name'])];
                }

                RefCurriculumYear::query()->updateOrCreate(
                    ['year' => $row['year']],
                    [
                        'start_date' => $row['start_date'],
                        'end_date' => $row['end_date'],
                        'effective_academic_period_id' => $effectivePeriodId,
                        'description' => $row['description'],
                    ],
                );
            }
        }

        if (Schema::hasTable('ref_required_elective_groups')) {
            $sampleGroups = [
                'Grup Pilihan Minat',
                'Grup Pilihan Konsentrasi',
                'Grup Pilihan Lintas Prodi',
            ];

            foreach ($sampleGroups as $groupName) {
                RefRequiredElectiveGroup::query()->firstOrCreate([
                    'name' => $groupName,
                ]);
            }
        }

        $this->seedAcademicProvisions();
    }

    /**
     * Idempotently seed baseline 2026 Ketentuan Akademik data for the primary S1 education level
     * (standard A-E Skala Nilai at Periode Awal Kurikulum + 1 Batas SKS row; Predikat Kelulusan
     * intentionally left empty so Tab 3 starts cleanly at "Belum ada data").
     */
    private function seedAcademicProvisions(): void
    {
        if (! Schema::hasTable('ref_university_education_levels')) {
            return;
        }

        $s1Level = RefUniversityEducationLevel::query()
            ->whereRaw("UPPER(TRIM(degree_code)) = 'S1'")
            ->first()
            ?? RefUniversityEducationLevel::query()->orderBy('id')->first();

        if (! $s1Level instanceof RefUniversityEducationLevel) {
            return;
        }

        $levelId = (int) $s1Level->getKey();

        if (Schema::hasTable('curriculum_level_grade_scales')) {
            $gradeScales = [
                ['grade' => 'A', 'grade_point' => 4.00, 'min_score' => 80.00, 'max_score' => 100.00, 'sort_order' => 1],
                ['grade' => 'B', 'grade_point' => 3.00, 'min_score' => 60.00, 'max_score' => 79.99, 'sort_order' => 2],
                ['grade' => 'C', 'grade_point' => 2.00, 'min_score' => 40.00, 'max_score' => 59.99, 'sort_order' => 3],
                ['grade' => 'D', 'grade_point' => 1.00, 'min_score' => 20.00, 'max_score' => 39.99, 'sort_order' => 4],
                ['grade' => 'E', 'grade_point' => 0.00, 'min_score' => 0.00, 'max_score' => 19.99, 'sort_order' => 5],
            ];

            foreach ($gradeScales as $scale) {
                CurriculumLevelGradeScale::query()->updateOrCreate(
                    [
                        'curriculum_year' => '2026',
                        'education_level_id' => $levelId,
                        'ref_academic_period_id' => null,
                        'grade' => $scale['grade'],
                    ],
                    [
                        'grade_point' => $scale['grade_point'],
                        'min_score' => $scale['min_score'],
                        'max_score' => $scale['max_score'],
                        'description' => null,
                        'is_default' => false,
                        'sort_order' => $scale['sort_order'],
                    ],
                );
            }
        }

        if (Schema::hasTable('curriculum_level_credit_limits')) {
            $hasExistingLimits = CurriculumLevelCreditLimit::query()
                ->where('curriculum_year', '2026')
                ->where('education_level_id', $levelId)
                ->exists();

            if (! $hasExistingLimits) {
                CurriculumLevelCreditLimit::query()->create([
                    'curriculum_year' => '2026',
                    'education_level_id' => $levelId,
                    'min_ips' => 0.00,
                    'max_ips' => 4.00,
                    'max_credits' => 4,
                    'sort_order' => 1,
                ]);
            }
        }
    }
}
