<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Enums\StudentStatusCode;
use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Administrasi > Jumlah Mahasiswa Per Status
 * (slug: repp-statusmhs5thn, sort: 4, heading: Jumlah Mahasiswa Per Status -> /academic/rep-statusmhs5thn).
 *
 * @property-read Schema $form
 */
class StudentCountByStatusReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-statusmhs5thn';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.student_count_by_status.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.student_count_by_status.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $periodOptions = $service->getAcademicPeriodOptions();
        $cohortOptions = $service->getCohortYearOptions();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $years = array_values(array_map('intval', array_keys($cohortOptions)));
        sort($years);
        $defaultEnd = $years !== [] ? (string) end($years) : (string) now()->year;
        $defaultStart = $years !== [] ? (string) max($years[0], ((int) $defaultEnd) - 4) : (string) (((int) $defaultEnd) - 4);
        if (! array_key_exists($defaultStart, $cohortOptions) && $years !== []) {
            $defaultStart = (string) $years[0];
        }

        $this->form->fill([
            'unit_key' => $unitKey,
            'academic_period_id' => $periodId,
            'student_status' => StudentStatusCode::Active->value,
            'cohort_start' => $defaultStart,
            'cohort_end' => $defaultEnd,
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
                    ->label(__('academic_reports.student_count_by_status.fields.unit_key'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('academic_period_id')
                    ->label(__('academic_reports.student_count_by_status.fields.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('student_status')
                    ->label(__('academic_reports.student_count_by_status.fields.student_status'))
                    ->options(static fn (): array => AcademicReportService::studentCountStatusOptions())
                    ->default(StudentStatusCode::Active->value)
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('cohort_start')
                    ->label(__('academic_reports.student_count_by_status.fields.cohort_start'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('cohort_end')
                    ->label(__('academic_reports.student_count_by_status.fields.cohort_end'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->searchable()
                    ->native(false)
                    ->required()
                    ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        $start = $get('cohort_start');
                        if (is_numeric($start) && is_numeric($value) && (int) $value < (int) $start) {
                            $fail(__('academic_reports.student_count_by_status.validation.cohort_end_gte_start'));
                        }
                    }),

                Select::make('format')
                    ->label(__('academic_reports.student_count_by_status.fields.format'))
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
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'student_status' => $state['student_status'] ?? StudentStatusCode::Active->value,
            'cohort_start' => $state['cohort_start'] ?? null,
            'cohort_end' => $state['cohort_end'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.student-count-by-status', $params);
    }
}
