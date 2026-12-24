<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\SemesterStatusService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for Laporan > Administrasi > Status Mahasiswa (repp-statusmhs).
 *
 * @property-read Schema $form
 */
class StudentAcademicStatusReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-statusmhs';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports.student_academic_status.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports.student_academic_status.title');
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
            : $service->resolveDefaultUnitKey();

        $queryEntryYear = request()->query('entry_year');
        $entryYear = is_string($queryEntryYear) && $queryEntryYear !== '' && array_key_exists($queryEntryYear, $entryYearOptions)
            ? $queryEntryYear
            : null;

        $this->form->fill([
            'unit' => $unitKey,
            'period_id' => $periodId,
            'entry_year' => $entryYear,
            'status' => null,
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
                Select::make('unit')
                    ->label(__('academic.reports.student_academic_status.fields.unit'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false),
                Select::make('period_id')
                    ->label(__('academic.reports.student_academic_status.fields.period'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false),
                Select::make('entry_year')
                    ->label(__('academic.reports.student_academic_status.fields.entry_year'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getEntryYearOptions())
                    ->placeholder(__('academic.reports.student_academic_status.placeholders.entry_year'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('status')
                    ->label(__('academic.reports.student_academic_status.fields.status'))
                    ->options(static fn (): array => SemesterStatusService::semesterStatusOptions())
                    ->placeholder(__('academic.reports.student_academic_status.placeholders.status'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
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
            'unit' => $state['unit'] ?? null,
            'period_id' => $state['period_id'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'status' => $state['status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.student-academic-status', $params);
    }
}
