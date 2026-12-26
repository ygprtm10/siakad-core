<?php

namespace App\Filament\Student\Pages;

use App\Enums\UserRole;
use App\Models\Academic\LectureClassAssignment;
use App\Models\Academic\LectureClassEnrollment;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentAssignments extends Page implements HasTable
{
    use HasStudentNavigation;
    use InteractsWithTable;

    protected string $view = 'filament.student.pages.student-assignments';

    public string $status = 'all';

    protected static ?string $slug = 'tugas-kuliah';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(UserRole::Student->value) && auth()->user()->student !== null;
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.assignments.label');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    #[\Livewire\Attributes\Computed]
    public function tasks(): array
    {
        $tasks = [];
        foreach ($this->getTableRecords() as $task) {
            $submission = $task->submissions->first();
            $state = $submission ? ($submission->graded_at ? 'graded' : 'sent')
                : ($task->due_at->isFuture() ? 'pending' : 'late');

            if ($this->status === 'all' || $state === $this->status) {
                $tasks[] = compact('task', 'submission', 'state');
            }
        }

        return $tasks;
    }

    public function table(Table $table): Table
    {
        $student = auth()->user()->student->id;
        $enrolled = fn () => LectureClassEnrollment::where('student_id', $student)
            ->where('krs_status', LectureClassEnrollment::KRS_STATUS_APPROVED);

        return $table
            ->query(LectureClassAssignment::whereIn('lecture_class_id', $enrolled()->select('lecture_class_id'))
                ->with(['lectureClass.course', 'submissions' => fn ($q) => $q->where('student_id', $student)]))
            ->defaultSort('due_at')
            ->paginated(false)
            ->recordActions([
                Action::make('details')->label(__('academic.class_data.assignments.instructions'))
                    ->modalHeading(fn ($record) => $record->title)
                    ->modalDescription(fn ($record) => $record->instructions)
                    ->schema([
                        Textarea::make('answer')->label(__('academic.class_data.assignments.answer'))
                            ->default(fn ($record) => $record->submissions->first()?->answer)->disabled()->rows(6),
                    ])->modalSubmitAction(false),
                Action::make('submit')->button()->label(__('academic.class_data.assignments.submit'))
                    ->visible(fn ($record) => $record->due_at->isFuture() && $record->submissions->isEmpty())
                    ->modalDescription(fn ($record) => $record->instructions)
                    ->schema([Textarea::make('answer')->label(__('academic.class_data.assignments.answer'))
                        ->required()->maxLength(10000)->rows(8)])
                    ->action(function ($record, array $data) use ($student, $enrolled) {
                        DB::transaction(function () use ($record, $data, $student, $enrolled) {
                            $task = LectureClassAssignment::lockForUpdate()->findOrFail($record->id);
                            abort_unless(static::canAccess() && $enrolled()->where('lecture_class_id', $task->lecture_class_id)
                                ->lockForUpdate()->first(), 403);
                            if (! $task->due_at->isFuture() || $task->submissions()->where('student_id', $student)->exists()) {
                                throw ValidationException::withMessages(['answer' => __('academic.class_data.assignments.closed')]);
                            }
                            $task->submissions()->create(['student_id' => $student, 'answer' => $data['answer']]);
                        });
                    }),
            ]);
    }
}
