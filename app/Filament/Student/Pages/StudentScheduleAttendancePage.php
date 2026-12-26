<?php

namespace App\Filament\Student\Pages;

use App\Models\Academic\ClassMeeting;
use App\Models\Reference\AcademicPeriod;
use App\Services\Academic\AttendanceService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

class StudentScheduleAttendancePage extends Page
{
    use HasStudentNavigation;

    protected string $view = 'filament.student.pages.student-schedule';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = 3;

    public ?int $periodId = null;

    public function mount(): void
    {
        $this->periodId = $this->activePeriod?->id ?? $this->periods->first()?->id;
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.schedule.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.schedule.title');
    }

    #[Computed]
    public function activePeriod(): ?AcademicPeriod
    {
        return AcademicPeriod::active()->first();
    }

    #[Computed]
    public function periods(): Collection
    {
        return AcademicPeriod::orderByDesc('code')->get(['id', 'name']);
    }

    #[Computed]
    public function examCard(): ?string
    {
        $student = auth()->user()?->student;
        if (! $student || ! $this->activePeriod || $this->periodId !== $this->activePeriod->id) {
            return null;
        }

        return route('documents.exam-card.pdf', ['student' => $student->id, 'period' => $this->periodId]);
    }

    #[Computed]
    public function schedule(): Collection
    {
        $student = auth()->user()?->student;
        $period = $this->periods->firstWhere('id', $this->periodId);
        if (! $student || ! $period) {
            return collect();
        }

        $rows = app(AttendanceService::class)->getStudentPeriodAttendanceSummaries($student, $period);
        $meetings = ClassMeeting::whereIn('course_class_id', $rows->pluck('course_class.id'))
            ->with(['attendances' => fn ($query) => $query->where('student_id', $student->id)])
            ->orderByDesc('meeting_number')->get()->groupBy('course_class_id');

        return $rows->map(function (array $row) use ($meetings): array {
            $class = $row['course_class'];

            return [
                'id' => $class->id,
                'day' => $class->day_of_week?->value ?? 8,
                'time' => $class->start_time && $class->end_time
                    ? substr($class->start_time, 0, 5).' – '.substr($class->end_time, 0, 5) : '—',
                'course' => $row['item']->course?->name,
                'code' => $row['item']->course?->code,
                'name' => $class->name,
                'room' => $class->room?->name,
                'lecturers' => $class->lecturers->pluck('full_name')->join(', '),
                'meetings' => $meetings->get($class->id, collect()),
                'summary' => $row['summary'],
            ];
        })->sortBy('time')->groupBy('day')->sortKeys();
    }
}
