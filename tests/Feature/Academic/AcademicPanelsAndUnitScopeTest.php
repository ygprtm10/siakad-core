<?php

namespace Tests\Feature\Academic;

use App\Enums\CourseType;
use App\Enums\DayOfWeek;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\AppSettings\ManageAppSettings;
use App\Filament\Academic\Pages\GradeAssignments;
use App\Filament\Academic\Pages\LecturerConsultations;
use App\Filament\Academic\Pages\SemesterStatusPage;
use App\Filament\Academic\Resources\Classrooms\Pages\ManageClassrooms;
use App\Filament\Academic\Resources\Courses\Pages\ListCourses;
use App\Filament\Academic\Resources\Employees\Pages\ListEmployees;
use App\Filament\Academic\Resources\FinalTheses\Pages\ListFinalTheses;
use App\Filament\Academic\Resources\LectureClasses\Pages\ListLectureClasses;
use App\Filament\Academic\Resources\QuestionnaireQuestions\Pages\ListQuestionnaireQuestions;
use App\Filament\Academic\Resources\YudisiumEligibilities\Pages\ListYudisiumEligibilities;
use App\Filament\Student\Pages\StudentCourseEvaluationPage;
use App\Filament\Student\Pages\StudentGradeReportPage;
use App\Filament\Student\Pages\StudentScheduleAttendancePage;
use App\Filament\Student\Pages\StudentStudyPlanPage;
use App\Filament\Student\Pages\StudentTranscriptPage;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Gate\UserUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class AcademicPanelsAndUnitScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_unit_scope_isolates_academic_operator_across_courses_lecturers_and_classes(): void
    {
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $siCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $siProgram->id,
            'code' => 'SI101',
            'name' => 'Enterprise Systems',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'course_type' => CourseType::Mandatory,
            'is_active' => true,
        ]);

        $ifCourse = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();

        $ifClass = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $ifProgram->id,
            'course_id' => $ifCourse->id,
            'name' => 'A',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Monday,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'is_active' => true,
        ]);

        $siClass = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $siProgram->id,
            'course_id' => $siCourse->id,
            'name' => 'A',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Tuesday,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'is_active' => true,
        ]);

        // Scoped academic admin restricted strictly to IF study program.
        $scopedOperator = User::factory()->create(['username' => 'operator_if']);
        $scopedOperator->assignRole(UserRole::AcademicAdmin->value);
        UserUnitScope::query()->create([
            'user_id' => $scopedOperator->id,
            'study_program_id' => $ifProgram->id,
        ]);

        $this->actingAs($scopedOperator);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        // Courses list shows IF101 and hides SI101 under unit scope.
        Livewire::test(ListCourses::class)
            ->assertCanSeeTableRecords([$ifCourse])
            ->assertCanNotSeeTableRecords([$siCourse]);

        // CourseClass model query respects unit scope isolation.
        $this->assertTrue(CourseClass::query()->whereKey($ifClass->id)->exists());
        $this->assertFalse(CourseClass::query()->whereKey($siClass->id)->exists());

        // Lecturers model query respects unit scope isolation.
        $ifLecturer = Lecturer::query()->withoutUnitScope()->where('homebase_program_id', $ifProgram->id)->firstOrFail();
        $siLecturer = Lecturer::query()->withoutUnitScope()->where('homebase_program_id', $siProgram->id)->firstOrFail();

        $this->assertTrue(Lecturer::query()->whereKey($ifLecturer->id)->exists());
        $this->assertFalse(Lecturer::query()->whereKey($siLecturer->id)->exists());
    }

    public function test_admin_lecturer_and_student_stage_4_pages_render_cleanly(): void
    {
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        Livewire::test(ListCourses::class)->assertOk();
        Livewire::test(ListEmployees::class)->assertOk();
        Livewire::test(ManageClassrooms::class)->assertOk();
        Livewire::test(ListLectureClasses::class)->assertOk();
        Livewire::test(SemesterStatusPage::class)->assertOk();
        Livewire::test(ListFinalTheses::class)->assertOk();
        Livewire::test(ListYudisiumEligibilities::class)->assertOk();
        Livewire::test(ListQuestionnaireQuestions::class)->assertOk();
        Livewire::test(ManageAppSettings::class)->assertOk();

        // Active lecturer pages inside unified SIM Akademik (/academic).
        $lecturer = Lecturer::query()->withoutUnitScope()->firstOrFail();
        $this->actingAs($lecturer->user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        Livewire::test(LecturerConsultations::class)->assertOk();
        Livewire::test(GradeAssignments::class)->assertOk();

        // Student portal pages.
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();

        $studentUser = User::factory()->create(['username' => '2026IF5001']);
        $studentUser->assignRole(UserRole::Student->value);

        Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => '2026IF5001',
            'full_name' => 'Portal Render Student',
            'status' => StudentStatus::Active,
        ]);

        $this->actingAs($studentUser);
        Filament::setCurrentPanel(Filament::getPanel('student'));

        Livewire::test(StudentStudyPlanPage::class)->assertOk();
        Livewire::test(StudentScheduleAttendancePage::class)->assertOk();
        Livewire::test(StudentCourseEvaluationPage::class)->assertOk();
        Livewire::test(StudentGradeReportPage::class)->assertOk();
        Livewire::test(StudentTranscriptPage::class)->assertOk();
    }

    public function test_no_blade_templates_contain_php_directive_blocks(): void
    {
        $bladeFiles = File::allFiles(resource_path('views'));

        foreach ($bladeFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $contents = File::get($file->getPathname());
            $this->assertStringNotContainsString(
                '@php',
                $contents,
                sprintf('Forbidden @php directive found in Blade file: %s', $file->getRelativePathname()),
            );
        }
    }
}
