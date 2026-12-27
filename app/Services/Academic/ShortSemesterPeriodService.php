<?php

namespace App\Services\Academic;

use App\Models\Academic\ShortSemesterPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Reusable domain service for SIM Akademik
 * Perkuliahan > Semester Pendek > Periode Semester Pendek (list-semesterpendek).
 *
 * Enforces the single-active short semester period invariant inside DB::transaction
 * and keeps all helper methods public for cross-service reuse.
 */
class ShortSemesterPeriodService
{
    /**
     * Generate descending academic year options ('2026/2027' down to '2013/2014').
     *
     * @return array<string, string>
     */
    public static function academicYearOptions(): array
    {
        $options = [];

        for ($year = 2026; $year >= 2013; $year--) {
            $label = sprintf('%d/%d', $year, $year + 1);
            $options[$label] = $label;
        }

        return $options;
    }

    /**
     * Derive short semester period code from an academic year string (e.g., '2026/2027' -> '20263').
     */
    public static function deriveCodeFromAcademicYear(string $academicYear): string
    {
        if (preg_match('/(\d{4})/', trim($academicYear), $matches) === 1) {
            return $matches[1].'3';
        }

        return '';
    }

    /**
     * Suggest default period name from academic year (e.g., '2026/2027' -> '2026 Pendek').
     */
    public static function deriveDefaultNameFromAcademicYear(string $academicYear): string
    {
        if (preg_match('/(\d{4})/', trim($academicYear), $matches) === 1) {
            return $matches[1].' Pendek';
        }

        return '';
    }

    /**
     * Activate a single ShortSemesterPeriod and deactivate all other periods atomically.
     */
    public function activatePeriod(ShortSemesterPeriod $period): ShortSemesterPeriod
    {
        return DB::transaction(static function () use ($period): ShortSemesterPeriod {
            ShortSemesterPeriod::query()
                ->whereKeyNot($period->getKey())
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $period->update(['is_active' => true]);

            return $period->fresh() ?? $period;
        });
    }

    /**
     * Create or update a ShortSemesterPeriod inside DB::transaction, maintaining single-active guarantee.
     *
     * @param  array<string, mixed>  $data
     */
    public function savePeriod(array $data, ?ShortSemesterPeriod $period = null): ShortSemesterPeriod
    {
        $academicYear = trim((string) ($data['academic_year'] ?? ($period?->academic_year ?? '')));
        $derivedCode = self::deriveCodeFromAcademicYear($academicYear);
        $code = trim((string) ($data['code'] ?? ''));

        if ($code === '' || $period === null) {
            $code = $derivedCode !== '' ? $derivedCode : $code;
        } elseif ($derivedCode !== '' && $academicYear !== (string) $period->academic_year) {
            $code = $derivedCode;
        }

        if ($code === '') {
            throw ValidationException::withMessages([
                'academic_year' => __('short_semester.periods.validation.invalid_academic_year'),
            ]);
        }

        $duplicateExists = ShortSemesterPeriod::query()
            ->where('code', $code)
            ->when($period instanceof ShortSemesterPeriod, static fn ($q) => $q->whereKeyNot($period->getKey()))
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'academic_year' => __('short_semester.periods.validation.duplicate_code', ['code' => $code]),
            ]);
        }

        $wantActive = (bool) ($data['is_active'] ?? false);

        $payload = [
            'code' => $code,
            'academic_year' => $academicYear,
            'name' => trim((string) ($data['name'] ?? '')),
            'short_name' => trim((string) ($data['short_name'] ?? '')) !== ''
                ? trim((string) ($data['short_name'] ?? ''))
                : null,
            'offering_start_date' => $data['offering_start_date'] ?? null,
            'offering_end_date' => $data['offering_end_date'] ?? null,
            'lecture_start_date' => $data['lecture_start_date'] ?? null,
            'lecture_end_date' => $data['lecture_end_date'] ?? null,
            'min_applicants' => max(0, (int) ($data['min_applicants'] ?? 0)),
            'show_fee_estimation' => (bool) ($data['show_fee_estimation'] ?? false),
            'is_active' => $wantActive,
        ];

        return DB::transaction(function () use ($period, $payload, $wantActive): ShortSemesterPeriod {
            if ($period instanceof ShortSemesterPeriod) {
                $period->update($payload);
                $saved = $period->fresh() ?? $period;
            } else {
                /** @var ShortSemesterPeriod $saved */
                $saved = ShortSemesterPeriod::query()->create($payload);
            }

            if ($wantActive) {
                return $this->activatePeriod($saved);
            }

            return $saved;
        });
    }

    /**
     * Delete a ShortSemesterPeriod only when it has no offered short semester courses.
     */
    public function deletePeriod(ShortSemesterPeriod $period): void
    {
        if ($period->courses()->exists()) {
            throw ValidationException::withMessages([
                'period' => __('short_semester.periods.validation.cannot_delete_with_courses'),
            ]);
        }

        DB::transaction(static function () use ($period): void {
            $period->delete();
        });
    }

    /**
     * Resolve the active ShortSemesterPeriod ID, falling back to the latest period by code DESC.
     */
    public function resolveDefaultPeriodId(): ?int
    {
        if (! Schema::hasTable('short_semester_periods')) {
            return null;
        }

        $activeId = ShortSemesterPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->value('id');

        if ($activeId !== null) {
            return (int) $activeId;
        }

        $latestId = ShortSemesterPeriod::query()
            ->orderByDesc('code')
            ->value('id');

        return $latestId !== null ? (int) $latestId : null;
    }

    /**
     * Return [id => "{code} - {name}"] options for period filter dropdowns ordered by code DESC.
     *
     * @return array<int, string>
     */
    public function getPeriodFilterOptions(): array
    {
        if (! Schema::hasTable('short_semester_periods')) {
            return [];
        }

        return ShortSemesterPeriod::query()
            ->orderByDesc('code')
            ->get(['id', 'code', 'name'])
            ->mapWithKeys(static fn (ShortSemesterPeriod $p): array => [
                (int) $p->getKey() => sprintf('%s - %s', $p->code, $p->name),
            ])
            ->all();
    }

    /**
     * Build logic-free view payload for ViewShortSemesterPeriod.
     *
     * @return array<string, mixed>
     */
    public function buildDetailViewData(ShortSemesterPeriod $period): array
    {
        return [
            'id' => (int) $period->getKey(),
            'code' => (string) $period->code,
            'academic_year' => (string) $period->academic_year,
            'name' => (string) $period->name,
            'short_name' => $period->short_name ?: '-',
            'is_active' => (bool) $period->is_active,
            'offering_start_date' => $period->offering_start_date?->format('d-m-Y') ?? '-',
            'offering_end_date' => $period->offering_end_date?->format('d-m-Y') ?? '-',
            'lecture_start_date' => $period->lecture_start_date?->format('d-m-Y') ?? '-',
            'lecture_end_date' => $period->lecture_end_date?->format('d-m-Y') ?? '-',
            'min_applicants' => (int) $period->min_applicants,
            'show_fee_estimation' => (bool) $period->show_fee_estimation,
        ];
    }
}
