<?php

namespace App\Filament\Spmb\Pages;

use App\Filament\Spmb\Concerns\HasSpmbSelectionFilters;
use App\Models\Admission\Applicant;
use App\Services\Admission\ApplicantUktService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;

/**
 * SEVIMA-style UKT Pendaftar page (set_uktpendaftar) under Seleksi for generating,
 * manually adjusting, cancelling, and validating applicant UKT tuition brackets.
 */
class ApplicantUktPage extends Page implements HasTable
{
    use HasSpmbSelectionFilters;
    use InteractsWithTable;

    protected static ?string $slug = 'applicant-ukt';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.spmb.pages.applicant-ukt-page';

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
        return __('spmb.selection.ukt.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.selection.ukt.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.selection.ukt.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateUkt')
                ->label(__('spmb.selection.ukt.actions.generate'))
                ->icon(Heroicon::OutlinedCalculator)
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading(__('spmb.selection.ukt.confirm.generate_heading'))
                ->modalDescription(__('spmb.selection.ukt.confirm.generate_description'))
                ->action(function (): void {
                    $applicants = $this->getFilteredTableQuery()->get();
                    $result = app(ApplicantUktService::class)->generateUkt($applicants);

                    Notification::make()
                        ->title(__('spmb.selection.ukt.notifications.generated', [
                            'processed' => $result['processed'],
                            'skipped' => $result['skipped_validated'],
                        ]))
                        ->success()
                        ->send();
                }),
            Action::make('cancelUkt')
                ->label(__('spmb.selection.ukt.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading(__('spmb.selection.ukt.confirm.cancel_heading'))
                ->modalDescription(__('spmb.selection.ukt.confirm.cancel_description'))
                ->action(function (): void {
                    $applicants = $this->getFilteredTableQuery()->get();
                    $count = app(ApplicantUktService::class)->cancelUkt($applicants);

                    Notification::make()
                        ->title(__('spmb.selection.ukt.notifications.cancelled', ['count' => $count]))
                        ->warning()
                        ->send();
                }),
            Action::make('validateUkt')
                ->label(__('spmb.selection.ukt.actions.validate'))
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading(__('spmb.selection.ukt.confirm.validate_heading'))
                ->modalDescription(__('spmb.selection.ukt.confirm.validate_description'))
                ->action(function (): void {
                    $applicants = $this->getFilteredTableQuery()->get();
                    $count = app(ApplicantUktService::class)->validateUkt($applicants);

                    Notification::make()
                        ->title(__('spmb.selection.ukt.notifications.validated', ['count' => $count]))
                        ->success()
                        ->send();
                }),
            Action::make('cancelValidationUkt')
                ->label(__('spmb.selection.ukt.actions.cancel_validation'))
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->outlined()
                ->requiresConfirmation()
                ->modalHeading(__('spmb.selection.ukt.confirm.cancel_validation_heading'))
                ->modalDescription(__('spmb.selection.ukt.confirm.cancel_validation_description'))
                ->action(function (): void {
                    $applicants = $this->getFilteredTableQuery()->get();
                    $count = app(ApplicantUktService::class)->cancelValidation($applicants);

                    Notification::make()
                        ->title(__('spmb.selection.ukt.notifications.validation_cancelled', ['count' => $count]))
                        ->warning()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Applicant::query()->with([
                    'wave.academicPeriod',
                    'track.refAdmissionWave',
                    'track.refAdmissionTrack',
                    'track.refLearningSystem',
                    'acceptedProgram',
                    'firstChoiceProgram',
                ]),
            )
            ->defaultSort('registration_number')
            ->columns([
                TextColumn::make('registration_number')
                    ->label(__('spmb.selection.ukt.columns.registration_number'))
                    ->weight(FontWeight::SemiBold)
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label(__('spmb.selection.ukt.columns.full_name'))
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('acceptedProgram.name')
                    ->label(__('spmb.selection.ukt.columns.accepted_program'))
                    ->formatStateUsing(static fn (mixed $state, Applicant $record): string => $record->acceptedProgram !== null
                        ? sprintf('%s - %s', $record->acceptedProgram->degree_level, $record->acceptedProgram->name)
                        : '-')
                    ->placeholder('-'),
                TextColumn::make('ukt_accepted_docs')
                    ->label(__('spmb.selection.ukt.columns.accepted_docs'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('ukt_score')
                    ->label(__('spmb.selection.ukt.columns.ukt_score'))
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? number_format((float) $state, 2, ',', '.') : '-')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('ukt_group_name')
                    ->label(__('spmb.selection.ukt.columns.ukt_group'))
                    ->badge()
                    ->color(static fn (?string $state): string => match ($state) {
                        ApplicantUktService::GROUP_KIPK => 'success',
                        'Kelompok UKT 1', 'Kelompok UKT 2' => 'info',
                        'Kelompok UKT 3' => 'primary',
                        'Kelompok UKT 4', 'Kelompok UKT 5' => 'warning',
                        default => 'gray',
                    })
                    ->description(static fn (Applicant $record): ?string => $record->ukt_amount !== null
                        ? 'Rp '.number_format((float) $record->ukt_amount, 0, ',', '.')
                        : null)
                    ->placeholder('-'),
                IconColumn::make('is_ukt_validated')
                    ->label(__('spmb.selection.ukt.columns.is_validated'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                ...self::buildCoreChannelFilters(),
                self::buildStudyProgramFilter(acceptedOnly: false),
                SelectFilter::make('ukt_group_name')
                    ->label(__('spmb.selection.filters.ukt_group'))
                    ->placeholder(__('spmb.selection.filters.all'))
                    ->options(static fn (): array => app(ApplicantUktService::class)->getGroupOptions()),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                Action::make('editUkt')
                    ->color('warning')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.selection.ukt.actions.edit'))
                    ->label(__('spmb.selection.ukt.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->fillForm(static fn (Applicant $record): array => [
                        'ukt_accepted_docs' => $record->ukt_accepted_docs,
                        'ukt_score' => $record->ukt_score,
                        'ukt_group_name' => $record->ukt_group_name,
                        'ukt_amount' => $record->ukt_amount,
                        'is_ukt_validated' => (bool) $record->is_ukt_validated,
                    ])
                    ->schema([
                        TextInput::make('ukt_accepted_docs')
                            ->label(__('spmb.selection.ukt.fields.ukt_accepted_docs'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('ukt_score')
                            ->label(__('spmb.selection.ukt.fields.ukt_score'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(1000)
                            ->step(0.01),
                        Select::make('ukt_group_name')
                            ->label(__('spmb.selection.ukt.fields.ukt_group_name'))
                            ->options(static fn (): array => app(ApplicantUktService::class)->getGroupOptions())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(static function (?string $state, Set $set): void {
                                $amount = app(ApplicantUktService::class)->resolveAmountForGroup($state);

                                if ($amount !== null) {
                                    $set('ukt_amount', $amount);
                                }
                            }),
                        TextInput::make('ukt_amount')
                            ->label(__('spmb.selection.ukt.fields.ukt_amount'))
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01),
                        Toggle::make('is_ukt_validated')
                            ->label(__('spmb.selection.ukt.fields.is_ukt_validated'))
                            ->default(false),
                    ])
                    ->action(static function (Applicant $record, array $data): void {
                        $record->forceFill([
                            'ukt_accepted_docs' => (int) ($data['ukt_accepted_docs'] ?? 0),
                            'ukt_score' => filled($data['ukt_score'] ?? null) ? round((float) $data['ukt_score'], 2) : null,
                            'ukt_group_name' => filled($data['ukt_group_name'] ?? null) ? (string) $data['ukt_group_name'] : null,
                            'ukt_amount' => filled($data['ukt_amount'] ?? null) ? round((float) $data['ukt_amount'], 2) : null,
                            'is_ukt_validated' => (bool) ($data['is_ukt_validated'] ?? false),
                        ])->save();

                        Notification::make()
                            ->title(__('spmb.selection.ukt.notifications.updated'))
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkGenerateUkt')
                        ->label(__('spmb.selection.ukt.actions.generate'))
                        ->icon(Heroicon::OutlinedCalculator)
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(ApplicantUktService::class)->generateUkt($records);

                            Notification::make()
                                ->title(__('spmb.selection.ukt.notifications.generated', [
                                    'processed' => $result['processed'],
                                    'skipped' => $result['skipped_validated'],
                                ]))
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulkValidateUkt')
                        ->label(__('spmb.selection.ukt.actions.validate'))
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $count = app(ApplicantUktService::class)->validateUkt($records);

                            Notification::make()
                                ->title(__('spmb.selection.ukt.notifications.validated', ['count' => $count]))
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulkCancelValidationUkt')
                        ->label(__('spmb.selection.ukt.actions.cancel_validation'))
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $count = app(ApplicantUktService::class)->cancelValidation($records);

                            Notification::make()
                                ->title(__('spmb.selection.ukt.notifications.validation_cancelled', ['count' => $count]))
                                ->warning()
                                ->send();
                        }),
                ])->label(__('spmb.selection.common.actions_dropdown')),
            ]);
    }
}
