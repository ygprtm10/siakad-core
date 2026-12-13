<?php

namespace App\Filament\Spmb\Widgets;

use App\Enums\ApplicantStatus;
use App\Models\Admission\AdmissionInterest;
use App\Models\Admission\Applicant;
use App\Models\Reference\AcademicPeriod;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * Native Filament StatsOverviewWidget displaying the 4 filtered SPMB admission funnel metrics:
 * Prospective Leads, Total Applicants, Accepted into Program, and Re-Registered Applicants.
 */
class SpmbStatsOverviewWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int|array
    {
        return 4;
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $periodId = filled($this->pageFilters['academic_period_id'] ?? null)
            ? (int) $this->pageFilters['academic_period_id']
            : null;
        $studyProgramId = filled($this->pageFilters['study_program_id'] ?? null)
            ? (int) $this->pageFilters['study_program_id']
            : null;

        $period = $periodId !== null
            ? AcademicPeriod::query()->find($periodId)
            : null;

        $interestsCount = AdmissionInterest::query()
            ->when($period !== null, static function (Builder $query) use ($period): void {
                $yearPrefix = substr((string) $period->code, 0, 4);

                $query->where(static function (Builder $sub) use ($period, $yearPrefix): void {
                    $sub->where('planned_entry_year', $period->academic_year)
                        ->orWhere('planned_entry_year', $yearPrefix)
                        ->orWhere('planned_entry_year', 'like', $yearPrefix.'%');
                });
            })
            ->when($studyProgramId !== null, static function (Builder $query) use ($studyProgramId): void {
                $query->where(static function (Builder $sub) use ($studyProgramId): void {
                    $sub->where('first_study_program_id', $studyProgramId)
                        ->orWhere('second_study_program_id', $studyProgramId);
                });
            })
            ->count();

        $applicantsBaseQuery = Applicant::query()
            ->when($periodId !== null, static function (Builder $query) use ($periodId): void {
                $query->whereHas('wave', static fn (Builder $waveQuery) => $waveQuery->where('academic_period_id', $periodId));
            });

        $applicantsCount = (clone $applicantsBaseQuery)
            ->when($studyProgramId !== null, static function (Builder $query) use ($studyProgramId): void {
                $query->where(static function (Builder $sub) use ($studyProgramId): void {
                    $sub->where('first_choice_program_id', $studyProgramId)
                        ->orWhere('second_choice_program_id', $studyProgramId)
                        ->orWhere('second_study_program_id', $studyProgramId)
                        ->orWhere('accepted_program_id', $studyProgramId);
                });
            })
            ->count();

        $acceptedCount = (clone $applicantsBaseQuery)
            ->whereIn('status', [ApplicantStatus::Passed->value, ApplicantStatus::Enrolled->value])
            ->whereNotNull('accepted_program_id')
            ->when($studyProgramId !== null, static fn (Builder $query) => $query->where('accepted_program_id', $studyProgramId))
            ->count();

        $reregisteredCount = (clone $applicantsBaseQuery)
            ->where(static function (Builder $query): void {
                $query->where('is_reregistered', true)
                    ->orWhere('status', ApplicantStatus::Enrolled->value);
            })
            ->when($studyProgramId !== null, static function (Builder $query) use ($studyProgramId): void {
                $query->where(static function (Builder $sub) use ($studyProgramId): void {
                    $sub->where('accepted_program_id', $studyProgramId)
                        ->orWhere(static fn (Builder $fallback) => $fallback
                            ->whereNull('accepted_program_id')
                            ->where('first_choice_program_id', $studyProgramId));
                });
            })
            ->count();

        return [
            Stat::make(__('spmb.dashboard.stats.interests'), number_format($interestsCount))
                ->description(__('spmb.dashboard.stats.interests_description'))
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->color('info'),
            Stat::make(__('spmb.dashboard.stats.applicants'), number_format($applicantsCount))
                ->description(__('spmb.dashboard.stats.applicants_description'))
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('primary'),
            Stat::make(__('spmb.dashboard.stats.accepted'), number_format($acceptedCount))
                ->description(__('spmb.dashboard.stats.accepted_description'))
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->color('success'),
            Stat::make(__('spmb.dashboard.stats.reregistered'), number_format($reregisteredCount))
                ->description(__('spmb.dashboard.stats.reregistered_description'))
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->color('warning'),
        ];
    }
}
