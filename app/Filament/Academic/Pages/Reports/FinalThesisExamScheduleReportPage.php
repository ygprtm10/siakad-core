<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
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
 * Laporan > Tingkat Akhir > Jadwal Ujian Tugas Akhir (slug: repp-jadwalujita).
 *
 * @property-read Schema $form
 */
class FinalThesisExamScheduleReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-jadwalujita';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports_final_level.final_thesis_exam_schedules.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports_final_level.final_thesis_exam_schedules.title');
    }

    public function mount(): void
    {
        $service = app(FinalThesisService::class);
        $unitOptions = $service->getUnitFilterOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $today = now()->toDateString();

        $this->form->fill([
            'unit' => $unitKey,
            'start_date' => $today,
            'end_date' => $today,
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
                Select::make('unit')
                    ->label(__('academic.reports_final_level.final_thesis_exam_schedules.fields.unit'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false),

                DatePicker::make('start_date')
                    ->label(__('academic.reports_final_level.final_thesis_exam_schedules.fields.start_date'))
                    ->displayFormat('d-m-Y')
                    ->native(false)
                    ->default(static fn (): string => now()->toDateString()),

                DatePicker::make('end_date')
                    ->label(__('academic.reports_final_level.final_thesis_exam_schedules.fields.end_date'))
                    ->displayFormat('d-m-Y')
                    ->native(false)
                    ->default(static fn (): string => now()->toDateString()),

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
            'unit' => $state['unit'] ?? null,
            'start_date' => $state['start_date'] ?? null,
            'end_date' => $state['end_date'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.final-thesis-exam-schedules', $params);
    }
}
