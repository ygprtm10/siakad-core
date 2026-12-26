<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\Employees\Pages\ManageEmployeeTeachingSchedule;
use App\Filament\Academic\Resources\Employees\Pages\ManageEmployeeWeeklySchedule;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureSession;
use App\Models\Academic\TeachingSchedule;
use App\Models\User;
use App\Services\Academic\EmployeeScheduleService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CourseCatalogSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\LectureClassSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SpmbReferenceSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeScheduleDetailsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            UniversityProfileSeeder::class,
            CurriculumYearSeeder::class,
            AcademicSeeder::class,
            CourseCatalogSeeder::class,
            SpmbReferenceSeeder::class,
            LectureClassSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_schedules_admin',
                'email' => 'test_schedules_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_schedule_links_require_unique_authorized_class_and_session_matches(): void
    {
        $class = LectureClass::query()->has('lecturers')->firstOrFail();
        $employee = $class->lecturers()->firstOrFail()->employee_id;
        $time = ['start_time' => '09:00', 'end_time' => '10:30'];
        $common = ['employee_id' => $employee, 'ref_academic_period_id' => $class->ref_academic_period_id];
        $schedule = TeachingSchedule::create($common + $time + [
            'study_program_id' => $class->study_program_id,
            'course_code' => $class->course->code,
            'course_name' => $class->course->name,
            'class_name' => $class->name,
            'day_of_week' => 1,
        ]);
        $date = now()->startOfWeek()->toDateString();
        $session = $class->sessions()->create($time + ['session_date' => $date, 'session_number' => 1]);
        $weekly = LectureSession::create($common + [
            'teaching_schedule_id' => $schedule->id, 'session_date' => $date,
            'start_time' => '09:00:00', 'end_time' => '10:30:00',
        ]);
        $service = app(EmployeeScheduleService::class);
        $this->assertTrue($class->is($service->matchingClass($schedule)));
        $this->assertTrue($session->is($service->matchingSession($weekly)));
        $record = ['record' => $employee];
        $classUrl = LectureClassResource::getUrl('view', ['record' => $class], panel: 'academic');
        $sessionUrl = LectureClassResource::getUrl('view-schedule', ['record' => $class, 'session' => $session->id], panel: 'academic');
        Livewire::test(ManageEmployeeTeachingSchedule::class, $record)
            ->filterTable('ref_academic_period_id', $class->ref_academic_period_id)
            ->callTableAction('view', $schedule)->assertRedirect($classUrl);
        Livewire::test(ManageEmployeeWeeklySchedule::class, $record)
            ->callTableAction('view', $weekly)->assertRedirect($sessionUrl);
        $this->get($classUrl)->assertOk();
        $this->get($sessionUrl)->assertOk();
        $class->sessions()->create($time + ['session_date' => $date, 'session_number' => 2]);
        $this->assertNull($service->matchingSession($weekly));
        $modal = Livewire::test(ManageEmployeeWeeklySchedule::class, $record)
            ->mountTableAction('view', $weekly)->assertSet('mountedActions.0.context.recordKey', (string) $weekly->id)->assertNoRedirect();
        $this->assertSame(__('academic.employees.schedule.unlinked'), $modal->instance()->getMountedAction()->getModalDescription());
        $schedule->update(['class_name' => 'Unknown']);
        $this->assertNull($service->matchingClass($schedule));
        $modal = Livewire::test(ManageEmployeeTeachingSchedule::class, $record)
            ->filterTable('ref_academic_period_id', $class->ref_academic_period_id)
            ->mountTableAction('view', $schedule)->assertSet('mountedActions.0.context.recordKey', (string) $schedule->id)->assertNoRedirect();
        $this->assertSame(__('academic.employees.schedule.unlinked'), $modal->instance()->getMountedAction()->getModalDescription());
        $schedule->class_name = $class->name;
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole(UserRole::FacultyAdmin->value);
        $this->actingAs($staff);
        $this->assertNull($service->matchingClass($schedule));
    }
}
