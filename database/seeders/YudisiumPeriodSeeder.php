<?php

namespace Database\Seeders;

use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Data Yudisium > Periode Yudisium:
 * - Backfills seeded YudisiumPeriod rows (YUDISIUM 20261, YUDISIUM 20252, YUDISIUM 20251)
 *   with status = 'published' and auto_graduation_predicate = true
 * - Attaches all seeded RefStudyProgram rows to yudisium_period_study_programs so
 *   Sebaran Program Studi, Lihat Semua, Detail, and Edit (locked vs unlocked programs) work immediately.
 */
class YudisiumPeriodSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! Schema::hasTable('yudisium_periods')
            || ! Schema::hasTable('yudisium_period_study_programs')
            || ! Schema::hasTable('ref_study_programs')
        ) {
            return;
        }

        $studyProgramIds = StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $periods = YudisiumPeriod::query()
            ->whereIn('code', ['YUDISIUM 20261', 'YUDISIUM 20252', 'YUDISIUM 20251'])
            ->get();

        foreach ($periods as $period) {
            $period->update([
                'status' => YudisiumPeriod::STATUS_PUBLISHED,
                'auto_graduation_predicate' => true,
            ]);

            if ($studyProgramIds !== []) {
                $period->studyPrograms()->syncWithoutDetaching($studyProgramIds);
            }
        }
    }
}
