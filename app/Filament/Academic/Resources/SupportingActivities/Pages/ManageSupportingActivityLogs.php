<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages;

use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Models\Academic\SupportingActivity;
use App\Models\Academic\SupportingActivityLog;
use App\Services\Academic\SupportingActivityService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Record Sub-Navigation Tab 4 (Rincian Kegiatan) for SupportingActivityResource
 * ({record}/rincian-kegiatan).
 */
class ManageSupportingActivityLogs extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = SupportingActivityResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.supporting-activities.manage-logs';

    /**
     * Logic-free Activity Summary Strip payload.
     *
     * @var array<string, string>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('supporting_activity.subnav.logs');
    }

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.logs.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('supporting_activity.logs.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('supporting_activity.subnav.logs');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof SupportingActivity && SupportingActivityResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var SupportingActivity $activity */
        $activity = $this->record;
        $this->summaryViewData = app(SupportingActivityService::class)->buildActivitySummaryHeader($activity);
    }

    public function canManage(): bool
    {
        return $this->record instanceof SupportingActivity
            && SupportingActivityResource::canEdit($this->record);
    }

    /**
     * Shared native Filament 5 form schema used by CreateSupportingActivityLog & EditSupportingActivityLog.
     *
     * @return list<Section>
     */
    public static function buildLogFormComponents(
        SupportingActivity $activity,
        ?int $includeSupervisorId = null,
    ): array {
        return [
            Section::make(__('supporting_activity.logs.sections.detail'))
                ->columns(1)
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            DatePicker::make('activity_date')
                                ->label(__('supporting_activity.logs.fields.activity_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false)
                                ->default(static fn (): string => now()->toDateString())
                                ->required(),

                            Select::make('supporting_activity_supervisor_id')
                                ->label(__('supporting_activity.logs.fields.supervisor'))
                                ->placeholder(__('supporting_activity.logs.fields.supervisor_placeholder'))
                                ->options(static fn (): array => app(SupportingActivityService::class)
                                    ->getActivitySupervisorOptions($activity, $includeSupervisorId))
                                ->searchable()
                                ->native(false)
                                ->required(),
                        ]),

                    TextInput::make('topic')
                        ->label(__('supporting_activity.logs.fields.topic'))
                        ->maxLength(255)
                        ->nullable(),

                    Textarea::make('description')
                        ->label(__('supporting_activity.logs.fields.description'))
                        ->rows(5)
                        ->nullable(),
                ]),

            Section::make(__('supporting_activity.logs.sections.supporting'))
                ->columns(1)
                ->schema([
                    Repeater::make('supporting_links')
                        ->label(__('supporting_activity.logs.fields.links'))
                        ->simple(
                            TextInput::make('url')
                                ->url()
                                ->placeholder(__('supporting_activity.logs.fields.link_placeholder'))
                                ->maxLength(500)
                                ->nullable(),
                        )
                        ->addActionLabel(__('supporting_activity.logs.actions.add_link'))
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->deleteAction(static fn (Action $action): Action => $action->color('danger')),

                    Repeater::make('supporting_attachments')
                        ->label(__('supporting_activity.logs.fields.attachments'))
                        ->addActionLabel(__('supporting_activity.logs.actions.add_attachment'))
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                        ->schema([
                            FileUpload::make('file')
                                ->hiddenLabel()
                                ->disk('public')
                                ->directory('supporting-activity-logs')
                                ->acceptedFileTypes([
                                    'image/jpeg',
                                    'application/pdf',
                                ])
                                ->maxSize(2048)
                                ->helperText(__('supporting_activity.logs.fields.attachments_helper'))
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
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('supporting_activity.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => SupportingActivityResource::getUrl('index', panel: 'academic')),

            Action::make('createLog')
                ->label(__('supporting_activity.actions.add'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => SupportingActivityResource::getUrl('create-log', ['record' => $this->record], panel: 'academic')),
        ];
    }

    public function table(Table $table): Table
    {
        /** @var SupportingActivity $activity */
        $activity = $this->record;

        return $table
            ->query(fn (): Builder => SupportingActivityLog::query()
                ->where('supporting_activity_id', (int) $activity->getKey())
                ->with('supervisor')
                ->orderByDesc('activity_date')
                ->orderByDesc('id'))
            ->recordActionsColumnLabel(__('supporting_activity.logs.columns.actions'))
            ->columns([
                TextColumn::make('no')
                    ->label(__('supporting_activity.logs.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('activity_date')
                    ->label(__('supporting_activity.logs.columns.activity_date'))
                    ->formatStateUsing(static fn (SupportingActivityLog $record): string => app(SupportingActivityService::class)
                        ->formatDateDisplay($record->activity_date))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('supervisor.name')
                    ->label(__('supporting_activity.logs.columns.supervisor'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('author_name')
                    ->label(__('supporting_activity.logs.columns.author'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('topic')
                    ->label(__('supporting_activity.logs.columns.topic'))
                    ->placeholder('-')
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('viewLog')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->label(__('supporting_activity.actions.detail'))
                    ->tooltip(__('supporting_activity.actions.detail'))
                    ->url(fn (SupportingActivityLog $record): string => SupportingActivityResource::getUrl('view-log', [
                        'record' => $this->record,
                        'log' => $record,
                    ], panel: 'academic')),

                Action::make('editLog')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->label(__('supporting_activity.actions.edit'))
                    ->tooltip(__('supporting_activity.actions.edit'))
                    ->visible(fn (): bool => $this->canManage())
                    ->url(fn (SupportingActivityLog $record): string => SupportingActivityResource::getUrl('edit-log', [
                        'record' => $this->record,
                        'log' => $record,
                    ], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->label(__('supporting_activity.actions.delete'))
                    ->tooltip(__('supporting_activity.actions.delete'))
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('supporting_activity.logs.modals.delete_heading'))
                    ->modalDescription(__('supporting_activity.logs.modals.delete_description'))
                    ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                    ->successNotificationTitle(__('supporting_activity.logs.notifications.deleted')),
            ])
            ->emptyStateHeading(__('supporting_activity.logs.empty_table'));
    }
}
