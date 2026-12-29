<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Models\Academic\AssignmentSubmission;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassAssignment;
use App\Models\Academic\LectureClassLecturer;
use Filament\Forms\Components\DateTimePicker;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;


class GradeAssignments extends Page implements HasTable
{
    use UsesLecturerWorkspace;

    use InteractsWithTable;

    protected static ?string $slug = 'penilaian-tugas';

    public ?int $taskClassId = null;

    public ?int $taskId = null;

    public ?int $editingTaskId = null;

    public bool $editingTask = false;

    public array $taskForm = ['title' => '', 'instructions' => '', 'due_at' => ''];

    public function editTask(?int $id = null): void
    {
        $class = $this->editableClass();
        $task = $id ? LectureClassAssignment::where('lecture_class_id', $class->id)->findOrFail($id) : null;
        $this->editingTaskId = $task?->id;
        $this->taskForm = [
            'title' => $task?->title ?? '',
            'instructions' => $task?->instructions ?? '',
            'due_at' => $task?->due_at?->format('Y-m-d\TH:i') ?? '',
        ];
        $this->editingTask = true;
        $this->resetValidation();
    }

    public function saveTask(): void
    {
        $class = $this->editableClass();
        $data = $this->validate([
            'taskForm.title' => 'required|string|max:255',
            'taskForm.instructions' => 'required|string|max:10000',
            'taskForm.due_at' => 'required|date',
        ])['taskForm'];
        $task = $this->editingTaskId
            ? LectureClassAssignment::where('lecture_class_id', $class->id)->findOrFail($this->editingTaskId)
            : new LectureClassAssignment;
        $task->lecture_class_id = $class->id;
        $task->fill($data)->save();
        $this->editingTask = false;
        $this->editingTaskId = null;
        unset($this->tasks);
    }

    public function cancelTask(): void
    {
        $this->editingTask = false;
        $this->editingTaskId = null;
        $this->resetValidation();
    }

    #[Computed]
    public function taskClasses(): Collection
    {
        return LectureClass::query()->withoutUnitScope()
            ->whereHas('lecturers', fn ($query) => $query->where('employee_id', auth()->user()->lecturer->id))
            ->with(['course', 'academicPeriod'])
            ->orderByDesc('ref_academic_period_id')->orderBy('name')->get();
    }

    #[Computed]
    public function taskClass(): ?LectureClass
    {
        return $this->taskClasses->firstWhere('id', $this->taskClassId);
    }

    #[Computed]
    public function tasks(): Collection
    {
        if (! $this->taskClass) {
            return collect();
        }

        return LectureClassAssignment::where('lecture_class_id', $this->taskClass->id)
            ->withCount('submissions')->latest('due_at')->get();
    }

    public function updatedTaskClassId(): void
    {
        $this->taskId = null;
        $this->cancelTask();
        $this->resetTable();
    }

    public function updatedTaskId(): void
    {
        $this->resetTable();
    }

    private function editableClass(): LectureClass
    {
        $class = $this->taskClass;
        abort_unless($class && auth()->user()->can('update', $class), 403);

        return $class;
    }

    public function assignmentAction(): Action
    {
        return Action::make('assignment')
            ->label(__('academic.class_data.assignments.label'))
            ->fillForm(function (array $arguments): array {
                $class = $this->editableClass();
                if (! isset($arguments['id'])) {
                    return [];
                }

                return LectureClassAssignment::where('lecture_class_id', $class->id)
                    ->findOrFail($arguments['id'])->only(['title', 'instructions', 'due_at']);
            })
            ->schema([
                TextInput::make('title')->label(__('academic.class_data.assignments.title'))->required()->maxLength(255),
                Textarea::make('instructions')->label(__('academic.class_data.assignments.instructions'))->required()->rows(6)->maxLength(10000),
                DateTimePicker::make('due_at')->label(__('academic.class_data.assignments.due'))->required()->seconds(false),
            ])
            ->action(function (array $arguments, array $data): void {
                $class = $this->editableClass();
                $task = isset($arguments['id'])
                    ? LectureClassAssignment::where('lecture_class_id', $class->id)->findOrFail($arguments['id'])
                    : new LectureClassAssignment;
                $task->lecture_class_id = $class->id;
                $task->fill($data)->save();
                unset($this->tasks);
            });
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(UserRole::Lecturer->value) && auth()->user()->lecturer !== null;
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.assignments.grading');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        $lecturer = auth()->user()->lecturer->id;
        $classes = fn () => LectureClassLecturer::where('employee_id', $lecturer);

        return $table
            ->query(fn () => AssignmentSubmission::query()->with(['assignment.lectureClass.course', 'student'])
                ->when($this->taskClassId !== null, fn ($q) => $q->whereHas('assignment', fn ($a) => $a->where('lecture_class_id', $this->taskClassId)))
                ->when($this->taskId !== null, fn ($q) => $q->where('assignment_id', $this->taskId))
                ->whereHas('assignment', fn ($query) => $query->whereIn('lecture_class_id', $classes()->select('lecture_class_id'))))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('assignment.lectureClass.course.name')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])->label(__('academic.class_data.assignments.course'))
                    ->description(fn ($record) => $record->assignment->lectureClass->name),
                TextColumn::make('assignment.title')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])->label(__('academic.class_data.assignments.title'))->wrap(),
                TextColumn::make('student.full_name')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])->label(__('academic.class_data.assignments.student'))
                    ->description(fn ($record) => $record->student?->nim)->searchable(),
                TextColumn::make('created_at')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])->label(__('academic.class_data.assignments.sent'))->dateTime('d/m/Y H:i'),
                TextColumn::make('score')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])->label(__('academic.class_data.assignments.score'))->placeholder('—'),
            ])
            ->recordActions([
                Action::make('grade')->label(__('academic.class_data.assignments.grade'))
                    ->modalHeading(fn ($record) => $record->assignment->title.' — '.$record->student?->full_name)
                    ->fillForm(fn ($record) => $record->only(['answer', 'score', 'feedback']))
                    ->schema([
                        Textarea::make('answer')->label(__('academic.class_data.assignments.answer'))->disabled()->rows(8),
                        TextInput::make('score')->label(__('academic.class_data.assignments.score'))
                            ->numeric()->required()->minValue(0)->maxValue(100)->step(0.01),
                        Textarea::make('feedback')->label(__('academic.class_data.assignments.feedback'))->maxLength(5000),
                    ])
                    ->action(function ($record, array $data) use ($classes, $lecturer) {
                        DB::transaction(function () use ($record, $data, $classes, $lecturer) {
                            abort_unless(static::canAccess() && $classes()
                                ->where('lecture_class_id', $record->assignment->lecture_class_id)
                                ->lockForUpdate()->first(), 403);
                            $record->forceFill([
                                'score' => $data['score'],
                                'feedback' => $data['feedback'] ?? null,
                                'graded_by' => $lecturer,
                                'graded_at' => now(),
                            ])->save();
                        });
                    }),
            ]);
    }
}
