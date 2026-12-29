<?php

namespace App\Services\Academic;

use App\Models\Academic\GraduationPeriod;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reusable domain service for SIM Akademik Perkuliahan > Data Wisuda > Periode Wisuda
 * (list-wisuda, Detail Wisuda, Periode Yudisium, Kelompok Wisuda).
 *
 * All helper methods are public and return logic-free payloads for Blade views.
 */
class GraduationPeriodService
{
    /**
     * Return [id => name] options for academic periods ordered newest first.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve the default active/latest academic period ID.
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        $activeId = AcademicPeriod::query()
            ->active()
            ->orderByDesc('code')
            ->value('id');

        if (is_numeric($activeId)) {
            return (int) $activeId;
        }

        $latestId = AcademicPeriod::query()
            ->orderByDesc('code')
            ->value('id');

        return is_numeric($latestId) ? (int) $latestId : null;
    }

    /**
     * Prepare logic-free 2-column summary strip payload for Periode Yudisium & Kelompok Wisuda.
     *
     * @return array{name: string, academic_period_name: string}
     */
    public function buildSummaryHeader(GraduationPeriod $graduation): array
    {
        $graduation->loadMissing('academicPeriod');

        return [
            'name' => (string) $graduation->name,
            'academic_period_name' => (string) ($graduation->academicPeriod?->name ?? '-'),
        ];
    }

    /**
     * Return descending distinct years derived from yudisium_periods
     * (always including 2026 / current year).
     *
     * @return array<int, string>
     */
    public function getAvailableYearsForYudisiumPeriods(): array
    {
        $years = [
            2026 => '2026',
            (int) now()->year => (string) now()->year,
        ];

        $periods = YudisiumPeriod::query()
            ->with('academicPeriod')
            ->get();

        foreach ($periods as $period) {
            $year = $this->extractYearFromYudisiumPeriod($period);

            if ($year !== null) {
                $years[$year] = (string) $year;
            }
        }

        krsort($years, SORT_NUMERIC);

        return $years;
    }

    /**
     * Resolve the default year for the Periode Yudisium filter (latest year, e.g. 2026).
     */
    public function resolveDefaultYudisiumYear(): int
    {
        $years = $this->getAvailableYearsForYudisiumPeriods();
        $firstKey = array_key_first($years);

        return is_int($firstKey) ? $firstKey : 2026;
    }

    /**
     * Return view-ready checkbox items for all YudisiumPeriods belonging to the selected year.
     *
     * @return list<array{id: int, code: string, name: string, academic_period_name: string, is_attached: bool}>
     */
    public function listYudisiumPeriodsByYear(GraduationPeriod $graduation, int $year): array
    {
        $attachedIds = $graduation->yudisiumPeriods()
            ->pluck('yudisium_periods.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->flip()
            ->all();

        $periods = YudisiumPeriod::query()
            ->with('academicPeriod')
            ->orderByDesc('code')
            ->orderByDesc('id')
            ->get();

        $items = [];

        foreach ($periods as $period) {
            if ($this->extractYearFromYudisiumPeriod($period) !== $year) {
                continue;
            }

            $id = (int) $period->getKey();

            $items[] = [
                'id' => $id,
                'code' => (string) $period->code,
                'name' => (string) $period->name,
                'academic_period_name' => (string) ($period->academicPeriod?->name ?? '-'),
                'is_attached' => array_key_exists($id, $attachedIds),
            ];
        }

        return $items;
    }

    /**
     * Attach or detach a YudisiumPeriod on the given GraduationPeriod inside a DB transaction.
     *
     * @throws ValidationException
     */
    public function toggleYudisiumPeriod(GraduationPeriod $graduation, int $yudisiumPeriodId, bool $attached): void
    {
        if (! YudisiumPeriod::query()->whereKey($yudisiumPeriodId)->exists()) {
            throw ValidationException::withMessages([
                'yudisium_period_id' => __('graduation_period.validation.yudisium_period_not_found'),
            ]);
        }

        DB::transaction(static function () use ($graduation, $yudisiumPeriodId, $attached): void {
            if ($attached) {
                $graduation->yudisiumPeriods()->syncWithoutDetaching([$yudisiumPeriodId]);
            } else {
                $graduation->yudisiumPeriods()->detach($yudisiumPeriodId);
            }
        });
    }

    /**
     * Create a new GraduationPeriod inside a DB transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPeriod(array $data): GraduationPeriod
    {
        return DB::transaction(static function () use ($data): GraduationPeriod {
            return GraduationPeriod::query()->create([
                'name' => trim((string) ($data['name'] ?? '')),
                'ref_academic_period_id' => (int) ($data['ref_academic_period_id'] ?? 0),
            ]);
        });
    }

    /**
     * Update an existing GraduationPeriod inside a DB transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePeriod(GraduationPeriod $graduation, array $data): GraduationPeriod
    {
        return DB::transaction(static function () use ($graduation, $data): GraduationPeriod {
            $graduation->update([
                'name' => trim((string) ($data['name'] ?? '')),
                'ref_academic_period_id' => (int) ($data['ref_academic_period_id'] ?? 0),
            ]);

            return $graduation->refresh();
        });
    }

    /**
     * Delete a GraduationPeriod and its cascaded pivot/group records inside a DB transaction.
     */
    public function deletePeriod(GraduationPeriod $graduation): void
    {
        DB::transaction(static function () use ($graduation): void {
            $graduation->delete();
        });
    }

    /**
     * Extract the 4-digit year for a YudisiumPeriod, preferring its academic period code
     * (e.g. 20261 -> 2026) and falling back to registration_start_date.
     */
    public function extractYearFromYudisiumPeriod(YudisiumPeriod $period): ?int
    {
        $periodCode = trim((string) ($period->academicPeriod?->code ?? ''));

        if (preg_match('/^(\d{4})/', $periodCode, $matches) === 1) {
            return (int) $matches[1];
        }

        if ($period->registration_start_date !== null) {
            return (int) $period->registration_start_date->year;
        }

        if ($period->yudisium_date !== null) {
            return (int) $period->yudisium_date->year;
        }

        return null;
    }
}
