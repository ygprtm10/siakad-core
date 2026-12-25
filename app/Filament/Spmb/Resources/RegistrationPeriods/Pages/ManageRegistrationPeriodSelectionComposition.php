<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Exceptions\AdmissionException;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\Concerns\HasPeriodSummaryHeader;
use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackSelectionComposition;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionType;
use App\Services\Admission\RegistrationPeriodCopyService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Dedicated sub-navigation page for managing Selection Weight Composition (Komposisi Seleksi)
 * with top Selection Type filter, Period Summary header, and Copy modal action.
 */
class ManageRegistrationPeriodSelectionComposition extends ManageRelatedRecords
{
    use HasPeriodSummaryHeader;

    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'selectionCompositions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.selection_composition');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.selection_composition.title'), $this->getRecordTitle());
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->buildBackToListAction(),
            Action::make('copyData')
                ->label(__('spmb.registration_periods.actions.copy'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->modalHeading(__('spmb.registration_periods.selection_composition.copy_modal.heading'))
                ->modalDescription(__('spmb.registration_periods.selection_composition.copy_modal.description'))
                ->modalSubmitActionLabel(__('spmb.registration_periods.actions.copy'))
                ->schema([
                    Select::make('source_track_id')
                        ->label(__('spmb.program_distributions.fields.source_track'))
                        ->options(fn (): array => $this->getOtherPeriodSelectOptions())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Toggle::make('overwrite_existing')
                        ->label(__('spmb.registration_periods.copy.overwrite_existing'))
                        ->default(false),
                ])
                ->action(function (array $data): void {
                    /** @var AdmissionTrack $targetTrack */
                    $targetTrack = $this->getOwnerRecord();
                    $sourceTrack = AdmissionTrack::query()->findOrFail((int) $data['source_track_id']);

                    try {
                        $result = app(RegistrationPeriodCopyService::class)->copySelectionCompositions(
                            sourceTrack: $sourceTrack,
                            targetTrack: $targetTrack,
                            overwriteExisting: (bool) ($data['overwrite_existing'] ?? false),
                        );

                        Notification::make()
                            ->title(__('spmb.registration_periods.copy.notifications.copied', [
                                'created' => $result['created'],
                                'updated' => $result['updated'],
                                'skipped' => $result['skipped'],
                            ]))
                            ->success()
                            ->send();
                    } catch (AdmissionException $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $this->buildPeriodSubTabContent($schema);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_selection_type_id')
                ->label(__('spmb.registration_periods.selection_composition.fields.selection_type'))
                ->options(static fn (): array => RefSelectionType::query()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(static fn (RefSelectionType $type): array => [
                        $type->getKey() => sprintf('%s - %s', $type->code, $type->name),
                    ])
                    ->all())
                ->default(fn (): ?int => filled($this->tableFilters['ref_selection_type_id']['value'] ?? null)
                    ? (int) $this->tableFilters['ref_selection_type_id']['value']
                    : null)
                ->searchable()
                ->preload()
                ->live()
                ->required()
                ->columnSpanFull(),
            Select::make('ref_program_type_id')
                ->label(__('spmb.registration_periods.selection_composition.fields.program_type'))
                ->options(static fn (): array => RefProgramType::query()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(static fn (RefProgramType $type): array => [
                        $type->getKey() => $type->code === $type->name
                            ? $type->name
                            : sprintf('%s — %s', $type->code, $type->name),
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->live()
                ->required(),
            Select::make('ref_selection_composition_id')
                ->label(__('spmb.registration_periods.selection_composition.fields.composition'))
                ->options(static fn (): array => RefSelectionComposition::query()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(static fn (RefSelectionComposition $composition): array => [
                        $composition->getKey() => sprintf('%s - %s', $composition->code, $composition->name),
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: AdmissionTrackSelectionComposition::class,
                    column: 'ref_selection_composition_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                        ->where('admission_track_id', $this->getOwnerRecord()->getKey())
                        ->where('ref_selection_type_id', (int) $get('ref_selection_type_id'))
                        ->where('ref_program_type_id', (int) $get('ref_program_type_id')),
                ),
            TextInput::make('weight_percentage')
                ->label(__('spmb.registration_periods.selection_composition.fields.weight_percentage'))
                ->numeric()
                ->suffix('%')
                ->default(100)
                ->minValue(0)
                ->maxValue(100)
                ->step(0.01)
                ->required()
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with([
                'selectionType',
                'programType',
                'selectionComposition',
            ]))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('programType.name')
                    ->label(__('spmb.registration_periods.selection_composition.columns.program_type'))
                    ->description(static fn (AdmissionTrackSelectionComposition $record): ?string => $record->selectionType !== null
                        ? sprintf('%s - %s', $record->selectionType->code, $record->selectionType->name)
                        : null)
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('selectionComposition.name')
                    ->label(__('spmb.registration_periods.selection_composition.columns.composition'))
                    ->formatStateUsing(static fn (mixed $state, AdmissionTrackSelectionComposition $record): string => $record->selectionComposition !== null
                        ? sprintf('%s - %s', $record->selectionComposition->code, $record->selectionComposition->name)
                        : '-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('weight_percentage')
                    ->label(__('spmb.registration_periods.selection_composition.columns.weight_percentage'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.').'%')
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_selection_type_id')
                    ->label(__('spmb.registration_periods.selection_composition.filters.selection_type'))
                    ->placeholder(__('spmb.registration_periods.filters.all'))
                    ->options(static fn (): array => RefSelectionType::query()
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(static fn (RefSelectionType $type): array => [
                            $type->getKey() => sprintf('%s - %s', $type->code, $type->name),
                        ])
                        ->all())
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->headerActions([
                CreateAction::make()
                    ->label(__('spmb.registration_periods.selection_composition.actions.create'))
                    ->icon(Heroicon::OutlinedPlus),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
