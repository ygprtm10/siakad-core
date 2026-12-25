<?php

namespace App\Filament\Spmb\Pages;

use App\Models\Admission\AdmissionCancelledNim;
use App\Models\Admission\AdmissionTrack;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Filament\Support\Icons\Heroicon;

/**
 * SEVIMA-style Pembatalan NIM page (ms_batalnim) under Kelulusan listing cancelled NIMs
 * eligible for reuse. Deleting a record permanently skips that NIM on subsequent generations.
 */
class CancelledNimPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'ms-batalnim';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.spmb.pages.cancelled-nim-page';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.graduation');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.graduation.cancelled_nims.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.graduation.cancelled_nims.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.graduation.cancelled_nims.subheading');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AdmissionCancelledNim::query()->with([
                    'track.wave.academicPeriod',
                    'track.refAdmissionWave',
                    'track.refAdmissionTrack',
                    'track.refLearningSystem',
                    'studyProgram',
                    'cancelledByUser',
                ]),
            )
            ->defaultSort('id')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.graduation.common.no'))
                    ->rowIndex()
                    ->alignCenter(),
                TextColumn::make('formatted_program_name')
                    ->label(__('spmb.graduation.cancelled_nims.columns.study_program'))
                    ->weight(FontWeight::SemiBold)
                    ->description(static fn (AdmissionCancelledNim $record): ?string => $record->track?->name),
                TextColumn::make('nim')
                    ->label(__('spmb.graduation.cancelled_nims.columns.nim'))
                    ->weight(FontWeight::Bold)
                    ->copyable()
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('spmb.graduation.filters.period'))
                    ->placeholder(__('spmb.graduation.filters.all'))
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
                            'track.wave',
                            static fn (Builder $waveQuery): Builder => $waveQuery->where('academic_period_id', (int) $data['value']),
                        ),
                    ))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_admission_wave_id')
                    ->label(__('spmb.graduation.filters.wave'))
                    ->placeholder(__('spmb.graduation.filters.all'))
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
                            'track',
                            static fn (Builder $trackQuery): Builder => $trackQuery->where('ref_admission_wave_id', (int) $data['value']),
                        ),
                    ))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_admission_track_id')
                    ->label(__('spmb.graduation.filters.track'))
                    ->placeholder(__('spmb.graduation.filters.all'))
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
                            'track',
                            static fn (Builder $trackQuery): Builder => $trackQuery->where('ref_admission_track_id', (int) $data['value']),
                        ),
                    ))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_learning_system_id')
                    ->label(__('spmb.graduation.filters.learning_system'))
                    ->placeholder(__('spmb.graduation.filters.all'))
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
                            'track',
                            static fn (Builder $trackQuery): Builder => $trackQuery->where('ref_learning_system_id', (int) $data['value']),
                        ),
                    ))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('admission_track_id')
                    ->label(__('spmb.graduation.filters.registration_period'))
                    ->placeholder(__('spmb.graduation.filters.all'))
                    ->options(static fn (): array => AdmissionTrack::query()
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_study_program_id')
                    ->label(__('spmb.graduation.filters.study_program'))
                    ->placeholder(__('spmb.graduation.filters.all'))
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
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->modalHeading(__('spmb.graduation.cancelled_nims.delete_confirm.heading'))
                    ->modalDescription(__('spmb.graduation.cancelled_nims.delete_confirm.description')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
