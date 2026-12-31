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
 * Report filter page for SIM Akademik Laporan > Perkuliahan > Kurikulum Prodi
 * (slug: repp-kurikulumprodi, heading: Laporan Daftar Kurikulum Prodi).
 *
 * @property-read Schema $form
 */
class StudyProgramCurriculumReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-kurikulumprodi';

    protected static ?int $navigationSort = 9;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.curriculum_program.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.curriculum_program.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $programOptions = $service->getFlatStudyProgramOptions();
        $yearOptions = $service->getCurriculumYearOptions();

        $queryProgram = request()->query('study_program_id');
        $programId = is_numeric($queryProgram) && array_key_exists((int) $queryProgram, $programOptions)
            ? (int) $queryProgram
            : $service->resolveDefaultStudyProgramId();

        $queryYear = request()->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : $service->resolveDefaultCurriculumYear();

        $this->form->fill([
            'study_program_id' => $programId,
            'curriculum_year' => $curriculumYear,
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
                Select::make('study_program_id')
                    ->label(__('academic_reports.curriculum_program.fields.study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('curriculum_year')
                    ->label(__('academic_reports.curriculum_program.fields.curriculum_year'))
                    ->placeholder(__('academic_reports.curriculum_program.placeholders.curriculum_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCurriculumYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.curriculum_program.fields.format'))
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
            'study_program_id' => $state['study_program_id'] ?? null,
            'curriculum_year' => $state['curriculum_year'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.curriculum-program', $params);
    }
}
