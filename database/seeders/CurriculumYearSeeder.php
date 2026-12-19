<?php

namespace Database\Seeders;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefRequiredElectiveGroup;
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
    }
}
