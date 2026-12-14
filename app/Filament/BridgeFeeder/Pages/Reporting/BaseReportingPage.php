<?php

namespace App\Filament\BridgeFeeder\Pages\Reporting;

use App\Enums\BridgefeederEntityType;
use App\Enums\BridgefeederSyncStatus;
use App\Models\BridgeFeeder\BridgefeederRecord;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Services\BridgeFeeder\BridgefeederSyncService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reusable SEVIMA ProFeeder base reporting page providing top filters, 4 color-coded summary cards,
 * Unduh/Kirim/Aksi Lainnya workflow actions, comparison modal, and CSV export.
 */
abstract class BaseReportingPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.bridgefeeder.pages.reporting-page';

    /**
     * Return the BridgeFeeder entity enum handled by this reporting page.
     */
    abstract public static function getEntityType(): BridgefeederEntityType;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('bridgefeeder.navigation.groups.reporting');
    }

    public static function getNavigationLabel(): string
    {
        return static::getEntityType()->getLabel();
    }

    public static function getSlug(?\Filament\Panel $panel = null): string
    {
        return static::getEntityType()->reportingSlug();
    }

    public function getTitle(): string|Htmlable
    {
        return static::getEntityType()->getLabel();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('bridgefeeder.reporting.subheading', [
            'entity' => static::getEntityType()->getLabel(),
        ]);
    }

    /**
     * Compute the 4 color-coded SEVIMA summary card counts scoped to the current table filters.
     *
     * @return array{synced: int, ready: int, invalid: int, siakad_total: int, feeder_only: int}
     */
    #[Computed]
    public function summaryCounts(): array
    {
        return app(BridgefeederSyncService::class)->getEntitySummaryCounts(
            static::getEntityType(),
            $this->resolveFilterInt('ref_academic_period_id'),
            $this->resolveFilterInt('ref_study_program_id'),
        );
    }

    /**
     * Build the comparison payload for the Komparasi modal.
     *
     * @return array<string, mixed>
     */
    public function getComparisonSummary(): array
    {
        return app(BridgefeederSyncService::class)->compareEntity(
            static::getEntityType(),
            $this->resolveFilterInt('ref_academic_period_id'),
            $this->resolveFilterInt('ref_study_program_id'),
        );
    }

    /**
     * Define SEVIMA header actions: Unduh, Kirim, and Aksi Lainnya dropdown group.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label(__('bridgefeeder.actions.download'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->action(function (): void {
                    $result = app(BridgefeederSyncService::class)->pullEntity(
                        static::getEntityType(),
                        $this->resolveFilterInt('ref_academic_period_id'),
                        $this->resolveFilterInt('ref_study_program_id'),
                    );

                    unset($this->summaryCounts);
                    $this->resetTable();

                    Notification::make()
                        ->title(__('bridgefeeder.notifications.downloaded', $result))
                        ->success()
                        ->send();
                }),

            Action::make('push')
                ->label(__('bridgefeeder.actions.push'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('success')
                ->action(function (): void {
                    $result = app(BridgefeederSyncService::class)->pushEntity(
                        static::getEntityType(),
                        $this->resolveFilterInt('ref_academic_period_id'),
                        $this->resolveFilterInt('ref_study_program_id'),
                    );

                    unset($this->summaryCounts);
                    $this->resetTable();

                    Notification::make()
                        ->title(__('bridgefeeder.notifications.pushed', $result))
                        ->status($result['pushed'] > 0 ? 'success' : 'warning')
                        ->send();
                }),

            ActionGroup::make([
                Action::make('validate')
                    ->label(__('bridgefeeder.actions.validate'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->color('warning')
                    ->action(function (): void {
                        $result = app(BridgefeederSyncService::class)->validateEntity(
                            static::getEntityType(),
                            $this->resolveFilterInt('ref_academic_period_id'),
                            $this->resolveFilterInt('ref_study_program_id'),
                        );

                        unset($this->summaryCounts);
                        $this->resetTable();

                        Notification::make()
                            ->title(__('bridgefeeder.notifications.validated', $result))
                            ->info()
                            ->send();
                    }),

                Action::make('compare')
                    ->label(__('bridgefeeder.actions.compare'))
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('info')
                    ->modalHeading(__('bridgefeeder.comparison.modal_heading'))
                    ->modalContent(fn (): View => view('filament.bridgefeeder.modals.comparison-summary', [
                        'comparison' => $this->getComparisonSummary(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('bridgefeeder.actions.close')),

                Action::make('deleteDiscrepancies')
                    ->label(__('bridgefeeder.actions.delete_discrepancies'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (): void {
                        $deleted = app(BridgefeederSyncService::class)->deleteDiscrepancies(
                            static::getEntityType(),
                            $this->resolveFilterInt('ref_academic_period_id'),
                            $this->resolveFilterInt('ref_study_program_id'),
                        );

                        unset($this->summaryCounts);
                        $this->resetTable();

                        Notification::make()
                            ->title(__('bridgefeeder.notifications.discrepancies_deleted', ['count' => $deleted]))
                            ->warning()
                            ->send();
                    }),

                Action::make('refreshFeeder')
                    ->label(__('bridgefeeder.actions.refresh_feeder'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->action(function (): void {
                        $refreshed = app(BridgefeederSyncService::class)->refreshFeederData(
                            static::getEntityType(),
                            $this->resolveFilterInt('ref_academic_period_id'),
                            $this->resolveFilterInt('ref_study_program_id'),
                        );

                        unset($this->summaryCounts);
                        $this->resetTable();

                        Notification::make()
                            ->title(__('bridgefeeder.notifications.feeder_refreshed', ['count' => $refreshed]))
                            ->success()
                            ->send();
                    }),

                Action::make('exportCsv')
                    ->label(__('bridgefeeder.actions.export_csv'))
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('gray')
                    ->action(fn (): StreamedResponse => app(BridgefeederSyncService::class)->exportEntityCsv(
                        static::getEntityType(),
                        $this->resolveFilterInt('ref_academic_period_id'),
                        $this->resolveFilterInt('ref_study_program_id'),
                        $this->resolveFilterString('sync_status'),
                    )),
            ])
                ->label(__('bridgefeeder.actions.more_actions'))
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                BridgefeederRecord::query()
                    ->with(['academicPeriod', 'studyProgram'])
                    ->where('entity_type', static::getEntityType()->value),
            )
            ->defaultSort('record_code')
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading(__('bridgefeeder.table.empty_heading'))
            ->emptyStateDescription(__('bridgefeeder.table.empty_description'))
            ->columns([
                TextColumn::make('record_code')
                    ->label(__('bridgefeeder.table.columns.record_code'))
                    ->weight(FontWeight::SemiBold)
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('record_title')
                    ->label(__('bridgefeeder.table.columns.record_title'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('studyProgram.name')
                    ->label(__('bridgefeeder.table.columns.study_program'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('academicPeriod.code')
                    ->label(__('bridgefeeder.table.columns.academic_period'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('feeder_id')
                    ->label(__('bridgefeeder.table.columns.feeder_id'))
                    ->limit(18)
                    ->copyable()
                    ->placeholder('-'),
                TextColumn::make('sync_status')
                    ->label(__('bridgefeeder.table.columns.sync_status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('validation_message')
                    ->label(__('bridgefeeder.table.columns.validation_message'))
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('last_synced_at')
                    ->label(__('bridgefeeder.table.columns.last_synced_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('bridgefeeder.reporting.filters.period'))
                    ->placeholder(__('bridgefeeder.reporting.filters.all_periods'))
                    ->options(static fn (): array => AcademicPeriod::query()
                        ->orderByDesc('code')
                        ->get()
                        ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                            $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                        ])
                        ->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_study_program_id')
                    ->label(__('bridgefeeder.reporting.filters.study_program'))
                    ->placeholder(__('bridgefeeder.reporting.filters.all_programs'))
                    ->options(static fn (): array => StudyProgram::query()
                        ->withoutUnitScope()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(static fn (StudyProgram $program): array => [
                            $program->getKey() => sprintf('%s — %s', $program->code, $program->name),
                        ])
                        ->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('sync_status')
                    ->label(__('bridgefeeder.reporting.filters.status'))
                    ->placeholder(__('bridgefeeder.reporting.filters.all_statuses'))
                    ->options(BridgefeederSyncStatus::options()),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3);
    }

    /**
     * Resolve an integer table filter value safely.
     */
    protected function resolveFilterInt(string $key): ?int
    {
        $value = $this->tableFilters[$key]['value'] ?? null;

        return filled($value) ? (int) $value : null;
    }

    /**
     * Resolve a string table filter value safely.
     */
    protected function resolveFilterString(string $key): ?string
    {
        $value = $this->tableFilters[$key]['value'] ?? null;

        return filled($value) ? (string) $value : null;
    }
}
