<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Employee;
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
 * Report filter page for SIM Akademik Laporan > Administrasi > Daftar Pegawai
 * (slug: repp-daftarpeg, sort: 9, heading: Daftar Pegawai -> /academic/rep-daftarpeg).
 *
 * @property-read Schema $form
 */
class EmployeeListReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-daftarpeg';

    protected static ?int $navigationSort = 9;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.employee_list.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.employee_list.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryUnit = request()->query('homebase_unit_key') ?? request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'homebase_unit_key' => $unitKey,
            'employee_type' => null,
            'gender' => null,
            'active_status' => null,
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
                Select::make('homebase_unit_key')
                    ->label(__('academic_reports.employee_list.fields.homebase'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('employee_type')
                    ->label(__('academic_reports.employee_list.fields.employee_type'))
                    ->placeholder(__('academic_reports.employee_list.placeholders.employee_type'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getEmployeeTypeOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('gender')
                    ->label(__('academic_reports.employee_list.fields.gender'))
                    ->placeholder(__('academic_reports.employee_list.placeholders.gender'))
                    ->options(static fn (): array => Employee::genderOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('active_status')
                    ->label(__('academic_reports.employee_list.fields.active_status'))
                    ->placeholder(__('academic_reports.employee_list.placeholders.active_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getEmployeeActiveStatusOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.employee_list.fields.format'))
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
            'homebase_unit_key' => $state['homebase_unit_key'] ?? null,
            'employee_type' => $state['employee_type'] ?? null,
            'gender' => $state['gender'] ?? null,
            'active_status' => $state['active_status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.employee-list', $params);
    }
}
