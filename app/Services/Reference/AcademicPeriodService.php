<?php

namespace App\Services\Reference;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefAcademicPeriodStudyProgram;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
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

    /**
     * Attempt to delete a single academic period while preventing deletion of active or referenced periods.
     *
     * @return array{deleted: bool, reason: ?string}
     */
    public function deletePeriod(AcademicPeriod $period): array
    {
        if ($period->is_active) {
            return [
                'deleted' => false,
                'reason' => 'active',
            ];
        }

        try {
            $period->delete();

            return [
                'deleted' => true,
                'reason' => null,
            ];
        } catch (QueryException) {
            return [
                'deleted' => false,
                'reason' => 'referenced',
            ];
        }
    }

    /**
     * Delete multiple academic periods, skipping active or foreign-key referenced records safely.
     *
     * @param  Collection<int, AcademicPeriod>  $periods
     * @return array{deleted: int, skipped_active: int, skipped_referenced: int}
     */
    public function deletePeriods(Collection $periods): array
    {
        $summary = [
            'deleted' => 0,
            'skipped_active' => 0,
            'skipped_referenced' => 0,
        ];

        foreach ($periods as $period) {
            $result = $this->deletePeriod($period);

            if ($result['deleted']) {
                $summary['deleted']++;
            } elseif ($result['reason'] === 'active') {
                $summary['skipped_active']++;
            } else {
                $summary['skipped_referenced']++;
            }
        }

        return $summary;
    }

    /**
     * Build faculty-grouped study program rows with optional period lecture date overrides.
     *
     * @return array<int, array{
     *     faculty_id: int,
     *     faculty_code: string,
     *     faculty_name: string,
     *     programs: array<int, array{
     *         id: int,
     *         code: string,
     *         name: string,
     *         lecture_start_date: ?string,
     *         lecture_end_date: ?string,
     *         lecture_start_formatted: ?string,
     *         lecture_end_formatted: ?string
     *     }>
     * }>
     */
    public function getFacultyGroupedStudyProgramDates(AcademicPeriod $period): array
    {
        $overrides = RefAcademicPeriodStudyProgram::query()
            ->where('ref_academic_period_id', $period->getKey())
            ->get()
            ->keyBy('study_program_id');

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        $groups = [];

        foreach ($faculties as $faculty) {
            $programs = [];

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $override = $overrides->get($program->getKey());

                $programs[] = [
                    'id' => (int) $program->getKey(),
                    'code' => (string) $program->code,
                    'name' => $program->formatted_name,
                    'lecture_start_date' => $override?->lecture_start_date?->toDateString(),
                    'lecture_end_date' => $override?->lecture_end_date?->toDateString(),
                    'lecture_start_formatted' => AcademicPeriod::formatLocalizedDate($override?->lecture_start_date, true),
                    'lecture_end_formatted' => AcademicPeriod::formatLocalizedDate($override?->lecture_end_date, true),
                ];
            }

            if ($programs === []) {
                continue;
            }

            $groups[] = [
                'faculty_id' => (int) $faculty->getKey(),
                'faculty_code' => (string) $faculty->code,
                'faculty_name' => (string) $faculty->name,
                'programs' => $programs,
            ];
        }

        return $groups;
    }

    /**
     * Build the Livewire-bindable state array of per-study-program lecture date overrides.
     *
     * @return array<int, array{lecture_start_date: ?string, lecture_end_date: ?string}>
     */
    public function getInitialStudyProgramDatesState(AcademicPeriod $period): array
    {
        $overrides = RefAcademicPeriodStudyProgram::query()
            ->where('ref_academic_period_id', $period->getKey())
            ->get()
            ->keyBy('study_program_id');

        $programIds = StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('code')
            ->pluck('id');

        $state = [];

        foreach ($programIds as $programId) {
            $id = (int) $programId;
            $override = $overrides->get($id);

            $state[$id] = [
                'lecture_start_date' => $override?->lecture_start_date?->toDateString(),
                'lecture_end_date' => $override?->lecture_end_date?->toDateString(),
            ];
        }

        return $state;
    }

    /**
     * Atomically upsert non-empty study program date overrides and prune cleared rows.
     *
     * @param  array<int|string, array{lecture_start_date?: ?string, lecture_end_date?: ?string}>  $datesByProgramId
     */
    public function syncStudyProgramDates(AcademicPeriod $period, array $datesByProgramId): void
    {
        $validProgramIds = StudyProgram::query()
            ->withoutUnitScope()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->flip()
            ->all();

        DB::transaction(static function () use ($period, $datesByProgramId, $validProgramIds): void {
            $retainedProgramIds = [];

            foreach ($datesByProgramId as $programId => $dates) {
                $id = (int) $programId;

                if (! isset($validProgramIds[$id])) {
                    continue;
                }

                $startDate = filled($dates['lecture_start_date'] ?? null)
                    ? trim((string) $dates['lecture_start_date'])
                    : null;
                $endDate = filled($dates['lecture_end_date'] ?? null)
                    ? trim((string) $dates['lecture_end_date'])
                    : null;

                if ($startDate === null && $endDate === null) {
                    continue;
                }

                $retainedProgramIds[] = $id;

                RefAcademicPeriodStudyProgram::query()->updateOrCreate(
                    [
                        'ref_academic_period_id' => $period->getKey(),
                        'study_program_id' => $id,
                    ],
                    [
                        'lecture_start_date' => $startDate,
                        'lecture_end_date' => $endDate,
                    ],
                );
            }

            $deleteQuery = RefAcademicPeriodStudyProgram::query()
                ->where('ref_academic_period_id', $period->getKey());

            if ($retainedProgramIds !== []) {
                $deleteQuery->whereNotIn('study_program_id', $retainedProgramIds);
            }

            $deleteQuery->delete();
        });
    }
}
