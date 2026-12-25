<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\FinalThesis;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > Rekap Mahasiswa Tugas Akhir (slug: repp-mhsskripsi).
 *
 * @property-read Schema $form
 */
class FinalThesisStudentRecapReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-mhsskripsi';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports_final_level.final_thesis_student_recap.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports_final_level.final_thesis_student_recap.title');
    }

    public function mount(): void
    {
        $service = app(FinalThesisService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getUnitFilterOptions();
        $entryYearOptions = $service->getEntryYearOptions();
        $stageOptions = FinalThesisService::defaultStageOptions();

        $queryPeriod = request()->query('start_academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryEntryPeriod = request()->query('entry_period');
        $entryYear = null;
        if (is_string($queryEntryPeriod) && preg_match('/^(\d{4})/', $queryEntryPeriod, $matches) === 1 && array_key_exists($matches[1], $entryYearOptions)) {
            $entryYear = $matches[1];
        }

        $queryStage = request()->query('stage');
        $stage = is_string($queryStage) && $queryStage !== '' && array_key_exists($queryStage, $stageOptions)
            ? $queryStage
            : null;

        $this->form->fill([
            'academic_period_id' => $periodId,
            'unit' => $unitKey,
            'entry_year' => $entryYear,
            'thesis_type' => FinalThesis::TYPE_SKRIPSI,
            'stage' => $stage,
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
                    ->label(__('academic.reports_final_level.final_thesis_student_recap.fields.academic_period'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('unit')
                    ->label(__('academic.reports_final_level.final_thesis_student_recap.fields.unit'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false),

                Select::make('entry_year')
                    ->label(__('academic.reports_final_level.final_thesis_student_recap.fields.entry_year'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_student_recap.placeholders.all_entry_years'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getEntryYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('thesis_type')
                    ->label(__('academic.reports_final_level.final_thesis_student_recap.fields.thesis_type'))
                    ->options(static fn (): array => FinalThesisService::thesisTypeOptions())
                    ->default(FinalThesis::TYPE_SKRIPSI)
                    ->native(false)
                    ->required(),

                Select::make('stage')
                    ->label(__('academic.reports_final_level.final_thesis_student_recap.fields.stage'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_student_recap.placeholders.all_stages'))
                    ->options(static fn (): array => FinalThesisService::defaultStageOptions())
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
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'thesis_type' => $state['thesis_type'] ?? FinalThesis::TYPE_SKRIPSI,
            'stage' => $state['stage'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.final-thesis-student-recap', $params);
    }
}
