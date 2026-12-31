<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Dosen > Honorarium Dosen
 * (slug: repp-honordosen, sort: 10, heading: Honorarium Dosen -> /academic/rep-honordosen).
 *
 * @property-read Schema $form
 */
class LecturerHonorariumReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-honordosen';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.dosen';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.lecturer_honorarium.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.lecturer_honorarium.title');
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
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => null,
            'unit_key' => $unitKey,
            'employee_types' => [],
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
                Grid::make(['default' => 1, 'md' => 2])
                    ->schema([
                        DatePicker::make('start_date')
                            ->label(__('academic_reports.lecturer_honorarium.fields.date'))
                            ->displayFormat('d-m-Y')
                            ->format('Y-m-d')
                            ->native(false)
                            ->required(),

                        DatePicker::make('end_date')
                            ->label(__('academic_reports.lecturer_honorarium.fields.date_until'))
                            ->displayFormat('d-m-Y')
                            ->format('Y-m-d')
                            ->native(false)
                            ->nullable(),
                    ]),

                Select::make('unit_key')
                    ->label(__('academic_reports.lecturer_honorarium.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                CheckboxList::make('employee_types')
                    ->label(__('academic_reports.lecturer_honorarium.fields.employee_types'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHonorariumEmployeeTypeOptions())
                    ->columns(2),

                Select::make('format')
                    ->label(__('academic_reports.lecturer_honorarium.fields.format'))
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
            'start_date' => $state['start_date'] ?? null,
            'end_date' => $state['end_date'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'employee_types' => is_array($state['employee_types'] ?? null) && $state['employee_types'] !== []
                ? array_values($state['employee_types'])
                : null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.lecturer-honorarium', $params);
    }
}
