<?php

namespace App\Services\Reference;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Handles academic period activation ensuring only one period is active at a time.
 */
class AcademicPeriodService
{
    /**
     * Activate the specified academic period and deactivate all others atomically.
     */
    public function activate(AcademicPeriod $period): AcademicPeriod
    {
        return DB::transaction(function () use ($period): AcademicPeriod {
            AcademicPeriod::query()
                ->where('id', '!=', $period->getKey())
                ->where('is_active', true)
                ->get()
                ->each(static function (AcademicPeriod $activePeriod): void {
                    $activePeriod->update(['is_active' => false]);
                });

            $period->update(['is_active' => true]);

            return $period->fresh() ?? $period;
        });
    }

    /**
     * Retrieve the currently active academic period, if any.
     */
    public function current(): ?AcademicPeriod
    {
        return AcademicPeriod::query()->active()->first();
    }
}
