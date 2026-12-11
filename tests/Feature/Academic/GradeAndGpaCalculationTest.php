<?php

namespace Tests\Feature\Academic;

use App\Enums\DayOfWeek;
use App\Enums\RepeatCourseGradePolicy;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exceptions\AcademicException;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\GradeCalculationService;
use App\Services\Academic\StudyPlanService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeAndGpaCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_configurable_grade_weights_validation_weighted_score_and_grade_locking(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $student = $this->createStudent($program, $period, '2026IF1001');
        $actor = User::query()->where('username', 'superadmin')->firstOrFail();
        $course = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();

        $courseClass = CourseClass::query()->withoutUnitScope()->create([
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

        $gradeService = app(GradeCalculationService::class);

        // Invalid weights summing to 90% must throw AcademicException.
        try {
            $gradeService->updateClassGradeWeights($courseClass, [
                'attendance' => 10,
                'assignment' => 20,
                'midterm' => 30,
                'final' => 30,
            ]);
            $this->fail('Expected AcademicException when weights do not sum to 100%.');
        } catch (AcademicException $exception) {
            $this->assertStringContainsString('90.00', $exception->getMessage());
        }

        // Valid custom weights: 15% att, 25% asg, 25% mid, 35% final = 100%.
        $gradeService->updateClassGradeWeights($courseClass, [
            'attendance' => 15,
            'assignment' => 25,
            'midterm' => 25,
            'final' => 35,
        ]);

        $studyPlanService = app(StudyPlanService::class);
        $item = $studyPlanService->addCourseClass($student, $period, $courseClass);
        $studyPlanService->submit($item->studyPlan);
        $studyPlanService->approve($item->studyPlan, $actor);

        // Weighted score: (100*15 + 80*25 + 70*25 + 90*35) / 100 = (1500+2000+1750+3150)/100 = 84.00 => A- (3.75)
        $gradedItem = $gradeService->saveItemScores($item, [
            'attendance_score' => 100,
            'assignment_score' => 80,
            'midterm_score' => 70,
            'final_score' => 90,
        ], false, $actor);

        $this->assertSame('84.00', (string) $gradedItem->numeric_score);
        $this->assertSame('A-', $gradedItem->grade_letter);
        $this->assertSame('3.75', (string) $gradedItem->grade_point);
        $this->assertTrue($gradedItem->is_passing);

        // Finalize class grades -> locks item and rejects further edits.
        $lockedCount = $gradeService->finalizeClassGrades($courseClass, $actor);
        $this->assertSame(1, $lockedCount);
        $this->assertTrue($gradedItem->fresh()->is_grade_locked);

        $this->expectException(AcademicException::class);
        $gradeService->saveItemScores($gradedItem->fresh(), ['numeric_score' => 95.00], false, $actor);
    }

    public function test_accurate_ips_ipk_earned_sks_and_repeated_course_policies_across_semesters(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $sem1 = AcademicPeriod::query()->where('code', '20251')->firstOrFail();
        $sem2 = AcademicPeriod::query()->where('code', '20252')->firstOrFail();
        $sem3 = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $actor = User::query()->where('username', 'superadmin')->firstOrFail();

        $student = $this->createStudent($program, $sem1, '2025IF2001');

        $if101 = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail(); // 3 SKS
        $if102 = Course::query()->withoutUnitScope()->where('code', 'IF102')->firstOrFail(); // 3 SKS
        $if202 = Course::query()->withoutUnitScope()->where('code', 'IF202')->firstOrFail(); // 3 SKS

        $studyPlanService = app(StudyPlanService::class);
        $gradeService = app(GradeCalculationService::class);

        // Semester 1 (20251): IF101 = D (1.00, failing), IF102 = B (3.00, passing)
        // IPS Sem 1 = (3*1.00 + 3*3.00) / 6 = 12 / 6 = 2.00; Earned SKS = 3
        $s1Class1 = $this->createClass($program, $sem1, $if101, 'A', DayOfWeek::Monday);
        $s1Class2 = $this->createClass($program, $sem1, $if102, 'A', DayOfWeek::Tuesday);

        $s1Item1 = $studyPlanService->addCourseClass($student, $sem1, $s1Class1);
        $s1Item2 = $studyPlanService->addCourseClass($student, $sem1, $s1Class2);
        $studyPlanService->submit($s1Item1->studyPlan);
        $studyPlanService->approve($s1Item1->studyPlan, $actor);

        $gradeService->saveItemScores($s1Item1, ['numeric_score' => 45.00], true, $actor); // D (1.00, is_passing=false)
        $gradeService->saveItemScores($s1Item2, ['numeric_score' => 72.00], true, $actor); // B (3.00, is_passing=true)

        $sem1Result = $gradeService->calculateSemesterGpa($student, $sem1);
        $this->assertSame(2.00, $sem1Result['semester_gpa']);
        $this->assertSame(6, $sem1Result['semester_credits']);
        $this->assertSame(3, $sem1Result['earned_credits']);

        // Semester 2 (20252): Repeat IF101 = A (4.00), Take IF202 = B+ (3.50)
        // IPS Sem 2 = (3*4.00 + 3*3.50) / 6 = 22.50 / 6 = 3.75
        // IPK after Sem 2 (3 unique courses: IF101=4.00, IF102=3.00, IF202=3.50) = (12+9+10.5)/9 = 31.5/9 = 3.50; Earned SKS = 9
        $s2Class1 = $this->createClass($program, $sem2, $if101, 'A', DayOfWeek::Monday);
        $s2Class2 = $this->createClass($program, $sem2, $if202, 'A', DayOfWeek::Wednesday);

        $s2Item1 = $studyPlanService->addCourseClass($student, $sem2, $s2Class1);
        $s2Item2 = $studyPlanService->addCourseClass($student, $sem2, $s2Class2);
        $studyPlanService->submit($s2Item1->studyPlan);
        $studyPlanService->approve($s2Item1->studyPlan, $actor);

        $gradeService->saveItemScores($s2Item1, ['numeric_score' => 90.00], true, $actor); // A (4.00)
        $gradeService->saveItemScores($s2Item2, ['numeric_score' => 78.00], true, $actor); // B+ (3.50)

        $sem2Result = $gradeService->calculateSemesterGpa($student, $sem2);
        $this->assertSame(3.75, $sem2Result['semester_gpa']);

        $cumSem2 = $gradeService->calculateCumulativeGpa($student, $sem2, RepeatCourseGradePolicy::Best->value);
        $this->assertSame(3.50, $cumSem2['cumulative_gpa']);
        $this->assertSame(9, $cumSem2['total_credits']);
        $this->assertSame(9, $cumSem2['earned_credits']);

        // Verify AKM record for 20252 matches IPS=3.75, IPK=3.50, earned total_credits=9.
        $akmSem2 = StudentActivity::query()
            ->where('student_id', $student->id)
            ->where('academic_period_id', $sem2->id)
            ->firstOrFail();
        $this->assertSame('3.75', (string) $akmSem2->semester_gpa);
        $this->assertSame('3.50', (string) $akmSem2->cumulative_gpa);
        $this->assertSame(6, $akmSem2->semester_credits);
        $this->assertSame(9, $akmSem2->total_credits);

        // Semester 3 (20261): Retake IF102 and get a lower grade C (2.00) vs prior B (3.00) to verify 'best' vs 'latest' policy.
        $s3Class = $this->createClass($program, $sem3, $if102, 'A', DayOfWeek::Thursday);
        $s3Item = $studyPlanService->addCourseClass($student, $sem3, $s3Class);
        $studyPlanService->submit($s3Item->studyPlan);
        $studyPlanService->approve($s3Item->studyPlan, $actor);
        $gradeService->saveItemScores($s3Item, ['numeric_score' => 57.00], true, $actor); // C (2.00)

        // Under 'best' policy: IF101=4.00, IF102=3.00 (best), IF202=3.50 => IPK = 31.5 / 9 = 3.50
        $bestCum = $gradeService->calculateCumulativeGpa($student, $sem3, RepeatCourseGradePolicy::Best->value);
        $this->assertSame(3.50, $bestCum['cumulative_gpa']);
        $this->assertSame(9, $bestCum['earned_credits']);

        // Under 'latest' policy: IF101=4.00, IF102=2.00 (latest), IF202=3.50 => IPK = (12+6+10.5)/9 = 28.5/9 = 3.17
        $latestCum = $gradeService->calculateCumulativeGpa($student, $sem3, RepeatCourseGradePolicy::Latest->value);
        $this->assertSame(3.17, $latestCum['cumulative_gpa']);
        $this->assertSame(9, $latestCum['earned_credits']);
    }

    private function createStudent(StudyProgram $program, AcademicPeriod $entryPeriod, string $nim): Student
    {
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();
        $user = User::factory()->create(['username' => $nim]);
        $user->assignRole(UserRole::Student->value);

        return Student::query()->withoutUnitScope()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $entryPeriod->id,
            'nim' => $nim,
            'full_name' => 'Student '.$nim,
            'status' => StudentStatus::Active,
        ]);
    }

    private function createClass(
        StudyProgram $program,
        AcademicPeriod $period,
        Course $course,
        string $name,
        DayOfWeek $day,
    ): CourseClass {
        return CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $program->id,
            'course_id' => $course->id,
            'name' => $name,
            'capacity' => 30,
            'day_of_week' => $day,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'is_active' => true,
        ]);
    }
}
