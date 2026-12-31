<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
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
 * Report filter page for SIM Akademik Laporan > Mahasiswa > Monitoring Absensi Mahasiswa
 * (slug: repp-absensimhs, heading: Mon. Presensi Mahasiswa).
 *
 * @property-read Schema $form
 */
class AttendanceMonitoringReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-absensimhs';

    protected static ?int $navigationSort = 15;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.attendance_monitoring.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.attendance_monitoring.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'lecture_class_id' => null,
            'lecturer_id' => null,
            'up_to_meeting' => '1',
            'absent_count' => null,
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
                    ->label(__('academic_reports.attendance_monitoring.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                        $set('lecturer_id', null);
                    })
                    ->required(),

                Select::make('unit')
                    ->label(__('academic_reports.attendance_monitoring.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                        $set('lecturer_id', null);
                    })
                    ->required(),

                Select::make('lecture_class_id')
                    ->label(__('academic_reports.attendance_monitoring.fields.lecture_class'))
                    ->placeholder(__('academic_reports.attendance_monitoring.placeholders.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicClassReportService::class)->getLectureClassSelectOptions(
                        is_numeric($get('period_id')) ? (int) $get('period_id') : null,
                        filled($get('unit')) ? (string) $get('unit') : null,
                        is_numeric($get('lecturer_id')) ? (int) $get('lecturer_id') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.attendance_monitoring.fields.lecturer'))
                    ->placeholder(__('academic_reports.attendance_monitoring.placeholders.lecturer'))
                    ->options(static fn (Get $get): array => app(AcademicClassReportService::class)->getLecturerOptionsForScope(
                        is_numeric($get('period_id')) ? (int) $get('period_id') : null,
                        filled($get('unit')) ? (string) $get('unit') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->nullable(),

                Select::make('up_to_meeting')
                    ->label(__('academic_reports.attendance_monitoring.fields.up_to_meeting'))
                    ->options(static fn (): array => AcademicReportService::meetingNumberOptions())
                    ->default('1')
                    ->native(false)
                    ->required(),

                Select::make('absent_count')
                    ->label(__('academic_reports.attendance_monitoring.fields.absent_count'))
                    ->placeholder(__('academic_reports.attendance_monitoring.placeholders.absent_count'))
                    ->options(static fn (): array => AcademicReportService::meetingNumberOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.attendance_monitoring.fields.format'))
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
            'period_id' => $state['period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'up_to_meeting' => $state['up_to_meeting'] ?? '1',
            'absent_count' => $state['absent_count'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.attendance-monitoring', $params);
    }
}
