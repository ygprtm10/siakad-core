<?php

namespace App\Filament\Student\Pages;

use App\Enums\StudyPlanStatus;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\CourseEvaluationGateService;
use App\Services\Academic\GradeCalculationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal Grade Report (KHS) page, gated by CourseEvaluationGateService until all EDOM responses are submitted.
 */
class StudentGradeReportPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 5;

    public ?int $selectedPeriodId = null;

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.khs.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.khs.title');
    }

    public function mount(): void
    {
        $this->selectedPeriodId = AcademicPeriod::query()->active()->value('id')
            ?? AcademicPeriod::query()->orderByDesc('code')->value('id');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.student_portal.khs.period_section'))
                ->columns(5)
                ->schema([
                    Select::make('selectedPeriodId')
                        ->label(__('academic.fields.academic_period'))
                        ->options(static fn (): array => AcademicPeriod::query()
                            ->orderByDesc('code')
                            ->pluck('name', 'id')
                            ->all())
                        ->live()
                        ->afterStateUpdated(fn () => $this->resetTable())
                        ->columnSpan(2),
                    TextEntry::make('khs_access_status')
                        ->label(__('academic.student_portal.khs.edom_gate_status'))
                        ->badge()
                        ->color(fn (): string => $this->isKhsUnlocked() ? 'success' : 'danger')
                        ->state(function (): string {
                            $status = $this->getEdomStatus();

                            if ($status['is_khs_unlocked']) {
                                return __('academic.student_portal.khs.unlocked');
                            }

                            return __('academic.student_portal.khs.locked_badge', [
                                'completed' => $status['completed_classes'],
                                'total' => $status['total_classes'],
                            ]);
                        }),
                    TextEntry::make('semester_gpa')
                        ->label(__('academic.student_activities.fields.semester_gpa'))
                        ->state(function (): string {
                            if (! $this->isKhsUnlocked()) {
                                return '-';
                            }

                            $summary = $this->getSemesterSummary();

                            return number_format((float) $summary['semester_gpa'], 2);
                        }),
                    TextEntry::make('cumulative_gpa')
                        ->label(__('academic.student_activities.fields.cumulative_gpa'))
                        ->state(function (): string {
                            if (! $this->isKhsUnlocked()) {
                                return '-';
                            }

                            $summary = $this->getCumulativeSummary();

                            return number_format((float) $summary['cumulative_gpa'], 2);
                        }),
                    TextEntry::make('locked_notice')
                        ->label(__('academic.student_portal.khs.locked_heading'))
                        ->visible(fn (): bool => ! $this->isKhsUnlocked())
                        ->color('danger')
                        ->state(function (): string {
                            $status = $this->getEdomStatus();

                            return __('academic.errors.khs_locked_pending_edom', [
                                'pending' => count($status['pending_class_ids']),
                                'total' => $status['total_classes'],
                            ]);
                        })
                        ->columnSpanFull(),
                ]),
            EmbeddedTable::make(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print_khs_pdf')
                ->label(__('academic.actions.print_khs_pdf'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->visible(function (): bool {
                    $student = $this->getCurrentStudent();
                    $period = $this->getSelectedPeriod();

                    return $student !== null && $period !== null && $this->isKhsUnlocked();
                })
                ->url(fn (): string => route('documents.khs.pdf', [
                    'student' => $this->getCurrentStudent()?->getKey() ?? 0,
                    'period' => $this->getSelectedPeriod()?->getKey() ?? 0,
                ]))
                ->openUrlInNewTab(),
            Action::make('go_to_edom')
                ->label(__('academic.actions.go_to_edom'))
                ->icon(Heroicon::OutlinedStar)
                ->color('warning')
                ->visible(fn (): bool => ! $this->isKhsUnlocked())
                ->url(static fn (): string => StudentCourseEvaluationPage::getUrl()),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $student = $this->getCurrentStudent();
                $period = $this->getSelectedPeriod();

                if ($student === null || $period === null || ! $this->isKhsUnlocked()) {
                    return StudyPlanItem::query()->whereRaw('1 = 0');
                }

                return StudyPlanItem::query()
                    ->with(['course', 'courseClass'])
                    ->whereHas('studyPlan', static fn (Builder $query) => $query
                        ->where('student_id', $student->getKey())
                        ->where('academic_period_id', $period->getKey())
                        ->where('status', StudyPlanStatus::Approved->value))
                    ->orderBy('id');
            })
            ->emptyStateHeading(fn (): string => $this->isKhsUnlocked()
                ? __('academic.student_portal.khs.empty_heading')
                : __('academic.student_portal.khs.locked_heading'))
            ->emptyStateDescription(function (): string {
                if ($this->isKhsUnlocked()) {
                    return __('academic.student_portal.khs.empty_description');
                }

                $status = $this->getEdomStatus();

                return __('academic.errors.khs_locked_pending_edom', [
                    'pending' => count($status['pending_class_ids']),
                    'total' => $status['total_classes'],
                ]);
            })
            ->columns([
                TextColumn::make('course.code')
                    ->label(__('academic.courses.fields.code')),
                TextColumn::make('course.name')
                    ->label(__('academic.courses.fields.name')),
                TextColumn::make('courseClass.name')
                    ->label(__('academic.course_classes.fields.name'))
                    ->badge(),
                TextColumn::make('credits')
                    ->label(__('academic.courses.fields.total_credits')),
                TextColumn::make('numeric_score')
                    ->label(__('academic.grades.fields.numeric_score'))
                    ->numeric(2)
                    ->placeholder('-'),
                TextColumn::make('grade_letter')
                    ->label(__('academic.grades.fields.grade_letter'))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('grade_point')
                    ->label(__('academic.grades.fields.grade_point'))
                    ->numeric(2)
                    ->placeholder('-'),
                IconColumn::make('is_passing')
                    ->label(__('academic.grade_scales.fields.is_passing'))
                    ->boolean(),
            ]);
    }

    /**
     * Resolve the currently authenticated student record.
     */
    private function getCurrentStudent(): ?Student
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Student::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * Resolve the selected academic period.
     */
    private function getSelectedPeriod(): ?AcademicPeriod
    {
        if ($this->selectedPeriodId === null) {
            return AcademicPeriod::query()->active()->first();
        }

        return AcademicPeriod::query()->find($this->selectedPeriodId);
    }

    /**
     * Compute EDOM gate status for the selected period.
     *
     * @return array<string, mixed>
     */
    private function getEdomStatus(): array
    {
        $student = $this->getCurrentStudent();
        $period = $this->getSelectedPeriod();

        if ($student === null || $period === null) {
            return [
                'required' => true,
                'is_khs_unlocked' => true,
                'total_classes' => 0,
                'completed_classes' => 0,
                'pending_class_ids' => [],
                'pending_classes' => collect(),
            ];
        }

        return app(CourseEvaluationGateService::class)->getEvaluationStatus($student, $period);
    }

    /**
     * Determine whether KHS is unlocked for the currently selected period.
     */
    private function isKhsUnlocked(): bool
    {
        return (bool) $this->getEdomStatus()['is_khs_unlocked'];
    }

    /**
     * Retrieve IPS summary for the selected period.
     *
     * @return array<string, mixed>
     */
    private function getSemesterSummary(): array
    {
        $student = $this->getCurrentStudent();
        $period = $this->getSelectedPeriod();

        if ($student === null || $period === null) {
            return ['semester_gpa' => 0.00, 'semester_credits' => 0, 'earned_credits' => 0];
        }

        return app(GradeCalculationService::class)->calculateSemesterGpa($student, $period);
    }

    /**
     * Retrieve IPK summary up to the selected period.
     *
     * @return array<string, mixed>
     */
    private function getCumulativeSummary(): array
    {
        $student = $this->getCurrentStudent();
        $period = $this->getSelectedPeriod();

        if ($student === null) {
            return ['cumulative_gpa' => 0.00, 'earned_credits' => 0, 'total_credits' => 0];
        }

        return app(GradeCalculationService::class)->calculateCumulativeGpa($student, $period);
    }
}
