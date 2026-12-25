<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Services\Academic\LectureClassGradingService;
use App\Services\Academic\LectureClassRosterService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dedicated Riwayat Nilai page ({record}/nilai-perkuliahan/riwayat) inside LectureClassResource,
 * keeping Nilai Perkuliahan highlighted in the left Kelas Kuliah sub-navigation.
 */
class ViewLectureClassGradeHistory extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = LectureClassResource::class;

    protected string $view = 'filament.academic.pages.lecture-classes.view-lecture-class-grade-history';

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Precomputed per-enrollment grade history summaries keyed by enrollment_id.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $historyByEnrollmentId = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_grades.history_page.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_grades.history_page.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_grades.history_page.title');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var LectureClass $class */
        $class = $this->record;
        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);

        $rows = app(LectureClassGradingService::class)->buildGradeHistoryRows($class);
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int) $row['enrollment_id']] = $row;
        }
        $this->historyByEnrollmentId = $indexed;
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToGrades')
                ->label(__('academic.class_data.class_grades.history_page.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => LectureClassResource::getUrl('grades', [
                    'record' => $this->record,
                ])),
        ];
    }

    /**
     * Native Filament 5 per-student grade change history table (paginated default 10/page, no ->nowrap()).
     */
    public function table(Table $table): Table
    {
        /** @var LectureClass $class */
        $class = $this->record;

        return $table
            ->query(fn (): Builder => LectureClassEnrollment::query()
                ->where('lecture_class_id', $class->getKey())
                ->orderBy('student_nim')
                ->orderBy('id'))
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.class_data.class_grades.history_page.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('student_name')
                    ->label(__('academic.class_data.class_grades.history_page.columns.student'))
                    ->weight('semibold')
                    ->description(static fn (LectureClassEnrollment $record): string => (string) $record->student_nim)
                    ->searchable(['student_name', 'student_nim'])
                    ->wrap(),

                TextColumn::make('component_changes')
                    ->label(__('academic.class_data.class_grades.history_page.columns.score_changes'))
                    ->state(function (LectureClassEnrollment $record): string {
                        $row = $this->historyByEnrollmentId[(int) $record->getKey()] ?? null;
                        $items = is_array($row['component_changes'] ?? null) ? $row['component_changes'] : [];

                        return $items !== [] ? implode("\n", $items) : '-';
                    })
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 13rem; white-space: pre-line; font-variant-numeric: tabular-nums;']),

                TextColumn::make('final_grade_label')
                    ->label(__('academic.class_data.class_grades.history_page.columns.final_grade'))
                    ->state(function (LectureClassEnrollment $record): string {
                        $row = $this->historyByEnrollmentId[(int) $record->getKey()] ?? null;

                        return (string) ($row['final_grade_label'] ?? '-');
                    })
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600; font-variant-numeric: tabular-nums;']),

                TextColumn::make('changed_by_name')
                    ->label(__('academic.class_data.class_grades.history_page.columns.changed_by'))
                    ->state(function (LectureClassEnrollment $record): string {
                        $row = $this->historyByEnrollmentId[(int) $record->getKey()] ?? null;

                        return (string) ($row['changed_by_name'] ?? '-');
                    })
                    ->description(function (LectureClassEnrollment $record): ?string {
                        $row = $this->historyByEnrollmentId[(int) $record->getKey()] ?? null;
                        $time = (string) ($row['changed_at_formatted'] ?? '-');

                        return $time !== '-' ? $time : null;
                    })
                    ->wrap(),

                TextColumn::make('source')
                    ->label(__('academic.class_data.class_grades.history_page.columns.source'))
                    ->state(function (LectureClassEnrollment $record): string {
                        $row = $this->historyByEnrollmentId[(int) $record->getKey()] ?? null;

                        return (string) ($row['source'] ?? '-');
                    })
                    ->badge()
                    ->color(static fn (string $state): string => $state === '-' ? 'gray' : 'gray')
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('detail')
                    ->hiddenLabel()
                    ->tooltip(__('academic.class_data.class_grades.history_page.actions.detail'))
                    ->label(__('academic.class_data.class_grades.history_page.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->button()
                    ->size('sm')
                    ->modalHeading(__('academic.class_data.class_grades.history_page.detail_modal.heading'))
                    ->modalWidth('3xl')
                    ->modalContent(function (LectureClassEnrollment $record): View {
                        /** @var LectureClass $class */
                        $class = $this->record;

                        return view('filament.academic.components.lecture-class-student-score-history-modal', [
                            'payload' => app(LectureClassGradingService::class)->buildStudentComponentHistory($class, $record),
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('academic.class_data.class_grades.actions.close'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('info')),
            ])
            ->emptyStateHeading(__('academic.class_data.class_grades.history_page.empty'));
    }
}
