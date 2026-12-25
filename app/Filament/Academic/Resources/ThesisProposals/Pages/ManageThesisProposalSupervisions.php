<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalSupervision;
use App\Services\Academic\ThesisProposalService;
use App\Services\Academic\ThesisProposalWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Record Sub-Navigation Page inside ThesisProposalResource:
 * Bimbingan Proposal ({record}/bimbingan-proposal).
 */
class ManageThesisProposalSupervisions extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = ThesisProposalResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.thesis-proposals.manage-thesis-proposal-supervisions';

    /**
     * Logic-free summary strip view data.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.subnav.supervisions');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.supervisions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.supervisions.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.subnav.supervisions');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ThesisProposal && ThesisProposalResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $this->summaryViewData = app(ThesisProposalWorkflowService::class)->buildProposalSummaryHeader($proposal);
    }

    public function canManage(): bool
    {
        return $this->record instanceof ThesisProposal
            && ThesisProposalResource::canEdit($this->record);
    }

    /**
     * Shared native Filament 5 form schema used by CreateThesisProposalSupervision
     * and EditThesisProposalSupervision.
     *
     * @return list<Section>
     */
    public static function buildSupervisionFormComponents(
        ThesisProposal $proposal,
        ?int $includeEmployeeId = null,
    ): array {
        return [
            Section::make()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Group::make([
                        TextInput::make('supervision_number')
                            ->label(__('academic.thesis_proposals.supervisions.fields.supervision_number'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(999)
                            ->maxLength(3)
                            ->helperText(__('academic.thesis_proposals.supervisions.fields.supervision_number_helper'))
                            ->required(),

                        Select::make('employee_id')
                            ->label(__('academic.thesis_proposals.supervisions.fields.supervisor'))
                            ->placeholder(__('academic.thesis_proposals.supervisions.placeholders.select_supervisor'))
                            ->options(static fn (): array => app(ThesisProposalWorkflowService::class)
                                ->getSupervisionLecturerOptions($proposal, $includeEmployeeId))
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        DatePicker::make('supervision_date')
                            ->label(__('academic.thesis_proposals.supervisions.fields.supervision_date'))
                            ->displayFormat('d-m-Y')
                            ->format('Y-m-d')
                            ->native(false)
                            ->default(static fn (): string => now()->toDateString())
                            ->required(),
                    ])->columns(1),

                    Group::make([
                        TextInput::make('topic')
                            ->label(__('academic.thesis_proposals.supervisions.fields.topic'))
                            ->maxLength(255)
                            ->required(),

                        Checkbox::make('is_approved')
                            ->label(__('academic.thesis_proposals.supervisions.fields.is_approved_label'))
                            ->default(false),
                    ])->columns(1),

                    Textarea::make('discussion')
                        ->label(__('academic.thesis_proposals.supervisions.fields.discussion'))
                        ->placeholder(__('academic.thesis_proposals.supervisions.placeholders.discussion'))
                        ->rows(6)
                        ->columnSpanFull()
                        ->nullable(),
                ]),

            Section::make(__('academic.thesis_proposals.supervisions.sections.supporting_files'))
                ->columns(1)
                ->schema([
                    Repeater::make('supporting_links')
                        ->label(__('academic.thesis_proposals.supervisions.fields.links'))
                        ->schema([
                            TextInput::make('url')
                                ->hiddenLabel()
                                ->url()
                                ->placeholder(__('academic.thesis_proposals.supervisions.placeholders.link_url'))
                                ->maxLength(500)
                                ->nullable(),
                        ])
                        ->addActionLabel(__('academic.thesis_proposals.supervisions.actions.add_link'))
                        ->reorderable(false)
                        ->defaultItems(1)
                        ->deleteAction(static fn (Action $action): Action => $action->color('danger')),

                    FileUpload::make('supporting_attachments')
                        ->label(__('academic.thesis_proposals.supervisions.fields.attachments'))
                        ->multiple()
                        ->disk('public')
                        ->directory('proposal-supervisions')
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
                        ->helperText(__('academic.thesis_proposals.supervisions.fields.attachments_helper'))
                        ->downloadable()
                        ->openable(),
                ]),
        ];
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.thesis_proposals.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),

            Action::make('createSupervision')
                ->label(__('academic.thesis_proposals.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => ThesisProposalResource::getUrl('create-supervision', [
                    'record' => $this->record,
                ], panel: 'academic')),
        ];
    }

    /**
     * Native Filament 5 table listing proposal supervision sessions.
     */
    public function table(Table $table): Table
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        return $table
            ->query(fn (): Builder => ThesisProposalSupervision::query()
                ->where('thesis_proposal_id', $proposal->getKey())
                ->with('lecturer')
                ->orderBy('supervision_number')
                ->orderBy('id'))
            ->recordActionsColumnLabel(__('academic.thesis_proposals.supervisions.columns.actions'))
            ->columns([
                TextColumn::make('supervision_number')
                    ->label(__('academic.thesis_proposals.supervisions.columns.no'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('supervision_date')
                    ->label(__('academic.thesis_proposals.supervisions.columns.date'))
                    ->formatStateUsing(static fn (ThesisProposalSupervision $record): string => app(ThesisProposalService::class)
                        ->formatDateShort($record->supervision_date))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('lecturer.full_name_with_titles')
                    ->label(__('academic.thesis_proposals.supervisions.columns.supervisor'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('topic')
                    ->label(__('academic.thesis_proposals.supervisions.columns.topic'))
                    ->wrap(),

                IconColumn::make('is_approved')
                    ->label(__('academic.thesis_proposals.supervisions.columns.approved'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('viewSupervision')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.detail'))
                    ->tooltip(__('academic.thesis_proposals.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(fn (ThesisProposalSupervision $record): string => ThesisProposalResource::getUrl('view-supervision', [
                        'record' => $this->record,
                        'supervision' => $record,
                    ], panel: 'academic')),

                Action::make('editSupervision')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.edit'))
                    ->tooltip(__('academic.thesis_proposals.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(fn (): bool => $this->canManage())
                    ->url(fn (ThesisProposalSupervision $record): string => ThesisProposalResource::getUrl('edit-supervision', [
                        'record' => $this->record,
                        'supervision' => $record,
                    ], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.delete'))
                    ->tooltip(__('academic.thesis_proposals.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.thesis_proposals.supervisions.modals.delete_heading'))
                    ->modalDescription(__('academic.thesis_proposals.supervisions.modals.delete_description'))
                    ->successNotificationTitle(__('academic.thesis_proposals.supervisions.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.thesis_proposals.supervisions.empty_table'));
    }
}
