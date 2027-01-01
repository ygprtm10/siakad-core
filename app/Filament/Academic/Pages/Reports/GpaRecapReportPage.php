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
 * Report filter page for SIM Akademik Laporan > Nilai > Rekap Laporan IPK
 * (slug: repp-rekapipk, sort: 2, heading: Laporan IPK -> /academic/rep-rekapipk).
 *
 * @property-read Schema $form
 */
class GpaRecapReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-rekapipk';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.nilai';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.gpa_recap.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.gpa_recap.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryPeriod = request()->query('academic_period_id', request()->query('period_id'));
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit_key', request()->query('unit'));
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'curriculum_year' => null,
            'education_level_id' => null,
            'entry_period_id' => null,
            'admission_path' => null,
            'admission_wave' => null,
            'study_system' => null,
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
                    ->label(__('academic_reports.gpa_recap.fields.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('unit_key')
                    ->label(__('academic_reports.gpa_recap.fields.unit_key'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('curriculum_year')
                    ->label(__('academic_reports.gpa_recap.fields.curriculum_year'))
                    ->placeholder(__('academic_reports.gpa_recap.placeholders.curriculum_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCurriculumYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('education_level_id')
                    ->label(__('academic_reports.gpa_recap.fields.education_level'))
                    ->placeholder(__('academic_reports.gpa_recap.placeholders.education_level'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getUniversityEducationLevelOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('entry_period_id')
                    ->label(__('academic_reports.gpa_recap.fields.entry_period'))
                    ->placeholder(__('academic_reports.gpa_recap.placeholders.entry_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('admission_path')
                    ->label(__('academic_reports.gpa_recap.fields.admission_path'))
                    ->placeholder(__('academic_reports.gpa_recap.placeholders.admission_path'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionTrackOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('admission_wave')
                    ->label(__('academic_reports.gpa_recap.fields.admission_wave'))
                    ->placeholder(__('academic_reports.gpa_recap.placeholders.admission_wave'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionWaveOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('study_system')
                    ->label(__('academic_reports.gpa_recap.fields.study_system'))
                    ->placeholder(__('academic_reports.gpa_recap.placeholders.study_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.gpa_recap.fields.format'))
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
            'curriculum_year' => $state['curriculum_year'] ?? null,
            'education_level_id' => $state['education_level_id'] ?? null,
            'entry_period_id' => $state['entry_period_id'] ?? null,
            'admission_path' => $state['admission_path'] ?? null,
            'admission_wave' => $state['admission_wave'] ?? null,
            'study_system' => $state['study_system'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.gpa-recap', $params);
    }
}
