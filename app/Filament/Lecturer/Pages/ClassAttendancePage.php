<?php

namespace App\Filament\Lecturer\Pages;

use App\Enums\AttendanceStatus;
use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\Attendance;
use App\Models\Academic\ClassMeeting;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Lecturer;
use App\Models\Academic\StudyPlanItem;
use App\Models\User;
use App\Services\Academic\AttendanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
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
 * Lecturer portal Class Meetings (BAP) and student attendance management page.
 */
class ClassAttendancePage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('academic.lecturer_portal.attendance.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.lecturer_portal.attendance.title');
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
                $classIds = $this->getAssignedClassIds($lecturer);

                return ClassMeeting::query()
                    ->with(['courseClass.course', 'attendances'])
                    ->whereIn('course_class_id', $classIds === [] ? [0] : $classIds)
                    ->orderByDesc('meeting_date')
                    ->orderByDesc('meeting_number');
            })
            ->columns([
                TextColumn::make('courseClass.course.code')
                    ->label(__('academic.courses.fields.code'))
                    ->sortable(),
                TextColumn::make('courseClass.name')
                    ->label(__('academic.course_classes.fields.name'))
                    ->badge(),
                TextColumn::make('meeting_number')
                    ->label(__('academic.attendance.fields.meeting_number'))
                    ->sortable(),
                TextColumn::make('meeting_date')
                    ->label(__('academic.attendance.fields.meeting_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('topic')
                    ->label(__('academic.attendance.fields.topic'))
                    ->searchable()
                    ->limit(50),
                TextColumn::make('present_summary')
                    ->label(__('academic.attendance.fields.present_count'))
                    ->state(static function (ClassMeeting $record): string {
                        $present = $record->attendances->where('status', AttendanceStatus::Present)->count();
                        $total = $record->attendances->count();

                        return sprintf('%d / %d', $present, $total);
                    }),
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
                Action::make('update_attendance')
                    ->label(__('academic.actions.update_attendance'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('primary')
                    ->fillForm(static function (ClassMeeting $record): array {
                        $existingMap = Attendance::query()
                            ->where('class_meeting_id', $record->getKey())
                            ->pluck('status', 'student_id');

                        $enrolled = StudyPlanItem::query()
                            ->with('studyPlan.student')
                            ->where('course_class_id', $record->course_class_id)
                            ->whereHas('studyPlan', static fn ($query) => $query->where('status', StudyPlanStatus::Approved->value))
                            ->get();

                        $rows = $enrolled
                            ->map(static function (StudyPlanItem $item) use ($existingMap): array {
                                $studentId = $item->studyPlan?->student_id;
                                $existing = $studentId !== null ? ($existingMap[$studentId] ?? null) : null;
                                $statusValue = $existing instanceof AttendanceStatus
                                    ? $existing->value
                                    : (is_string($existing) ? $existing : AttendanceStatus::Present->value);

                                return [
                                    'student_id' => $studentId,
                                    'student_label' => sprintf(
                                        '%s — %s',
                                        $item->studyPlan?->student?->nim ?? '-',
                                        $item->studyPlan?->student?->full_name ?? '-',
                                    ),
                                    'status' => $statusValue,
                                ];
                            })
                            ->filter(static fn (array $row): bool => $row['student_id'] !== null)
                            ->values()
                            ->all();

                        return [
                            'attendances' => $rows,
                        ];
                    })
                    ->form([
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
                    ->action(static function (ClassMeeting $record, array $data): void {
                        try {
                            $statuses = [];
                            foreach (($data['attendances'] ?? []) as $row) {
                                if (isset($row['student_id'], $row['status'])) {
                                    $statuses[(int) $row['student_id']] = (string) $row['status'];
                                }
                            }

                            app(AttendanceService::class)->recordBulkAttendance($record, $statuses);

                            Notification::make()
                                ->title(__('academic.notifications.attendance_saved'))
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
