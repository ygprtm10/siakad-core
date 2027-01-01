<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > Distribusi Dosen Tugas Akhir (slug: repp-distgsakhir, sort: 14).
 *
 * @property-read Schema $form
 */
class ThesisLecturerDistributionReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-distgsakhir';

    protected static ?int $navigationSort = 14;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.thesis_lecturer_distribution.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.thesis_lecturer_distribution.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'unit_key' => $unitKey,
            'lecturer_id' => null,
            'thesis_status' => null,
            'start_date' => now()->startOfYear()->toDateString(),
            'end_date' => now()->toDateString(),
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
                    ->label(__('academic_reports.thesis_lecturer_distribution.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.thesis_lecturer_distribution.fields.lecturer'))
                    ->placeholder(__('academic_reports.thesis_lecturer_distribution.placeholders.search_lecturer'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLecturerOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('thesis_status')
                    ->label(__('academic_reports.thesis_lecturer_distribution.fields.thesis_status'))
                    ->placeholder(__('academic_reports.thesis_lecturer_distribution.placeholders.all_statuses'))
                    ->options(static fn (): array => FinalThesisService::statusOptions())
                    ->native(false)
                    ->nullable(),

                DatePicker::make('start_date')
                    ->label(__('academic_reports.thesis_lecturer_distribution.fields.start_date'))
                    ->displayFormat('d-m-Y')
                    ->native(false)
                    ->required(),

                DatePicker::make('end_date')
                    ->label(__('academic_reports.thesis_lecturer_distribution.fields.end_date'))
                    ->displayFormat('d-m-Y')
                    ->native(false)
                    ->required(),

                Select::make('format')
                    ->label(__('academic_reports.thesis_lecturer_distribution.fields.format'))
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
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'thesis_status' => $state['thesis_status'] ?? null,
            'start_date' => $state['start_date'] ?? null,
            'end_date' => $state['end_date'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.thesis-lecturer-distribution', $params);
    }
}
