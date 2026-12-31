<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Student;
use App\Services\Academic\AcademicReportService;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Mahasiswa > Transkrip Mahasiswa
 * (slug: repp-transkrip, upgraded in place for single and multi-student PDF/HTML generation).
 *
 * @property-read Schema $form
 */
class StudentTranscriptReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-transkrip';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.transcript.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.transcript.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $yudisiumService = app(YudisiumService::class);

        $unitOptions = $service->getHierarchicalUnitOptions();
        $yudisiumOptions = $yudisiumService->getYudisiumPeriodOptions();

        $queryUnit = request()->query('unit') ?? request()->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryYudisium = request()->query('yudisium_period_id');
        $yudisiumPeriodId = is_numeric($queryYudisium) && array_key_exists((int) $queryYudisium, $yudisiumOptions)
            ? (int) $queryYudisium
            : null;

        $queryStudent = request()->query('student_id');
        $studentId = is_numeric($queryStudent) && (int) $queryStudent > 0 ? (int) $queryStudent : null;

        $this->form->fill([
            'unit' => $unitKey,
            'yudisium_period_id' => $yudisiumPeriodId,
            'entry_year' => null,
            'status' => null,
            'student_id' => $studentId,
            'format' => 'pdf',
            'use_kop' => false,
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
                    ->label(__('academic_reports.transcript.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),

                Select::make('yudisium_period_id')
                    ->label(__('academic_reports.transcript.fields.yudisium_period'))
                    ->placeholder(__('academic_reports.transcript.placeholders.yudisium_period'))
                    ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('entry_year')
                    ->label(__('academic_reports.transcript.fields.entry_year'))
                    ->placeholder(__('academic_reports.transcript.placeholders.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->nullable(),

                Select::make('status')
                    ->label(__('academic_reports.transcript.fields.student_status'))
                    ->placeholder(__('academic_reports.transcript.placeholders.student_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getStudentStatusOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('student_id')
                    ->label(__('academic_reports.transcript.fields.student'))
                    ->placeholder(__('academic_reports.transcript.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        '',
                        filled($get('unit')) ? (string) $get('unit') : null,
                        filled($get('entry_year')) ? (string) $get('entry_year') : null,
                        50,
                    ))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        $search,
                        filled($get('unit')) ? (string) $get('unit') : null,
                        filled($get('entry_year')) ? (string) $get('entry_year') : null,
                        50,
                    ))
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

                Select::make('format')
                    ->label(__('academic_reports.transcript.fields.format'))
                    ->options(static fn (): array => AcademicReportService::formatOptions())
                    ->default('pdf')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic_reports.common.fields.use_kop_checkbox'))
                    ->default(false),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'unit_key' => $state['unit'] ?? null,
            'yudisium_period_id' => $state['yudisium_period_id'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'status' => $state['status'] ?? null,
            'student_id' => $state['student_id'] ?? null,
            'format' => $state['format'] ?? 'pdf',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.student-transcript', $params);
    }
}
