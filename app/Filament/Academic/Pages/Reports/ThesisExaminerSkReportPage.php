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
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > SK Penguji Tugas Akhir (slug: repp-skpengujita, sort: 17).
 *
 * @property-read Schema $form
 */
class ThesisExaminerSkReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-skpengujita';

    protected static ?int $navigationSort = 17;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.thesis_examiner_sk.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.thesis_examiner_sk.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $defaultPeriodId = $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && (int) $queryPeriod > 0
            ? (int) $queryPeriod
            : $defaultPeriodId;

        $querySkType = request()->query('sk_type');
        $skType = in_array($querySkType, ['proposal', 'thesis'], true) ? (string) $querySkType : 'proposal';

        $this->form->fill([
            'student_id' => is_numeric(request()->query('student_id')) ? (int) request()->query('student_id') : null,
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'sk_type' => $skType,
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
                    ->label(__('academic_reports.thesis_examiner_sk.fields.student'))
                    ->placeholder(__('academic_reports.thesis_examiner_sk.placeholders.student'))
                    ->helperText(__('academic_reports.thesis_examiner_sk.helpers.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        '',
                        filled($get('unit_key')) ? (string) $get('unit_key') : null,
                        null,
                        50,
                    ))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        $search,
                        filled($get('unit_key')) ? (string) $get('unit_key') : null,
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

                Select::make('academic_period_id')
                    ->label(__('academic_reports.thesis_examiner_sk.fields.period'))
                    ->placeholder(__('academic_reports.thesis_examiner_sk.placeholders.all_periods'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('unit_key')
                    ->label(__('academic_reports.thesis_examiner_sk.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live(),

                Select::make('sk_type')
                    ->label(__('academic_reports.thesis_examiner_sk.fields.sk_type'))
                    ->options(static fn (): array => [
                        'proposal' => __('academic_reports.thesis_examiner_sk.sk_types.proposal'),
                        'thesis' => __('academic_reports.thesis_examiner_sk.sk_types.thesis'),
                    ])
                    ->default('proposal')
                    ->native(false)
                    ->required(),

                Select::make('format')
                    ->label(__('academic_reports.thesis_examiner_sk.fields.format'))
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
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'sk_type' => $state['sk_type'] ?? 'proposal',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.thesis-examiner-sk', $params);
    }
}
