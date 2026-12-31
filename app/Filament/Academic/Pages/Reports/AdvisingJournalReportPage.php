<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Employee;
use App\Models\Academic\Student;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Dosen > Jurnal Perwalian
 * (slug: repp-jurnalperwalian, sort: 8, heading: Jurnal Perwalian -> /academic/rep-jurnalperwalian).
 *
 * @property-read Schema $form
 */
class AdvisingJournalReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-jurnalperwalian';

    protected static ?int $navigationSort = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.dosen';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.advising_journal.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.advising_journal.title');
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
            'entry_year' => null,
            'student_id' => null,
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
                    ->label(__('academic_reports.advising_journal.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('unit_key')
                    ->label(__('academic_reports.advising_journal.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.advising_journal.fields.lecturer'))
                    ->placeholder(__('academic_reports.advising_journal.placeholders.lecturer'))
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

                Select::make('entry_year')
                    ->label(__('academic_reports.advising_journal.fields.entry_year'))
                    ->placeholder(__('academic_reports.advising_journal.placeholders.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('student_id')
                    ->label(__('academic_reports.advising_journal.fields.student'))
                    ->placeholder(__('academic_reports.advising_journal.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        '',
                        is_string($get('unit_key')) ? $get('unit_key') : null,
                        filled($get('entry_year')) ? (string) $get('entry_year') : null,
                        50,
                    ))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        $search,
                        is_string($get('unit_key')) ? $get('unit_key') : null,
                        filled($get('entry_year')) ? (string) $get('entry_year') : null,
                        50,
                    ))
                    ->getOptionLabelUsing(static function (mixed $value): ?string {
                        if (! is_numeric($value)) {
                            return null;
                        }
                        $student = Student::query()->withoutUnitScope()->find((int) $value);

                        return $student instanceof Student
                            ? app(AcademicReportService::class)->formatStudentOptionLabel($student)
                            : null;
                    })
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.advising_journal.fields.format'))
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
            'entry_year' => $state['entry_year'] ?? null,
            'student_id' => $state['student_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.advising-journal', $params);
    }
}
