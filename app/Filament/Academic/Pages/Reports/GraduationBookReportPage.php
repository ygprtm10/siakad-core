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
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > Buku Wisuda (slug: repp-bukuwisuda, sort: 13).
 *
 * @property-read Schema $form
 */
class GraduationBookReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-bukuwisuda';

    protected static ?int $navigationSort = 13;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.graduation_book.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.graduation_book.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $periodOptions = $service->getGraduationPeriodOptions();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('graduation_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultGraduationPeriodId();

        $this->form->fill([
            'unit_key' => $unitKey,
            'graduation_period_id' => $periodId,
            'report_type' => 'book',
            'per_page' => 6,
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
                Select::make('unit_key')
                    ->label(__('academic_reports.graduation_book.fields.study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('graduation_period_id')
                    ->label(__('academic_reports.graduation_book.fields.graduation_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getGraduationPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('report_type')
                    ->label(__('academic_reports.graduation_book.fields.report_type'))
                    ->options(static fn (): array => AcademicReportService::graduationBookReportTypeOptions())
                    ->default('book')
                    ->native(false)
                    ->required(),

                Select::make('per_page')
                    ->label(__('academic_reports.graduation_book.fields.per_page'))
                    ->options(static fn (): array => AcademicReportService::graduationBookPerPageOptions())
                    ->default(6)
                    ->native(false)
                    ->required(),

                Select::make('format')
                    ->label(__('academic_reports.graduation_book.fields.format'))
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
            'unit_key' => $state['unit_key'] ?? null,
            'graduation_period_id' => $state['graduation_period_id'] ?? null,
            'report_type' => $state['report_type'] ?? 'book',
            'per_page' => $state['per_page'] ?? 6,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.graduation-book', $params);
    }
}
