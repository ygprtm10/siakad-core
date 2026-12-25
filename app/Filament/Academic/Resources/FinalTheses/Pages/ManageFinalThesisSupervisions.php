<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisSupervision;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Record Sub-Navigation Page inside FinalThesisResource:
 * Bimbingan ({record}/bimbingan).
 */
class ManageFinalThesisSupervisions extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = FinalThesisResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.final-theses.manage-final-thesis-supervisions';

    /**
     * Logic-free TA summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.subnav.supervisions');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.supervisions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.supervisions.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.subnav.supervisions');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis && FinalThesisResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $this->summaryViewData = app(FinalThesisService::class)->buildThesisSummaryHeader($thesis);
    }

    public function canManage(): bool
    {
        return $this->record instanceof FinalThesis
            && FinalThesisResource::canEdit($this->record);
    }

    /**
     * Determine whether this thesis currently has at least one supervision record.
     */
    public function hasAnySupervisions(): bool
    {
        return $this->record instanceof FinalThesis
            && $this->record->supervisions()->exists();
    }

    /**
     * Shared native Filament 5 form schema used by CreateFinalThesisSupervision
     * and EditFinalThesisSupervision.
     *
     * @return list<Section>
     */
    public static function buildSupervisionFormComponents(
        FinalThesis $thesis,
        ?int $includeEmployeeId = null,
    ): array {
        return [
            Section::make()
                ->columns(1)
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            TextInput::make('supervision_number')
                                ->label(__('academic.final_theses.supervisions.fields.supervision_number'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(999)
                                ->required(),

                            DatePicker::make('supervision_date')
                                ->label(__('academic.final_theses.supervisions.fields.supervision_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false)
                                ->default(static fn (): string => now()->toDateString())
                                ->required(),

                            Select::make('employee_id')
                                ->label(__('academic.final_theses.supervisions.fields.supervisor'))
                                ->placeholder(__('academic.final_theses.supervisions.placeholders.select_supervisor'))
                                ->options(static fn (): array => app(FinalThesisService::class)
                                    ->getSupervisionLecturerOptions($thesis, $includeEmployeeId))
                                ->searchable()
                                ->native(false)
                                ->nullable(),

                            TextInput::make('topic')
                                ->label(__('academic.final_theses.supervisions.fields.topic'))
                                ->maxLength(255)
                                ->required(),

                            Select::make('stage_name')
                                ->label(__('academic.final_theses.supervisions.fields.stage'))
                                ->options(static fn (): array => app(FinalThesisService::class)
                                    ->getSupervisionStageOptions($thesis))
                                ->default(static fn (): string => (string) ($thesis->current_stage_name ?: FinalThesisService::INITIAL_STAGE_NAME))
                                ->native(false)
                                ->required(),

                            Toggle::make('is_approved')
                                ->label(__('academic.final_theses.supervisions.fields.is_approved_label'))
                                ->default(false)
                                ->inline(false),
                        ]),

                    Textarea::make('description')
                        ->label(__('academic.final_theses.supervisions.fields.description'))
                        ->placeholder(__('academic.final_theses.supervisions.placeholders.description'))
                        ->rows(6)
                        ->columnSpanFull()
                        ->nullable(),
                ]),

            Section::make(__('academic.final_theses.supervisions.sections.supporting'))
                ->columns(1)
                ->schema([
                    Repeater::make('supporting_links')
                        ->label(__('academic.final_theses.supervisions.fields.links'))
                        ->simple(
                            TextInput::make('url')
                                ->url()
                                ->placeholder(__('academic.final_theses.supervisions.placeholders.link_url'))
                                ->maxLength(500)
                                ->nullable(),
                        )
                        ->addActionLabel(__('academic.final_theses.supervisions.actions.add_link'))
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->deleteAction(static fn (Action $action): Action => $action->color('danger')),

                    Repeater::make('supporting_attachments')
                        ->label(__('academic.final_theses.supervisions.fields.attachments'))
                        ->addActionLabel(__('academic.final_theses.supervisions.actions.add_attachment'))
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                        ->schema([
                            FileUpload::make('file')
                                ->hiddenLabel()
                                ->disk('public')
                                ->directory('final-thesis-supervisions')
                                ->acceptedFileTypes([
                                    'application/pdf',
                                    'image/jpeg',
                                    'image/png',
                                    'application/msword',
                                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                    'application/vnd.ms-powerpoint',
                                    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                    'application/vnd.ms-excel',
                                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                ])
                                ->maxSize(2048)
                                ->helperText(__('academic.final_theses.supervisions.fields.attachments_helper'))
                                ->downloadable()
                                ->openable()
                                ->nullable(),
                        ]),
                ]),
        ];
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.final_theses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisResource::getUrl('index', panel: 'academic')),

            Action::make('createSupervision')
                ->label(__('academic.final_theses.supervisions.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->url(function (): string {
                    $params = ['record' => $this->record];
                    $filters = is_array($this->tableFilters) ? $this->tableFilters : [];
                    $stageFilter = is_string($filters['stage_name']['value'] ?? null)
                        ? trim($filters['stage_name']['value'])
                        : '';

                    if ($stageFilter !== '') {
                        $params['tahap'] = $stageFilter;
                    }

                    return FinalThesisResource::getUrl('create-supervision', $params, panel: 'academic');
                }),

            ActionGroup::make([
                Action::make('printAllSupervisions')
                    ->label(__('academic.final_theses.supervisions.actions.print_all'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (): string => route('academic.final-theses.supervisions.print', [
                        'finalThesis' => $this->record,
                    ]))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.final_theses.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Native Filament 5 table listing final thesis supervision sessions.
     */
    public function table(Table $table): Table
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        return $table
            ->heading(__('academic.final_theses.supervisions.section_heading'))
            ->query(fn (): Builder => FinalThesisSupervision::query()
                ->where('final_thesis_id', $thesis->getKey())
                ->with('lecturer')
                ->orderBy('supervision_number')
                ->orderBy('id'))
            ->recordActionsColumnLabel(__('academic.final_theses.supervisions.columns.actions'))
            ->columns([
                TextColumn::make('supervision_number')
                    ->label(__('academic.final_theses.supervisions.columns.no'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('supervision_date')
                    ->label(__('academic.final_theses.supervisions.columns.date'))
                    ->formatStateUsing(static fn (FinalThesisSupervision $record): string => app(FinalThesisService::class)
                        ->formatDateShort($record->supervision_date))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('stage_name')
                    ->label(__('academic.final_theses.supervisions.columns.stage'))
                    ->badge()
                    ->color('info')
                    ->wrap(),

                TextColumn::make('lecturer.full_name_with_titles')
                    ->label(__('academic.final_theses.supervisions.columns.supervisor'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('topic')
                    ->label(__('academic.final_theses.supervisions.columns.topic'))
                    ->wrap(),

                IconColumn::make('is_approved')
                    ->label(__('academic.final_theses.supervisions.columns.approved'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('stage_name')
                    ->label(__('academic.final_theses.supervisions.fields.stage'))
                    ->options(fn (): array => app(FinalThesisService::class)->getSupervisionStageOptions($thesis))
                    ->native(false),
            ])
            ->recordActions([
                Action::make('viewSupervision')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.final_theses.supervisions.actions.detail'))
                    ->tooltip(__('academic.final_theses.supervisions.actions.detail'))
                    ->icon('heroicon-m-eye')
                    ->color('info')
                    ->url(fn (FinalThesisSupervision $record): string => FinalThesisResource::getUrl('view-supervision', [
                        'record' => $this->record,
                        'supervision' => $record,
                    ], panel: 'academic')),

                Action::make('editSupervision')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.final_theses.actions.edit'))
                    ->tooltip(__('academic.final_theses.actions.edit'))
                    ->icon('heroicon-m-pencil-square')
                    ->color('warning')
                    ->visible(fn (): bool => $this->canManage())
                    ->url(fn (FinalThesisSupervision $record): string => FinalThesisResource::getUrl('edit-supervision', [
                        'record' => $this->record,
                        'supervision' => $record,
                    ], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.final_theses.actions.delete'))
                    ->tooltip(__('academic.final_theses.actions.delete'))
                    ->icon('heroicon-m-trash')
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->modalHeading(__('academic.final_theses.supervisions.modals.delete_heading'))
                    ->modalDescription(__('academic.final_theses.supervisions.modals.delete_description'))
                    ->successNotificationTitle(__('academic.final_theses.supervisions.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.final_theses.supervisions.empty_callout'));
    }
}
