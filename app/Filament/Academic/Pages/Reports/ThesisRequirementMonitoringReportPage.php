<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\Student;
use App\Services\Academic\AcademicReportService;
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
 * Laporan > Tingkat Akhir > Monitoring Syarat dan Validasi Syarat TA
 * (slug: repp-monitoringsyaratta, sort: 18).
 *
 * @property-read Schema $form
 */
class ThesisRequirementMonitoringReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-monitoringsyaratta';

    protected static ?int $navigationSort = 18;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.thesis_requirement_monitoring.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.thesis_requirement_monitoring.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $defaultPeriodId = $service->resolveDefaultAcademicPeriodId();

        $this->form->fill([
            'student_id' => is_numeric(request()->query('student_id')) ? (int) request()->query('student_id') : null,
            'start_period_ids' => $defaultPeriodId !== null ? [$defaultPeriodId] : [],
            'study_program_ids' => [],
            'entry_year' => null,
            'requirement_status' => null,
            'thesis_type' => null,
            'thesis_status' => FinalThesis::STATUS_ACTIVE,
            'stage_id' => null,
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
                Select::make('student_id')
                    ->label(__('academic_reports.thesis_requirement_monitoring.fields.student'))
                    ->placeholder(__('academic_reports.thesis_requirement_monitoring.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (): array => app(AcademicReportService::class)->searchStudentOptions('', null, null, 50))
                    ->getSearchResultsUsing(static fn (string $search): array => app(AcademicReportService::class)->searchStudentOptions($search, null, null, 50))
                    ->getOptionLabelUsing(static function (mixed $value): ?string {
                        if (! is_numeric($value)) {
                            return null;
                        }
                        $student = Student::query()->withoutUnitScope()->find((int) $value);

                        return $student instanceof Student
                            ? app(AcademicReportService::class)->formatStudentOptionLabel($student)
                            : null;
                    })
                    ->nullable(),

                Select::make('start_period_ids')
                    ->label(__('academic_reports.thesis_requirement_monitoring.fields.start_periods'))
                    ->placeholder(__('academic_reports.thesis_requirement_monitoring.placeholders.start_periods'))
                    ->helperText(__('academic_reports.thesis_requirement_monitoring.helpers.start_periods'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->multiple()
                    ->maxItems(2)
                    ->rules(['array', 'min:1', 'max:2'])
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('study_program_ids')
                    ->label(__('academic_reports.thesis_requirement_monitoring.fields.study_programs'))
                    ->placeholder(__('academic_reports.thesis_requirement_monitoring.placeholders.study_programs'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->multiple()
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('entry_year')
                    ->label(__('academic_reports.thesis_requirement_monitoring.fields.entry_year'))
                    ->placeholder(__('academic_reports.thesis_requirement_monitoring.placeholders.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('requirement_status')
                    ->label(__('academic_reports.thesis_requirement_monitoring.fields.requirement_status'))
                    ->placeholder(__('academic_reports.thesis_requirement_monitoring.placeholders.requirement_status'))
                    ->options(static fn (): array => [
                        'complete' => __('academic_reports.thesis_requirement_monitoring.requirement_statuses.complete'),
                        'incomplete' => __('academic_reports.thesis_requirement_monitoring.requirement_statuses.incomplete'),
                    ])
                    ->native(false)
                    ->nullable(),

                Select::make('thesis_type')
                    ->label(__('academic_reports.thesis_requirement_monitoring.fields.thesis_type'))
                    ->placeholder(__('academic_reports.thesis_requirement_monitoring.placeholders.thesis_type'))
                    ->options(static fn (): array => FinalThesisService::thesisTypeOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('thesis_status')
                    ->label(__('academic_reports.thesis_requirement_monitoring.fields.thesis_status'))
                    ->placeholder(__('academic_reports.thesis_requirement_monitoring.placeholders.thesis_status'))
                    ->options(static fn (): array => FinalThesisService::statusOptions())
                    ->native(false)
                    ->required(),

                Select::make('stage_id')
                    ->label(__('academic_reports.thesis_requirement_monitoring.fields.stage'))
                    ->placeholder(__('academic_reports.thesis_requirement_monitoring.placeholders.stage'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getThesisStageFilterOptions('thesis'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.thesis_requirement_monitoring.fields.format'))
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
            'student_id' => $state['student_id'] ?? null,
            'start_period_ids' => ! empty($state['start_period_ids']) ? array_values((array) $state['start_period_ids']) : null,
            'study_program_ids' => ! empty($state['study_program_ids']) ? array_values((array) $state['study_program_ids']) : null,
            'entry_year' => $state['entry_year'] ?? null,
            'requirement_status' => $state['requirement_status'] ?? null,
            'thesis_type' => $state['thesis_type'] ?? null,
            'thesis_status' => $state['thesis_status'] ?? null,
            'stage_id' => $state['stage_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '' && $v !== []);

        return route('academic.reports.thesis-requirement-monitoring', $params);
    }
}
