<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithKemahasiswaanReportPage;
use App\Services\Academic\KemahasiswaanReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * 2nd submenu under SIM Akademik Kemahasiswaan > Laporan:
 * Laporan SKPI (slug: repp-skpi-mahasiswa -> /academic/rep-skpi-mahasiswa).
 *
 * Uses the locked $navigationParentItem ('academic.kemahasiswaan.laporan') nested sidebar pattern.
 *
 * @property-read Schema $form
 */
class SkpiListReportPage extends Page implements HasForms
{
    use InteractsWithKemahasiswaanReportPage;

    protected static ?string $slug = 'repp-skpi-mahasiswa';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.kemahasiswaan-report-filter';

    public static function getNavigationLabel(): string
    {
        return __('kemahasiswaan_reports.skpi_list.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kemahasiswaan_reports.skpi_list.heading');
    }

    public function mount(): void
    {
        $service = app(KemahasiswaanReportService::class);
        $yudisiumPeriodOptions = $service->getYudisiumPeriodOptions();
        $entryYearOptions = $service->getEntryYearOptions();
        $unitOptions = $service->getUnitFilterOptions();

        $queryYudisiumPeriod = request()->query('yudisium_period_id');
        $yudisiumPeriodId = is_numeric($queryYudisiumPeriod) && array_key_exists((int) $queryYudisiumPeriod, $yudisiumPeriodOptions)
            ? (int) $queryYudisiumPeriod
            : null;

        $queryEntryYear = request()->query('entry_year');
        $entryYear = is_string($queryEntryYear) && array_key_exists($queryEntryYear, $entryYearOptions)
            ? $queryEntryYear
            : $service->resolveDefaultEntryYear();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryStudent = request()->query('student_id');
        $studentId = is_numeric($queryStudent) && (int) $queryStudent > 0 ? (int) $queryStudent : null;

        $this->form->fill([
            'yudisium_period_id' => $yudisiumPeriodId,
            'entry_year' => $entryYear,
            'unit_key' => $unitKey,
            'student_id' => $studentId,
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
                Select::make('yudisium_period_id')
                    ->label(__('kemahasiswaan_reports.skpi_list.fields.yudisium_period'))
                    ->placeholder(__('kemahasiswaan_reports.skpi_list.placeholders.yudisium_period'))
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->getYudisiumPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('entry_year')
                    ->label(__('kemahasiswaan_reports.skpi_list.fields.entry_year'))
                    ->placeholder(__('kemahasiswaan_reports.skpi_list.placeholders.entry_year'))
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->getEntryYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('unit_key')
                    ->label(__('kemahasiswaan_reports.skpi_list.fields.unit'))
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('student_id')
                    ->label(__('kemahasiswaan_reports.skpi_list.fields.student'))
                    ->placeholder(__('kemahasiswaan_reports.skpi_list.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->searchStudentOptions())
                    ->getSearchResultsUsing(static fn (string $search): array => app(KemahasiswaanReportService::class)->searchStudentOptions($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(KemahasiswaanReportService::class)->getStudentOptionLabel($value))
                    ->nullable(),

                Select::make('format')
                    ->label(__('kemahasiswaan_reports.skpi_list.fields.format'))
                    ->options(static fn (): array => KemahasiswaanReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('kemahasiswaan_reports.skpi_list.fields.use_kop'))
                    ->helperText(__('kemahasiswaan_reports.common.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'yudisium_period_id' => $state['yudisium_period_id'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'student_id' => $state['student_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.kemahasiswaan.reports.skpi', $params);
    }
}
