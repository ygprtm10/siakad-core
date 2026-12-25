<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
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
 * Laporan > Tingkat Akhir > Nilai Uji Tugas Akhir (slug: repp-nilaiujiskripsi).
 *
 * @property-read Schema $form
 */
class FinalThesisExamGradesReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-nilaiujiskripsi';

    protected static ?int $navigationSort = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports_final_level.final_thesis_exam_grades.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports_final_level.final_thesis_exam_grades.title');
    }

    public function mount(): void
    {
        $service = app(FinalThesisService::class);
        $unitOptions = $service->getUnitFilterOptions();
        $periodOptions = $service->getAcademicPeriodOptions();
        $entryPeriodOptions = $service->getEntryPeriodOptions();
        $stageOptions = FinalThesisService::defaultStageOptions();
        $statusOptions = FinalThesisService::statusOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('start_academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryEntryPeriod = request()->query('entry_period');
        $entryPeriod = is_string($queryEntryPeriod) && $queryEntryPeriod !== '' && array_key_exists($queryEntryPeriod, $entryPeriodOptions)
            ? $queryEntryPeriod
            : null;

        $queryStage = request()->query('stage');
        $stage = is_string($queryStage) && $queryStage !== '' && array_key_exists($queryStage, $stageOptions)
            ? $queryStage
            : null;

        $queryStatus = request()->query('status');
        $status = is_string($queryStatus) && $queryStatus !== '' && array_key_exists($queryStatus, $statusOptions)
            ? $queryStatus
            : null;

        $this->form->fill([
            'unit' => $unitKey,
            'start_academic_period_id' => $periodId,
            'entry_period' => $entryPeriod,
            'stage' => $stage,
            'status' => $status,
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
                    ->label(__('academic.reports_final_level.final_thesis_exam_grades.fields.unit'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false),

                Select::make('start_academic_period_id')
                    ->label(__('academic.reports_final_level.final_thesis_exam_grades.fields.start_period'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_exam_grades.placeholders.select_period'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_period')
                    ->label(__('academic.reports_final_level.final_thesis_exam_grades.fields.entry_period'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_exam_grades.placeholders.all_entry_periods'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getEntryPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('stage')
                    ->label(__('academic.reports_final_level.final_thesis_exam_grades.fields.stage'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_exam_grades.placeholders.all_stages'))
                    ->options(static fn (): array => FinalThesisService::defaultStageOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('status')
                    ->label(__('academic.reports_final_level.final_thesis_exam_grades.fields.status'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_exam_grades.placeholders.all_statuses'))
                    ->options(static fn (): array => FinalThesisService::statusOptions())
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
            'start_academic_period_id' => $state['start_academic_period_id'] ?? null,
            'entry_period' => $state['entry_period'] ?? null,
            'stage' => $state['stage'] ?? null,
            'status' => $state['status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.final-thesis-exam-grades', $params);
    }
}
