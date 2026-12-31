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
 * Report filter page for SIM Akademik Laporan > Dosen > SK Jadwal Mengajar Dosen
 * (slug: repp-jadwalmengajar, sort: 5, heading: Jadwal Mengajar Dosen -> /academic/rep-jadwalmengajar).
 *
 * @property-read Schema $form
 */
class LecturerTeachingSkReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-jadwalmengajar';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.dosen';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.lecturer_teaching_sk.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.lecturer_teaching_sk.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'lecturer_id' => null,
            'show_participants' => false,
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
                Select::make('academic_period_id')
                    ->label(__('academic_reports.lecturer_teaching_sk.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('unit_key')
                    ->label(__('academic_reports.lecturer_teaching_sk.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.lecturer_teaching_sk.fields.lecturer'))
                    ->placeholder(__('academic_reports.lecturer_teaching_sk.placeholders.lecturer'))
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

                Checkbox::make('show_participants')
                    ->label(__('academic_reports.lecturer_teaching_sk.fields.show_participants'))
                    ->default(false),

                Select::make('format')
                    ->label(__('academic_reports.lecturer_teaching_sk.fields.format'))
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
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'show_participants' => ! empty($state['show_participants']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.lecturer-teaching-sk', $params);
    }
}
