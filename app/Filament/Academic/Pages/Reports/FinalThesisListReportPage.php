<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > Daftar Tugas Akhir (slug: repp-skripsi).
 *
 * @property-read Schema $form
 */
class FinalThesisListReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-skripsi';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports_final_level.final_thesis_list.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports_final_level.final_thesis_list.title');
    }

    public function mount(): void
    {
        $service = app(FinalThesisService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getUnitFilterOptions();
        $entryPeriodOptions = $service->getEntryPeriodOptions();
        $stageOptions = FinalThesisService::defaultStageOptions();
        $statusOptions = FinalThesisService::statusOptions();

        $queryPeriod = request()->query('start_academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryEntryPeriod = request()->query('entry_period');
        $entryPeriods = is_string($queryEntryPeriod) && $queryEntryPeriod !== '' && array_key_exists($queryEntryPeriod, $entryPeriodOptions)
            ? [$queryEntryPeriod]
            : [];

        $queryStage = request()->query('stage');
        $stage = is_string($queryStage) && $queryStage !== '' && array_key_exists($queryStage, $stageOptions)
            ? $queryStage
            : null;

        $queryStatus = request()->query('status');
        $status = is_string($queryStatus) && $queryStatus !== '' && array_key_exists($queryStatus, $statusOptions)
            ? $queryStatus
            : null;

        $this->form->fill([
            'start_academic_period_id' => $periodId,
            'unit' => $unitKey,
            'entry_periods' => $entryPeriods,
            'thesis_type' => null,
            'stage' => $stage,
            'status' => $status,
            'format' => 'html',
            'use_kop' => true,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->inlineLabel()
            ->columns(1)
            ->components([
                Select::make('start_academic_period_id')
                    ->label(__('academic.reports_final_level.final_thesis_list.fields.start_period'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_list.placeholders.select_period'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('unit')
                    ->label(__('academic.reports_final_level.final_thesis_list.fields.unit'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false),

                Select::make('entry_periods')
                    ->label(__('academic.reports_final_level.final_thesis_list.fields.entry_periods'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_list.placeholders.select_entry_periods'))
                    ->helperText(__('academic.reports_final_level.final_thesis_list.helpers.entry_periods_max'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getEntryPeriodOptions())
                    ->multiple()
                    ->maxItems(2)
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('thesis_type')
                    ->label(__('academic.reports_final_level.final_thesis_list.fields.thesis_type'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_list.placeholders.all_types'))
                    ->options(static fn (): array => FinalThesisService::thesisTypeOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('stage')
                    ->label(__('academic.reports_final_level.final_thesis_list.fields.stage'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_list.placeholders.all_stages'))
                    ->options(static fn (): array => FinalThesisService::defaultStageOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('status')
                    ->label(__('academic.reports_final_level.final_thesis_list.fields.status'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_list.placeholders.all_statuses'))
                    ->options(static fn (): array => FinalThesisService::statusOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic.reports.common.fields.format'))
                    ->options(static fn (): array => AcademicClassReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic.reports.common.fields.use_kop'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $entryPeriods = is_array($state['entry_periods'] ?? null)
            ? array_values(array_filter(array_map('strval', $state['entry_periods'])))
            : [];

        $params = array_filter([
            'start_academic_period_id' => $state['start_academic_period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'entry_periods' => $entryPeriods !== [] ? implode(',', $entryPeriods) : null,
            'thesis_type' => $state['thesis_type'] ?? null,
            'stage' => $state['stage'] ?? null,
            'status' => $state['status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.final-thesis-list', $params);
    }
}
