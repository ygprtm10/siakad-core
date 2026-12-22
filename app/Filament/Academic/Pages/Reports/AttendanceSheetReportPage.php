<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\LectureClassService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for Laporan > Mahasiswa > Daftar Hadir (repp-absensi).
 *
 * @property-read Schema $form
 */
class AttendanceSheetReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-absensi';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports.attendance_sheet.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports.attendance_sheet.title');
    }

    public function mount(): void
    {
        $classService = app(LectureClassService::class);
        $periodOptions = $classService->getAcademicPeriodOptions();
        $unitOptions = $classService->getProdiFilterOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : null;

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : null;

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'lecturer_id' => null,
            'lecture_class_id' => null,
            'orientation' => 'landscape',
            'per_page' => '5',
            'use_approval' => true,
            'print_date' => now()->toDateString(),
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
                Select::make('period_id')
                    ->label(__('academic.reports.attendance_sheet.fields.period'))
                    ->options(static fn (): array => app(LectureClassService::class)->getAcademicPeriodOptions())
                    ->placeholder(__('academic.reports.attendance_sheet.placeholders.period'))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),
                Select::make('unit')
                    ->label(__('academic.reports.attendance_sheet.fields.unit'))
                    ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                    ->placeholder(__('academic.reports.attendance_sheet.placeholders.unit'))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),
                Select::make('lecturer_id')
                    ->label(__('academic.reports.attendance_sheet.fields.lecturer'))
                    ->options(static fn (Get $get): array => app(AcademicClassReportService::class)->getLecturerOptionsForScope(
                        is_numeric($get('period_id')) ? (int) $get('period_id') : null,
                        filled($get('unit')) ? (string) $get('unit') : null,
                    ))
                    ->placeholder(__('academic.reports.common.placeholders.search_lecturer'))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->nullable(),
                Select::make('lecture_class_id')
                    ->label(__('academic.reports.attendance_sheet.fields.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicClassReportService::class)->getLectureClassSelectOptions(
                        is_numeric($get('period_id')) ? (int) $get('period_id') : null,
                        filled($get('unit')) ? (string) $get('unit') : null,
                        is_numeric($get('lecturer_id')) ? (int) $get('lecturer_id') : null,
                    ))
                    ->placeholder(__('academic.reports.common.placeholders.search_class'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('orientation')
                    ->label(__('academic.reports.common.fields.orientation'))
                    ->options(static fn (): array => AcademicClassReportService::paperSizeOptions())
                    ->default('landscape')
                    ->native(false)
                    ->required(),
                Select::make('per_page')
                    ->label(__('academic.reports.attendance_sheet.fields.per_page'))
                    ->options(static fn (): array => AcademicClassReportService::studentsPerPageOptions())
                    ->default('5')
                    ->native(false)
                    ->required(),
                Checkbox::make('use_approval')
                    ->label(__('academic.reports.attendance_sheet.fields.use_approval'))
                    ->default(true),
                DatePicker::make('print_date')
                    ->label(__('academic.reports.attendance_sheet.fields.print_date'))
                    ->displayFormat('d-m-Y')
                    ->format('Y-m-d')
                    ->default(now()->toDateString())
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
            'period_id' => $state['period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'orientation' => $state['orientation'] ?? 'landscape',
            'per_page' => $state['per_page'] ?? '5',
            'use_approval' => ! empty($state['use_approval']) ? '1' : '0',
            'print_date' => $state['print_date'] ?? now()->toDateString(),
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.attendance-sheet', $params);
    }
}
