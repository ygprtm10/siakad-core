<?php

namespace App\Services\Academic;

use App\Enums\AttendanceStatus;
use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\Attendance;
use App\Models\Academic\ClassLecturer;
use App\Models\Academic\ClassMeeting;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Settings\AcademicSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Manages class meetings (BAP), bulk student attendance recording, attendance percentages, and exam eligibility.
 */
class AttendanceService
{
    public function __construct(
        private readonly AcademicSettings $academicSettings,
    ) {}

    /**
     * Create a class meeting (BAP) and record student attendances transactionally.
     *
     * @param  array{meeting_number?: int, meeting_date: string, topic: string, notes?: string|null}  $meetingData
     * @param  array<int, AttendanceStatus|string>  $studentStatuses  Map of student_id => AttendanceStatus|string
     */
    public function createMeetingWithAttendances(
        CourseClass $courseClass,
        ?Lecturer $lecturer,
        array $meetingData,
        array $studentStatuses = [],
    ): ClassMeeting {
        return DB::transaction(function () use ($courseClass, $lecturer, $meetingData, $studentStatuses): ClassMeeting {
            $nextNumber = (int) (ClassMeeting::query()
                ->where('course_class_id', $courseClass->getKey())
                ->max('meeting_number') ?? 0) + 1;

            $meetingNumber = (int) ($meetingData['meeting_number'] ?? $nextNumber);

            if ($meetingNumber < 1 || $meetingNumber > 32) {
                throw new AcademicException(__('academic.errors.invalid_meeting_number'));
            }

            if (ClassMeeting::query()
                ->where('course_class_id', $courseClass->getKey())
                ->where('meeting_number', $meetingNumber)
                ->exists()) {
                throw new AcademicException(__('academic.errors.duplicate_meeting_number', [
                    'number' => $meetingNumber,
                ]));
            }

            /** @var ClassMeeting $meeting */
            $meeting = ClassMeeting::query()->create([
                'course_class_id' => $courseClass->getKey(),
                'lecturer_id' => $lecturer?->getKey(),
                'meeting_number' => $meetingNumber,
                'meeting_date' => $meetingData['meeting_date'],
                'topic' => trim((string) $meetingData['topic']),
                'notes' => filled($meetingData['notes'] ?? null) ? trim((string) $meetingData['notes']) : null,
            ]);

            if ($studentStatuses !== []) {
                $this->recordBulkAttendance($meeting, $studentStatuses);
            }

            $this->syncLecturerActualMeetings($courseClass);

            return $meeting->refresh();
        });
    }

    /**
     * Upsert bulk attendance statuses for a class meeting.
     *
     * @param  array<int, AttendanceStatus|string>  $studentStatuses  Map of student_id => AttendanceStatus|string
     */
    public function recordBulkAttendance(ClassMeeting $meeting, array $studentStatuses): void
    {
        DB::transaction(function () use ($meeting, $studentStatuses): void {
            foreach ($studentStatuses as $studentId => $status) {
                $resolvedStatus = $status instanceof AttendanceStatus
                    ? $status
                    : AttendanceStatus::from((string) $status);

                Attendance::query()->updateOrCreate(
                    [
                        'class_meeting_id' => $meeting->getKey(),
                        'student_id' => (int) $studentId,
                    ],
                    [
                        'status' => $resolvedStatus,
                    ],
                );
            }
        });
    }

    /**
     * Calculate a student's attendance summary and exam eligibility for a specific course class.
     *
     * @return array{
     *     total_meetings: int,
     *     present_count: int,
     *     excused_count: int,
     *     sick_count: int,
     *     absent_count: int,
     *     attendance_percentage: float,
     *     min_required_percentage: float,
     *     is_exam_eligible: bool
     * }
     */
    public function getStudentClassAttendanceSummary(Student $student, CourseClass $courseClass): array
    {
        $meetingIds = ClassMeeting::query()
            ->where('course_class_id', $courseClass->getKey())
            ->pluck('id');

        $totalMeetings = $meetingIds->count();
        $minRequired = round((float) $this->academicSettings->min_attendance_percentage, 2);

        if ($totalMeetings === 0) {
            return [
                'total_meetings' => 0,
                'present_count' => 0,
                'excused_count' => 0,
                'sick_count' => 0,
                'absent_count' => 0,
                'attendance_percentage' => 100.00,
                'min_required_percentage' => $minRequired,
                'is_exam_eligible' => true,
            ];
        }

        $records = Attendance::query()
            ->whereIn('class_meeting_id', $meetingIds)
            ->where('student_id', $student->getKey())
            ->get();

        $presentCount = $records->where('status', AttendanceStatus::Present)->count();
        $excusedCount = $records->where('status', AttendanceStatus::Excused)->count();
        $sickCount = $records->where('status', AttendanceStatus::Sick)->count();
        $recordedAbsentCount = $records->where('status', AttendanceStatus::Absent)->count();
        $unrecordedCount = max(0, $totalMeetings - $records->count());
        $absentCount = $recordedAbsentCount + $unrecordedCount;

        $eligibility = $this->examAttendance($presentCount, $totalMeetings);

        return [
            'total_meetings' => $totalMeetings,
            'present_count' => $presentCount,
            'excused_count' => $excusedCount,
            'sick_count' => $sickCount,
            'absent_count' => $absentCount,
        ] + $eligibility;
    }

    public function examAttendance(int $presentCount, int $totalMeetings): array
    {
        $percentage = $totalMeetings ? round($presentCount / $totalMeetings * 100, 2) : 100.0;
        $minimum = round((float) $this->academicSettings->min_attendance_percentage, 2);

        return [
            'attendance_percentage' => $percentage,
            'min_required_percentage' => $minimum,
            'is_exam_eligible' => $totalMeetings === 0 || $percentage >= $minimum,
        ];
    }

    /**
     * Build attendance summaries for all approved classes enrolled by a student in the given period.
     *
     * @return Collection<int, array{
     *     item: StudyPlanItem,
     *     course_class: CourseClass,
     *     summary: array<string, mixed>
     * }>
     */
    public function getStudentPeriodAttendanceSummaries(Student $student, AcademicPeriod $period): Collection
    {
        $items = StudyPlanItem::query()
            ->with(['course', 'courseClass.room', 'courseClass.lecturers'])
            ->whereHas('studyPlan', static fn ($query) => $query
                ->where('student_id', $student->getKey())
                ->where('academic_period_id', $period->getKey())
                ->where('status', StudyPlanStatus::Approved->value))
            ->get();

        return $items
            ->filter(static fn (StudyPlanItem $item): bool => $item->courseClass !== null)
            ->map(function (StudyPlanItem $item) use ($student): array {
                /** @var CourseClass $courseClass */
                $courseClass = $item->courseClass;

                return [
                    'item' => $item,
                    'course_class' => $courseClass,
                    'summary' => $this->getStudentClassAttendanceSummary($student, $courseClass),
                ];
            })
            ->values();
    }

    /**
     * Synchronize actual_meetings count on ClassLecturer assignments after meeting logs change.
     */
    private function syncLecturerActualMeetings(CourseClass $courseClass): void
    {
        $totalMeetings = ClassMeeting::query()
            ->where('course_class_id', $courseClass->getKey())
            ->count();

        ClassLecturer::query()
            ->where('course_class_id', $courseClass->getKey())
            ->update(['actual_meetings' => $totalMeetings]);
    }
}
