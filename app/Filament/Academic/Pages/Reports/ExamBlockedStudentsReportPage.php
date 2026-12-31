<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Perkuliahan > Mahasiswa Tercekal Ujian
 * (slug: repp-cekalujian, sort: 13, heading: Mahasiswa Tercekal Ujian).
 *
 * @property-read Schema $form
 */
class ExamBlockedStudentsReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-cekalujian';

    protected static ?int $navigationSort = 13;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.exam_blocked.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.exam_blocked.title');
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
            'curriculum_year' => null,
            'lecture_class_id' => null,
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
                    ->label(__('academic_reports.exam_blocked.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    }),

                Select::make('unit_key')
                    ->label(__('academic_reports.exam_blocked.fields.unit'))
                    ->placeholder(__('academic_reports.exam_blocked.placeholders.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    })
                    ->required(),

                Select::make('curriculum_year')
                    ->label(__('academic_reports.exam_blocked.fields.curriculum_year'))
                    ->placeholder(__('academic_reports.exam_blocked.placeholders.curriculum_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCurriculumYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('lecture_class_id')
                    ->label(__('academic_reports.exam_blocked.fields.lecture_class'))
                    ->placeholder(__('academic_reports.exam_blocked.placeholders.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->getLectureClassOptionsForFilters(
                        is_numeric($get('academic_period_id')) ? (int) $get('academic_period_id') : null,
                        filled($get('unit_key')) ? (string) $get('unit_key') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.exam_blocked.fields.format'))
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
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.exam-blocked', $params);
    }
}
