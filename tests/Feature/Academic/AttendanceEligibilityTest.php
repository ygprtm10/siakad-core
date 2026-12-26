<?php

namespace Tests\Feature\Academic;

use App\Enums\AttendanceStatus;
use App\Enums\DayOfWeek;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\Academic\ClassLecturer;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\StudyPlanService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceEligibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_bap_meetings_and_attendance_percentage_enforce_exam_eligibility_threshold(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $lecturer = Lecturer::query()->withoutUnitScope()->where('homebase_program_id', $program->id)->firstOrFail();
        $actor = User::query()->where('username', 'superadmin')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();

        $course = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $class = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $program->id,
            'course_id' => $course->id,
            'name' => 'A',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Monday,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'is_active' => true,
        ]);

        $assignment = ClassLecturer::query()->create([
            'course_class_id' => $class->id,
            'lecturer_id' => $lecturer->id,
            'is_primary' => true,
            'credit_allocation' => 3.00,
            'planned_meetings' => 16,
            'actual_meetings' => 0,
        ]);

        $studentEligible = $this->createStudent($program, $curriculum, $period, '2026IF4001');
        $studentIneligible = $this->createStudent($program, $curriculum, $period, '2026IF4002');

        $studyPlanService = app(StudyPlanService::class);
        foreach ([$studentEligible, $studentIneligible] as $student) {
            $item = $studyPlanService->addCourseClass($student, $period, $class);
            $studyPlanService->submit($item->studyPlan);
            $studyPlanService->approve($item->studyPlan, $actor);
        }

        $attendanceService = app(AttendanceService::class);

        // Record 4 BAP meetings:
        // studentEligible: 3 present + 1 excused => 75.00% (>= 75% threshold => eligible)
        // studentIneligible: 2 present + 1 sick + 1 absent => 50.00% (< 75% threshold => ineligible)
        $meetingsData = [
            ['2026-09-07', 'Introduction to Algorithms', AttendanceStatus::Present, AttendanceStatus::Present],
            ['2026-09-14', 'Flowcharts & Pseudocode', AttendanceStatus::Present, AttendanceStatus::Present],
            ['2026-09-21', 'Control Structures', AttendanceStatus::Present, AttendanceStatus::Sick],
            ['2026-09-28', 'Functions & Recursion', AttendanceStatus::Excused, AttendanceStatus::Absent],
        ];

        foreach ($meetingsData as [$date, $topic, $statusA, $statusB]) {
            $attendanceService->createMeetingWithAttendances(
                $class,
                $lecturer,
                ['meeting_date' => $date, 'topic' => $topic],
                [
                    $studentEligible->id => $statusA,
                    $studentIneligible->id => $statusB,
                ],
            );
        }

        $this->assertSame(4, $assignment->fresh()->actual_meetings);

        $summaryEligible = $attendanceService->getStudentClassAttendanceSummary($studentEligible, $class);
        $this->assertSame(4, $summaryEligible['total_meetings']);
        $this->assertSame(3, $summaryEligible['present_count']);
        $this->assertSame(75.0, $summaryEligible['attendance_percentage']);
        $this->assertTrue($summaryEligible['is_exam_eligible']);

        $summaryIneligible = $attendanceService->getStudentClassAttendanceSummary($studentIneligible, $class);
        $this->assertSame(4, $summaryIneligible['total_meetings']);
        $this->assertSame(2, $summaryIneligible['present_count']);
        $this->assertSame(50.0, $summaryIneligible['attendance_percentage']);
        $this->assertFalse($summaryIneligible['is_exam_eligible']);

        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('student'));
        $page = \App\Filament\Student\Pages\StudentScheduleAttendancePage::class;
        $this->actingAs($studentEligible->user);
        \Livewire\Livewire::test($page)->set('periodId', $period->id)
            ->assertSee('75.00%')->assertDontSee('50.00%')
            ->assertSee('08:00')->assertSee('Functions & Recursion')
            ->assertSee(AttendanceStatus::Excused->getLabel())
            ->set('periodId', -1)->assertSee(__('student_home.empty_plan'))->assertDontSee('IF101');

        $this->actingAs($studentIneligible->user);
        \Livewire\Livewire::test($page)->set('periodId', $period->id)
            ->assertSee('50.00%')->assertDontSee('75.00%')
            ->assertSee(__('academic.attendance.ineligible'));
    }

    private function createStudent(StudyProgram $program, Curriculum $curriculum, AcademicPeriod $period, string $nim): Student
    {
        $user = User::factory()->create(['username' => $nim]);
        $user->assignRole(UserRole::Student->value);

        return Student::query()->withoutUnitScope()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => $nim,
            'full_name' => 'Student '.$nim,
            'status' => StudentStatus::Active,
        ]);
    }
}
