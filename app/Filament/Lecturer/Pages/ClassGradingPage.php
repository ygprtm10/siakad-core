<?php

namespace App\Filament\Lecturer\Pages;

use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Lecturer;
use App\Models\Academic\StudyPlanItem;
use App\Models\User;
use App\Services\Academic\GradeCalculationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Lecturer portal Grade Input and Finalization page for approved class participants.
 */
class ClassGradingPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('academic.lecturer_portal.grading.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.lecturer_portal.grading.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('finalize_class_grades')
                ->label(__('academic.actions.finalize_grades'))
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('warning')
                ->visible(fn (): bool => $this->getAssignedClassIds($this->getCurrentLecturer()) !== [])
                ->form([
                    Select::make('course_class_id')
                        ->label(__('academic.course_classes.label'))
                        ->options(fn (): array => CourseClass::query()
                            ->withoutUnitScope()
                            ->with(['course', 'academicPeriod'])
                            ->whereIn('id', $this->getAssignedClassIds($this->getCurrentLecturer()))
                            ->get()
                            ->mapWithKeys(static fn (CourseClass $class): array => [
                                $class->getKey() => sprintf(
                                    '[%s] %s — %s (%s)',
                                    $class->academicPeriod?->code ?? '-',
                                    $class->course?->code ?? '-',
                                    $class->course?->name ?? '-',
                                    $class->name,
                                ),
                            ])
                            ->all())
                        ->required(),
                ])
                ->requiresConfirmation()
                ->action(function (array $data): void {
                    $courseClass = CourseClass::query()
                        ->withoutUnitScope()
                        ->find((int) $data['course_class_id']);

                    if ($courseClass === null) {
                        return;
                    }

                    /** @var User $actor */
                    $actor = Auth::user();
                    $count = app(GradeCalculationService::class)->finalizeClassGrades($courseClass, $actor);

                    Notification::make()
                        ->title(__('academic.notifications.grades_finalized', ['count' => $count]))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $classIds = $this->getAssignedClassIds($this->getCurrentLecturer());

                return StudyPlanItem::query()
                    ->with(['studyPlan.student', 'courseClass.course', 'courseClass.academicPeriod'])
                    ->whereIn('course_class_id', $classIds === [] ? [0] : $classIds)
                    ->whereHas('studyPlan', static fn (Builder $query) => $query->where('status', StudyPlanStatus::Approved->value))
                    ->orderBy('course_class_id')
                    ->orderBy('id');
            })
            ->columns([
                TextColumn::make('courseClass.course.code')
                    ->label(__('academic.courses.fields.code'))
                    ->sortable(),
                TextColumn::make('courseClass.name')
                    ->label(__('academic.course_classes.fields.name'))
                    ->badge(),
                TextColumn::make('studyPlan.student.nim')
                    ->label(__('admission.applicants.fields.nim'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('studyPlan.student.full_name')
                    ->label(__('admission.applicants.fields.full_name'))
                    ->searchable(),
                TextColumn::make('attendance_score')
                    ->label(__('academic.grades.components.attendance'))
                    ->numeric(2)
                    ->placeholder('-'),
                TextColumn::make('assignment_score')
                    ->label(__('academic.grades.components.assignment'))
                    ->numeric(2)
                    ->placeholder('-'),
                TextColumn::make('midterm_score')
                    ->label(__('academic.grades.components.midterm'))
                    ->numeric(2)
                    ->placeholder('-'),
                TextColumn::make('final_score')
                    ->label(__('academic.grades.components.final'))
                    ->numeric(2)
                    ->placeholder('-'),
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
                IconColumn::make('is_grade_locked')
                    ->label(__('academic.grades.fields.is_locked'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('course_class_id')
                    ->label(__('academic.course_classes.label'))
                    ->options(fn (): array => CourseClass::query()
                        ->withoutUnitScope()
                        ->with('course')
                        ->whereIn('id', $this->getAssignedClassIds($this->getCurrentLecturer()))
                        ->get()
                        ->mapWithKeys(static fn (CourseClass $class): array => [
                            $class->getKey() => sprintf('%s (%s)', $class->course?->code ?? '-', $class->name),
                        ])
                        ->all()),
            ])
            ->recordActions([
                Action::make('input_grade')
                    ->label(__('academic.actions.input_grade'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('primary')
                    ->visible(static fn (StudyPlanItem $record): bool => ! $record->is_grade_locked)
                    ->fillForm(static fn (StudyPlanItem $record): array => [
                        'attendance_score' => $record->attendance_score ?? 0,
                        'assignment_score' => $record->assignment_score ?? 0,
                        'midterm_score' => $record->midterm_score ?? 0,
                        'final_score' => $record->final_score ?? 0,
                    ])
                    ->form([
                        TextInput::make('attendance_score')
                            ->label(__('academic.grades.components.attendance'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                        TextInput::make('assignment_score')
                            ->label(__('academic.grades.components.assignment'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                        TextInput::make('midterm_score')
                            ->label(__('academic.grades.components.midterm'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                        TextInput::make('final_score')
                            ->label(__('academic.grades.components.final'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                    ])
                    ->action(static function (StudyPlanItem $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(GradeCalculationService::class)->saveItemScores($record, $data, false, $actor);

                            Notification::make()
                                ->title(__('academic.notifications.grade_saved'))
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
     * Resolve the currently authenticated lecturer profile.
     */
    private function getCurrentLecturer(): ?Lecturer
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Lecturer::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * Resolve course class IDs assigned to the given lecturer.
     *
     * @return list<int>
     */
    private function getAssignedClassIds(?Lecturer $lecturer): array
    {
        if ($lecturer === null) {
            return [];
        }

        return $lecturer->classAssignments()
            ->pluck('course_class_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }
}
