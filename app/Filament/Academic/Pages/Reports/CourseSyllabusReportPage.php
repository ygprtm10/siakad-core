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
 * Report filter page for SIM Akademik Laporan > Perkuliahan > Silabus Mata Kuliah
 * (slug: repp-silabus, heading: Silabus Mata Kuliah).
 *
 * @property-read Schema $form
 */
class CourseSyllabusReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-silabus';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.course_syllabus.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.course_syllabus.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $yearOptions = $service->getCurriculumYearOptions();

        $queryYear = request()->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : $service->resolveDefaultCurriculumYear();

        $this->form->fill([
            'curriculum_year' => $curriculumYear,
            'study_program_id' => null,
            'course_id' => null,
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
                Select::make('curriculum_year')
                    ->label(__('academic_reports.course_syllabus.fields.curriculum_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCurriculumYearOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('course_id', null);
                    })
                    ->required(),

                Select::make('study_program_id')
                    ->label(__('academic_reports.course_syllabus.fields.study_program'))
                    ->placeholder(__('academic_reports.course_syllabus.placeholders.study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('course_id', null);
                    })
                    ->nullable(),

                Select::make('course_id')
                    ->label(__('academic_reports.course_syllabus.fields.course'))
                    ->placeholder(__('academic_reports.course_syllabus.placeholders.course'))
                    ->helperText(__('academic_reports.course_syllabus.helpers.course_optional'))
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->getCourseOptionsForSyllabus(
                        filled($get('curriculum_year')) ? (string) $get('curriculum_year') : null,
                        is_numeric($get('study_program_id')) ? (int) $get('study_program_id') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.course_syllabus.fields.format'))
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
            'curriculum_year' => $state['curriculum_year'] ?? null,
            'study_program_id' => $state['study_program_id'] ?? null,
            'course_id' => $state['course_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.course-syllabus', $params);
    }
}
