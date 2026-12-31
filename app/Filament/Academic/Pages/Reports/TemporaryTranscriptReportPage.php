<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Student;
use App\Services\Academic\AcademicReportService;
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
 * Report filter page for SIM Akademik Laporan > Mahasiswa > Transkrip Sementara
 * (slug: repp-transkripsmt, heading: Transkrip Sementara).
 *
 * @property-read Schema $form
 */
class TemporaryTranscriptReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-transkripsmt';

    protected static ?int $navigationSort = 9;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.temporary_transcript.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.temporary_transcript.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'unit' => $unitKey,
            'entry_year' => null,
            'student_status' => null,
            'student_id' => null,
            'failed_courses_mode' => 'hide',
            'use_signature' => true,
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
                    ->label(__('academic_reports.temporary_transcript.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic_reports.temporary_transcript.fields.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->placeholder(__('academic_reports.temporary_transcript.placeholders.entry_year'))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->nullable(),

                Select::make('student_status')
                    ->label(__('academic_reports.temporary_transcript.fields.student_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getStudentStatusOptions())
                    ->placeholder(__('academic_reports.temporary_transcript.placeholders.student_status'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('student_id')
                    ->label(__('academic_reports.temporary_transcript.fields.student'))
                    ->placeholder(__('academic_reports.temporary_transcript.placeholders.student'))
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

                Select::make('failed_courses_mode')
                    ->label(__('academic_reports.temporary_transcript.fields.failed_courses_mode'))
                    ->options(static fn (): array => AcademicReportService::failedCoursesModeOptions())
                    ->default('hide')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_signature')
                    ->label(__('academic_reports.common.fields.use_signature_checkbox'))
                    ->default(true),

                Select::make('format')
                    ->label(__('academic_reports.temporary_transcript.fields.format'))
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
            'unit' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'student_status' => $state['student_status'] ?? null,
            'student_id' => $state['student_id'] ?? null,
            'failed_courses_mode' => $state['failed_courses_mode'] ?? 'hide',
            'use_signature' => ! empty($state['use_signature']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.temporary-transcript', $params);
    }
}
