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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for Laporan > Administrasi > Rekap Mahasiswa (repp-rekapmhsprodi).
 *
 * @property-read Schema $form
 */
class StudentProgramRecapReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-rekapmhsprodi';

    protected static ?int $navigationSort = 11;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports.student_program_recap.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports.student_program_recap.title');
    }

    public function mount(): void
    {
        $service = app(SemesterStatusService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getUnitFilterOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : null;

        $this->form->fill([
            'unit' => $unitKey,
            'period_id' => $periodId,
            'admission_wave_id' => null,
            'admission_track_id' => null,
            'lecture_system_id' => null,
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
                    ->label(__('academic.reports.student_program_recap.fields.unit'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getUnitFilterOptions())
                    ->placeholder(__('academic.reports.student_program_recap.placeholders.unit'))
                    ->searchable()
                    ->native(false)
                    ->required(),
                Select::make('period_id')
                    ->label(__('academic.reports.student_program_recap.fields.period'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false),
                Select::make('admission_wave_id')
                    ->label(__('academic.reports.student_program_recap.fields.admission_wave'))
                    ->options(static fn (): array => app(AcademicAdminReportService::class)->getAdmissionWaveOptions())
                    ->placeholder(__('academic.reports.student_program_recap.placeholders.admission_wave'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('admission_track_id')
                    ->label(__('academic.reports.student_program_recap.fields.admission_track'))
                    ->options(static fn (): array => app(AcademicAdminReportService::class)->getAdmissionTrackOptions())
                    ->placeholder(__('academic.reports.student_program_recap.placeholders.admission_track'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('lecture_system_id')
                    ->label(__('academic.reports.student_program_recap.fields.lecture_system'))
                    ->options(static fn (): array => app(AcademicAdminReportService::class)->getLectureSystemOptions())
                    ->placeholder(__('academic.reports.student_program_recap.placeholders.lecture_system'))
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
            'admission_wave_id' => $state['admission_wave_id'] ?? null,
            'admission_track_id' => $state['admission_track_id'] ?? null,
            'lecture_system_id' => $state['lecture_system_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.student-program-recap', $params);
    }
}
