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
 * Report filter page for SIM Akademik Laporan > Mahasiswa > Surat Keterangan Mahasiswa
 * (slug: repp-suratketerangan, heading: Surat Keterangan Mahasiswa).
 *
 * @property-read Schema $form
 */
class StudentCertificateReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-suratketerangan';

    protected static ?int $navigationSort = 19;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.student_certificate.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.student_certificate.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $periodOptions = $service->getAcademicPeriodOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $this->form->fill([
            'certificate_type' => 'active',
            'unit' => $unitKey,
            'period_id' => $periodId,
            'student_id' => null,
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
                Select::make('certificate_type')
                    ->label(__('academic_reports.student_certificate.fields.certificate_type'))
                    ->options(static fn (): array => AcademicReportService::studentCertificateTypeOptions())
                    ->default('active')
                    ->native(false)
                    ->required(),

                Select::make('unit')
                    ->label(__('academic_reports.student_certificate.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->nullable(),

                Select::make('period_id')
                    ->label(__('academic_reports.student_certificate.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('student_id')
                    ->label(__('academic_reports.student_certificate.fields.student'))
                    ->placeholder(__('academic_reports.student_certificate.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        '',
                        filled($get('unit')) ? (string) $get('unit') : null,
                        null,
                        50,
                    ))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        $search,
                        filled($get('unit')) ? (string) $get('unit') : null,
                        null,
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

                Checkbox::make('use_signature')
                    ->label(__('academic_reports.common.fields.use_signature_checkbox'))
                    ->default(true),

                Select::make('format')
                    ->label(__('academic_reports.student_certificate.fields.format'))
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
            'certificate_type' => $state['certificate_type'] ?? 'active',
            'unit' => $state['unit'] ?? null,
            'period_id' => $state['period_id'] ?? null,
            'student_id' => $state['student_id'] ?? null,
            'use_signature' => ! empty($state['use_signature']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.student-certificate', $params);
    }
}
