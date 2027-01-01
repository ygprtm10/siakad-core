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
 * Report filter page for SIM Akademik Laporan > Administrasi > Rekap Kuesioner Per Pertanyaan
 * (slug: repp-rekapangketperpertanyaan, sort: 12 -> /academic/rep-rekapangketperpertanyaan).
 *
 * @property-read Schema $form
 */
class QuestionnairePerQuestionReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-rekapangketperpertanyaan';

    protected static ?int $navigationSort = 12;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.questionnaire_per_question.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.questionnaire_per_question.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $educationLevelOptions = $service->getQuestionnaireEducationLevelOptions();
        $periodOptions = $service->getAcademicPeriodOptions();

        $queryUnit = request()->query('homebase_unit_key') ?? request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryEduLevel = request()->query('education_level_id');
        $educationLevelId = is_numeric($queryEduLevel) && array_key_exists((int) $queryEduLevel, $educationLevelOptions)
            ? (int) $queryEduLevel
            : $service->resolveDefaultQuestionnaireEducationLevelId();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $this->form->fill([
            'homebase_unit_key' => $unitKey,
            'education_level_id' => $educationLevelId,
            'academic_period_id' => $periodId,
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
                Select::make('homebase_unit_key')
                    ->label(__('academic_reports.questionnaire_per_question.fields.homebase_unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('education_level_id')
                    ->label(__('academic_reports.questionnaire_per_question.fields.education_level'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getQuestionnaireEducationLevelOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('academic_period_id')
                    ->label(__('academic_reports.questionnaire_per_question.fields.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('format')
                    ->label(__('academic_reports.questionnaire_per_question.fields.format'))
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
            'homebase_unit_key' => $state['homebase_unit_key'] ?? null,
            'education_level_id' => $state['education_level_id'] ?? null,
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.questionnaire-per-question', $params);
    }
}
