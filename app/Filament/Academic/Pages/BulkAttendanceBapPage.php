<?php

namespace App\Filament\Academic\Pages;

use App\Enums\AttendanceStatus;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Exceptions\AcademicException;
use App\Models\Academic\Attendance;
use App\Models\Academic\ClassMeeting;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlanItem;
use App\Models\User;
use App\Services\Academic\AttendanceService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;

/**
 * Task-oriented Bulk Attendance & BAP Custom Page on /academic for Lecturers and Super Admins:
 * select class -> create or manage meeting sessions (BAP), mark bulk attendance (Present/Excused/Sick/Absent)
 * with one-click "Mark All Present" and live attendance percentage indicators.
 */
class BulkAttendanceBapPage extends Page
{
    use UsesLecturerWorkspace;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.academic.pages.bulk-attendance-bap-page';

    public ?int $selectedClassId = null;

    public ?int $selectedMeetingId = null;

    public string $meetingDate = '';

    public string $topic = '';

    public string $notes = '';

    /**
     * Attendance status keyed by student ID.
     *
     * @var array<int, string>
     */
    public array $attendanceStatuses = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.navigation.lecturer_workspace');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.lecturer_portal.attendance.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.lecturer_portal.attendance.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->hasAnyRole([UserRole::Lecturer->value, UserRole::SuperAdmin->value]);
    }

    public function mount(): void
    {
        $this->meetingDate = now()->toDateString();
        $classes = $this->availableClasses;
        $requested = request()->integer('class');
        $this->selectedClassId = request()->has('class')
            ? $classes->firstWhere('id', $requested)?->getKey()
            : $classes->first()?->getKey();
        $this->prepareNewMeeting();
    }

    /**
     * Reset meeting form and load enrolled students when selected class changes.
     */
    public function updatedSelectedClassId(): void
    {
        $this->prepareNewMeeting();
    }

    /**
     * Prepare a fresh BAP meeting form with all enrolled students defaulting to Present.
     */
    public function prepareNewMeeting(): void
    {
        $this->selectedMeetingId = null;
        $this->meetingDate = now()->toDateString();
        $this->topic = '';
        $this->notes = '';
        $this->markAllPresent();
    }

    /**
     * Load an existing meeting session (BAP) and its recorded attendances for editing.
     */
    public function selectMeeting(int $meetingId): void
    {
        $courseClass = $this->selectedClass;

        if ($courseClass === null) {
            return;
        }

        $meeting = ClassMeeting::query()
            ->where('course_class_id', $courseClass->getKey())
            ->whereKey($meetingId)
            ->first();

        if ($meeting === null) {
            return;
        }

        $this->selectedMeetingId = $meeting->getKey();
        $this->meetingDate = $meeting->meeting_date?->toDateString() ?? now()->toDateString();
        $this->topic = (string) $meeting->topic;
        $this->notes = (string) ($meeting->notes ?? '');

        $existingMap = Attendance::query()
            ->where('class_meeting_id', $meeting->getKey())
            ->pluck('status', 'student_id');

        $this->attendanceStatuses = [];

        foreach ($this->enrolledStudents as $student) {
            $existing = $existingMap->get($student->getKey());
            $this->attendanceStatuses[$student->getKey()] = $existing instanceof AttendanceStatus
                ? $existing->value
                : (is_string($existing) ? $existing : AttendanceStatus::Present->value);
        }
    }

    /**
     * One-click helper setting every enrolled student's attendance status to Present.
     */
    public function markAllPresent(): void
    {
        $this->attendanceStatuses = [];

        foreach ($this->enrolledStudents as $student) {
            $this->attendanceStatuses[$student->getKey()] = AttendanceStatus::Present->value;
        }
    }

    /**
     * Save the new or existing BAP meeting session together with bulk student attendances.
     */
    public function saveMeetingAndAttendance(): void
    {
        $courseClass = $this->selectedClass;

        if ($courseClass === null) {
            return;
        }

        $studentIds = $this->enrolledStudents->modelKeys();
        $this->validate([
            'attendanceStatuses' => [Rule::array($studentIds), 'size:'.count($studentIds)],
            'attendanceStatuses.*' => ['required', 'string', Rule::enum(AttendanceStatus::class)],
            'meetingDate' => ['required', 'date'],
            'topic' => ['required', 'string', 'min:3', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $attendanceService = app(AttendanceService::class);

        try {
            if ($this->selectedMeetingId === null) {
                $meeting = $attendanceService->createMeetingWithAttendances(
                    $courseClass,
                    $this->getCurrentLecturer(),
                    [
                        'meeting_date' => $this->meetingDate,
                        'topic' => $this->topic,
                        'notes' => $this->notes !== '' ? $this->notes : null,
                    ],
                    $this->attendanceStatuses,
                );

                $this->selectedMeetingId = $meeting->getKey();

                Notification::make()
                    ->title(__('academic.notifications.meeting_recorded'))
                    ->success()
                    ->send();
            } else {
                /** @var ClassMeeting $meeting */
                $meeting = ClassMeeting::query()
                    ->where('course_class_id', $courseClass->getKey())
                    ->whereKey($this->selectedMeetingId)
                    ->firstOrFail();

                DB::transaction(function () use ($meeting, $attendanceService): void {
                    $meeting->forceFill([
                        'meeting_date' => $this->meetingDate,
                        'topic' => trim($this->topic),
                        'notes' => $this->notes !== '' ? trim($this->notes) : null,
                    ])->save();

                    $attendanceService->recordBulkAttendance($meeting, $this->attendanceStatuses);
                });

                Notification::make()
                    ->title(__('academic.notifications.attendance_saved'))
                    ->success()
                    ->send();
            }

            unset($this->meetings, $this->studentRows);
        } catch (AcademicException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Resolve selectable course classes for the current lecturer (or all active classes for SuperAdmin).
     *
     * @return Collection<int, CourseClass>
     */
    #[Computed]
    public function availableClasses(): Collection
    {
        $user = Auth::user();
        $lecturer = $this->getCurrentLecturer();

        $query = CourseClass::query()
            ->withoutUnitScope()
            ->with(['academicPeriod', 'course', 'room'])
            ->where('is_active', true)
            ->orderByDesc('academic_period_id')
            ->orderBy('id');

        if ($lecturer !== null) {
            $classIds = $lecturer->classAssignments()->pluck('course_class_id')->all();
            if ($classIds !== [] || ! ($user instanceof User && $user->hasRole(UserRole::SuperAdmin->value))) {
                $query->whereIn('id', $classIds === [] ? [0] : $classIds);
            }
        } elseif (! ($user instanceof User && $user->hasRole(UserRole::SuperAdmin->value))) {
            $query->whereRaw('1 = 0');
        }

        return $query->get();
    }

    /**
     * Dropdown options for selecting an assigned class.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function classOptions(): array
    {
        return $this->availableClasses
            ->map(static fn (CourseClass $class): array => [
                'id' => $class->getKey(),
                'label' => sprintf(
                    '[%s] %s — %s (%s)',
                    $class->academicPeriod?->code ?? '-',
                    $class->course?->code ?? '-',
                    $class->course?->name ?? '-',
                    $class->name,
                ),
            ])
            ->values()
            ->all();
    }

    /**
     * Currently selected CourseClass model.
     */
    #[Computed]
    public function selectedClass(): ?CourseClass
    {
        if ($this->selectedClassId === null) {
            return null;
        }

        return $this->availableClasses->firstWhere('id', $this->selectedClassId);
    }

    /**
     * Existing BAP meetings recorded for the selected class.
     *
     * @return list<array{id: int, number: int, date_label: string, topic: string, present_summary: string, is_selected: bool}>
     */
    #[Computed]
    public function meetings(): array
    {
        $courseClass = $this->selectedClass;

        if ($courseClass === null) {
            return [];
        }

        return ClassMeeting::query()
            ->with('attendances')
            ->where('course_class_id', $courseClass->getKey())
            ->orderByDesc('meeting_number')
            ->get()
            ->map(fn (ClassMeeting $meeting): array => [
                'id' => $meeting->getKey(),
                'number' => (int) $meeting->meeting_number,
                'date_label' => $meeting->meeting_date?->translatedFormat('d M Y') ?? '-',
                'topic' => (string) $meeting->topic,
                'present_summary' => sprintf(
                    '%d / %d',
                    $meeting->attendances->where('status', AttendanceStatus::Present)->count(),
                    $meeting->attendances->count(),
                ),
                'is_selected' => $this->selectedMeetingId === $meeting->getKey(),
            ])
            ->values()
            ->all();
    }

    /**
     * Approved enrolled students for the selected class.
     *
     * @return Collection<int, Student>
     */
    #[Computed]
    public function enrolledStudents(): Collection
    {
        $courseClass = $this->selectedClass;

        if ($courseClass === null) {
            return new Collection;
        }

        $items = StudyPlanItem::query()
            ->with('studyPlan.student')
            ->where('course_class_id', $courseClass->getKey())
            ->whereHas('studyPlan', static fn ($query) => $query->where('status', StudyPlanStatus::Approved->value))
            ->orderBy('id')
            ->get();

        return new Collection(
            $items
                ->map(static fn (StudyPlanItem $item): ?Student => $item->studyPlan?->student)
                ->filter(static fn (?Student $student): bool => $student !== null)
                ->unique('id')
                ->values()
                ->all(),
        );
    }

    /**
     * Attendance status options for radio/select inputs.
     *
     * @return list<array{value: string, label: string}>
     */
    #[Computed]
    public function statusOptions(): array
    {
        return array_map(
            static fn (AttendanceStatus $status): array => [
                'value' => $status->value,
                'label' => $status->getLabel(),
            ],
            AttendanceStatus::cases(),
        );
    }

    /**
     * Build student attendance rows with live cumulative attendance percentages via AttendanceService.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function studentRows(): array
    {
        $courseClass = $this->selectedClass;

        if ($courseClass === null) {
            return [];
        }

        $service = app(AttendanceService::class);
        $rows = [];

        foreach ($this->enrolledStudents as $student) {
            $summary = $service->getStudentClassAttendanceSummary($student, $courseClass);

            $rows[] = [
                'student_id' => $student->getKey(),
                'nim' => $student->nim,
                'full_name' => $student->full_name,
                'present_ratio' => sprintf('%d / %d', $summary['present_count'], $summary['total_meetings']),
                'percentage_label' => number_format((float) $summary['attendance_percentage'], 1).'%',
                'is_eligible' => (bool) $summary['is_exam_eligible'],
            ];
        }

        return $rows;
    }

    /**
     * Resolve the currently authenticated lecturer profile, if linked.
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
