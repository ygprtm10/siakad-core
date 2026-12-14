<?php

namespace App\Filament\Spmb\Concerns;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\StudyProgram;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared native Filament 5 AboveContent filter builders for SPMB Selection tables,
 * supporting both direct Applicant queries and child queries referencing an applicant relation.
 */
trait HasSpmbSelectionFilters
{
    /**
     * Build the standard 4-column SPMB period/wave/track/learning-system filter set.
     *
     * @return list<SelectFilter>
     */
    protected static function buildCoreChannelFilters(?string $applicantRelation = null): array
    {
        $wavePath = $applicantRelation !== null ? $applicantRelation.'.wave' : 'wave';
        $trackPath = $applicantRelation !== null ? $applicantRelation.'.track' : 'track';

        return [
            SelectFilter::make('academic_period_id')
                ->label(__('spmb.selection.filters.period'))
                ->placeholder(__('spmb.selection.filters.all'))
                ->options(static fn (): array => AcademicPeriod::query()
                    ->orderByDesc('code')
                    ->get()
                    ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                        $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                    ])
                    ->all())
                ->query(static fn (Builder $query, array $data): Builder => $query->when(
                    filled($data['value'] ?? null),
                    static fn (Builder $q): Builder => $q->whereHas(
                        $wavePath,
                        static fn (Builder $waveQuery): Builder => $waveQuery->where('academic_period_id', (int) $data['value']),
                    ),
                ))
                ->searchable()
                ->preload(),
            SelectFilter::make('ref_admission_wave_id')
                ->label(__('spmb.selection.filters.wave'))
                ->placeholder(__('spmb.selection.filters.all'))
                ->options(static fn (): array => RefAdmissionWave::query()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(static fn (RefAdmissionWave $wave): array => [
                        $wave->getKey() => sprintf('%s — %s', $wave->code, $wave->name),
                    ])
                    ->all())
                ->query(static fn (Builder $query, array $data): Builder => $query->when(
                    filled($data['value'] ?? null),
                    static fn (Builder $q): Builder => $q->whereHas(
                        $trackPath,
                        static fn (Builder $trackQuery): Builder => $trackQuery->where('ref_admission_wave_id', (int) $data['value']),
                    ),
                ))
                ->searchable()
                ->preload(),
            SelectFilter::make('ref_admission_track_id')
                ->label(__('spmb.selection.filters.track'))
                ->placeholder(__('spmb.selection.filters.all'))
                ->options(static fn (): array => RefAdmissionTrack::query()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(static fn (RefAdmissionTrack $track): array => [
                        $track->getKey() => sprintf('%s — %s', $track->code, $track->name),
                    ])
                    ->all())
                ->query(static fn (Builder $query, array $data): Builder => $query->when(
                    filled($data['value'] ?? null),
                    static fn (Builder $q): Builder => $q->whereHas(
                        $trackPath,
                        static fn (Builder $trackQuery): Builder => $trackQuery->where('ref_admission_track_id', (int) $data['value']),
                    ),
                ))
                ->searchable()
                ->preload(),
            SelectFilter::make('ref_learning_system_id')
                ->label(__('spmb.selection.filters.learning_system'))
                ->placeholder(__('spmb.selection.filters.all'))
                ->options(static fn (): array => RefLearningSystem::query()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(static fn (RefLearningSystem $system): array => [
                        $system->getKey() => sprintf('%s — %s', $system->code, $system->name),
                    ])
                    ->all())
                ->query(static fn (Builder $query, array $data): Builder => $query->when(
                    filled($data['value'] ?? null),
                    static fn (Builder $q): Builder => $q->whereHas(
                        $trackPath,
                        static fn (Builder $trackQuery): Builder => $trackQuery->where('ref_learning_system_id', (int) $data['value']),
                    ),
                ))
                ->searchable()
                ->preload(),
        ];
    }

    /**
     * Build a Program Type (Jenis Program) filter linked via the applicant's track program types.
     */
    protected static function buildProgramTypeFilter(?string $applicantRelation = null): SelectFilter
    {
        $programTypesPath = $applicantRelation !== null
            ? $applicantRelation.'.track.programTypes'
            : 'track.programTypes';

        return SelectFilter::make('ref_program_type_id')
            ->label(__('spmb.selection.filters.program_type'))
            ->placeholder(__('spmb.selection.filters.all'))
            ->options(static fn (): array => RefProgramType::query()
                ->orderBy('code')
                ->get()
                ->mapWithKeys(static fn (RefProgramType $type): array => [
                    $type->getKey() => sprintf('%s — %s', $type->code, $type->name),
                ])
                ->all())
            ->query(static fn (Builder $query, array $data): Builder => $query->when(
                filled($data['value'] ?? null),
                static fn (Builder $q): Builder => $q->whereHas(
                    $programTypesPath,
                    static fn (Builder $sub): Builder => $sub->where('ref_program_type_id', (int) $data['value']),
                ),
            ))
            ->searchable()
            ->preload();
    }

    /**
     * Build a Study Program filter matching accepted or first-choice program on Applicant queries.
     */
    protected static function buildStudyProgramFilter(bool $acceptedOnly = false, ?string $label = null): SelectFilter
    {
        return SelectFilter::make($acceptedOnly ? 'accepted_program_id' : 'study_program_id')
            ->label($label ?? ($acceptedOnly
                ? __('spmb.selection.filters.accepted_program')
                : __('spmb.selection.filters.study_program')))
            ->placeholder(__('spmb.selection.filters.all'))
            ->options(static fn (): array => StudyProgram::query()
                ->withoutUnitScope()
                ->where('is_active', true)
                ->orderBy('degree_level')
                ->orderBy('name')
                ->get()
                ->mapWithKeys(static fn (StudyProgram $program): array => [
                    $program->getKey() => sprintf('%s - %s', $program->degree_level, $program->name),
                ])
                ->all())
            ->query(static fn (Builder $query, array $data): Builder => $query->when(
                filled($data['value'] ?? null),
                static function (Builder $q) use ($data, $acceptedOnly): Builder {
                    $programId = (int) $data['value'];

                    if ($acceptedOnly) {
                        return $q->where('accepted_program_id', $programId);
                    }

                    return $q->where(static function (Builder $sub) use ($programId): void {
                        $sub->where('accepted_program_id', $programId)
                            ->orWhere('first_choice_program_id', $programId)
                            ->orWhere('second_choice_program_id', $programId);
                    });
                },
            ))
            ->searchable()
            ->preload();
    }
}
