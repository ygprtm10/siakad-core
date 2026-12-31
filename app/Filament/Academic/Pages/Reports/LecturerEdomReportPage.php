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
 * Report filter page for SIM Akademik Laporan > Dosen > Laporan EDOM Per Dosen
 * (slug: repp-rekapedomdosen, sort: 13, heading: Laporan EDOM -> /academic/rep-rekapedomdosen).
 *
 * @property-read Schema $form
 */
class LecturerEdomReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-rekapedomdosen';

    protected static ?int $navigationSort = 13;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.dosen';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.lecturer_edom.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.lecturer_edom.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $periodOptions = $service->getAcademicPeriodOptions();

        $queryUnit = request()->query('homebase_unit_key') ?? request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryTemplate = request()->query('template');
        $template = is_string($queryTemplate) && in_array($queryTemplate, ['recap', 'detail'], true)
            ? $queryTemplate
            : null;

        $this->form->fill([
            'homebase_unit_key' => $unitKey,
            'academic_period_id' => $periodId,
            'lecturer_id' => null,
            'template' => $template,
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
                    ->label(__('academic_reports.lecturer_edom.fields.homebase_unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('academic_period_id')
                    ->label(__('academic_reports.lecturer_edom.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.lecturer_edom.fields.lecturer'))
                    ->placeholder(__('academic_reports.lecturer_edom.placeholders.lecturer'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (): array => app(AcademicReportService::class)->searchLecturerOptions('', 50))
                    ->getSearchResultsUsing(static fn (string $search): array => app(AcademicReportService::class)->searchLecturerOptions($search, 50))
                    ->getOptionLabelUsing(static function (mixed $value): ?string {
                        if (! is_numeric($value)) {
                            return null;
                        }
                        $employee = Employee::query()->withoutUnitScope()->find((int) $value);

                        return $employee instanceof Employee
                            ? app(AcademicReportService::class)->formatLecturerOptionLabel($employee)
                            : null;
                    })
                    ->nullable(),

                Select::make('template')
                    ->label(__('academic_reports.lecturer_edom.fields.template'))
                    ->placeholder(__('academic_reports.lecturer_edom.placeholders.template'))
                    ->options(static fn (): array => AcademicReportService::lecturerEdomTemplateOptions())
                    ->native(false)
                    ->required(),

                Select::make('format')
                    ->label(__('academic_reports.lecturer_edom.fields.format'))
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
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'template' => $state['template'] ?? 'recap',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.lecturer-edom', $params);
    }
}
