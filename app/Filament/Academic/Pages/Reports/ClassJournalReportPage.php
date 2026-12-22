<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\LectureClassService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for Laporan > Perkuliahan > Pelaksanaan Perkuliahan (repp-perkuliahan).
 *
 * @property-read Schema $form
 */
class ClassJournalReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-perkuliahan';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports.class_journal.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports.class_journal.title');
    }

    public function mount(): void
    {
        $classService = app(LectureClassService::class);
        $periodOptions = $classService->getAcademicPeriodOptions();
        $unitOptions = $classService->getProdiFilterOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $classService->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $classService->resolveDefaultProdiFilterKey();

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'class_name' => null,
            'distributed_unit' => null,
            'lecture_class_id' => null,
            'start_date' => null,
            'end_date' => null,
            'lecturer_id' => null,
            'show_time' => true,
            'blank_topic' => false,
            'orientation' => 'landscape',
            'use_signature' => false,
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
                    ->label(__('academic.reports.class_journal.fields.period'))
                    ->options(static fn (): array => app(LectureClassService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live(),
                Select::make('unit')
                    ->label(__('academic.reports.class_journal.fields.unit'))
                    ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),
                Select::make('class_name')
                    ->label(__('academic.reports.class_journal.fields.class_name'))
                    ->options(static fn (Get $get): array => app(AcademicClassReportService::class)->getClassNameOptions(
                        is_numeric($get('period_id')) ? (int) $get('period_id') : null,
                        filled($get('unit')) ? (string) $get('unit') : null,
                    ))
                    ->placeholder(__('academic.reports.class_journal.placeholders.class_name'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('distributed_unit')
                    ->label(__('academic.reports.class_journal.fields.distributed_unit'))
                    ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                    ->placeholder(__('academic.reports.common.placeholders.all'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('lecture_class_id')
                    ->label(__('academic.reports.class_journal.fields.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicClassReportService::class)->getLectureClassSelectOptions(
                        is_numeric($get('period_id')) ? (int) $get('period_id') : null,
                        filled($get('unit')) ? (string) $get('unit') : null,
                    ))
                    ->placeholder(__('academic.reports.common.placeholders.search_class'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                DatePicker::make('start_date')
                    ->label(__('academic.reports.class_journal.fields.start_date'))
                    ->displayFormat('d-m-Y')
                    ->format('Y-m-d')
                    ->native(false)
                    ->nullable(),
                DatePicker::make('end_date')
                    ->label(__('academic.reports.class_journal.fields.end_date'))
                    ->displayFormat('d-m-Y')
                    ->format('Y-m-d')
                    ->native(false)
                    ->afterOrEqual('start_date')
                    ->nullable(),
                Select::make('lecturer_id')
                    ->label(__('academic.reports.class_journal.fields.lecturer'))
                    ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                    ->placeholder(__('academic.reports.common.placeholders.search_lecturer'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Checkbox::make('show_time')
                    ->label(__('academic.reports.class_journal.fields.show_time'))
                    ->default(true),
                Checkbox::make('blank_topic')
                    ->label(__('academic.reports.class_journal.fields.blank_topic'))
                    ->default(false),
                Select::make('orientation')
                    ->label(__('academic.reports.common.fields.orientation'))
                    ->options(static fn (): array => AcademicClassReportService::paperSizeOptions())
                    ->default('landscape')
                    ->native(false)
                    ->required(),
                Checkbox::make('use_signature')
                    ->label(__('academic.reports.class_journal.fields.use_signature'))
                    ->default(false),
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
            'period_id' => $state['period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'class_name' => $state['class_name'] ?? null,
            'distributed_unit' => $state['distributed_unit'] ?? null,
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'start_date' => $state['start_date'] ?? null,
            'end_date' => $state['end_date'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'show_time' => ! empty($state['show_time']) ? '1' : '0',
            'blank_topic' => ! empty($state['blank_topic']) ? '1' : '0',
            'orientation' => $state['orientation'] ?? 'landscape',
            'use_signature' => ! empty($state['use_signature']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.lecture-execution', $params);
    }
}
