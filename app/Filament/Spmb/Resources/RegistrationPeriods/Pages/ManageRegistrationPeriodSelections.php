<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Exceptions\AdmissionException;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionTypes\SelectionTypeResource;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\Concerns\HasPeriodSummaryHeader;
use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackSelection;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Reference\RefSelectionType;
use App\Models\Reference\StudyProgram;
use App\Services\Admission\RegistrationPeriodCopyService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\Callout;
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
 * Sub-navigation page managing Selection Stages (Seleksi Pendaftaran) per study program
 * for a Registration Period with top Study Program filter, info banner, and Copy modal.
 */
class ManageRegistrationPeriodSelections extends ManageRelatedRecords
{
    use HasPeriodSummaryHeader;

    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'selections';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.selections');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.selections.title'), $this->getRecordTitle());
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->buildBackToListAction(),
            Action::make('copyData')
                ->label(__('spmb.registration_periods.actions.copy'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->modalHeading(__('spmb.registration_periods.selections.copy_modal.heading'))
                ->modalDescription(__('spmb.registration_periods.selections.copy_modal.description'))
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
                        $result = app(RegistrationPeriodCopyService::class)->copySelections(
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
        return $this->buildPeriodSubTabContent($schema, [
            Callout::make()
                ->info()
                ->description(__('spmb.registration_periods.selections.notice'))
                ->actions([
                    Action::make('openSelectionSchedule')
                        ->label(__('spmb.registration_periods.selections.notice_link_label'))
                        ->url(static fn (): string => SelectionTypeResource::getUrl('index')),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_study_program_id')
                ->label(__('spmb.registration_periods.selections.fields.study_program'))
                ->options(fn (): array => $this->getPeriodStudyProgramOptions(fallbackToAllActive: true))
                ->default(fn (): ?int => filled($this->tableFilters['ref_study_program_id']['value'] ?? null)
                    ? (int) $this->tableFilters['ref_study_program_id']['value']
                    : null)
                ->searchable()
                ->preload()
                ->live()
                ->required()
                ->columnSpanFull(),
            Select::make('ref_selection_type_id')
                ->label(__('spmb.registration_periods.selections.fields.selection_type'))
                ->options(static fn (): array => RefSelectionType::query()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(static fn (RefSelectionType $type): array => [
                        $type->getKey() => sprintf('%s - %s', $type->code, $type->name),
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: AdmissionTrackSelection::class,
                    column: 'ref_selection_type_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                        ->where('admission_track_id', $this->getOwnerRecord()->getKey())
                        ->where('ref_study_program_id', (int) $get('ref_study_program_id')),
                )
                ->columnSpanFull(),
            TextInput::make('sequence_order')
                ->label(__('spmb.registration_periods.selections.fields.sequence_order'))
                ->numeric()
                ->integer()
                ->default(1)
                ->minValue(1)
                ->maxValue(255)
                ->required(),
            TextInput::make('weight_percentage')
                ->label(__('spmb.registration_periods.selections.fields.weight_percentage'))
                ->numeric()
                ->suffix('%')
                ->default(100)
                ->minValue(0)
                ->maxValue(100)
                ->step(0.01)
                ->required(),
            DatePicker::make('start_date')
                ->label(__('spmb.registration_periods.selections.fields.start_date'))
                ->nullable(),
            DatePicker::make('end_date')
                ->label(__('spmb.registration_periods.selections.fields.end_date'))
                ->afterOrEqual('start_date')
                ->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['studyProgram', 'selectionType']))
            ->defaultSort('sequence_order')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.program_distributions.columns.no'))
                    ->rowIndex(),
                TextColumn::make('selection_label')
                    ->label(__('spmb.registration_periods.selections.columns.selection'))
                    ->state(static fn (AdmissionTrackSelection $record): string => $record->selectionType !== null
                        ? sprintf('%s - %s', $record->selectionType->code, $record->selectionType->name)
                        : '-')
                    ->description(static fn (AdmissionTrackSelection $record): ?string => $record->studyProgram !== null
                        ? sprintf('%s - %s', $record->studyProgram->degree_level, $record->studyProgram->name)
                        : null)
                    ->weight(FontWeight::SemiBold)
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                        'selectionType',
                        static fn (Builder $typeQuery): Builder => $typeQuery
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%"),
                    )),
                TextColumn::make('sequence_order')
                    ->label(__('spmb.registration_periods.selections.columns.sequence_order'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('weight_percentage')
                    ->label(__('spmb.registration_periods.selections.columns.weight_percentage'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.').'%')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label(__('spmb.registration_periods.selections.columns.start_date'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(__('spmb.registration_periods.selections.columns.end_date'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_study_program_id')
                    ->label(__('spmb.registration_periods.selections.filters.study_program'))
                    ->placeholder(__('spmb.registration_periods.filters.all'))
                    ->options(fn (): array => $this->getPeriodStudyProgramOptions())
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->headerActions([
                CreateAction::make()
                    ->label(__('spmb.registration_periods.selections.actions.create'))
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

    /**
     * Build study program select options assigned to the current registration period.
     *
     * @return array<int, string>
     */
    private function getPeriodStudyProgramOptions(bool $fallbackToAllActive = false): array
    {
        /** @var AdmissionTrack $owner */
        $owner = $this->getOwnerRecord();

        $assigned = $owner->studyProgramDistributions()
            ->with('studyProgram')
            ->get()
            ->filter(static fn (AdmissionTrackStudyProgram $row): bool => $row->studyProgram !== null)
            ->sortBy(static fn (AdmissionTrackStudyProgram $row): string => sprintf(
                '%s-%s',
                (string) $row->studyProgram?->degree_level,
                (string) $row->studyProgram?->name,
            ))
            ->mapWithKeys(static fn (AdmissionTrackStudyProgram $row): array => [
                (int) $row->ref_study_program_id => $row->formatted_program_name,
            ])
            ->all();

        if ($assigned !== [] || ! $fallbackToAllActive) {
            return $assigned;
        }

        return StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('degree_level')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (StudyProgram $program): array => [
                $program->getKey() => sprintf('%s - %s', $program->degree_level, $program->name),
            ])
            ->all();
    }
}
