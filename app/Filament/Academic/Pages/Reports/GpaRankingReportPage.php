<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Nilai > Ranking IPK
 * (slug: repp-ipktertinggi, sort: 7, heading: Rangking IPK -> /academic/rep-ipktertinggi).
 *
 * @property-read Schema $form
 */
class GpaRankingReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-ipktertinggi';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.nilai';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.gpa_ranking.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.gpa_ranking.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $periodOptions = $service->getAcademicPeriodOptions();

        $queryUnit = request()->query('unit_key', request()->query('unit'));
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('academic_period_id', request()->query('period_id'));
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $this->form->fill([
            'unit_key' => $unitKey,
            'entry_year' => null,
            'academic_period_id' => $periodId,
            'admission_wave' => null,
            'study_system' => null,
            'class_group' => null,
            'admission_path' => null,
            'limit' => '',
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
                    ->label(__('academic_reports.gpa_ranking.fields.unit_key'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic_reports.gpa_ranking.fields.entry_year'))
                    ->placeholder(__('academic_reports.gpa_ranking.placeholders.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('academic_period_id')
                    ->label(__('academic_reports.gpa_ranking.fields.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('admission_wave')
                    ->label(__('academic_reports.gpa_ranking.fields.admission_wave'))
                    ->placeholder(__('academic_reports.gpa_ranking.placeholders.admission_wave'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionWaveOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('study_system')
                    ->label(__('academic_reports.gpa_ranking.fields.study_system'))
                    ->placeholder(__('academic_reports.gpa_ranking.placeholders.study_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('class_group')
                    ->label(__('academic_reports.gpa_ranking.fields.class_group'))
                    ->placeholder(__('academic_reports.gpa_ranking.placeholders.class_group'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getClassGroupOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('admission_path')
                    ->label(__('academic_reports.gpa_ranking.fields.admission_path'))
                    ->placeholder(__('academic_reports.gpa_ranking.placeholders.admission_path'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionTrackOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('limit')
                    ->label(__('academic_reports.gpa_ranking.fields.limit'))
                    ->options(static fn (): array => AcademicReportService::gpaRankingLimitOptions())
                    ->default('')
                    ->native(false),

                Select::make('format')
                    ->label(__('academic_reports.gpa_ranking.fields.format'))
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
            'unit_key' => $state['unit_key'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'admission_wave' => $state['admission_wave'] ?? null,
            'study_system' => $state['study_system'] ?? null,
            'class_group' => $state['class_group'] ?? null,
            'admission_path' => $state['admission_path'] ?? null,
            'limit' => $state['limit'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.gpa-ranking', $params);
    }
}
