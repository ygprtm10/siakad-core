<?php

namespace Tests\Feature\Academic;

use App\Enums\CourseType;
use App\Enums\DayOfWeek;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\AcademicAdvisoryPage;
use App\Filament\Academic\Pages\BulkAttendanceBapPage;
use App\Filament\Academic\Pages\ClassGridGradingPage;
use App\Filament\Academic\Pages\ThesisSupervisionPage;
use App\Filament\Academic\Resources\Classrooms\ClassroomResource;
use App\Filament\Academic\Resources\Classrooms\Pages\ManageClassrooms;
use App\Filament\Pages\Settings\ManageAcademicSettings;
use App\Filament\Resources\Academic\CourseClasses\Pages\ListCourseClasses;
use App\Filament\Resources\Academic\Courses\Pages\ListCourses;
use App\Filament\Resources\Academic\CreditRules\Pages\ListCreditRules;
use App\Filament\Resources\Academic\EvaluationQuestions\Pages\ListEvaluationQuestions;
use App\Filament\Resources\Academic\GradeScales\Pages\ListGradeScales;
use App\Filament\Resources\Academic\Lecturers\Pages\ListLecturers;
use App\Filament\Resources\Academic\StudentActivities\Pages\ListStudentActivities;
use App\Filament\Resources\Academic\StudyPlans\Pages\ListStudyPlans;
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
use App\Models\Reference\RefClassroom;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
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

        // Courses list shows IF101 and hides SI101.
        Livewire::test(ListCourses::class)
            ->assertCanSeeTableRecords([$ifCourse])
            ->assertCanNotSeeTableRecords([$siCourse]);

        // Course classes list shows IF class and hides SI class.
        Livewire::test(ListCourseClasses::class)
            ->assertCanSeeTableRecords([$ifClass])
            ->assertCanNotSeeTableRecords([$siClass]);

        // Lecturers list shows IF homebase lecturer and hides SI homebase lecturer.
        $ifLecturer = Lecturer::query()->withoutUnitScope()->where('homebase_program_id', $ifProgram->id)->firstOrFail();
        $siLecturer = Lecturer::query()->withoutUnitScope()->where('homebase_program_id', $siProgram->id)->firstOrFail();

        Livewire::test(ListLecturers::class)
            ->assertCanSeeTableRecords([$ifLecturer])
            ->assertCanNotSeeTableRecords([$siLecturer]);
    }

    public function test_admin_lecturer_and_student_stage_4_pages_render_cleanly(): void
    {
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        Livewire::test(ListCourses::class)->assertOk();
        Livewire::test(ListLecturers::class)->assertOk();
        Livewire::test(ManageClassrooms::class)->assertOk();
        Livewire::test(ListGradeScales::class)->assertOk();
        Livewire::test(ListCreditRules::class)->assertOk();
        Livewire::test(ListCourseClasses::class)->assertOk();
        Livewire::test(ListStudyPlans::class)->assertOk();
        Livewire::test(ListStudentActivities::class)->assertOk();
        Livewire::test(ListEvaluationQuestions::class)->assertOk();
        Livewire::test(ManageAcademicSettings::class)->assertOk();

        // Lecturer task custom pages inside unified SIM Akademik (/academic).
        $lecturer = Lecturer::query()->withoutUnitScope()->firstOrFail();
        $this->actingAs($lecturer->user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        Livewire::test(AcademicAdvisoryPage::class)->assertOk();
        Livewire::test(BulkAttendanceBapPage::class)->assertOk();
        Livewire::test(ClassGridGradingPage::class)->assertOk();
        Livewire::test(ThesisSupervisionPage::class)->assertOk();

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

    public function test_legacy_room_resource_and_table_are_removed_and_course_classes_reference_ref_classrooms(): void
    {
        app()->setLocale('id');

        $this->assertFalse(Schema::hasTable('academic_rooms'));
        $this->assertTrue(Schema::hasTable('ref_classrooms'));
        $this->assertTrue(Schema::hasColumn('academic_course_classes', 'ref_classroom_id'));
        $this->assertFalse(Schema::hasColumn('academic_course_classes', 'room_id'));

        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        $this->actingAs($superAdmin);

        $academicPanel = Filament::getPanel('academic');
        Filament::setCurrentPanel($academicPanel);

        $registeredResources = $academicPanel->getResources();
        $this->assertContains(ClassroomResource::class, $registeredResources);
        $this->assertNotContains('App\\Filament\\Resources\\Academic\\Rooms\\RoomResource', $registeredResources);

        foreach ($registeredResources as $resourceClass) {
            $this->assertNotSame('Master Referensi', $resourceClass::getNavigationGroup(), "Legacy group remained on {$resourceClass}");
            $this->assertNotSame('Pengaturan Sistem', $resourceClass::getNavigationGroup(), "Legacy settings group remained on {$resourceClass}");
        }

        foreach ($academicPanel->getPages() as $pageClass) {
            $this->assertNotSame('Master Referensi', $pageClass::getNavigationGroup(), "Legacy group remained on {$pageClass}");
            $this->assertNotSame('Pengaturan Sistem', $pageClass::getNavigationGroup(), "Legacy settings group remained on {$pageClass}");
        }

        $this->get('/academic/academic/rooms')->assertNotFound();
        $this->get('/academic/ms-ruang')->assertOk();

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $course = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $classroom = RefClassroom::query()->where('code', 'R101')->firstOrFail();

        $courseClass = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $program->id,
            'course_id' => $course->id,
            'ref_classroom_id' => $classroom->id,
            'name' => 'Z',
            'capacity' => 35,
            'day_of_week' => DayOfWeek::Wednesday,
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'is_active' => true,
        ]);

        $this->assertTrue($courseClass->classroom()->is($classroom));
        $this->assertSame('R101', $courseClass->fresh()->classroom?->code);
        $this->assertTrue($classroom->courseClasses()->whereKey($courseClass->id)->exists());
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
