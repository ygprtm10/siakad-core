<?php

namespace App\Filament\Student\Pages;

use App\Enums\UserRole;
use App\Models\Academic\LectureClassAssignment;
use App\Models\Academic\LectureClassEnrollment;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentAssignments extends Page implements HasTable
{
    use InteractsWithTable;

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

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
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
            ->columns([
                TextColumn::make('lectureClass.course.name')->label(__('academic.class_data.assignments.course')),
                TextColumn::make('title')->label(__('academic.class_data.assignments.title'))->wrap(),
                TextColumn::make('due_at')->label(__('academic.class_data.assignments.due'))->dateTime('d/m/Y H:i'),
                TextColumn::make('submissions.score')->label(__('academic.class_data.assignments.score'))->placeholder('—'),
                TextColumn::make('submissions.feedback')->label(__('academic.class_data.assignments.feedback'))->wrap(),
                TextColumn::make('submissions.created_at')->label(__('academic.class_data.assignments.sent'))
                    ->dateTime('d/m/Y H:i')->placeholder(__('academic.class_data.assignments.pending')),
            ])
            ->recordActions([
                Action::make('details')->label(__('academic.class_data.assignments.instructions'))
                    ->modalHeading(fn ($record) => $record->title)
                    ->modalDescription(fn ($record) => $record->instructions)
                    ->schema([
                        Textarea::make('answer')->label(__('academic.class_data.assignments.answer'))
                            ->default(fn ($record) => $record->submissions->first()?->answer)->disabled()->rows(6),
                    ])->modalSubmitAction(false),
                Action::make('submit')->label(__('academic.class_data.assignments.submit'))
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
