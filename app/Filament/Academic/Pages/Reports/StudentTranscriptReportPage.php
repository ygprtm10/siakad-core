<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Student;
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
 * Laporan > Mahasiswa > Transkrip Mahasiswa (slug: repp-transkrip, heading: Transkrip).
 *
 * Uses the locked $navigationParentItem ('academic.laporan.mahasiswa') nested sidebar pattern
 * sorted cleanly right after Mahasiswa Transfer (2).
 *
 * @property-read Schema $form
 */
class StudentTranscriptReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-transkrip';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('yudisium.reports.student_transcript.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.reports.student_transcript.title');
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

        $queryStudent = request()->query('student_id');
        $studentId = is_numeric($queryStudent) && (int) $queryStudent > 0 ? (int) $queryStudent : null;

        $this->form->fill([
            'student_id' => $studentId,
            'unit' => $unitKey,
            'yudisium_period_id' => $periodId,
            'entry_year' => $entryYear,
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
                Select::make('student_id')
                    ->label(__('yudisium.reports.student_transcript.fields.student'))
                    ->placeholder(__('yudisium.reports.student_transcript.placeholders.search_student'))
                    ->helperText(__('yudisium.reports.student_transcript.helpers.student_optional'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (): array => app(YudisiumParticipantService::class)->searchStudentOptions('', 50))
                    ->getSearchResultsUsing(static fn (string $search): array => app(YudisiumParticipantService::class)->searchStudentOptions($search, 50))
                    ->getOptionLabelUsing(static function (mixed $value): ?string {
                        if (! is_numeric($value)) {
                            return null;
                        }
                        $student = Student::query()->withoutUnitScope()->with('studyProgram')->find((int) $value);

                        return $student instanceof Student
                            ? app(YudisiumParticipantService::class)->formatStudentOptionLabel($student)
                            : null;
                    })
                    ->nullable(),

                Select::make('unit')
                    ->label(__('yudisium.reports.student_transcript.fields.unit'))
                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('yudisium_period_id')
                    ->label(__('yudisium.reports.student_transcript.fields.yudisium_period'))
                    ->placeholder(__('yudisium.reports.student_transcript.placeholders.select_period'))
                    ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('yudisium.reports.student_transcript.fields.entry_year'))
                    ->placeholder(__('yudisium.reports.student_transcript.placeholders.select_entry_year'))
                    ->options(static fn (): array => app(YudisiumParticipantService::class)->getEntryYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Checkbox::make('use_kop')
                    ->label(__('academic.reports.common.fields.use_kop'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'student_id' => $state['student_id'] ?? null,
            'unit_key' => $state['unit'] ?? null,
            'yudisium_period_id' => $state['yudisium_period_id'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.student-transcript', $params);
    }
}
