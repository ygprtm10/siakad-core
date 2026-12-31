<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Perkuliahan > Berita Acara Ujian
 * (slug: repp-absensiujian, heading: Berita Acara Ujian).
 *
 * @property-read Schema $form
 */
class ExamMinutesReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-absensiujian';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.exam_minutes.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.exam_minutes.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'lecture_class_id' => null,
            'exam_type' => 'UAS',
            'exam_date' => null,
            'participant_scope' => 'all',
            'show_minutes_page' => '0',
            'show_signature' => '1',
            'per_page' => '30',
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
                Select::make('academic_period_id')
                    ->label(__('academic_reports.exam_minutes.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    }),

                Select::make('unit_key')
                    ->label(__('academic_reports.exam_minutes.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    }),

                Select::make('lecture_class_id')
                    ->label(__('academic_reports.exam_minutes.fields.lecture_class'))
                    ->placeholder(__('academic_reports.exam_minutes.placeholders.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->getLectureClassOptionsForFilters(
                        is_numeric($get('academic_period_id')) ? (int) $get('academic_period_id') : null,
                        filled($get('unit_key')) ? (string) $get('unit_key') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('exam_type')
                    ->label(__('academic_reports.exam_minutes.fields.exam_type'))
                    ->options(static fn (): array => AcademicReportService::examTypeOptions())
                    ->default('UAS')
                    ->native(false)
                    ->required(),

                DatePicker::make('exam_date')
                    ->label(__('academic_reports.exam_minutes.fields.exam_date'))
                    ->displayFormat('d-m-Y')
                    ->format('Y-m-d')
                    ->native(false)
                    ->nullable(),

                Radio::make('participant_scope')
                    ->label(__('academic_reports.exam_minutes.fields.participant_scope'))
                    ->options([
                        'all' => __('academic_reports.exam_minutes.participant_scopes.all'),
                        'group' => __('academic_reports.exam_minutes.participant_scopes.group'),
                    ])
                    ->inline()
                    ->inlineLabel(false)
                    ->default('all'),

                Radio::make('show_minutes_page')
                    ->label(__('academic_reports.exam_minutes.fields.show_minutes_page'))
                    ->options([
                        '1' => __('academic_reports.exam_minutes.visibility_options.show'),
                        '0' => __('academic_reports.exam_minutes.visibility_options.hide'),
                    ])
                    ->inline()
                    ->inlineLabel(false)
                    ->default('0'),

                Radio::make('show_signature')
                    ->label(__('academic_reports.exam_minutes.fields.show_signature'))
                    ->options([
                        '1' => __('academic_reports.exam_minutes.visibility_options.show'),
                        '0' => __('academic_reports.exam_minutes.visibility_options.hide'),
                    ])
                    ->inline()
                    ->inlineLabel(false)
                    ->default('1'),

                Select::make('per_page')
                    ->label(__('academic_reports.exam_minutes.fields.per_page'))
                    ->options(static fn (): array => AcademicReportService::examMinutesPerPageOptions())
                    ->default('30')
                    ->native(false)
                    ->required(),

                Select::make('format')
                    ->label(__('academic_reports.exam_minutes.fields.format'))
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
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'exam_type' => $state['exam_type'] ?? 'UAS',
            'exam_date' => $state['exam_date'] ?? null,
            'participant_scope' => $state['participant_scope'] ?? 'all',
            'show_minutes_page' => ($state['show_minutes_page'] ?? '0') === '1' ? '1' : '0',
            'show_signature' => ($state['show_signature'] ?? '1') === '1' ? '1' : '0',
            'per_page' => $state['per_page'] ?? '30',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.exam-minutes', $params);
    }
}
