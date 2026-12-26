<?php

namespace Tests\Feature\Academic;

use App\Enums\DayOfWeek;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exceptions\AcademicException;
use App\Filament\Student\Pages\StudentGradeReportPage;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\CourseEvaluationGateService;
use App\Services\Academic\GradeCalculationService;
use App\Services\Academic\StudyPlanService;
use App\Settings\AcademicSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CourseEvaluationGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_khs_is_locked_before_all_edom_submissions_and_unlocked_immediately_after_completion(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $actor = User::query()->where('username', 'superadmin')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();

        $studentUser = User::factory()->create(['username' => '2026IF3001']);
        $studentUser->assignRole(UserRole::Student->value);

        $student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => '2026IF3001',
            'full_name' => 'EDOM Gate Student',
            'status' => StudentStatus::Active,
        ]);

        $if101 = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $if102 = Course::query()->withoutUnitScope()->where('code', 'IF102')->firstOrFail();

        $class1 = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $program->id,
            'course_id' => $if101->id,
            'name' => 'A',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Monday,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'is_active' => true,
        ]);
        $class2 = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $program->id,
            'course_id' => $if102->id,
            'name' => 'A',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Wednesday,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'is_active' => true,
        ]);

        $studyPlanService = app(StudyPlanService::class);
        $gradeService = app(GradeCalculationService::class);
        $edomService = app(CourseEvaluationGateService::class);

        $item1 = $studyPlanService->addCourseClass($student, $period, $class1);
        $item2 = $studyPlanService->addCourseClass($student, $period, $class2);
        $studyPlanService->submit($item1->studyPlan);
        $studyPlanService->approve($item1->studyPlan, $actor);

        $gradeService->saveItemScores($item1, ['numeric_score' => 88.00], true, $actor); // A (4.00)
        $gradeService->saveItemScores($item2, ['numeric_score' => 76.00], true, $actor); // B+ (3.50)

        // 1. Before any EDOM submission: KHS MUST be locked.
        $statusBefore = $edomService->getEvaluationStatus($student, $period);
        $this->assertFalse($statusBefore['is_khs_unlocked']);
        $this->assertSame(2, $statusBefore['total_classes']);
        $this->assertSame(0, $statusBefore['completed_classes']);
        $this->assertFalse($edomService->canAccessGradeReport($student, $period));

        try {
            $edomService->assertCanAccessGradeReport($student, $period);
            $this->fail('Expected AcademicException when KHS is locked.');
        } catch (AcademicException $exception) {
            $this->assertStringContainsString('2', $exception->getMessage());
        }

        // Verify StudentGradeReportPage hides records while locked.
        $this->actingAs($studentUser);
        Filament::setCurrentPanel(Filament::getPanel('student'));

        $lockedComponent = Livewire::test(StudentGradeReportPage::class);
        $this->assertFalse($lockedComponent->get('edomStatus')['is_khs_unlocked']);
        $this->assertCount(0, $lockedComponent->get('gradeRows'));

        // 2. Invalid Likert score (6) must be rejected.
        $questions = EvaluationQuestion::query()->activeOrdered()->get();
        $invalidAnswers = $questions->mapWithKeys(static fn (EvaluationQuestion $q): array => [$q->id => 6])->all();

        try {
            $edomService->submitEvaluation($student, $class1, $invalidAnswers);
            $this->fail('Expected AcademicException for Likert rating outside 1-5.');
        } catch (AcademicException $exception) {
            $this->assertStringContainsString(__('academic.errors.edom_invalid_likert_score'), $exception->getMessage());
        }

        // 3. Submit EDOM for class 1 only -> KHS STILL locked (1/2 completed).
        $validAnswers1 = $questions->mapWithKeys(static fn (EvaluationQuestion $q): array => [$q->id => 5])->all();
        $response1 = $edomService->submitEvaluation($student, $class1, $validAnswers1, 'Great class!');
        $this->assertSame('5.00', (string) $response1->average_score);

        try {
            $edomService->submitEvaluation($student, $class1, $validAnswers1, 'Overwrite');
            $this->fail('A completed evaluation must not be overwritten.');
        } catch (AcademicException $exception) {
            $this->assertSame('Great class!', $response1->refresh()->comment);
        }

        $statusPartial = $edomService->getEvaluationStatus($student, $period);
        $this->assertFalse($statusPartial['is_khs_unlocked']);
        $this->assertSame(1, $statusPartial['completed_classes']);
        $this->assertSame([$class2->id], $statusPartial['pending_class_ids']);

        // 4. Submit EDOM for class 2 -> KHS immediately UNLOCKED!
        $validAnswers2 = $questions->mapWithKeys(static fn (EvaluationQuestion $q): array => [$q->id => 4])->all();
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('student'));
        $this->actingAs($studentUser);
        \Livewire\Livewire::test(\App\Filament\Student\Pages\StudentCourseEvaluationPage::class)
            ->set('period', (string) $period->id)->assertSee('1 / 2')
            ->assertTableActionHidden('submit_edom', $item1)
            ->assertTableActionVisible('view_comment', $item1)
            ->callTableAction('submit_edom', $item2, ['answers' => $validAnswers2])
            ->assertHasNoTableActionErrors()->assertSee('2 / 2')
            ->set('period', '-1')->assertSee(__('student_home.no_eval'));
        $response2 = \App\Models\Academic\EvaluationResponse::where('student_id', $student->id)
            ->where('course_class_id', $class2->id)->sole();
        $this->assertSame('4.00', (string) $response2->average_score);

        $statusUnlocked = $edomService->getEvaluationStatus($student, $period);
        $this->assertTrue($statusUnlocked['is_khs_unlocked']);
        $this->assertSame(2, $statusUnlocked['completed_classes']);
        $this->assertTrue($edomService->canAccessGradeReport($student, $period));

        // Verify StudentGradeReportPage now displays both graded items!
        $unlockedComponent = Livewire::test(StudentGradeReportPage::class)
            ->assertSee('IF101')
            ->assertSee('IF102');
        $this->assertTrue($unlockedComponent->get('edomStatus')['is_khs_unlocked']);
        $this->assertCount(2, $unlockedComponent->get('gradeRows'));
    }

    public function test_khs_is_unlocked_when_edom_requirement_setting_is_disabled(): void
    {
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $actor = User::query()->where('username', 'superadmin')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();

        $studentUser = User::factory()->create(['username' => '2026IF3002']);
        $studentUser->assignRole(UserRole::Student->value);

        $student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => '2026IF3002',
            'full_name' => 'No Gate Student',
            'status' => StudentStatus::Active,
        ]);

        $if101 = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $class = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $program->id,
            'course_id' => $if101->id,
            'name' => 'B',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Friday,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'is_active' => true,
        ]);

        $studyPlanService = app(StudyPlanService::class);
        $item = $studyPlanService->addCourseClass($student, $period, $class);
        $studyPlanService->submit($item->studyPlan);
        $studyPlanService->approve($item->studyPlan, $actor);

        $settings = app(AcademicSettings::class);
        $settings->require_evaluation_for_grade_report = false;
        $settings->save();

        $edomService = app(CourseEvaluationGateService::class);
        $this->assertTrue($edomService->canAccessGradeReport($student, $period));
    }
}
