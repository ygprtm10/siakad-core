<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\CourseReportPage;
use App\Models\Academic\Course;
use App\Models\User;
use App\Services\Academic\CourseReportService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CourseCatalogSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CourseReportSmokeTest extends TestCase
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
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_course_report_admin',
                'email' => 'test_course_report_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_catalog_filters_print_formats_and_access(): void
    {
        $report = app(CourseReportService::class);
        $defaults = $report->filters([]);
        $this->assertSame('html', $defaults['format']);
        $this->assertTrue($defaults['use_kop']);
        $course = Course::whereNotNull('coordinator_id')->firstOrFail();
        $filters = [
            'curriculum_year' => $course->curriculum_year,
            'coordinator_id' => $course->coordinator_id,
            'course_type_id' => $course->course_type_id,
            'unit' => $defaults['unit'],
            'format' => 'html',
            'use_kop' => 0,
        ];
        $page = Livewire::test(CourseReportPage::class)->assertOk()->fillForm($filters);
        $this->assertSame(__('academic.nav_groups.laporan'), $page->instance()->getBreadcrumbs()[0]);
        $page->call('openInNewTab')->assertDispatched('open-report-tab');
        $page->call('showReport')->assertRedirect();
        $url = fn ($params) => route('academic.reports.courses', $params);
        $this->get($url($filters))->assertOk()->assertSee($course->name)
            ->assertDontSee('class="kop-table"', false);
        $this->get($url([]))->assertOk()->assertSee('class="kop-table"', false);
        $this->get($url(['format' => 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $excel = $this->get($url(['format' => 'xlsx']))->assertOk();
        $this->assertStringStartsWith('PK', $excel->streamedContent());
        $this->get($url(['unit' => 'bad-key']))->assertStatus(422);
        $this->get($url(['format' => 'invalid']))->assertStatus(422);
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole(UserRole::FacultyAdmin->value);
        $this->actingAs($staff);
        $unit = 'study_program:'.$course->study_program_id;
        $this->get($url(['unit' => $unit]))->assertStatus(422);
        $this->get($url(['curriculum_year' => $course->curriculum_year]))
            ->assertOk()->assertDontSee($course->name)->assertSee(__('academic.curriculum_management.course_report.empty'));
        $staff->unitScopes()->create(['study_program_id' => $course->study_program_id]);
        $this->get($url(['unit' => $unit, 'curriculum_year' => $course->curriculum_year]))
            ->assertOk()->assertSee($course->name);
        $this->actingAs(User::factory()->create(['is_active' => true]));
        $this->get($url([]))->assertForbidden();
    }
}
