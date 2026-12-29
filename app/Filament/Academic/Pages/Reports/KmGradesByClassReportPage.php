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
 * 2nd submenu under SIM Akademik Kampus Berdampak > Laporan:
 * Nilai per Kelas (slug: repp-nilaikelaskm -> /academic/rep-nilaikelaskm).
 *
 * @property-read Schema $form
 */
class KmGradesByClassReportPage extends Page implements HasForms
{
    use InteractsWithKampusBerdampakReportPage;

    protected static ?string $slug = 'repp-nilaikelaskm';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.reports.kampus-berdampak-report-filter';

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.reports.grades_by_class.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.reports.grades_by_class.heading');
    }

    public function mount(): void
    {
        $service = app(KampusBerdampakReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getUnitFilterOptions();

        $queryPeriod = request()->query('ref_academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : null;

        $queryUnit = request()->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'ref_academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'km_class_id' => is_numeric(request()->query('km_class_id')) ? (int) request()->query('km_class_id') : null,
            'pass_status' => filled(request()->query('pass_status')) ? (string) request()->query('pass_status') : null,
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
                    ->label(__('kampus_berdampak.reports.grades_by_class.fields.academic_period'))
                    ->placeholder(__('kampus_berdampak.reports.common.all'))
                    ->options(static fn (): array => app(KampusBerdampakReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static fn (Set $set) => $set('km_class_id', null))
                    ->nullable(),

                Select::make('unit_key')
                    ->label(__('kampus_berdampak.reports.grades_by_class.fields.unit'))
                    ->options(static fn (): array => app(KampusBerdampakReportService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static fn (Set $set) => $set('km_class_id', null))
                    ->required(),

                Select::make('km_class_id')
                    ->label(__('kampus_berdampak.reports.grades_by_class.fields.km_class'))
                    ->placeholder(__('kampus_berdampak.reports.common.all'))
                    ->options(static fn (Get $get): array => app(KampusBerdampakReportService::class)->getKmClassOptions(
                        is_numeric($get('ref_academic_period_id')) ? (int) $get('ref_academic_period_id') : null,
                        filled($get('unit_key')) ? (string) $get('unit_key') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('pass_status')
                    ->label(__('kampus_berdampak.reports.grades_by_class.fields.pass_status'))
                    ->placeholder(__('kampus_berdampak.pass_statuses.all'))
                    ->options(static fn (): array => KampusBerdampakReportService::passStatusOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('kampus_berdampak.reports.grades_by_class.fields.format'))
                    ->options(static fn (): array => KampusBerdampakReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('kampus_berdampak.reports.grades_by_class.fields.use_kop'))
                    ->helperText(__('kampus_berdampak.reports.common.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'ref_academic_period_id' => $state['ref_academic_period_id'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'km_class_id' => $state['km_class_id'] ?? null,
            'pass_status' => $state['pass_status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.kampus-berdampak.reports.grades-by-class', $params);
    }
}
