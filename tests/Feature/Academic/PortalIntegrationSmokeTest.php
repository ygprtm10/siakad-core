<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\LecturerConsultations;
use App\Filament\Academic\Resources\AdvisorConsultations\AdvisorConsultationResource;
use App\Filament\Academic\Widgets\AnnouncementFeed;
use App\Filament\Student\Pages\StudentConsultations;
use App\Models\Academic\AdvisorConsultation;
use App\Models\Academic\Announcement;
use App\Models\Academic\Broadcast;
use App\Models\Academic\Lecturer;
use App\Models\Academic\LetterRequest;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\PortalBroadcastAndLetterRequestSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortalIntegrationSmokeTest extends TestCase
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
            StudentSeeder::class,
            PortalBroadcastAndLetterRequestSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_portal_admin',
                'email' => 'test_portal_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_mobile_student_home_has_services_and_module_switching(): void
    {
        $student = Student::firstOrFail();
        $this->actingAs($student->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));
        $home = $this->get('/student')->assertOk();
        $home
            ->assertSee($student->full_name)
            ->assertSee(url('/gate'))
            ->assertSee(url('/student/tugas-kuliah'))
            ->assertSee(__('student_home.today'))
            ->assertSee(__('student_home.due'));
    }

    public function test_portal_dashboards_details_and_private_advising(): void
    {
        $student = Student::firstOrFail();
        $lecturer = Lecturer::whereNotNull('user_id')->firstOrFail();
        $student->update(['advisor_lecturer_id' => $lecturer->id]);
        $broadcast = Broadcast::create(['title' => 'Test broadcast', 'created_by' => $this->admin->id, 'content' => '<p>Broadcast body</p>', 'recipient_roles' => ['student']]);
        $request = LetterRequest::firstOrFail();
        $this->get('/academic/list-broadcast/'.$broadcast->id)->assertOk()->assertSee($broadcast->title);
        $this->get('/academic/list-pengajuansurat/'.$request->id)->assertOk()->assertSee($request->applicant_name_display);

        foreach (['Campus update', 'Student notice', 'Priority news', 'Inactive notice', 'Future notice', 'Other unit'] as $i => $title) {
            $news = Announcement::create([
                'unit_type' => $i === 5 ? 'study_program' : 'university',
                'unit_id' => $i === 5 ? 999999 : 1,
                'title' => $title, 'content' => '<p>News item</p>',
                'is_active' => $i !== 3, 'is_priority' => $i === 2,
                'published_at' => $i === 4 ? now()->addDay() : now()->subMinutes($i),
            ]);
            $news->recipients()->create(['recipient_role' => $i === 0 ? 'admin' : 'student']);
        }
        $this->get('/academic')->assertOk()->assertSee('Campus update');
        $secondAdvisor = Lecturer::whereNotNull('user_id')->whereKeyNot($lecturer->id)->firstOrFail();
        Livewire::test(AnnouncementFeed::class)->assertSee('Campus update')->assertDontSee('Student notice');
        $this->flushSession();
        $this->actingAs($student->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));
        Livewire::test(AnnouncementFeed::class)->assertSeeInOrder(['Priority news', 'Student notice'])
            ->assertDontSee('Campus update')->assertDontSee('Inactive notice')->assertDontSee('Future notice')->assertDontSee('Other unit');
        $this->get('/student')->assertOk()->assertSee('Student notice');
        $this->get('/student/konsultasi-pa')->assertOk()->assertSee(__('academic.portal_details.new'));
        $studentPage = Livewire::test(StudentConsultations::class)
            ->fillForm(['topic' => 'Study choices', 'body' => 'Can I take calculus?'])
            ->call('sendMessage')->assertHasNoErrors()->assertSee('Can I take calculus?')->assertSeeHtml('bubble mine');
        $topic = AdvisorConsultation::where('topic', 'Study choices')->firstOrFail();
        $this->assertSame($lecturer->id, $topic->employee_id);
        $this->assertNotNull($topic->last_post_at);
        $studentPage->set('data.body', 'In semester two')->call('sendMessage')->assertHasNoErrors();
        $other = Student::withoutUnitScope()->whereKeyNot($student->id)->firstOrFail();
        $this->actingAs($other->user);
        Livewire::test(StudentConsultations::class)->assertDontSee('Study choices')->call('openTopic', $topic->id)->assertNotFound();
        $this->actingAs($secondAdvisor->user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
        Livewire::test(LecturerConsultations::class)->assertDontSee('Study choices')->call('openTopic', $topic->id)->assertNotFound();
        $this->actingAs($lecturer->user);
        Livewire::withQueryParams(['service' => 'eligibility'])->test(\App\Filament\Academic\Dashboard::class)->assertOk()->assertSee(__('lecturer_home.report_blocked'));
        Livewire::withQueryParams(['service' => 'proposals'])->test(\App\Filament\Academic\Dashboard::class)->assertOk()->assertSee(__('lecturer_home.proposals'));
        Livewire::withQueryParams(['service' => 'activities'])->test(\App\Filament\Academic\Dashboard::class)->assertOk()->assertSee(__('lecturer_home.search_activities'));

        Filament::setCurrentPanel(Filament::getPanel('academic'));
        $advisor = Livewire::test(LecturerConsultations::class)->assertSee('class="campus lecturer-workspace"', false)->call('openTopic', $topic->id)
            ->assertSee('In semester two')->set('data.body', 'Yes, you can.')->call('sendMessage')->assertHasNoErrors();
        $this->assertSame('in_progress', $topic->refresh()->status);
        $advisor->call('completeTopic')->assertSee(__('academic.portal_details.closed'));
        $this->assertSame('completed', $topic->refresh()->status);
        $this->assertSame(3, $topic->messages()->count());
        $this->actingAs($this->admin);
        $plan = StudyPlan::updateOrCreate(['student_id' => $student->id, 'academic_period_id' => $topic->ref_academic_period_id], ['status' => 'draft']);
        $read = fn () => AdvisorConsultationResource::getEloquentQuery()->findOrFail($topic->id)->approved_plan_id;
        $this->assertNull($read());
        $plan->update(['status' => 'approved']);
        $this->assertEquals($plan->id, $read());
        $this->actingAs($lecturer->user);
        Livewire::test(LecturerConsultations::class)->call('openTopic', $topic->id)
            ->assertSee(__('academic.consultations.columns.is_krs_approved'));
        $this->actingAs($this->admin);
        $plan->update(['status' => 'rejected']);
        $this->assertNull($read());
        $this->flushSession();
        $this->actingAs($student->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));
        Livewire::test(StudentConsultations::class)->call('openTopic', $topic->id)->assertSee('Yes, you can.')
            ->set('data.body', 'Late reply')->call('sendMessage')->assertHasErrors(['data.body']);
        $this->assertSame(3, $topic->messages()->count());
        $this->flushSession();
        $stranger = User::factory()->create(['is_active' => true]);
        $stranger->assignRole(UserRole::Lecturer->value);
        $this->actingAs($stranger);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
        $this->get('/academic/list-broadcast/'.$broadcast->id)->assertForbidden();
        $this->get('/academic/list-pengajuansurat/'.$request->id)->assertForbidden();
    }
}
