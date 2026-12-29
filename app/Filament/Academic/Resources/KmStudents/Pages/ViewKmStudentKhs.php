<?php

namespace App\Filament\Academic\Resources\KmStudents\Pages;

use App\Filament\Academic\Resources\KmStudents\KmStudentResource;
use App\Models\Academic\KmClassEnrollment;
use App\Models\Academic\KmStudent;
use App\Services\Academic\KampusBerdampakService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * 3rd Record Sub-Navigation Tab (KHS Mahasiswa) for KmStudentResource ({record}/khs).
 */
class ViewKmStudentKhs extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = KmStudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected string $view = 'filament.academic.pages.km-students.khs-tab';

    /**
     * Logic-free student summary strip payload.
     *
     * @var array<string, string>
     */
    public array $summaryStrip = [];

    /**
     * Logic-free KHS totals payload.
     *
     * @var array<string, string>
     */
    public array $khsSummary = [
        'total_credits' => '0',
        'total_weighted' => '0.00',
        'ips' => '0.00',
    ];

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.students.tabs.khs');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.students.khs.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('kampus_berdampak.students.khs.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('kampus_berdampak.students.tabs.khs');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof KmStudent && KmStudentResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var KmStudent $student */
        $student = $this->record;
        $this->summaryStrip = app(KampusBerdampakService::class)->buildStudentSummaryStrip($student);
        $this->refreshKhsTotals();
    }

    public function updatedTableFilters(): void
    {
        $this->refreshKhsTotals();
    }

    /**
     * Recompute Total SKS, Total Nilai x SKS, and IPS for the currently selected period filter.
     */
    public function refreshKhsTotals(): void
    {
        /** @var KmStudent $student */
        $student = $this->record;
        $selectedPeriod = $this->tableFilters['academic_period_id']['value'] ?? null;

        $rows = KmClassEnrollment::query()
            ->with('kmClass.course')
            ->where('km_student_id', $student->getKey())
            ->when(is_numeric($selectedPeriod), static function (Builder $query) use ($selectedPeriod): void {
                $query->whereHas(
                    'kmClass',
                    static fn (Builder $cls): Builder => $cls->withoutUnitScope()->where('ref_academic_period_id', (int) $selectedPeriod),
                );
            })
            ->get();

        $totalCredits = 0;
        $gradedCredits = 0;
        $totalWeighted = 0.0;

        foreach ($rows as $row) {
            $credits = (int) ($row->kmClass?->effective_credits ?? 0);
            $totalCredits += $credits;

            if ($row->grade_point !== null && $credits > 0) {
                $gradedCredits += $credits;
                $totalWeighted += ((float) $row->grade_point * $credits);
            }
        }

        $ips = $gradedCredits > 0 ? round($totalWeighted / $gradedCredits, 2) : 0.00;

        $this->khsSummary = [
            'total_credits' => (string) $totalCredits,
            'total_weighted' => number_format($totalWeighted, 2, '.', ''),
            'ips' => number_format($ips, 2, '.', ''),
        ];
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('kampus_berdampak.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => KmStudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var KmStudent $student */
                $student = $this->record;

                return KmClassEnrollment::query()
                    ->with(['kmClass.course', 'kmClass.academicPeriod'])
                    ->where('km_student_id', $student->getKey())
                    ->orderBy('id');
            })
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('kampus_berdampak.students.khs.period_filter'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => app(KampusBerdampakService::class)->getAcademicPeriodOptions())
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $periodId = $data['value'] ?? null;
                        if (! is_numeric($periodId)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'kmClass',
                            static fn (Builder $cls): Builder => $cls->withoutUnitScope()->where('ref_academic_period_id', (int) $periodId),
                        );
                    }),
            ])
            ->columns([
                TextColumn::make('kmClass.course.code')
                    ->label(__('kampus_berdampak.students.khs.columns.course_code'))
                    ->weight('semibold')
                    ->placeholder('-'),

                TextColumn::make('kmClass.course.name')
                    ->label(__('kampus_berdampak.students.khs.columns.course_name'))
                    ->wrap()
                    ->placeholder('-'),

                TextColumn::make('kmClass.name')
                    ->label(__('kampus_berdampak.students.khs.columns.class_name'))
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),

                TextColumn::make('kmClass.effective_credits')
                    ->label(__('kampus_berdampak.students.khs.columns.credits'))
                    ->alignCenter(),

                TextColumn::make('numeric_score')
                    ->label(__('kampus_berdampak.students.khs.columns.numeric_score'))
                    ->numeric(decimalPlaces: 2)
                    ->alignCenter()
                    ->placeholder('-'),

                TextColumn::make('letter_grade')
                    ->label(__('kampus_berdampak.students.khs.columns.letter_grade'))
                    ->badge()
                    ->color('primary')
                    ->alignCenter()
                    ->placeholder('-'),

                TextColumn::make('grade_point')
                    ->label(__('kampus_berdampak.students.khs.columns.grade_point'))
                    ->numeric(decimalPlaces: 2)
                    ->alignCenter()
                    ->placeholder('-'),

                TextColumn::make('weighted_grade_points')
                    ->label(__('kampus_berdampak.students.khs.columns.weighted'))
                    ->numeric(decimalPlaces: 2)
                    ->alignCenter(),

                IconColumn::make('is_passed')
                    ->label(__('kampus_berdampak.students.khs.columns.is_passed'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->emptyStateHeading(__('kampus_berdampak.students.khs.empty'));
    }
}
