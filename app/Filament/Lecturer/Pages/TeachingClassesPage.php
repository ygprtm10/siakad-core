<?php

namespace App\Filament\Lecturer\Pages;

use App\Enums\AttendanceStatus;
use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Lecturer;
use App\Models\Academic\StudyPlanItem;
use App\Models\User;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\GradeCalculationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Lecturer portal Teaching Classes page showing assigned schedules, grade weight setup, and quick BAP recording.
 */
class TeachingClassesPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('academic.lecturer_portal.classes.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.lecturer_portal.classes.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $lecturer = $this->getCurrentLecturer();

                return CourseClass::query()
                    ->withoutUnitScope()
                    ->with(['academicPeriod', 'course', 'room'])
                    ->withCount('meetings')
                    ->whereHas('classLecturers', static function (Builder $query) use ($lecturer): void {
                        $query->where('lecturer_id', $lecturer?->getKey() ?? 0);
                    })
                    ->orderByDesc('id');
            })
            ->columns([
                TextColumn::make('academicPeriod.code')
                    ->label(__('academic.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('course.code')
                    ->label(__('academic.courses.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('course.name')
                    ->label(__('academic.courses.fields.name'))
                    ->searchable(),
                TextColumn::make('name')
                    ->label(__('academic.course_classes.fields.name'))
                    ->badge(),
                TextColumn::make('schedule_label')
                    ->label(__('academic.course_classes.sections.schedule')),
                TextColumn::make('room.code')
                    ->label(__('academic.rooms.label'))
                    ->placeholder('-'),
                TextColumn::make('meetings_count')
                    ->label(__('academic.attendance.fields.meetings_count')),
                TextColumn::make('weights_summary')
                    ->label(__('academic.course_classes.sections.grade_weights'))
                    ->state(static function (CourseClass $record): string {
                        $weights = $record->getEffectiveGradeWeights();

                        return sprintf(
                            'Att %s%% / Asg %s%% / Mid %s%% / Fin %s%%',
                            $weights['attendance'],
                            $weights['assignment'],
                            $weights['midterm'],
                            $weights['final'],
                        );
                    }),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('academic.fields.academic_period'))
                    ->relationship('academicPeriod', 'name')
                    ->preload(),
            ])
            ->recordActions([
                Action::make('record_meeting_bap')
                    ->label(__('academic.actions.record_bap_attendance'))
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->color('primary')
                    ->fillForm(static function (CourseClass $record): array {
                        $enrolled = StudyPlanItem::query()
                            ->with('studyPlan.student')
                            ->where('course_class_id', $record->getKey())
                            ->whereHas('studyPlan', static fn ($query) => $query->where('status', StudyPlanStatus::Approved->value))
                            ->get();

                        $rows = $enrolled
                            ->map(static fn (StudyPlanItem $item): array => [
                                'student_id' => $item->studyPlan?->student_id,
                                'student_label' => sprintf(
                                    '%s — %s',
                                    $item->studyPlan?->student?->nim ?? '-',
                                    $item->studyPlan?->student?->full_name ?? '-',
                                ),
                                'status' => AttendanceStatus::Present->value,
                            ])
                            ->filter(static fn (array $row): bool => $row['student_id'] !== null)
                            ->values()
                            ->all();

                        return [
                            'meeting_date' => now()->toDateString(),
                            'attendances' => $rows,
                        ];
                    })
                    ->form([
                        DatePicker::make('meeting_date')
                            ->label(__('academic.attendance.fields.meeting_date'))
                            ->required(),
                        TextInput::make('topic')
                            ->label(__('academic.attendance.fields.topic'))
                            ->required()
                            ->maxLength(255),
                        Textarea::make('notes')
                            ->label(__('academic.attendance.fields.notes'))
                            ->rows(2),
                        Repeater::make('attendances')
                            ->label(__('academic.attendance.fields.student_attendance'))
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->columns(2)
                            ->schema([
                                TextInput::make('student_label')
                                    ->label(__('admission.students.label'))
                                    ->disabled()
                                    ->dehydrated(false),
                                Select::make('status')
                                    ->label(__('academic.attendance.fields.status'))
                                    ->options(AttendanceStatus::class)
                                    ->required(),
                            ]),
                    ])
                    ->action(function (CourseClass $record, array $data): void {
                        try {
                            $statuses = [];
                            foreach (($data['attendances'] ?? []) as $row) {
                                if (isset($row['student_id'], $row['status'])) {
                                    $statuses[(int) $row['student_id']] = (string) $row['status'];
                                }
                            }

                            app(AttendanceService::class)->createMeetingWithAttendances(
                                $record,
                                $this->getCurrentLecturer(),
                                [
                                    'meeting_date' => (string) $data['meeting_date'],
                                    'topic' => (string) $data['topic'],
                                    'notes' => $data['notes'] ?? null,
                                ],
                                $statuses,
                            );

                            Notification::make()
                                ->title(__('academic.notifications.meeting_recorded'))
                                ->success()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('configure_weights')
                    ->label(__('academic.actions.configure_grade_weights'))
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->color('gray')
                    ->fillForm(static fn (CourseClass $record): array => $record->getEffectiveGradeWeights())
                    ->form([
                        TextInput::make('attendance')
                            ->label(__('academic.grades.components.attendance'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->required(),
                        TextInput::make('assignment')
                            ->label(__('academic.grades.components.assignment'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->required(),
                        TextInput::make('midterm')
                            ->label(__('academic.grades.components.midterm'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->required(),
                        TextInput::make('final')
                            ->label(__('academic.grades.components.final'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->required(),
                    ])
                    ->action(static function (CourseClass $record, array $data): void {
                        try {
                            app(GradeCalculationService::class)->updateClassGradeWeights($record, $data);

                            Notification::make()
                                ->title(__('academic.notifications.grade_weights_updated'))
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
}
