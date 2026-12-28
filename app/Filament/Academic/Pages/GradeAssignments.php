<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Models\Academic\AssignmentSubmission;
use App\Models\Academic\LectureClassLecturer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;


class GradeAssignments extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'penilaian-tugas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.class_data.parent_label');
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
            ->query(AssignmentSubmission::query()->with(['assignment.lectureClass.course', 'student'])
                ->whereHas('assignment', fn ($query) => $query->whereIn('lecture_class_id', $classes()->select('lecture_class_id'))))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('assignment.lectureClass.course.name')->label(__('academic.class_data.assignments.course'))
                    ->description(fn ($record) => $record->assignment->lectureClass->name),
                TextColumn::make('assignment.title')->label(__('academic.class_data.assignments.title'))->wrap(),
                TextColumn::make('student.full_name')->label(__('academic.class_data.assignments.student'))
                    ->description(fn ($record) => $record->student?->nim)->searchable(),
                TextColumn::make('created_at')->label(__('academic.class_data.assignments.sent'))->dateTime('d/m/Y H:i'),
                TextColumn::make('score')->label(__('academic.class_data.assignments.score'))->placeholder('—'),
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
