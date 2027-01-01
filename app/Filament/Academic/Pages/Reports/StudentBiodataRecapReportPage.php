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
 * Report filter page for SIM Akademik Laporan > Administrasi > Rekap Biodata Mahasiswa
 * (slug: repp-rekapbiodata, sort: 13 -> /academic/rep-rekapbiodata).
 *
 * @property-read Schema $form
 */
class StudentBiodataRecapReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-rekapbiodata';

    protected static ?int $navigationSort = 13;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.student_biodata_recap.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.student_biodata_recap.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $periodOptions = $service->getAcademicPeriodOptions();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('entry_period_id') ?? request()->query('academic_period_id') ?? request()->query('period_id');
        $entryPeriodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $this->form->fill([
            'unit_key' => $unitKey,
            'entry_period_id' => $entryPeriodId,
            'study_system' => null,
            'student_status' => null,
            'semester_status' => null,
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
                    ->label(__('academic_reports.student_biodata_recap.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_period_id')
                    ->label(__('academic_reports.student_biodata_recap.fields.entry_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('study_system')
                    ->label(__('academic_reports.student_biodata_recap.fields.study_system'))
                    ->placeholder(__('academic_reports.student_biodata_recap.placeholders.study_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('student_status')
                    ->label(__('academic_reports.student_biodata_recap.fields.student_status'))
                    ->placeholder(__('academic_reports.student_biodata_recap.placeholders.student_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getStudentStatusOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('semester_status')
                    ->label(__('academic_reports.student_biodata_recap.fields.semester_status'))
                    ->placeholder(__('academic_reports.student_biodata_recap.placeholders.semester_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getSemesterStatusOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.student_biodata_recap.fields.format'))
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
            'entry_period_id' => $state['entry_period_id'] ?? null,
            'study_system' => $state['study_system'] ?? null,
            'student_status' => $state['student_status'] ?? null,
            'semester_status' => $state['semester_status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.student-biodata-recap', $params);
    }
}
