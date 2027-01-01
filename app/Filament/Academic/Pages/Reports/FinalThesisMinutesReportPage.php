<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\FinalThesis;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > Berita Acara TA (slug: repp-beritaacarata).
 *
 * @property-read Schema $form
 */
class FinalThesisMinutesReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-beritaacarata';

    protected static ?int $navigationSort = 11;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports_final_level.final_thesis_minutes.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports_final_level.final_thesis_minutes.title');
    }

    public function mount(): void
    {
        $service = app(FinalThesisService::class);
        $unitOptions = $service->getUnitFilterOptions();
        $entryYearOptions = $service->getEntryYearOptions();
        $statusOptions = FinalThesisService::statusOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryEntryPeriod = request()->query('entry_period');
        $entryYear = null;
        if (is_string($queryEntryPeriod) && preg_match('/^(\d{4})/', $queryEntryPeriod, $matches) === 1 && array_key_exists($matches[1], $entryYearOptions)) {
            $entryYear = $matches[1];
        }

        $queryStatus = request()->query('status');
        $status = is_string($queryStatus) && $queryStatus !== '' && array_key_exists($queryStatus, $statusOptions)
            ? $queryStatus
            : null;

        $this->form->fill([
            'thesis_type' => FinalThesis::TYPE_SKRIPSI,
            'unit' => $unitKey,
            'entry_year' => $entryYear,
            'status' => $status,
            'exam_date' => null,
            'student_query' => null,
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
                Select::make('thesis_type')
                    ->label(__('academic.reports_final_level.final_thesis_minutes.fields.thesis_type'))
                    ->options(static fn (): array => FinalThesisService::thesisTypeOptions())
                    ->default(FinalThesis::TYPE_SKRIPSI)
                    ->native(false)
                    ->required(),

                Select::make('unit')
                    ->label(__('academic.reports_final_level.final_thesis_minutes.fields.unit'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false),

                Select::make('entry_year')
                    ->label(__('academic.reports_final_level.final_thesis_minutes.fields.entry_year'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_minutes.placeholders.all_entry_years'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getEntryYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('status')
                    ->label(__('academic.reports_final_level.final_thesis_minutes.fields.status'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_minutes.placeholders.select_status'))
                    ->options(static fn (): array => FinalThesisService::statusOptions())
                    ->native(false)
                    ->nullable(),

                DatePicker::make('exam_date')
                    ->label(__('academic.reports_final_level.final_thesis_minutes.fields.exam_date'))
                    ->displayFormat('d-m-Y')
                    ->native(false)
                    ->nullable(),

                TextInput::make('student_query')
                    ->label(__('academic.reports_final_level.final_thesis_minutes.fields.student'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_minutes.placeholders.search_student'))
                    ->maxLength(150)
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
            'thesis_type' => $state['thesis_type'] ?? FinalThesis::TYPE_SKRIPSI,
            'unit' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'status' => $state['status'] ?? null,
            'exam_date' => $state['exam_date'] ?? null,
            'student_query' => is_string($state['student_query'] ?? null) ? trim($state['student_query']) : null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.thesis-defense-minutes', $params);
    }
}
