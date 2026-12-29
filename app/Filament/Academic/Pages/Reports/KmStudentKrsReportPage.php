<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithKampusBerdampakReportPage;
use App\Services\Academic\KampusBerdampakReportService;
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
 * 3rd and final submenu under SIM Akademik Kampus Berdampak > Laporan:
 * KRS Mahasiswa (slug: repp-krsmahasiswakm -> /academic/rep-krsmahasiswakm).
 *
 * @property-read Schema $form
 */
class KmStudentKrsReportPage extends Page implements HasForms
{
    use InteractsWithKampusBerdampakReportPage;

    protected static ?string $slug = 'repp-krsmahasiswakm';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.kampus-berdampak-report-filter';

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.reports.student_krs.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.reports.student_krs.heading');
    }

    public function mount(): void
    {
        $service = app(KampusBerdampakReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $queryPeriod = request()->query('ref_academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultPeriodId();

        $this->form->fill([
            'ref_academic_period_id' => $periodId,
            'origin_university' => filled(request()->query('origin_university')) ? (string) request()->query('origin_university') : null,
            'origin_study_program' => filled(request()->query('origin_study_program')) ? (string) request()->query('origin_study_program') : null,
            'km_student_id' => is_numeric(request()->query('km_student_id')) ? (int) request()->query('km_student_id') : null,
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
                    ->label(__('kampus_berdampak.reports.student_krs.fields.academic_period'))
                    ->placeholder(__('kampus_berdampak.reports.common.all'))
                    ->options(static fn (): array => app(KampusBerdampakReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('origin_university')
                    ->label(__('kampus_berdampak.reports.student_krs.fields.origin_university'))
                    ->placeholder(__('kampus_berdampak.reports.student_krs.placeholders.origin_university'))
                    ->options(static fn (): array => app(KampusBerdampakReportService::class)->getOriginUniversityOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('origin_study_program', null);
                        $set('km_student_id', null);
                    })
                    ->nullable(),

                Select::make('origin_study_program')
                    ->label(__('kampus_berdampak.reports.student_krs.fields.origin_study_program'))
                    ->placeholder(__('kampus_berdampak.reports.student_krs.placeholders.origin_study_program'))
                    ->options(static fn (Get $get): array => app(KampusBerdampakReportService::class)->getOriginStudyProgramOptions($get('origin_university')))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static fn (Set $set) => $set('km_student_id', null))
                    ->nullable(),

                Select::make('km_student_id')
                    ->label(__('kampus_berdampak.reports.student_krs.fields.student'))
                    ->placeholder(__('kampus_berdampak.reports.student_krs.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (Get $get): array => app(KampusBerdampakReportService::class)->searchKmStudentOptions(
                        search: null,
                        originUniversity: $get('origin_university'),
                        originStudyProgram: $get('origin_study_program'),
                    ))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(KampusBerdampakReportService::class)->searchKmStudentOptions(
                        search: $search,
                        originUniversity: $get('origin_university'),
                        originStudyProgram: $get('origin_study_program'),
                    ))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(KampusBerdampakReportService::class)->getKmStudentOptionLabel($value))
                    ->nullable(),

                Select::make('format')
                    ->label(__('kampus_berdampak.reports.student_krs.fields.format'))
                    ->options(static fn (): array => KampusBerdampakReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('kampus_berdampak.reports.student_krs.fields.use_kop'))
                    ->helperText(__('kampus_berdampak.reports.common.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'ref_academic_period_id' => $state['ref_academic_period_id'] ?? null,
            'origin_university' => $state['origin_university'] ?? null,
            'origin_study_program' => $state['origin_study_program'] ?? null,
            'km_student_id' => $state['km_student_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.kampus-berdampak.reports.student-krs', $params);
    }
}
