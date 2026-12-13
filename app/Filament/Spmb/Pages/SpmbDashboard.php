<?php

namespace App\Filament\Spmb\Pages;

use App\Filament\Spmb\Widgets\SpmbStatsOverviewWidget;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Filterable SIM SPMB Dashboard featuring reactive Academic Period and Study Program filters
 * driving the native Filament StatsOverviewWidget.
 */
class SpmbDashboard extends Dashboard
{
    use HasFiltersForm;

    protected static string $routePath = '/';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = null;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public function persistsFiltersInSession(): bool
    {
        return false;
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.navigation.dashboard');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.dashboard.title');
    }

    /**
     * Define reactive Period and Unit / Study Program dashboard filters.
     */
    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.dashboard.filters.section_title'))
                ->icon(Heroicon::OutlinedFunnel)
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('academic_period_id')
                        ->label(__('spmb.dashboard.filters.academic_period'))
                        ->placeholder(__('spmb.dashboard.filters.all_periods'))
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
                    Select::make('study_program_id')
                        ->label(__('spmb.dashboard.filters.study_program'))
                        ->placeholder(__('spmb.dashboard.filters.all_programs'))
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
     * @return array<int, class-string>
     */
    public function getWidgets(): array
    {
        return [
            SpmbStatsOverviewWidget::class,
        ];
    }

    /**
     * @return int|array<string, ?int>
     */
    public function getColumns(): int|array
    {
        return 1;
    }
}
