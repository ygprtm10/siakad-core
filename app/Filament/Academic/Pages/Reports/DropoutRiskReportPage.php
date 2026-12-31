<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Mahasiswa > Mahasiswa Terancam DO
 * (slug: repp-terancamdo, heading: Mahasiswa Rekomendasi DO).
 *
 * @property-read Schema $form
 */
class DropoutRiskReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-terancamdo';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.dropout_risk.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.dropout_risk.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $periodOptions = $service->getAcademicPeriodOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $this->form->fill([
            'unit' => $unitKey,
            'period_id' => $periodId,
            'entry_year' => null,
            'check_leave' => false,
            'check_study_duration' => false,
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
                Select::make('unit')
                    ->label(__('academic_reports.dropout_risk.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('period_id')
                    ->label(__('academic_reports.dropout_risk.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic_reports.dropout_risk.fields.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->placeholder(__('academic_reports.dropout_risk.placeholders.entry_year'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Checkbox::make('check_leave')
                    ->label(__('academic_reports.dropout_risk.fields.check_leave'))
                    ->helperText(__('academic_reports.dropout_risk.helpers.check_leave'))
                    ->default(false),

                Checkbox::make('check_study_duration')
                    ->label(__('academic_reports.dropout_risk.fields.check_study_duration'))
                    ->helperText(__('academic_reports.dropout_risk.helpers.check_study_duration'))
                    ->default(false),

                Select::make('format')
                    ->label(__('academic_reports.dropout_risk.fields.format'))
                    ->options(static fn (): array => AcademicReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic_reports.common.fields.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'unit' => $state['unit'] ?? null,
            'period_id' => $state['period_id'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'check_leave' => ! empty($state['check_leave']) ? '1' : '0',
            'check_study_duration' => ! empty($state['check_study_duration']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.dropout-risk', $params);
    }
}
