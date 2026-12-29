<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithKemahasiswaanReportPage;
use App\Services\Academic\KemahasiswaanReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * 1st submenu under SIM Akademik Kemahasiswaan > Laporan:
 * Rekap Prestasi Mahasiswa (slug: repp-prestasimhs -> /academic/rep-prestasimhs).
 *
 * Uses the locked $navigationParentItem ('academic.kemahasiswaan.laporan') nested sidebar pattern.
 *
 * @property-read Schema $form
 */
class StudentAchievementRecapReportPage extends Page implements HasForms
{
    use InteractsWithKemahasiswaanReportPage;

    protected static ?string $slug = 'repp-prestasimhs';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected string $view = 'filament.academic.pages.reports.kemahasiswaan-report-filter';

    public static function getNavigationLabel(): string
    {
        return __('kemahasiswaan_reports.achievement_recap.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kemahasiswaan_reports.achievement_recap.heading');
    }

    public function mount(): void
    {
        $service = app(KemahasiswaanReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getUnitFilterOptions();
        $typeOptions = $service->getActivityTypeOptions();
        $validationOptions = KemahasiswaanReportService::validationStatusOptions();

        $queryPeriod = request()->query('ref_academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : null;

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryType = request()->query('activity_type_code');
        $typeCode = is_string($queryType) && array_key_exists(strtoupper(trim($queryType)), $typeOptions)
            ? strtoupper(trim($queryType))
            : null;

        $queryStudent = request()->query('student_id');
        $studentId = is_numeric($queryStudent) && (int) $queryStudent > 0 ? (int) $queryStudent : null;

        $queryStatus = request()->query('validation_status');
        $validationStatus = ($queryStatus !== null && $queryStatus !== '' && is_numeric($queryStatus) && array_key_exists((int) $queryStatus, $validationOptions))
            ? (int) $queryStatus
            : null;

        $this->form->fill([
            'ref_academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'activity_type_code' => $typeCode,
            'student_id' => $studentId,
            'validation_status' => $validationStatus,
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
                Select::make('ref_academic_period_id')
                    ->label(__('kemahasiswaan_reports.achievement_recap.fields.academic_period'))
                    ->placeholder(__('kemahasiswaan_reports.achievement_recap.placeholders.academic_period'))
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('unit_key')
                    ->label(__('kemahasiswaan_reports.achievement_recap.fields.unit'))
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('activity_type_code')
                    ->label(__('kemahasiswaan_reports.achievement_recap.fields.activity_type'))
                    ->placeholder(__('kemahasiswaan_reports.achievement_recap.placeholders.activity_type'))
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->getActivityTypeOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('student_id')
                    ->label(__('kemahasiswaan_reports.achievement_recap.fields.student'))
                    ->placeholder(__('kemahasiswaan_reports.achievement_recap.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (): array => app(KemahasiswaanReportService::class)->searchStudentOptions())
                    ->getSearchResultsUsing(static fn (string $search): array => app(KemahasiswaanReportService::class)->searchStudentOptions($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(KemahasiswaanReportService::class)->getStudentOptionLabel($value))
                    ->nullable(),

                Select::make('validation_status')
                    ->label(__('kemahasiswaan_reports.achievement_recap.fields.validation_status'))
                    ->placeholder(__('kemahasiswaan_reports.achievement_recap.placeholders.validation_status'))
                    ->options(static fn (): array => KemahasiswaanReportService::validationStatusOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('kemahasiswaan_reports.achievement_recap.fields.format'))
                    ->options(static fn (): array => KemahasiswaanReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('kemahasiswaan_reports.achievement_recap.fields.use_kop'))
                    ->helperText(__('kemahasiswaan_reports.common.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'ref_academic_period_id' => $state['ref_academic_period_id'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'activity_type_code' => $state['activity_type_code'] ?? null,
            'student_id' => $state['student_id'] ?? null,
            'validation_status' => $state['validation_status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.kemahasiswaan.reports.achievement-recap', $params);
    }
}
