<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\YudisiumDocumentReportService;
use App\Services\Academic\YudisiumParticipantService;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > Daftar Yudisium (slug: repp-yudisium, heading: Yudisium).
 *
 * Uses the locked $navigationParentItem ('academic.laporan.tingkat_akhir') nested sidebar pattern
 * sorted at position 10 right after Jumlah Mahasiswa Tugas Akhir (9).
 *
 * @property-read Schema $form
 */
class YudisiumListReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-yudisium';

    protected static ?int $navigationSort = 9;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('yudisium.reports.yudisium_list.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.reports.yudisium_list.title');
    }

    public function mount(): void
    {
        $yudisiumService = app(YudisiumService::class);
        $participantService = app(YudisiumParticipantService::class);

        $periodOptions = $yudisiumService->getYudisiumPeriodOptions();
        $unitOptions = $yudisiumService->getUnitFilterOptions();
        $entryYearOptions = $participantService->getEntryYearOptions();

        $queryPeriod = request()->query('yudisium_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $yudisiumService->resolveDefaultActiveYudisiumPeriodId();

        $queryUnit = request()->query('unit') ?? request()->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $yudisiumService->resolveDefaultUnitKey();

        $queryEntryYear = request()->query('entry_year');
        $entryYear = is_string($queryEntryYear) && array_key_exists($queryEntryYear, $entryYearOptions)
            ? $queryEntryYear
            : null;

        $this->form->fill([
            'yudisium_period_id' => $periodId,
            'diploma_collection_status' => 'all',
            'unit' => $unitKey,
            'entry_year' => $entryYear,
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
                Select::make('yudisium_period_id')
                    ->label(__('yudisium.reports.yudisium_list.fields.yudisium_period'))
                    ->placeholder(__('yudisium.reports.yudisium_list.placeholders.all_periods'))
                    ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('diploma_collection_status')
                    ->label(__('yudisium.reports.yudisium_list.fields.diploma_collection_status'))
                    ->options(static fn (): array => YudisiumDocumentReportService::diplomaCollectionStatusOptions())
                    ->default('all')
                    ->native(false)
                    ->required(),

                Select::make('unit')
                    ->label(__('yudisium.reports.yudisium_list.fields.unit'))
                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('yudisium.reports.yudisium_list.fields.entry_year'))
                    ->placeholder(__('yudisium.reports.yudisium_list.placeholders.select_entry_year'))
                    ->options(static fn (): array => app(YudisiumParticipantService::class)->getEntryYearOptions())
                    ->searchable()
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
            'yudisium_period_id' => $state['yudisium_period_id'] ?? null,
            'diploma_collection_status' => $state['diploma_collection_status'] ?? 'all',
            'unit_key' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.yudisium-participants', $params);
    }
}
