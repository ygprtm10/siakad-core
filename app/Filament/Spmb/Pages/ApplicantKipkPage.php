<?php

namespace App\Filament\Spmb\Pages;

use App\Enums\AdmissionTrackType;
use App\Enums\KipkPassingStatus;
use App\Filament\Spmb\Concerns\HasSpmbSelectionFilters;
use App\Models\Admission\Applicant;
use App\Services\Admission\ApplicantKipkService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * SEVIMA-style KIP Kuliah page (set_bidikmisi) under Seleksi for evaluating
 * Bidikmisi/KIP-Kuliah requirement scores and processing KIP passing decisions.
 */
class ApplicantKipkPage extends Page implements HasTable
{
    use HasSpmbSelectionFilters;
    use InteractsWithTable;

    protected static ?string $slug = 'applicant-kipk';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.spmb.pages.applicant-kipk-page';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.selection');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection.kipk.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.selection.kipk.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.selection.kipk.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('processPassing')
                    ->label(__('spmb.selection.kipk.actions.process_passing'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('spmb.selection.kipk.confirm.process_heading'))
                    ->modalDescription(__('spmb.selection.kipk.confirm.process_description'))
                    ->action(function (): void {
                        $applicants = $this->getFilteredTableQuery()->get();
                        $result = app(ApplicantKipkService::class)->processPassing($applicants);

                        Notification::make()
                            ->title(__('spmb.selection.kipk.notifications.processed', [
                                'processed' => $result['processed'],
                                'passed' => $result['passed'],
                                'failed' => $result['failed'],
                            ]))
                            ->success()
                            ->send();
                    }),
                Action::make('cancelPassing')
                    ->label(__('spmb.selection.kipk.actions.cancel_passing'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('spmb.selection.kipk.confirm.cancel_heading'))
                    ->modalDescription(__('spmb.selection.kipk.confirm.cancel_description'))
                    ->action(function (): void {
                        $applicants = $this->getFilteredTableQuery()->get();
                        $count = app(ApplicantKipkService::class)->cancelPassing($applicants);

                        Notification::make()
                            ->title(__('spmb.selection.kipk.notifications.cancelled', ['count' => $count]))
                            ->warning()
                            ->send();
                    }),
            ])
                ->label(__('spmb.selection.common.actions_dropdown'))
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('primary')
                ->button(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Applicant::query()
                    ->with([
                        'wave.academicPeriod',
                        'track.refAdmissionWave',
                        'track.refAdmissionTrack',
                        'track.refLearningSystem',
                        'acceptedProgram',
                    ])
                    ->where(static function (Builder $query): void {
                        $query->where('is_kipk_applicant', true)
                            ->orWhereHas('track', static function (Builder $trackQuery): void {
                                $trackQuery->where('is_kipk', true)
                                    ->orWhere('type', AdmissionTrackType::KipK->value);
                            })
                            ->orWhereHas('applicantRequirements.requirementType', static function (Builder $reqTypeQuery): void {
                                $reqTypeQuery->where('code', 'BM');
                            });
                    }),
            )
            ->defaultSort('registration_number')
            ->columns([
                TextColumn::make('registration_number')
                    ->label(__('spmb.selection.kipk.columns.registration_number'))
                    ->weight(FontWeight::SemiBold)
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label(__('spmb.selection.kipk.columns.full_name'))
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('acceptedProgram.name')
                    ->label(__('spmb.selection.kipk.columns.accepted_program'))
                    ->formatStateUsing(static fn (mixed $state, Applicant $record): string => $record->acceptedProgram !== null
                        ? sprintf('%s - %s', $record->acceptedProgram->degree_level, $record->acceptedProgram->name)
                        : '-')
                    ->placeholder('-'),
                TextColumn::make('kipk_accepted_docs')
                    ->label(__('spmb.selection.kipk.columns.accepted_docs'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('kipk_score')
                    ->label(__('spmb.selection.kipk.columns.kipk_score'))
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? number_format((float) $state, 2, ',', '.') : '-')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('kipk_status')
                    ->label(__('spmb.selection.kipk.columns.kipk_status'))
                    ->badge()
                    ->icon(static fn (KipkPassingStatus $state): Heroicon => match ($state) {
                        KipkPassingStatus::Passed => Heroicon::OutlinedCheckCircle,
                        KipkPassingStatus::Failed => Heroicon::OutlinedXCircle,
                        KipkPassingStatus::Pending => Heroicon::OutlinedClock,
                    })
                    ->sortable(),
            ])
            ->filters([
                ...self::buildCoreChannelFilters(),
                self::buildStudyProgramFilter(acceptedOnly: true),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(5)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkProcessPassing')
                        ->label(__('spmb.selection.kipk.actions.process_passing'))
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(ApplicantKipkService::class)->processPassing($records);

                            Notification::make()
                                ->title(__('spmb.selection.kipk.notifications.processed', [
                                    'processed' => $result['processed'],
                                    'passed' => $result['passed'],
                                    'failed' => $result['failed'],
                                ]))
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulkCancelPassing')
                        ->label(__('spmb.selection.kipk.actions.cancel_passing'))
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $count = app(ApplicantKipkService::class)->cancelPassing($records);

                            Notification::make()
                                ->title(__('spmb.selection.kipk.notifications.cancelled', ['count' => $count]))
                                ->warning()
                                ->send();
                        }),
                ])->label(__('spmb.selection.common.actions_dropdown')),
            ]);
    }
}
