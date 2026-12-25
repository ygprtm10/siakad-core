<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Exceptions\AdmissionException;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionRequirements\SelectionRequirementResource;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\Concerns\HasPeriodSummaryHeader;
use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackRequirement;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionRequirement;
use App\Services\Admission\RegistrationPeriodCopyService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Sub-navigation page managing Registration Requirements (Syarat Pendaftaran)
 * linked to a Registration Period with Requirement Type filter, info banner, and Copy modal.
 */
class ManageRegistrationPeriodRequirements extends ManageRelatedRecords
{
    use HasPeriodSummaryHeader;

    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'trackRequirements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.requirements');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.requirements.title'), $this->getRecordTitle());
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->buildBackToListAction(),
            Action::make('copyData')
                ->label(__('spmb.registration_periods.actions.copy'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->modalHeading(__('spmb.registration_periods.requirements.copy_modal.heading'))
                ->modalDescription(__('spmb.registration_periods.requirements.copy_modal.description'))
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
                        $result = app(RegistrationPeriodCopyService::class)->copyRequirements(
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
                ->description(__('spmb.registration_periods.requirements.notice'))
                ->actions([
                    Action::make('manageSelectionRequirements')
                        ->label(__('spmb.selection_references.selection_requirements.navigation_label'))
                        ->url(static fn (): string => SelectionRequirementResource::getUrl('index')),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_requirement_type_id')
                ->label(__('spmb.registration_periods.requirements.fields.requirement_type'))
                ->options(static fn (): array => RefRequirementType::query()
                    ->orderBy('code')
                    ->pluck('name', 'id')
                    ->all())
                ->default(fn (): ?int => filled($this->tableFilters['ref_requirement_type_id']['value'] ?? null)
                    ? (int) $this->tableFilters['ref_requirement_type_id']['value']
                    : null)
                ->searchable()
                ->preload()
                ->live()
                ->required()
                ->columnSpanFull(),
            Select::make('ref_selection_requirement_id')
                ->label(__('spmb.registration_periods.requirements.fields.requirement'))
                ->options(static fn (): array => RefSelectionRequirement::query()
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(static fn (RefSelectionRequirement $req): array => [
                        $req->getKey() => filled($req->code)
                            ? sprintf('%s - %s', $req->code, $req->name)
                            : $req->name,
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: AdmissionTrackRequirement::class,
                    column: 'ref_selection_requirement_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                        ->where('admission_track_id', $this->getOwnerRecord()->getKey())
                        ->where('ref_requirement_type_id', (int) $get('ref_requirement_type_id')),
                )
                ->columnSpanFull(),
            Checkbox::make('is_mandatory')
                ->label(__('spmb.registration_periods.requirements.fields.is_mandatory'))
                ->default(true),
            Checkbox::make('requires_upload')
                ->label(__('spmb.registration_periods.requirements.fields.requires_upload'))
                ->default(true),
            TextInput::make('document_count')
                ->label(__('spmb.registration_periods.requirements.fields.document_count'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(255)
                ->default(1)
                ->nullable()
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with([
                'requirementType',
                'selectionRequirement',
            ]))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.program_distributions.columns.no'))
                    ->rowIndex(),
                TextColumn::make('selectionRequirement.name')
                    ->label(__('spmb.registration_periods.requirements.columns.requirement'))
                    ->description(static fn (AdmissionTrackRequirement $record): ?string => $record->requirementType?->name)
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_mandatory')
                    ->label(__('spmb.registration_periods.requirements.columns.is_mandatory'))
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('requires_upload')
                    ->label(__('spmb.registration_periods.requirements.columns.requires_upload'))
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('document_count')
                    ->label(__('spmb.registration_periods.requirements.columns.document_count'))
                    ->numeric()
                    ->alignCenter()
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_requirement_type_id')
                    ->label(__('spmb.registration_periods.requirements.filters.requirement_type'))
                    ->placeholder(__('spmb.registration_periods.filters.all'))
                    ->options(static fn (): array => RefRequirementType::query()
                        ->orderBy('code')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->headerActions([
                CreateAction::make()
                    ->label(__('spmb.registration_periods.requirements.actions.create'))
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
