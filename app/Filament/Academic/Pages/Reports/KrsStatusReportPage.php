<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Mahasiswa > Status KRS Mahasiswa
 * (slug: repp-krsmhs, heading: Laporan Status KRS).
 *
 * @property-read Schema $form
 */
class KrsStatusReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-krsmhs';

    protected static ?int $navigationSort = 11;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.krs_status.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.krs_status.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'entry_year' => null,
            'lecture_system_id' => null,
            'krs_status' => 'not_taken',
            'krs_validation' => 'unvalidated',
            'below_sks_limit' => false,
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
                Select::make('period_id')
                    ->label(__('academic_reports.krs_status.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('unit')
                    ->label(__('academic_reports.krs_status.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic_reports.krs_status.fields.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->placeholder(__('academic_reports.krs_status.placeholders.entry_year'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('lecture_system_id')
                    ->label(__('academic_reports.krs_status.fields.lecture_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->placeholder(__('academic_reports.krs_status.placeholders.lecture_system'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Radio::make('krs_status')
                    ->label(__('academic_reports.krs_status.fields.krs_status'))
                    ->options(static fn (): array => AcademicReportService::krsStatusFilterOptions())
                    ->inline()
                    ->default('not_taken')
                    ->live()
                    ->required(),

                Radio::make('krs_validation')
                    ->label(__('academic_reports.krs_status.fields.krs_validation'))
                    ->options(static fn (): array => AcademicReportService::krsValidationFilterOptions())
                    ->inline()
                    ->default('unvalidated')
                    ->required(),

                Checkbox::make('below_sks_limit')
                    ->label(__('academic_reports.krs_status.fields.below_sks_limit'))
                    ->default(false),

                Select::make('format')
                    ->label(__('academic_reports.krs_status.fields.format'))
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
            'period_id' => $state['period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'lecture_system_id' => $state['lecture_system_id'] ?? null,
            'krs_status' => $state['krs_status'] ?? 'not_taken',
            'krs_validation' => $state['krs_validation'] ?? 'unvalidated',
            'below_sks_limit' => ! empty($state['below_sks_limit']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.krs-status', $params);
    }
}
