<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\SupportingActivityService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Perkuliahan > Kegiatan Pendukung
 * (slug: repp-kegiatanpendukung -> /academic/rep-kegiatanpendukung).
 *
 * Uses the locked $navigationParentItem ('academic.laporan.perkuliahan') nested sidebar pattern.
 *
 * @property-read Schema $form
 */
class SupportingActivityReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-kegiatanpendukung';

    protected static ?int $navigationSort = 16;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('supporting_activity.report.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.report.title');
    }

    public function mount(): void
    {
        $service = app(SupportingActivityService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getUnitFilterOptions();
        $typeOptions = SupportingActivityService::activityTypeOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryType = request()->query('activity_type_code');
        $typeCode = is_string($queryType) && array_key_exists(strtoupper(trim($queryType)), $typeOptions)
            ? strtoupper(trim($queryType))
            : null;

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'activity_type_code' => $typeCode,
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
                    ->label(__('supporting_activity.report.fields.period'))
                    ->placeholder(__('supporting_activity.filters.all_periods'))
                    ->options(static fn (): array => app(SupportingActivityService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('unit')
                    ->label(__('supporting_activity.report.fields.unit'))
                    ->options(static fn (): array => app(SupportingActivityService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('activity_type_code')
                    ->label(__('supporting_activity.report.fields.activity_type'))
                    ->placeholder(__('supporting_activity.filters.all_types'))
                    ->options(static fn (): array => SupportingActivityService::activityTypeOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('supporting_activity.report.fields.format'))
                    ->options(static fn (): array => AcademicClassReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('supporting_activity.report.fields.use_kop'))
                    ->helperText(__('supporting_activity.report.fields.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'period_id' => $state['period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'activity_type_code' => $state['activity_type_code'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.supporting-activities', $params);
    }
}
