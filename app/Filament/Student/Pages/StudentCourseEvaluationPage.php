<?php

namespace App\Filament\Student\Pages;

use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\EvaluationResponse;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\CourseEvaluationGateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal Compact Static EDOM (Course Evaluation) page using Likert 1-5 ratings per enrolled class.
 */
class StudentCourseEvaluationPage extends Page implements HasTable
{
    use HasStudentNavigation;
    use InteractsWithTable;

    protected string $view = 'filament.student.pages.student-evaluation';

    public string $period = '';

    public function mount(): void
    {
        $this->period = (string) AcademicPeriod::active()->value('id');
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.edom.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.edom.title');
    }

    #[\Livewire\Attributes\Computed]
    public function periods()
    {
        return AcademicPeriod::orderByDesc('code')->pluck('name', 'id');
    }

    #[\Livewire\Attributes\Computed]
    public function evaluations(): array
    {
        $items = $this->getTableRecords();
        $responses = EvaluationResponse::where('student_id', $this->getCurrentStudent()?->id ?? 0)
            ->whereIn('course_class_id', $items->pluck('course_class_id'))
            ->whereNotNull('submitted_at')->get()
            ->keyBy(fn ($response) => $response->academic_period_id.'-'.$response->course_class_id);

        $rows = $items->map(fn ($item) => [
            'item' => $item,
            'response' => $responses->get($item->studyPlan->academic_period_id.'-'.$item->course_class_id),
        ]);

        return ['rows' => $rows, 'done' => $rows->whereNotNull('response')->count(), 'total' => $rows->count()];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $student = $this->getCurrentStudent();

                return StudyPlanItem::query()
                    ->with(['studyPlan.academicPeriod', 'course', 'courseClass.lecturers'])
                    ->whereHas('studyPlan', fn (Builder $query) => $query
                        ->when($this->period !== '', fn ($q) => $q->where('academic_period_id', (int) $this->period))
                        ->where('student_id', $student?->getKey() ?? 0)
                        ->where('status', StudyPlanStatus::Approved->value))
                    ->orderByDesc('id');
            })
            ->paginated(false)
            ->recordActions([
                Action::make('view_comment')
                    ->label(__('academic.edom.fields.comment'))
                    ->visible(fn (StudyPlanItem $record): bool => filled($this->findResponse($record)?->comment))
                    ->modalDescription(fn (StudyPlanItem $record): string => (string) $this->findResponse($record)?->comment)
                    ->modalSubmitAction(false),
                Action::make('submit_edom')
                    ->button()
                    ->size('sm')
                    ->tooltip(__('academic.actions.fill_edom'))
                    ->label(__('academic.actions.fill_edom'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('primary')
                    ->visible(fn (StudyPlanItem $record): bool => $this->findResponse($record) === null)
                    ->form(static function (): array {
                        $likertOptions = [
                            1 => __('academic.edom.likert.1'),
                            2 => __('academic.edom.likert.2'),
                            3 => __('academic.edom.likert.3'),
                            4 => __('academic.edom.likert.4'),
                            5 => __('academic.edom.likert.5'),
                        ];

                        $fields = [];

                        foreach (EvaluationQuestion::query()->activeOrdered()->get() as $question) {
                            $fields[] = Radio::make('answers.'.$question->getKey())
                                ->label(sprintf('%d. %s', $question->sort_order, $question->getLocalizedText()))
                                ->options($likertOptions)
                                ->required();
                        }

                        $fields[] = Textarea::make('comment')
                            ->label(__('academic.edom.fields.comment'))
                            ->rows(3)
                            ->maxLength(1000);

                        return $fields;
                    })
                    ->action(function (StudyPlanItem $record, array $data): void {
                        $student = $this->getCurrentStudent();

                        if ($student === null || $record->courseClass === null) {
                            return;
                        }

                        try {
                            app(CourseEvaluationGateService::class)->submitEvaluation(
                                $student,
                                $record->courseClass,
                                (array) ($data['answers'] ?? []),
                                filled($data['comment'] ?? null) ? (string) $data['comment'] : null,
                            );

                            Notification::make()
                                ->title(__('academic.notifications.edom_submitted'))
                                ->success()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    /**
     * Resolve an existing EDOM response for the given study plan item, if submitted.
     */
    private function findResponse(StudyPlanItem $item): ?EvaluationResponse
    {
        $student = $this->getCurrentStudent();
        $periodId = $item->studyPlan?->academic_period_id;

        if ($student === null || $periodId === null) {
            return null;
        }

        return EvaluationResponse::query()
            ->where('academic_period_id', $periodId)
            ->where('student_id', $student->getKey())
            ->whereNotNull('submitted_at')
            ->where('course_class_id', $item->course_class_id)
            ->first();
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
}
