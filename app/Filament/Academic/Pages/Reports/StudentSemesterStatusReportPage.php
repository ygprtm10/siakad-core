<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicAdminReportService;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\SemesterStatusService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for Laporan > Administrasi > Status Semester Mahasiswa (repp-statussemester).
 *
 * @property-read Schema $form
 */
class StudentSemesterStatusReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-statussemester';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports.student_semester_status.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports.student_semester_status.title');
    }

    public function mount(): void
    {
        $service = app(SemesterStatusService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getUnitFilterOptions();
        $entryYearOptions = $service->getEntryYearOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : null;

        $queryEntryYear = request()->query('entry_year');
        $defaultEntryYear = array_key_exists('2026', $entryYearOptions) ? '2026' : null;
        $entryYear = is_string($queryEntryYear) && $queryEntryYear !== '' && array_key_exists($queryEntryYear, $entryYearOptions)
            ? $queryEntryYear
            : $defaultEntryYear;

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'entry_year' => $entryYear,
            'status' => null,
            'has_krs' => false,
            'krs_approved' => false,
            'show_contact' => false,
            'limit' => 'all',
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
                    ->label(__('academic.reports.student_semester_status.fields.period'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false),
                Select::make('unit')
                    ->label(__('academic.reports.student_semester_status.fields.unit'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getUnitFilterOptions())
                    ->placeholder(__('academic.reports.student_semester_status.placeholders.unit'))
                    ->searchable()
                    ->native(false)
                    ->required(),
                Select::make('entry_year')
                    ->label(__('academic.reports.student_semester_status.fields.entry_year'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getEntryYearOptions())
                    ->placeholder(__('academic.reports.student_semester_status.placeholders.entry_year'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('status')
                    ->label(__('academic.reports.student_semester_status.fields.status'))
                    ->options(static fn (): array => SemesterStatusService::semesterStatusOptions())
                    ->placeholder(__('academic.reports.student_semester_status.placeholders.status'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Checkbox::make('has_krs')
                    ->label(__('academic.reports.student_semester_status.fields.has_krs'))
                    ->default(false),
                Checkbox::make('krs_approved')
                    ->label(__('academic.reports.student_semester_status.fields.krs_approved'))
                    ->default(false),
                Checkbox::make('show_contact')
                    ->label(__('academic.reports.student_semester_status.fields.show_contact'))
                    ->default(false),
                Section::make(__('academic.reports.student_semester_status.sections.student_detail'))
                    ->compact()
                    ->schema([
                        Select::make('limit')
                            ->label(__('academic.reports.student_semester_status.fields.limit'))
                            ->options(static fn (): array => AcademicAdminReportService::studentLimitOptions())
                            ->placeholder(__('academic.reports.student_semester_status.placeholders.limit'))
                            ->native(false)
                            ->nullable(),
                    ]),
                Select::make('format')
                    ->label(__('academic.reports.common.fields.format'))
                    ->options(static fn (): array => AcademicClassReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),
                Checkbox::make('use_kop')
                    ->label(__('academic.reports.common.fields.use_kop'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'period_id' => $state['period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'status' => $state['status'] ?? null,
            'has_krs' => ! empty($state['has_krs']) ? '1' : '0',
            'krs_approved' => ! empty($state['krs_approved']) ? '1' : '0',
            'show_contact' => ! empty($state['show_contact']) ? '1' : '0',
            'limit' => $state['limit'] ?? 'all',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.semester-status', $params);
    }
}
