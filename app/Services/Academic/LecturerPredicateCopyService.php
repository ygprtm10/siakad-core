<?php

namespace App\Services\Academic;

use App\Models\Reference\RefLecturerPredicate;
use Illuminate\Support\Facades\DB;

/**
 * Service handling transactional copying of lecturer predicates across academic periods.
 */
class LecturerPredicateCopyService
{
    /**
     * Copy all lecturer predicates from a source academic period to a target period.
     *
     * @return array{source_count: int, created: int, updated: int}
     */
    public function copyPeriod(int $sourcePeriodId, int $targetPeriodId): array
    {
        $sourceRows = RefLecturerPredicate::query()
            ->where('ref_academic_period_id', $sourcePeriodId)
            ->orderBy('code')
            ->get();

        if ($sourceRows->isEmpty()) {
            return [
                'source_count' => 0,
                'created' => 0,
                'updated' => 0,
            ];
        }

        return DB::transaction(static function () use ($sourceRows, $targetPeriodId): array {
            $created = 0;
            $updated = 0;

            foreach ($sourceRows as $sourceRow) {
                $copied = RefLecturerPredicate::query()->updateOrCreate(
                    [
                        'ref_academic_period_id' => $targetPeriodId,
                        'code' => $sourceRow->code,
                    ],
                    [
                        'name' => $sourceRow->name,
                        'name_en' => $sourceRow->name_en,
                        'min_score' => $sourceRow->min_score,
                        'max_score' => $sourceRow->max_score,
                    ],
                );

                if ($copied->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }
            }

            return [
                'source_count' => $sourceRows->count(),
                'created' => $created,
                'updated' => $updated,
            ];
        });
    }
}
