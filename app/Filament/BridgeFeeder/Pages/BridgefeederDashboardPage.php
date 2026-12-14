<?php

namespace App\Filament\BridgeFeeder\Pages;

use App\Models\BridgeFeeder\BridgefeederConnection;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Services\BridgeFeeder\BridgefeederSyncService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Computed;

/**
 * BridgeFeeder Dashboard featuring Neo Feeder connection status, reactive Period & Study Program
 * filters, SEVIMA 4-box global reporting summary, and per-entity reporting progress links.
 */
class BridgefeederDashboardPage extends Page
{
    protected static ?string $slug = '/';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.bridgefeeder.pages.dashboard-page';

    public ?int $selectedPeriodId = null;

    public ?int $selectedStudyProgramId = null;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationLabel(): string
    {
        return __('bridgefeeder.navigation.dashboard');
    }

    public function getTitle(): string|Htmlable
    {
        return __('bridgefeeder.dashboard.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('bridgefeeder.dashboard.subheading');
    }

    /**
     * Reactive Period and Study Program filter schema.
     */
    public function filterForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('bridgefeeder.dashboard.filters.heading'))
                ->columns(2)
                ->compact()
                ->schema([
                    Select::make('selectedPeriodId')
                        ->label(__('bridgefeeder.dashboard.filters.period'))
                        ->placeholder(__('bridgefeeder.dashboard.filters.all_periods'))
                        ->options(static fn (): array => AcademicPeriod::query()
                            ->orderByDesc('code')
                            ->get()
                            ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                                $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->live(),
                    Select::make('selectedStudyProgramId')
                        ->label(__('bridgefeeder.dashboard.filters.study_program'))
                        ->placeholder(__('bridgefeeder.dashboard.filters.all_programs'))
                        ->options(static fn (): array => StudyProgram::query()
                            ->withoutUnitScope()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(static fn (StudyProgram $program): array => [
                                $program->getKey() => sprintf('%s — %s (%s)', $program->code, $program->name, $program->degree_level),
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->live(),
                ]),
        ]);
    }

    /**
     * Get the active Neo Feeder connection status snapshot.
     *
     * @return array{name: string, endpoint_url: string, mode: string, is_active: bool, latency_ms: ?int}
     */
    #[Computed]
    public function connectionStatus(): array
    {
        $connection = BridgefeederConnection::resolveActive();

        return [
            'name' => $connection->name,
            'endpoint_url' => $connection->endpoint_url,
            'mode' => $connection->mode,
            'is_active' => (bool) $connection->is_active,
            'latency_ms' => $connection->last_latency_ms,
        ];
    }

    /**
     * Compute global 4-box reporting counts scoped to active dashboard filters.
     *
     * @return array{synced: int, ready: int, invalid: int, siakad_total: int, feeder_only: int}
     */
    #[Computed]
    public function globalSummary(): array
    {
        return app(BridgefeederSyncService::class)->getGlobalSummaryCounts(
            $this->selectedPeriodId,
            $this->selectedStudyProgramId,
        );
    }

    /**
     * Compute the per-entity reporting progress matrix for all 17 Pelaporan entities.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function entityMatrix(): array
    {
        return app(BridgefeederSyncService::class)->getEntityProgressMatrix(
            $this->selectedPeriodId,
            $this->selectedStudyProgramId,
        );
    }
}
