<?php

namespace App\Filament\Pages\Feeder;

use App\Enums\FeederBatchStatus;
use App\Enums\FeederEntityType;
use App\Enums\UserRole;
use App\Exceptions\FeederException;
use App\Filament\Resources\Feeder\FeederSyncLogs\FeederSyncLogResource;
use App\Models\Feeder\FeederSyncBatch;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\FeederPullService;
use App\Services\Feeder\FeederPushService;
use App\Services\Feeder\NeoFeederClient;
use App\Settings\IntegrationSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Admin Profeeder Bridge & Pre-Flight Check dashboard for testing Neo Feeder, pulling references,
 * reviewing pre-flight blockers with direct edit links, and dispatching queued Bus::batch pushes.
 */
class FeederBridgePage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 1;

    public ?int $selectedPeriodId = null;

    /**
     * Cached pre-flight check result for the currently selected period.
     *
     * @var array<string, mixed>|null
     */
    public ?array $preFlightReport = null;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.feeder');
    }

    public static function getNavigationLabel(): string
    {
        return __('feeder.navigation_label');
    }

    public function getTitle(): string
    {
        return __('feeder.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->hasRole(UserRole::SuperAdmin->value) || $user->can('View:FeederBridgePage'));
    }

    public function mount(): void
    {
        $this->selectedPeriodId = AcademicPeriod::query()->active()->value('id')
            ?? AcademicPeriod::query()->orderByDesc('code')->value('id');

        $this->refreshPreFlightReport();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('feeder.dashboard.sections.controls'))
                ->columns(5)
                ->schema([
                    Select::make('selectedPeriodId')
                        ->label(__('feeder.dashboard.fields.academic_period'))
                        ->options(static fn (): array => AcademicPeriod::query()
                            ->orderByDesc('code')
                            ->pluck('name', 'id')
                            ->all())
                        ->live()
                        ->afterStateUpdated(function (): void {
                            $this->refreshPreFlightReport();
                            $this->resetTable();
                        })
                        ->columnSpan(2),
                    TextEntry::make('feeder_environment')
                        ->label(__('feeder.dashboard.fields.environment'))
                        ->badge()
                        ->color(static fn (): string => app(IntegrationSettings::class)->feeder_sandbox_mode ? 'warning' : 'success')
                        ->state(static fn (): string => app(IntegrationSettings::class)->feeder_sandbox_mode
                            ? __('feeder.dashboard.environments.sandbox')
                            : __('feeder.dashboard.environments.live')),
                    TextEntry::make('total_ready')
                        ->label(__('feeder.dashboard.fields.total_ready'))
                        ->badge()
                        ->color('success')
                        ->state(fn (): int => (int) ($this->getReport()['total_ready'] ?? 0)),
                    TextEntry::make('total_blocked')
                        ->label(__('feeder.dashboard.fields.total_blocked'))
                        ->badge()
                        ->color(fn (): string => ((int) ($this->getReport()['total_blocked'] ?? 0)) > 0 ? 'danger' : 'gray')
                        ->state(fn (): int => (int) ($this->getReport()['total_blocked'] ?? 0)),
                ]),
            Section::make(__('feeder.dashboard.sections.entity_matrix'))
                ->schema([
                    RepeatableEntry::make('entity_matrix_rows')
                        ->hiddenLabel()
                        ->state(fn (): array => $this->getEntityMatrixRows())
                        ->columns(7)
                        ->schema([
                            TextEntry::make('entity_label')
                                ->label(__('feeder.dashboard.fields.entity_name'))
                                ->weight('bold'),
                            TextEntry::make('total_count')
                                ->label(__('feeder.dashboard.fields.total')),
                            TextEntry::make('synced_count')
                                ->label(__('feeder.dashboard.fields.synced'))
                                ->badge()
                                ->color('success'),
                            TextEntry::make('not_synced_count')
                                ->label(__('feeder.dashboard.fields.not_synced'))
                                ->badge()
                                ->color('gray'),
                            TextEntry::make('ready_count')
                                ->label(__('feeder.dashboard.fields.ready'))
                                ->badge()
                                ->color('info'),
                            TextEntry::make('blocked_count')
                                ->label(__('feeder.dashboard.fields.blocked'))
                                ->badge()
                                ->color(static fn (mixed $state): string => (int) $state > 0 ? 'danger' : 'gray'),
                            TextEntry::make('failed_count')
                                ->label(__('feeder.dashboard.fields.failed'))
                                ->badge()
                                ->color(static fn (mixed $state): string => (int) $state > 0 ? 'warning' : 'gray'),
                        ]),
                ]),
            Section::make(__('feeder.dashboard.sections.blockers'))
                ->schema([
                    TextEntry::make('no_blockers_notice')
                        ->hiddenLabel()
                        ->visible(fn (): bool => $this->getBlockerRows() === [])
                        ->color('success')
                        ->state(static fn (): string => __('feeder.dashboard.empty_blockers')),
                    RepeatableEntry::make('preflight_blockers')
                        ->hiddenLabel()
                        ->visible(fn (): bool => $this->getBlockerRows() !== [])
                        ->state(fn (): array => $this->getBlockerRows())
                        ->columns(4)
                        ->schema([
                            TextEntry::make('entity_label')
                                ->label(__('feeder.dashboard.fields.entity_name'))
                                ->badge()
                                ->color('danger'),
                            TextEntry::make('record_label')
                                ->label(__('feeder.dashboard.fields.record_label'))
                                ->weight('bold'),
                            TextEntry::make('message')
                                ->label(__('feeder.dashboard.fields.blocker_reason')),
                            TextEntry::make('edit_url')
                                ->label(__('feeder.dashboard.fields.fix_action'))
                                ->formatStateUsing(static fn (?string $state): string => filled($state)
                                    ? __('feeder.dashboard.fix_record')
                                    : '-')
                                ->url(static fn (?string $state): ?string => filled($state) ? $state : null)
                                ->color('primary')
                                ->openUrlInNewTab(),
                        ]),
                ]),
            Section::make(__('feeder.dashboard.sections.batches'))
                ->schema([
                    EmbeddedTable::make(),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_connection')
                ->label(__('feeder.actions.test_connection'))
                ->icon(Heroicon::OutlinedSignal)
                ->color('gray')
                ->action(function (): void {
                    try {
                        $result = app(NeoFeederClient::class)->testConnection();

                        Notification::make()
                            ->title(__('feeder.notifications.connection_success', [
                                'endpoint' => $result['endpoint'],
                                'count' => $result['functions_count'],
                            ]))
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title(__('feeder.notifications.connection_failed', [
                                'message' => $exception->getMessage(),
                            ]))
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('inspect_dictionary')
                ->label(__('feeder.actions.inspect_dictionary'))
                ->icon(Heroicon::OutlinedBookOpen)
                ->color('gray')
                ->form([
                    TextInput::make('function_name')
                        ->label(__('feeder.dashboard.fields.function_name'))
                        ->default('InsertBiodataMahasiswa')
                        ->required()
                        ->maxLength(120),
                ])
                ->action(function (array $data): void {
                    try {
                        $functionName = trim((string) $data['function_name']);
                        $response = app(NeoFeederClient::class)->getDictionary($functionName);
                        $fields = is_array($response['data'] ?? null) ? $response['data'] : [];

                        Notification::make()
                            ->title(__('feeder.notifications.dictionary_loaded', [
                                'function' => $functionName,
                                'count' => count($fields),
                            ]))
                            ->info()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title(__('feeder.notifications.connection_failed', [
                                'message' => $exception->getMessage(),
                            ]))
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('pull_references')
                ->label(__('feeder.actions.pull_references'))
                ->icon(Heroicon::OutlinedCloudArrowDown)
                ->color('info')
                ->form([
                    CheckboxList::make('targets')
                        ->label(__('feeder.dashboard.fields.pull_targets'))
                        ->options([
                            'regions' => __('feeder.entities.region'),
                            'religions' => __('feeder.entities.religion'),
                            'registration_types' => __('feeder.entities.registration_type'),
                            'study_programs' => __('feeder.entities.study_program'),
                            'academic_periods' => __('feeder.entities.academic_period'),
                        ])
                        ->default(['regions', 'religions', 'registration_types', 'study_programs', 'academic_periods'])
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var User|null $actor */
                    $actor = Auth::user();
                    $pullService = app(FeederPullService::class);
                    $targets = is_array($data['targets'] ?? null) ? $data['targets'] : [];

                    foreach ($targets as $target) {
                        match ($target) {
                            'regions' => $pullService->pullRegions($actor),
                            'religions' => $pullService->pullReligions($actor),
                            'registration_types' => $pullService->pullRegistrationTypes($actor),
                            'study_programs' => $pullService->pullStudyPrograms($actor),
                            'academic_periods' => $pullService->pullAcademicPeriods($actor),
                            default => null,
                        };
                    }

                    $this->refreshPreFlightReport();
                    $this->resetTable();

                    Notification::make()
                        ->title(__('feeder.notifications.pull_completed'))
                        ->success()
                        ->send();
                }),
            Action::make('match_uuids')
                ->label(__('feeder.actions.match_uuids'))
                ->icon(Heroicon::OutlinedLink)
                ->color('info')
                ->requiresConfirmation()
                ->action(function (): void {
                    /** @var User|null $actor */
                    $actor = Auth::user();
                    $period = $this->getSelectedPeriod();
                    $pullService = app(FeederPullService::class);

                    $studentBatch = $pullService->matchInitialStudents($actor, $period);
                    $lecturerBatch = $pullService->matchInitialLecturers($actor, $period);

                    $this->refreshPreFlightReport();
                    $this->resetTable();

                    Notification::make()
                        ->title(__('feeder.notifications.match_completed', [
                            'students' => $studentBatch->success_count,
                            'lecturers' => $lecturerBatch->success_count,
                        ]))
                        ->success()
                        ->send();
                }),
            Action::make('run_preflight')
                ->label(__('feeder.actions.run_preflight'))
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('warning')
                ->action(function (): void {
                    $this->refreshPreFlightReport();
                    $report = $this->getReport();

                    Notification::make()
                        ->title(__('feeder.notifications.preflight_completed', [
                            'ready' => $report['total_ready'],
                            'blocked' => $report['total_blocked'],
                        ]))
                        ->status(((int) $report['total_blocked']) > 0 ? 'warning' : 'success')
                        ->send();
                }),
            Action::make('push_entity')
                ->label(__('feeder.actions.push_entity'))
                ->icon(Heroicon::OutlinedCloudArrowUp)
                ->color('primary')
                ->form([
                    Select::make('entity_type')
                        ->label(__('feeder.dashboard.fields.entity_name'))
                        ->options(collect(FeederEntityType::pushOrder())
                            ->mapWithKeys(static fn (FeederEntityType $type): array => [$type->value => $type->getLabel()])
                            ->all())
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $entityType = FeederEntityType::from((string) $data['entity_type']);
                    /** @var User|null $actor */
                    $actor = Auth::user();
                    $batch = app(FeederPushService::class)->dispatchEntityPush(
                        $entityType,
                        $this->getSelectedPeriod(),
                        $actor,
                    );

                    $this->refreshPreFlightReport();
                    $this->resetTable();

                    if ($batch->status === FeederBatchStatus::PreFlightFailed) {
                        Notification::make()
                            ->title(__('feeder.notifications.push_blocked_all', [
                                'blocked' => $batch->skipped_count,
                            ]))
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(__('feeder.notifications.push_dispatched', [
                            'id' => $batch->id,
                            'total' => $batch->total_records,
                            'skipped' => $batch->skipped_count,
                        ]))
                        ->success()
                        ->send();
                }),
            Action::make('push_semester_cycle')
                ->label(__('feeder.actions.push_semester_cycle'))
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->requiresConfirmation()
                ->action(function (): void {
                    $period = $this->getSelectedPeriod();

                    if ($period === null) {
                        return;
                    }

                    /** @var User|null $actor */
                    $actor = Auth::user();
                    $batch = app(FeederPushService::class)->dispatchSemesterCyclePush($period, $actor);

                    $this->refreshPreFlightReport();
                    $this->resetTable();

                    Notification::make()
                        ->title(__('feeder.notifications.push_dispatched', [
                            'id' => $batch->id,
                            'total' => $batch->total_records,
                            'skipped' => $batch->skipped_count,
                        ]))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => FeederSyncBatch::query()
                ->with(['academicPeriod', 'triggerUser'])
                ->when(
                    $this->selectedPeriodId !== null,
                    fn (Builder $query): Builder => $query->where(function (Builder $scoped): void {
                        $scoped->where('academic_period_id', $this->selectedPeriodId)
                            ->orWhereNull('academic_period_id');
                    }),
                )
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('direction')
                    ->label(__('feeder.dashboard.fields.direction'))
                    ->badge(),
                TextColumn::make('entity_type')
                    ->label(__('feeder.dashboard.fields.entity_name'))
                    ->formatStateUsing(static fn (?FeederEntityType $state): string => $state?->getLabel() ?? '-'),
                TextColumn::make('status')
                    ->label(__('feeder.dashboard.fields.status'))
                    ->badge(),
                TextColumn::make('progress')
                    ->label(__('feeder.dashboard.fields.progress'))
                    ->state(static fn (FeederSyncBatch $record): string => sprintf(
                        '%d / %d / %d',
                        $record->success_count,
                        $record->failed_count,
                        $record->skipped_count,
                    )),
                TextColumn::make('started_at')
                    ->label(__('feeder.dashboard.fields.started_at'))
                    ->dateTime()
                    ->placeholder('-'),
                TextColumn::make('finished_at')
                    ->label(__('feeder.dashboard.fields.finished_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('retry_failed')
                    ->label(__('feeder.actions.retry_failed'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(static fn (FeederSyncBatch $record): bool => $record->failed_count > 0)
                    ->requiresConfirmation()
                    ->action(function (FeederSyncBatch $record): void {
                        try {
                            /** @var User|null $actor */
                            $actor = Auth::user();
                            $retryBatch = app(FeederPushService::class)->retryFailedBatch($record, $actor);

                            $this->refreshPreFlightReport();
                            $this->resetTable();

                            Notification::make()
                                ->title(__('feeder.notifications.retry_dispatched', [
                                    'id' => $retryBatch->id,
                                    'total' => $retryBatch->total_records,
                                ]))
                                ->success()
                                ->send();
                        } catch (FeederException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('view_logs')
                    ->label(__('feeder.dashboard.view_logs'))
                    ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                    ->url(static fn (): string => FeederSyncLogResource::getUrl('index', panel: 'academic')),
            ]);
    }

    /**
     * Refresh the cached pre-flight report for the currently selected period.
     */
    private function refreshPreFlightReport(): void
    {
        $this->preFlightReport = app(FeederPreFlightService::class)->checkAll($this->getSelectedPeriod());
    }

    /**
     * Retrieve the active pre-flight report array, computing it lazily if needed.
     *
     * @return array<string, mixed>
     */
    private function getReport(): array
    {
        if ($this->preFlightReport === null) {
            $this->refreshPreFlightReport();
        }

        return $this->preFlightReport ?? [
            'total_records' => 0,
            'total_ready' => 0,
            'total_blocked' => 0,
            'by_entity' => [],
            'blockers' => [],
        ];
    }

    /**
     * Format per-entity readiness counts for the RepeatableEntry matrix.
     *
     * @return list<array<string, mixed>>
     */
    private function getEntityMatrixRows(): array
    {
        $byEntity = $this->getReport()['by_entity'] ?? [];
        $rows = [];

        foreach (FeederEntityType::pushOrder() as $entityType) {
            $item = $byEntity[$entityType->value] ?? [];
            $rows[] = [
                'entity_label' => $entityType->getLabel(),
                'total_count' => (int) ($item['total_count'] ?? 0),
                'synced_count' => (int) ($item['synced_count'] ?? 0),
                'not_synced_count' => (int) ($item['not_synced_count'] ?? 0),
                'ready_count' => (int) ($item['ready_count'] ?? 0),
                'blocked_count' => (int) ($item['blocked_count'] ?? 0),
                'failed_count' => (int) ($item['failed_count'] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Retrieve pre-flight blockers formatted for the dashboard blocker list.
     *
     * @return list<array<string, mixed>>
     */
    private function getBlockerRows(): array
    {
        $blockers = $this->getReport()['blockers'] ?? [];

        return is_array($blockers) ? array_values($blockers) : [];
    }

    /**
     * Resolve the currently selected academic period.
     */
    private function getSelectedPeriod(): ?AcademicPeriod
    {
        if ($this->selectedPeriodId === null) {
            return AcademicPeriod::query()->active()->first();
        }

        return AcademicPeriod::query()->find($this->selectedPeriodId);
    }
}
