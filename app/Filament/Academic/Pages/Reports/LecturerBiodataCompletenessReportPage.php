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
 * Report filter page for SIM Akademik Laporan > Dosen > Kelengkapan Biodata Dosen
 * (slug: repp-kelengkapanbiodosen, sort: 11, heading: Kelengkapan Biodata Dosen -> /academic/rep-kelengkapanbiodosen).
 *
 * @property-read Schema $form
 */
class LecturerBiodataCompletenessReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-kelengkapanbiodosen';

    protected static ?int $navigationSort = 11;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.dosen';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.lecturer_biodata_completeness.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.lecturer_biodata_completeness.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'unit_key' => $unitKey,
            'active_status' => null,
            'employee_type' => null,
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
                    ->label(__('academic_reports.lecturer_biodata_completeness.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('active_status')
                    ->label(__('academic_reports.lecturer_biodata_completeness.fields.active_status'))
                    ->placeholder(__('academic_reports.lecturer_biodata_completeness.placeholders.active_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getEmployeeActiveStatusOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('employee_type')
                    ->label(__('academic_reports.lecturer_biodata_completeness.fields.employee_type'))
                    ->placeholder(__('academic_reports.lecturer_biodata_completeness.placeholders.employee_type'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getEmployeeTypeOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.lecturer_biodata_completeness.fields.format'))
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
            'active_status' => $state['active_status'] ?? null,
            'employee_type' => $state['employee_type'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.lecturer-biodata-completeness', $params);
    }
}
