<?php

namespace Tests\Feature\Stage7C;

use App\Filament\Academic\Resources\Courses\Pages\ListCourses;

use App\Enums\AttendanceStatus;
use App\Enums\CourseType;
use App\Enums\DayOfWeek;
use App\Enums\FeeBlockingStage;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\RegionLevel;
use App\Enums\StudentStatus;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\AcademicAdvisoryPage;
use App\Filament\Academic\Pages\BulkAttendanceBapPage;
use App\Filament\Academic\Pages\ClassGridGradingPage;
use App\Filament\Finance\Pages\AcademicBlockingMonitorPage;
use App\Filament\Spmbfront\Pages\Auth\SpmbfrontLogin;
use App\Filament\Student\Pages\StudentBillingPage;
use App\Filament\Student\Pages\StudentDashboardPage;
use App\Filament\Student\Pages\StudentGradeReportPage;
use App\Filament\Student\Pages\StudentStudyPlanPage;
use App\Livewire\Pmb\ApplicantInvoicePage;
use App\Livewire\Pmb\FaqPage;
use App\Livewire\Pmb\NewsPage;
use App\Livewire\Pmb\PromoPage;
use App\Livewire\Pmb\RegistrationWizard;
use App\Livewire\Pmb\TracksDirectory;
use App\Mail\ApplicantCredentialsMail;
use App\Models\Academic\Attendance;
use App\Models\Academic\ClassLecturer;
use App\Models\Academic\ClassMeeting;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Gate\UserUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Finance\MidtransSnapService;
use App\Settings\AcademicSettings;
use App\Settings\FinanceSettings;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Comprehensive Stage 7C Feature & Livewire verification suite covering:
 * - Public registration wizard email uniqueness, ID Pendaftar + ddmmyyyy PIN, ApplicantCredentialsMail, and /pmb/invoice/{registration_number}
 * - /spmbfront/login unpaid form-fee block, paid/waived login success, /spmbfront Applicant Journey, and logout redirect to /spmbfront/login
 * - Role isolation across all 7 panels & Unit Scope filtering in /academic (including faculty_admin)
 * - Slim /admin panel excluding operational Academic, Finance, Admission, and Feeder resources/pages
 * - /academic Lecturer Task Custom Pages (Grid Grading, Bulk Attendance/BAP, Academic Advisory)
 * - /student Custom Pages (Dashboard, Interactive KRS, KHS + Inline EDOM unlock, Billing)
 * - Zero @php directives across all Blade views including email templates.
 */
class SevimaModularPanelsAndCustomPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_sevima_public_pmb_routes_render_200_with_native_filament_assets_and_interactive_filters(): void
    {
        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $scholarshipTrack = AdmissionTrack::query()->where('code', 'SCHOLARSHIP')->firstOrFail();

        $routes = [
            '/pmb',
            '/pmb/programs',
            '/pmb/programs/'.$informatics->slug,
            '/pmb/tracks',
            '/pmb/tracks/'.$scholarshipTrack->getKey(),
            '/pmb/tracks/'.$scholarshipTrack->getKey().'/interest',
            '/pmb/promo',
            '/pmb/faq',
            '/pmb/news',
            '/pmb/register?track='.$scholarshipTrack->getKey().'&program='.$informatics->getKey(),
        ];

        foreach ($routes as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $response->assertSee('fi-body', false);
            $response->assertSee('css/filament/filament/app.css', false);
            $response->assertSee('fi-btn', false);
            $response->assertDontSee('bg-gradient-', false);
        }

        // Verify /pmb/register redirects to /pmb/tracks when track query param is omitted.
        $this->get('/pmb/register')
            ->assertRedirect(route('pmb.tracks'));

        // Verify 4-column filter bar + Apply on /pmb/tracks.
        $tracksComponent = Livewire::test(TracksDirectory::class)
            ->set('filterDegree', 'RPL')
            ->set('filterStatus', 'open')
            ->call('applyFilters')
            ->assertSee('RPL & Credit Transfer Track')
            ->assertDontSee('Wave 1 — Postgraduate 2026/2027');

        $this->assertCount(1, $tracksComponent->get('offerings'));
        $this->assertSame('RPL_TRANSFER', $tracksComponent->get('offerings')[0]['track_code']);

        // Verify Promo category filter tabs on /pmb/promo.
        Livewire::test(PromoPage::class)
            ->call('selectCategory', 'kipk')
            ->assertSee('KIP-Kuliah Track')
            ->assertDontSee('RPL & Credit Transfer Track');

        // Verify searchable FAQ accordion on /pmb/faq.
        Livewire::test(FaqPage::class)
            ->set('search', 'ddmmyyyy')
            ->assertSee('ddmmyyyy');

        // Verify News category tabs on /pmb/news.
        Livewire::test(NewsPage::class)
            ->call('selectCategory', 'scholarship')
            ->assertSee('KIP-Kuliah');
    }

    public function test_registration_wizard_enforces_unique_email_sends_credentials_mail_and_renders_invoice_page(): void
    {
        Mail::fake();

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();

        // Duplicate email must be rejected by structured registration form validation.
        User::factory()->create(['email' => 'taken.applicant@example.test']);

        Livewire::withQueryParams([
            'track' => $regularTrack->getKey(),
            'program' => $program->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Duplicate Email Applicant')
            ->set('gender', Gender::Female->value)
            ->set('nationalIdNumber', '3171011205070011')
            ->set('email', 'taken.applicant@example.test')
            ->set('phone', '081200009999')
            ->set('dateOfBirth', '2007-08-15')
            ->set('birthPlace', 'Jakarta')
            ->set('nationality', 'Indonesia')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 1 Jakarta')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', '2026')
            ->call('submit')
            ->assertHasErrors(['email']);

        Mail::assertNothingSent();

        // Valid unique email creates applicant with username=registration_number, password=ddmmyyyy, emails credentials, and redirects to invoice.
        $component = Livewire::withQueryParams([
            'track' => $regularTrack->getKey(),
            'program' => $program->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Nadia Kusuma')
            ->set('gender', Gender::Female->value)
            ->set('nationalIdNumber', '3171011508070012')
            ->set('email', 'nadia.kusuma@example.test')
            ->set('phone', '081234560012')
            ->set('dateOfBirth', '2007-08-15')
            ->set('birthPlace', 'Surabaya')
            ->set('nationality', 'Indonesia')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 5 Surabaya')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', '2026')
            ->call('submit')
            ->assertHasNoErrors();

        $user = User::query()->where('email', 'nadia.kusuma@example.test')->firstOrFail();
        $applicant = Applicant::query()->where('user_id', $user->getKey())->firstOrFail();
        $invoice = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->firstOrFail();

        $this->assertSame($applicant->registration_number, $user->username);
        $this->assertTrue(Hash::check('15082007', $user->password));
        $this->assertTrue($user->hasRole(UserRole::Applicant->value));

        $invoiceUrl = route('pmb.invoice', ['registrationNumber' => $applicant->registration_number]);
        $component->assertRedirect($invoiceUrl);

        Mail::assertSent(ApplicantCredentialsMail::class, static function (ApplicantCredentialsMail $mail) use ($applicant, $invoice, $invoiceUrl): bool {
            $rendered = $mail->render();

            return $mail->hasTo('nadia.kusuma@example.test')
                && $mail->registrationNumber === $applicant->registration_number
                && $mail->initialPin === '15082007'
                && str_contains($rendered, $applicant->registration_number)
                && str_contains($rendered, '15082007')
                && str_contains($rendered, $invoice->invoice_number)
                && str_contains($rendered, $invoiceUrl)
                && str_contains($rendered, url('/spmbfront/login'));
        });

        // Public invoice page renders credentials, email notice, invoice breakdown, and /spmbfront/login link.
        $this->get($invoiceUrl)
            ->assertOk()
            ->assertSee($applicant->registration_number)
            ->assertSee('15082007')
            ->assertSee('nadia.kusuma@example.test')
            ->assertSee($invoice->invoice_number)
            ->assertSee(url('/spmbfront/login'));

        Livewire::test(ApplicantInvoicePage::class, ['registrationNumber' => $applicant->registration_number])
            ->assertOk()
            ->assertSee($applicant->registration_number);
    }

    public function test_spmbfront_login_blocks_unpaid_form_fee_allows_paid_or_waived_and_logout_returns_to_spmbfront_login(): void
    {
        Mail::fake();

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();

        // Register regular track applicant (form fee starts unpaid).
        Livewire::withQueryParams([
            'track' => $regularTrack->getKey(),
            'program' => $program->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Rafi Hidayat')
            ->set('gender', Gender::Male->value)
            ->set('nationalIdNumber', '3171012004070022')
            ->set('email', 'rafi.hidayat@example.test')
            ->set('phone', '081234560022')
            ->set('dateOfBirth', '2007-04-20')
            ->set('birthPlace', 'Jakarta')
            ->set('nationality', 'Indonesia')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 1 Jakarta')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', '2026')
            ->call('submit')
            ->assertHasNoErrors();

        $applicant = Applicant::query()->where('email', 'rafi.hidayat@example.test')->firstOrFail();
        $invoice = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->firstOrFail();

        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);

        // Unauthenticated visit to /spmbfront redirects to /spmbfront/login (NOT /gate/login).
        $this->get('/spmbfront')->assertRedirect(url('/spmbfront/login'));

        Filament::setCurrentPanel(Filament::getPanel('spmbfront'));

        // Login MUST be blocked while form fee is unpaid, exposing the link back to /pmb/invoice/{registration_number}.
        Livewire::test(SpmbfrontLogin::class)
            ->fillForm([
                'registration_number' => $applicant->registration_number,
                'password' => '20042007',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['registration_number'])
            ->assertSet('unpaidInvoiceUrl', route('pmb.invoice', ['registrationNumber' => $applicant->registration_number]));

        $this->assertGuest();

        // Mark form invoice Paid -> login succeeds and lands on /spmbfront.
        $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();

        Livewire::test(SpmbfrontLogin::class)
            ->fillForm([
                'registration_number' => $applicant->registration_number,
                'password' => '20042007',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(url('/spmbfront'));

        $this->assertAuthenticatedAs($applicant->user);
        $this->get('/spmbfront')->assertOk()->assertSee($applicant->registration_number);

        // Applicant cannot access /gate or /spmb back-office.
        $this->get('/gate')->assertForbidden();
        $this->get('/spmb')->assertForbidden();
        $this->get('/admission')->assertRedirect('/spmb');

        // Logout from /spmbfront redirects back to /spmbfront/login.
        $this->post('/spmbfront/logout')
            ->assertRedirect(url('/spmbfront/login'));
        $this->assertGuest();

        // Waived form invoice (KIP-K) can log in immediately without payment.
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->firstOrFail();
        Livewire::withQueryParams([
            'track' => $kipkTrack->getKey(),
            'program' => $program->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Salsa KIPK')
            ->set('gender', Gender::Female->value)
            ->set('nationalIdNumber', '3171010509080033')
            ->set('email', 'salsa.kipk@example.test')
            ->set('phone', '081234560033')
            ->set('dateOfBirth', '2008-09-05')
            ->set('birthPlace', 'Semarang')
            ->set('nationality', 'Indonesia')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'MA')
            ->set('schoolNpsnName', 'MAN 1 Semarang')
            ->set('schoolMajor', 'IPS')
            ->set('graduationYear', '2026')
            ->call('submit')
            ->assertHasNoErrors();

        $kipkApplicant = Applicant::query()->where('email', 'salsa.kipk@example.test')->firstOrFail();
        Filament::setCurrentPanel(Filament::getPanel('spmbfront'));

        Livewire::test(SpmbfrontLogin::class)
            ->fillForm([
                'registration_number' => $kipkApplicant->registration_number,
                'password' => '05092008',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(url('/spmbfront'));

        $this->assertAuthenticatedAs($kipkApplicant->user);
    }

    public function test_admin_panel_contains_only_governance_and_reference_resources_and_excludes_operational_modules(): void
    {
        $adminPanel = Filament::getPanel('admin');
        $resources = $adminPanel->getResources();
        $pages = $adminPanel->getPages();

        foreach ($resources as $resourceClass) {
            $this->assertStringNotContainsString('App\\Filament\\Resources\\Academic\\', $resourceClass);
            $this->assertStringNotContainsString('App\\Filament\\Resources\\Finance\\', $resourceClass);
            $this->assertStringNotContainsString('App\\Filament\\Resources\\Admission\\', $resourceClass);
            $this->assertStringNotContainsString('App\\Filament\\Resources\\Feeder\\', $resourceClass);
        }

        foreach ($pages as $pageClass) {
            $this->assertStringNotContainsString('FeederBridgePage', $pageClass);
            $this->assertStringNotContainsString('ManageAcademicSettings', $pageClass);
        }

        // Verify /admin dashboard renders governance & login statistics cleanly for super_admin.
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk();

        // Verify /finance blocking monitor renders cleanly for finance_admin.
        $financeAdmin = User::factory()->create(['is_active' => true]);
        $financeAdmin->assignRole(UserRole::FinanceAdmin->value);
        $this->actingAs($financeAdmin);
        Filament::setCurrentPanel(Filament::getPanel('finance'));
        Livewire::test(AcademicBlockingMonitorPage::class)->assertOk();
    }

    public function test_faculty_admin_unit_scope_filtering_inside_unified_academic_panel(): void
    {
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $period = AcademicPeriod::query()->active()->firstOrFail();

        $ifCourse = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $siCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $siProgram->id,
            'code' => 'SI201',
            'name' => 'Business Analysis',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'course_type' => CourseType::Mandatory,
            'is_active' => true,
        ]);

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

        $facultyAdmin = User::factory()->create(['is_active' => true]);
        $facultyAdmin->assignRole(UserRole::FacultyAdmin->value);
        UserUnitScope::query()->create([
            'user_id' => $facultyAdmin->id,
            'study_program_id' => $ifProgram->id,
        ]);

        $this->actingAs($facultyAdmin);
        $this->get('/academic')->assertOk();
        $this->get('/admin')->assertForbidden();

        Filament::setCurrentPanel(Filament::getPanel('academic'));

        Livewire::test(ListCourses::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$ifCourse])
            ->assertCanNotSeeTableRecords([$siCourse]);

        $this->assertTrue(CourseClass::query()->whereKey($ifClass->id)->exists());
        $this->assertFalse(CourseClass::query()->whereKey($siClass->id)->exists());
    }

    public function test_academic_lecturer_custom_pages_grid_grading_bulk_attendance_and_advising_work_end_to_end(): void
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();
        $course = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $lecturer = Lecturer::query()->withoutUnitScope()->firstOrFail();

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

        ClassLecturer::query()->create([
            'course_class_id' => $courseClass->id,
            'lecturer_id' => $lecturer->id,
            'is_primary' => true,
            'credit_allocation' => 3.00,
            'planned_meetings' => 16,
            'actual_meetings' => 0,
        ]);

        // Enrolled student with Approved KRS for Grading & Bulk Attendance.
        $studentUser = User::factory()->create(['username' => '2026IF7001', 'is_active' => true]);
        $studentUser->assignRole(UserRole::Student->value);
        $student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'advisor_lecturer_id' => $lecturer->id,
            'nim' => '2026IF7001',
            'full_name' => 'Bima Sakti',
            'status' => StudentStatus::Active,
        ]);

        $approvedPlan = StudyPlan::query()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'max_credits_allowed' => 24,
            'total_credits' => 3,
            'status' => StudyPlanStatus::Approved,
            'approved_by' => $lecturer->user_id,
            'approved_at' => now(),
        ]);

        $planItem = StudyPlanItem::query()->create([
            'study_plan_id' => $approvedPlan->id,
            'course_class_id' => $courseClass->id,
            'course_id' => $course->id,
            'credits' => 3,
        ]);

        // Second advisee with Submitted KRS for Perwalian (Approve / Reject).
        $adviseeUser = User::factory()->create(['username' => '2026IF7002', 'is_active' => true]);
        $adviseeUser->assignRole(UserRole::Student->value);
        $advisee = Student::query()->withoutUnitScope()->create([
            'user_id' => $adviseeUser->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'advisor_lecturer_id' => $lecturer->id,
            'nim' => '2026IF7002',
            'full_name' => 'Clara Wijaya',
            'status' => StudentStatus::Active,
        ]);

        $submittedPlan = StudyPlan::query()->create([
            'student_id' => $advisee->id,
            'academic_period_id' => $period->id,
            'max_credits_allowed' => 20,
            'total_credits' => 3,
            'status' => StudyPlanStatus::Submitted,
            'submitted_at' => now(),
        ]);

        StudyPlanItem::query()->create([
            'study_plan_id' => $submittedPlan->id,
            'course_class_id' => $courseClass->id,
            'course_id' => $course->id,
            'credits' => 3,
        ]);

        $otherClass = $courseClass->replicate();
        $otherClass->name = 'Unassigned section';
        $otherClass->save();
        $admin = User::where('username', 'superadmin')->firstOrFail();
        $this->actingAs($admin)->get('/academic')->assertOk()
            ->assertDontSee('class="campus lecturer"', false);

        $this->flushSession();
        $this->actingAs($lecturer->user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $this->get('/academic')->assertOk()
            ->assertSee(__('lecturer_home.heading'))->assertSee($course->name)
            ->assertSee(url('/gate'))->assertDontSee('Unassigned section')
            ->assertSee('?class='.$courseClass->id)->assertSee('08:00');
        $field = Livewire::withQueryParams(['service' => 'activities'])->test(\App\Filament\Academic\Dashboard::class)
            ->set('activity', ['student_id' => $student->id, 'kind' => 'KKN', 'title' => 'Community workshop',
                'location' => 'Village', 'starts_on' => '2026-10-01', 'ends_on' => '2026-10-20'])
            ->call('addActivity')->assertHasNoErrors()->assertSee('Community workshop');
        $id = \Illuminate\Support\Facades\DB::table('student_field_activities')->where('student_id', $student->id)->value('id');
        $field->call('recordProgress', $id, 55, 'Field update')->assertSee('55%')->assertSee('Field update')
            ->call('recordProgress', $id, 105, 'Invalid')->assertHasErrors('progress');
        $activity = \App\Models\Reference\RefAcademicActivity::firstOrCreate(['code' => 'EV101'], ['name' => 'Workshop', 'background_color' => '#007467']);
        $event = \App\Models\Reference\RefAcademicCalendar::create([
            'ref_academic_period_id' => $period->id, 'ref_academic_activity_id' => $activity->id,
            'start_date' => '2026-09-30', 'end_date' => '2026-10-02', 'description' => 'October workshop 101',
        ]);
        $calendarUrl = '/academic?service=calendar&period='.$period->id.'&month=2026-10';
        $this->get($calendarUrl)->assertOk()->assertSee('October workshop 101')->assertSee('#event-'.$event->id);
        $event->update(['is_active' => false]);
        $this->get($calendarUrl)->assertOk()->assertDontSee('October workshop 101')->assertDontSee('#event-'.$event->id);
        $this->get('/academic?classes=1')->assertOk()
            ->assertSee(__('lecturer_home.list'))->assertSee('?section='.$courseClass->id)
            ->assertDontSee('Unassigned section');
        $this->get('/academic?section='.$courseClass->id)->assertOk()
            ->assertSee(__('lecturer_home.overview'))->assertSee($course->name)
            ->assertSee($student->full_name)->assertDontSee($advisee->full_name)
            ->assertSee('?class='.$courseClass->id);
        $this->get('/academic?section='.$otherClass->id)->assertNotFound();
        $question = \App\Models\Academic\EvaluationQuestion::create([
            'code' => 'EDTEST', 'question_id_text' => 'Evaluasi 101', 'question_en_text' => 'Evaluation 101', 'sort_order' => 1,
        ]);
        $response = $courseClass->evaluationResponses()->create([
            'academic_period_id' => $period->id, 'student_id' => $student->id, 'lecturer_id' => $lecturer->id,
            'answers' => [$question->id => 4], 'average_score' => 4, 'submitted_at' => now(), 'comment' => 'Private response',
        ]);
        $this->get('/academic?section='.$courseClass->id)->assertOk()->assertSee('4.00 / 5')
            ->assertSee($question->getLocalizedText())->assertDontSee('Private response')
            ->assertSee(__('lecturer_home.comments_suppressed'));
        $response->update(['lecturer_id' => null]);
        $this->get('/academic?section='.$courseClass->id)->assertDontSee('4.00 / 5');
        $printUrl = route('academic.lecturer.rps.print', $courseClass->id);
        $type = \App\Models\Reference\RefMeetingType::firstOrCreate(['code' => 'K'], ['name' => 'Kuliah', 'short_name' => 'K']);
        $course->learningPlans()->updateOrCreate(['session_number' => 1], [
            'meeting_type_id' => $type->id,
            'material_id' => '<p>Session material 101</p>',
            'assessment_indicator' => 'Session indicator 101',
        ]);
        $course->rps()->updateOrCreate([], ['objectives' => '<p>Learning target 101</p>', 'compiled_date' => today()]);
        $this->get('/academic?section='.$courseClass->id)->assertOk()
            ->assertSee('Learning target 101')->assertSee($printUrl)
            ->assertSee('Session material 101')->assertSee('Session indicator 101');
        $this->get($printUrl)->assertOk()->assertSee('Learning target 101');
        $this->get(route('academic.lecturer.rps.print', $otherClass->id))->assertNotFound();
        $this->get('/academic?modules=1')->assertOk()->assertDontSee('class="campus lecturer"', false);
        Livewire::withQueryParams(['class' => $courseClass->id])->test(BulkAttendanceBapPage::class)
            ->assertSee('class="campus lecturer-workspace"', false)
            ->assertSet('selectedClassId', $courseClass->id);
        Livewire::withQueryParams(['class' => $courseClass->id])->test(ClassGridGradingPage::class)
            ->assertSee('class="campus lecturer-workspace"', false)
            ->assertSet('selectedClassId', $courseClass->id);

        foreach ([BulkAttendanceBapPage::class, ClassGridGradingPage::class] as $page) {
            Livewire::withQueryParams(['class' => $otherClass->id])->test($page)->assertSet('selectedClassId', null);
        }

        Livewire::test(ClassGridGradingPage::class)
            ->set('selectedClassId', $courseClass->id)
            ->set("gradeRows.{$planItem->id}.final_score", '101')
            ->call('finalizeGrades')
            ->assertHasErrors(["gradeRows.{$planItem->id}.final_score"]);
        $this->assertFalse($planItem->refresh()->is_grade_locked);

        $excel = app(\App\Services\Academic\CourseClassGradeWorkbook::class);
        $file = \Illuminate\Http\UploadedFile::fake()->create('scores.xlsx');
        $excel->write($courseClass, collect([$planItem]), $file->getRealPath());
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
        $sheet = $book->getActiveSheet();
        $this->assertSame($student->nim, $sheet->getCell('C2')->getValue());
        $sheet->setCellValue('E2', 88.5);
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book);
        $writer->save($file->getRealPath());
        $grid = Livewire::test(ClassGridGradingPage::class)->set('selectedClassId', $courseClass->id)
            ->call('downloadGrades')->assertFileDownloaded('grades-'.$courseClass->id.'.xlsx')
            ->set('workbook', $file)->call('previewGrades')->assertHasNoErrors()
            ->assertSet("gradeRows.{$planItem->id}.attendance_score", '88.5');
        $this->assertNull($planItem->refresh()->attendance_score);
        $sheet->setCellValue('A2', $otherClass->id);
        $writer->save($file->getRealPath());
        $grid->set('workbook', $file)->call('previewGrades')->assertHasErrors('workbook');
        $book->disconnectWorksheets();

        // 1. Class Grid Grading: live preview -> Save Draft -> Finalize Grades.
        Livewire::test(ClassGridGradingPage::class)
            ->assertOk()
            ->set('selectedClassId', $courseClass->id)
            ->set("gradeRows.{$planItem->id}.attendance_score", '100')
            ->set("gradeRows.{$planItem->id}.assignment_score", '90')
            ->set("gradeRows.{$planItem->id}.midterm_score", '85')
            ->set("gradeRows.{$planItem->id}.final_score", '90')
            ->call('saveDraftGrades')
            ->assertNotified();

        $planItem->refresh();
        $this->assertSame('A', $planItem->grade_letter);
        $this->assertFalse($planItem->is_grade_locked);

        Livewire::test(ClassGridGradingPage::class)
            ->set('selectedClassId', $courseClass->id)
            ->call('finalizeGrades')
            ->assertNotified();

        $this->assertTrue($planItem->refresh()->is_grade_locked);
        $this->get('/academic?service=grade_history&section='.$courseClass->id)->assertOk()
            ->assertSee($student->full_name)->assertSee(__('lecturer_home.grade_history'));
        $this->get('/academic?service=grade_history&section='.$otherClass->id)->assertNotFound();

        // 2. Bulk Attendance & BAP: Mark All Present + Save BAP Session.
        Livewire::test(BulkAttendanceBapPage::class)
            ->assertOk()
            ->set('selectedClassId', $courseClass->id)
            ->set('meetingDate', now()->toDateString())
            ->set('topic', 'Algorithms and Complexity Analysis')
            ->call('markAllPresent')
            ->call('saveMeetingAndAttendance')
            ->assertHasNoErrors()
            ->assertNotified();

        $meeting = ClassMeeting::query()->where('course_class_id', $courseClass->id)->firstOrFail();
        $this->assertSame('Algorithms and Complexity Analysis', $meeting->topic);
        $this->assertDatabaseHas('academic_attendances', [
            'class_meeting_id' => $meeting->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Present->value,
        ]);

        foreach (['attendance', 'grades'] as $report) {
            $this->get(route('academic.lecturer.report', [$otherClass->id, $report]))->assertNotFound();
            $this->get(route('academic.lecturer.report', [$courseClass->id, $report]))->assertOk()
                ->assertSee($student->nim)->assertDontSee($advisee->nim)
                ->assertSee($report === 'grades' ? '<td>A</td>' : '<td>1</td>', false);
        }

        $this->get(route('academic.lecturer.report', [$otherClass->id, 'students']))->assertNotFound();
        $this->get(route('academic.lecturer.report', [$courseClass->id, 'students']))->assertOk()
            ->assertSee($student->nim)->assertDontSee($advisee->nim);

        $this->get(route('academic.lecturer.report', [$otherClass->id, 'meetings']))->assertNotFound();
        $this->get(route('academic.lecturer.report', [$courseClass->id, 'meetings']))->assertOk()
            ->assertSee('Algorithms and Complexity Analysis');

        foreach (['students', 'attendance', 'grades', 'blocked', 'meetings'] as $report) {
            $this->get(route('academic.lecturer.report', [$otherClass->id, $report, 'format' => 'xlsx']))->assertNotFound();
            $this->get(route('academic.lecturer.report', [$courseClass->id, $report, 'format' => 'xlsx']))
                ->assertOk()->assertDownload("lecturer-{$courseClass->id}-{$report}.xlsx");
        }
        $this->get(route('academic.lecturer.report', [$courseClass->id, 'students', 'format' => 'pdf']))
            ->assertOk()->assertDownload("lecturer-{$courseClass->id}-students.pdf");
        $this->get(route('academic.lecturer.report', [$courseClass->id, 'students', 'format' => 'invalid']))->assertUnprocessable();

        $blockedUrl = route('academic.lecturer.report', [$courseClass->id, 'blocked']);
        $this->get(route('academic.lecturer.report', [$otherClass->id, 'blocked']))->assertNotFound();
        $this->get($blockedUrl)->assertOk()->assertSee(__('lecturer_home.all_clear'))->assertDontSee($student->nim);
        $finance = app(FinanceSettings::class);
        $finance->block_exam_on_unpaid_invoice = true;
        $finance->save();
        $invoice = Invoice::create([
            'invoice_number' => 'INV-EXAM-PRIVATE', 'academic_period_id' => $period->id,
            'fee_type_id' => FeeType::where('code', 'UKT')->firstOrFail()->id,
            'blocking_stage' => FeeBlockingStage::FinalExam, 'student_id' => $student->id,
            'gross_amount' => 7654321, 'discount_amount' => 0, 'net_amount' => 7654321,
            'admin_fee' => 0, 'total_payable' => 7654321, 'due_date' => today(), 'status' => InvoiceStatus::Unpaid,
        ]);
        $this->get($blockedUrl)->assertOk()->assertSee($student->nim)->assertSee(__('lecturer_home.card_hold'))
            ->assertDontSee('INV-EXAM-PRIVATE')->assertDontSee('7654321')->assertDontSee('7.654.321');
        $invoice->update(['status' => InvoiceStatus::Paid]);
        $this->get($blockedUrl)->assertOk()->assertDontSee($student->nim);
        $editor = Livewire::test(BulkAttendanceBapPage::class)
            ->set('selectedClassId', $courseClass->id)
            ->call('selectMeeting', $meeting->id)
            ->assertSet("attendanceStatuses.{$student->id}", AttendanceStatus::Present->value)
            ->set('topic', 'Revised topic')
            ->set("attendanceStatuses.{$advisee->id}", AttendanceStatus::Absent->value)
            ->call('saveMeetingAndAttendance')->assertHasErrors('attendanceStatuses');
        $this->assertSame('Algorithms and Complexity Analysis', $meeting->refresh()->topic);
        $this->assertFalse($meeting->attendances()->where('student_id', $advisee->id)->exists());

        $editor->set('attendanceStatuses', [$student->id => 'invalid'])
            ->call('saveMeetingAndAttendance')->assertHasErrors("attendanceStatuses.{$student->id}")
            ->set("attendanceStatuses.{$student->id}", AttendanceStatus::Absent->value)
            ->call('saveMeetingAndAttendance')->assertHasNoErrors()
            ->call('prepareNewMeeting')->assertSet('selectedMeetingId', null)
            ->call('selectMeeting', $meeting->id)->assertSet('topic', 'Revised topic')
            ->assertSet("attendanceStatuses.{$student->id}", AttendanceStatus::Absent->value);
        $this->get($blockedUrl)->assertOk()->assertSee($student->nim)->assertSee('0%')->assertDontSee($advisee->nim);

        // 3. Academic Advisory (Perwalian): open review & approve submitted KRS.
        Livewire::test(AcademicAdvisoryPage::class)
            ->assertOk()
            ->assertSee('class="campus lecturer-workspace"', false)
            ->set('search', 'Clara')->assertDontSee('Bima Sakti')
            ->assertSee('Clara Wijaya')
            ->call('openReview', $submittedPlan->id)
            ->assertSee('IF101')
            ->call('approveStudyPlan', $submittedPlan->id)
            ->assertNotified();

        $this->assertSame(StudyPlanStatus::Approved, $submittedPlan->refresh()->status);
        $this->get('/academic')->assertOk()->assertDontSee(__('lecturer_home.pending_advising'));
    }

    public function test_student_custom_pages_dashboard_krs_khs_inline_edom_and_billing_work_end_to_end(): void
    {
        $period = AcademicPeriod::query()->active()->firstOrFail();
        $period->forceFill([
            'study_plan_start_at' => now()->subDays(5),
            'study_plan_end_at' => now()->addDays(15),
        ])->save();

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->firstOrFail();
        $course = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail();
        $lecturer = Lecturer::query()->withoutUnitScope()->firstOrFail();
        $uktFeeType = FeeType::query()->where('code', 'UKT')->firstOrFail();

        $academicSettings = app(AcademicSettings::class);
        $academicSettings->require_evaluation_for_grade_report = true;
        $academicSettings->save();

        $financeSettings = app(FinanceSettings::class);
        $financeSettings->block_study_plan_on_unpaid_invoice = true;
        $financeSettings->save();

        $integrationSettings = app(IntegrationSettings::class);
        $integrationSettings->midtrans_environment = 'sandbox';
        $integrationSettings->midtrans_server_key = 'SB-Mid-server-Stage7CTestKey';
        $integrationSettings->save();

        $this->app->bind(MidtransSnapService::class, static function (): MidtransSnapService {
            return new class(app(FinanceSettings::class), app(IntegrationSettings::class), app(\App\Services\Admission\ReregistrationService::class)) extends MidtransSnapService
            {
                public function createSnapTransaction(Invoice $invoice, ?callable $snapTokenResolver = null, string $orderPrefix = 'FIN', ?string $paymentChannel = null): \App\Models\Finance\Payment
                {
                    return parent::createSnapTransaction(
                        $invoice,
                        $snapTokenResolver ?? static fn (array $payload): string => 'snap-token-7c-001',
                        $orderPrefix,
                        $paymentChannel,
                    );
                }
            };
        });

        $courseClass = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $program->id,
            'course_id' => $course->id,
            'name' => 'B',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Wednesday,
            'start_time' => '09:00:00',
            'end_time' => '11:30:00',
            'is_active' => true,
        ]);

        ClassLecturer::query()->create([
            'course_class_id' => $courseClass->id,
            'lecturer_id' => $lecturer->id,
            'is_primary' => true,
            'credit_allocation' => 3.00,
            'planned_meetings' => 16,
            'actual_meetings' => 0,
        ]);

        $studentUser = User::factory()->create(['username' => '2026IF8001', 'locale' => 'en', 'is_active' => true]);
        $studentUser->assignRole(UserRole::Student->value);
        $student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'advisor_lecturer_id' => $lecturer->id,
            'nim' => '2026IF8001',
            'full_name' => 'Darmawan Putra',
            'status' => StudentStatus::Active,
        ]);

        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-7C-STUDENT-001',
            'academic_period_id' => $period->id,
            'fee_type_id' => $uktFeeType->id,
            'blocking_stage' => FeeBlockingStage::StudyPlan,
            'student_id' => $student->id,
            'gross_amount' => 3500000.00,
            'discount_amount' => 0.00,
            'net_amount' => 3500000.00,
            'admin_fee' => 0.00,
            'total_payable' => 3500000.00,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => InvoiceStatus::Unpaid,
        ]);

        $this->actingAs($studentUser);
        app()->setLocale('en');
        Filament::setCurrentPanel(Filament::getPanel('student'));

        // 1. Student Dashboard shows blocked badge & shortcuts.
        Livewire::test(StudentDashboardPage::class)
            ->assertOk()
            ->assertSee('Darmawan Putra')
            ->assertSee('Blocked');

        // 2. Student Billing Page renders invoice card and generates Midtrans Snap token.
        Livewire::test(StudentBillingPage::class)
            ->assertOk()
            ->assertSee('INV-7C-STUDENT-001')
            ->set('statusFilter', 'paid')->assertDontSee('INV-7C-STUDENT-001')
            ->set('statusFilter', 'unpaid')->assertSee('INV-7C-STUDENT-001')
            ->assertSee(__('student_home.bill_detail'))
            ->call('payInvoice', $invoice->id)
            ->assertNotified()
            ->assertSee('snap-token-7c-001');

        // 3. Interactive KRS Page shows blocking banner while unpaid.
        Livewire::test(StudentStudyPlanPage::class)
            ->assertOk()
            ->assertSee('Blocked');

        // Settle invoice -> student can add class and submit KRS.
        $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();

        Livewire::test(StudentStudyPlanPage::class)
            ->set('search', 'no-class-matches-this-query')
            ->assertSee(__('student_home.matches'))
            ->set('search', $courseClass->course->code)
            ->assertSee($courseClass->course->name)
            ->call('addClass', $courseClass->id)
            ->assertNotified()
            ->call('submitStudyPlan')
            ->assertNotified();

        $plan = StudyPlan::query()
            ->where('student_id', $student->id)
            ->where('academic_period_id', $period->id)
            ->firstOrFail();
        $this->assertSame(StudyPlanStatus::Submitted, $plan->status);

        // Approve KRS and assign grade -> KHS is initially locked pending inline EDOM.
        $plan->forceFill(['status' => StudyPlanStatus::Approved, 'approved_at' => now()])->save();
        $plan->items()->firstOrFail()->forceFill([
            'numeric_score' => 92.00,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passing' => true,
            'is_grade_locked' => true,
        ])->save();

        $questions = EvaluationQuestion::query()->activeOrdered()->get();
        $answersPayload = [];
        foreach ($questions as $question) {
            $answersPayload[$question->getKey()] = 5;
        }

        // 4. KHS & Inline EDOM Page: locked initially, submitting inline EDOM unlocks KHS immediately!
        Livewire::test(StudentGradeReportPage::class)
            ->assertOk()
            ->assertSee('KHS Locked Until EDOM Is Completed')
            ->set("edomAnswers.{$courseClass->id}", $answersPayload)
            ->set("edomComments.{$courseClass->id}", 'Very clear teaching!')
            ->call('submitInlineEdom', $courseClass->id)
            ->assertNotified()
            ->assertSee('Unlocked')
            ->assertSee('92.00')
            ->assertSee('4.00');

        Livewire::test(\App\Filament\Student\Pages\StudentTranscriptPage::class)
            ->assertOk()->assertSee($courseClass->course->name)
            ->assertSee('92.00')->assertSee('4.00')->assertSee(__('student_home.passed'));
    }

    public function test_zero_php_directives_exist_across_all_blade_views_including_emails(): void
    {
        $bladeFiles = File::allFiles(resource_path('views'));
        $offending = [];

        foreach ($bladeFiles as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            if (preg_match('/@php\b/i', File::get($file->getPathname())) === 1) {
                $offending[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offending, 'Forbidden @php directive found in: '.implode(', ', $offending));
    }
}
