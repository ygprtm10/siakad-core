<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithKemahasiswaanReportPage;
use App\Services\Academic\KemahasiswaanReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * 3rd submenu under SIM Akademik Kemahasiswaan > Laporan:
 * Laporan SKKM (slug: repp-skkm -> /academic/rep-skkm).
 *
 * Uses the locked $navigationParentItem ('academic.kemahasiswaan.laporan') nested sidebar pattern.
 *
 * @property-read Schema $form
 */
class SkkmReportPage extends Page implements HasForms
{
    use InteractsWithKemahasiswaanReportPage;

    protected static ?string $slug = 'repp-skkm';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.reports.kemahasiswaan-report-filter';

    public static function getNavigationLabel(): string
    {
        return __('kemahasiswaan_reports.skkm.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kemahasiswaan_reports.skkm.heading');
    }

    public function mount(): void
    {
        $service = app(KemahasiswaanReportService::class);
        $unitOptions = $service->getUnitFilterOptions();
        $periodOptions = $service->getAcademicPeriodOptions();
        $typeOptions = $service->getActivityTypeOptions();
        $statusOptions = KemahasiswaanReportService::studentStatusOptions();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('ref_academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : null;

        $queryType = request()->query('activity_type_code');
        $typeCode = is_string($queryType) && array_key_exists(strtoupper(trim($queryType)), $typeOptions)
            ? strtoupper(trim($queryType))
            : null;

        $queryAllStudents = (string) request()->query('all_students', '1');
        $allStudents = $queryAllStudents === '0' ? '0' : '1';

        $queryStudent = request()->query('student_id');
        $studentId = is_numeric($queryStudent) && (int) $queryStudent > 0 ? (int) $queryStudent : null;

        $queryStatus = request()->query('student_status');
        $studentStatus = is_string($queryStatus) && array_key_exists(trim($queryStatus), $statusOptions)
            ? trim($queryStatus)
            : null;

        $this->form->fill([
            'unit_key' => $unitKey,
            'ref_academic_period_id' => $periodId,
            'activity_type_code' => $typeCode,
            'all_students' => $allStudents,
            'student_id' => $studentId,
            'student_status' => $studentStatus,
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
                Select::make('unit_key')
                    ->label(__('kemahasiswaan_reports.skkm.fields.unit'))
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('ref_academic_period_id')
                    ->label(__('kemahasiswaan_reports.skkm.fields.academic_period'))
                    ->placeholder(__('kemahasiswaan_reports.skkm.placeholders.academic_period'))
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('activity_type_code')
                    ->label(__('kemahasiswaan_reports.skkm.fields.activity_type'))
                    ->placeholder(__('kemahasiswaan_reports.skkm.placeholders.activity_type'))
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->getActivityTypeOptions())
                    ->native(false)
                    ->nullable(),

                Radio::make('all_students')
                    ->label(__('kemahasiswaan_reports.skkm.fields.all_students'))
                    ->options([
                        '1' => __('kemahasiswaan_reports.skkm.all_students_options.1'),
                        '0' => __('kemahasiswaan_reports.skkm.all_students_options.0'),
                    ])
                    ->default('1')
                    ->inline()
                    ->live()
                    ->required(),

                Select::make('student_id')
                    ->label(__('kemahasiswaan_reports.skkm.fields.student'))
                    ->placeholder(__('kemahasiswaan_reports.skkm.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->searchStudentOptions())
                    ->getSearchResultsUsing(static fn (string $search): array => app(KemahasiswaanReportService::class)->searchStudentOptions($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(KemahasiswaanReportService::class)->getStudentOptionLabel($value))
                    ->visible(fn (Get $get): bool => (string) $get('all_students') === '0')
                    ->required(fn (Get $get): bool => (string) $get('all_students') === '0'),

                Select::make('student_status')
                    ->label(__('kemahasiswaan_reports.skkm.fields.student_status'))
                    ->placeholder(__('kemahasiswaan_reports.skkm.placeholders.student_status'))
                    ->options(static fn (): array => KemahasiswaanReportService::studentStatusOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('kemahasiswaan_reports.skkm.fields.format'))
                    ->options(static fn (): array => KemahasiswaanReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('kemahasiswaan_reports.skkm.fields.use_kop'))
                    ->helperText(__('kemahasiswaan_reports.common.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $allStudents = (string) ($state['all_students'] ?? '1') === '0' ? '0' : '1';

        $params = array_filter([
            'unit_key' => $state['unit_key'] ?? null,
            'ref_academic_period_id' => $state['ref_academic_period_id'] ?? null,
            'activity_type_code' => $state['activity_type_code'] ?? null,
            'all_students' => $allStudents,
            'student_id' => $allStudents === '0' ? ($state['student_id'] ?? null) : null,
            'student_status' => $state['student_status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.kemahasiswaan.reports.skkm', $params);
    }
}
