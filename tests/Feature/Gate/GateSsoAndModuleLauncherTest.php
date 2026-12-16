<?php

namespace Tests\Feature\Gate;

use App\Enums\UserRole;
use App\Filament\Gate\Pages\Auth\GateLogin;
use App\Models\Gate\UserUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Gate\ModuleLauncherService;
use Database\Seeders\RoleAndPermissionSeeder;
use DOMDocument;
use DOMXPath;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Feature tests for Stage 7A native Filament Gate SSO Login, centralized redirects,
 * role- and scope-filtered Module Launcher, Switch Module action, and logout flow.
 */
class GateSsoAndModuleLauncherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function protectedPanelPathsProvider(): array
    {
        return [
            'admin' => ['/admin'],
            'academic' => ['/academic'],
            'finance' => ['/finance'],
            'spmb' => ['/spmb'],
            'bridgefeeder' => ['/bridgefeeder'],
            'student' => ['/student'],
            'gate' => ['/gate'],
        ];
    }

    #[DataProvider('protectedPanelPathsProvider')]
    public function test_unauthenticated_visit_to_any_panel_redirects_to_gate_login(string $path): void
    {
        $this->get($path)
            ->assertRedirect(url('/gate/login'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function legacyLoginPathsProvider(): array
    {
        return [
            'central_login' => ['/login'],
            'admin_login' => ['/admin/login'],
            'academic_login' => ['/academic/login'],
            'finance_login' => ['/finance/login'],
            'lecturer_login' => ['/lecturer/login'],
            'student_login' => ['/student/login'],
            'spmb_login' => ['/spmb/login'],
            'bridgefeeder_login' => ['/bridgefeeder/login'],
            'admission_login' => ['/admission/login'],
        ];
    }

    #[DataProvider('legacyLoginPathsProvider')]
    public function test_login_alias_and_legacy_panel_login_urls_redirect_to_gate_login(string $path): void
    {
        $this->get($path)
            ->assertRedirect('/gate/login');
    }

    public function test_named_login_route_resolves_and_redirects_to_gate_login(): void
    {
        $this->assertSame(url('/login'), route('login'));

        $this->get(route('login'))
            ->assertRedirect('/gate/login');
    }

    public function test_user_can_authenticate_via_email_on_gate_login_and_land_on_gate_launcher(): void
    {
        $faculty = Faculty::query()->create([
            'code' => 'FTI',
            'name' => 'Faculty of Industrial Technology',
        ]);

        $studyProgram = StudyProgram::query()->create([
            'faculty_id' => $faculty->id,
            'code' => 'IF',
            'name' => 'Informatics',
            'degree_level' => 'S1',
        ]);

        AcademicPeriod::query()->create([
            'code' => '20261',
            'name' => '2026/2027 Odd',
            'academic_year' => '2026/2027',
            'semester_type' => 1,
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Academic Operator',
            'username' => 'acad_if',
            'email' => 'acad.if@siakad.test',
            'password' => Hash::make('secret123'),
            'locale' => 'en',
            'is_active' => true,
        ]);
        $user->assignRole([UserRole::AcademicAdmin->value, UserRole::Lecturer->value]);

        UserUnitScope::query()->create([
            'user_id' => $user->id,
            'study_program_id' => $studyProgram->id,
        ]);

        Filament::setCurrentPanel(Filament::getPanel('gate'));

        $this->get('/gate/login')->assertOk();

        Livewire::test(GateLogin::class)
            ->fillForm([
                'login' => 'acad.if@siakad.test',
                'password' => 'secret123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(url('/gate'));

        $this->assertAuthenticatedAs($user);

        $response = $this->get('/gate');
        $response->assertOk();
        $response->assertSee('Academic Operator');
        $response->assertSee('IF — Informatics');
        $response->assertSee('2026/2027 Odd');
        $response->assertSee(url('/academic'));
        $response->assertDontSee(url('/student'));
        $response->assertDontSee(url('/spmb'));
        $response->assertDontSee(url('/finance'));
    }

    public function test_student_can_authenticate_via_username_or_nim_and_see_only_student_module(): void
    {
        $studentUser = User::factory()->create([
            'name' => 'Alya Putri',
            'username' => '2026010001',
            'email' => 'alya@student.siakad.test',
            'password' => Hash::make('20050101'),
            'locale' => 'id',
            'is_active' => true,
        ]);
        $studentUser->assignRole(UserRole::Student->value);

        Filament::setCurrentPanel(Filament::getPanel('gate'));

        Livewire::test(GateLogin::class)
            ->fillForm([
                'login' => '2026010001',
                'password' => '20050101',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(url('/gate'));

        $this->assertAuthenticatedAs($studentUser);

        $modules = app(ModuleLauncherService::class)->getModulesForUser($studentUser);
        $this->assertSame(['student'], array_column($modules, 'key'));

        $response = $this->get('/gate');
        $response->assertOk();
        $response->assertSee('Alya Putri');
        $response->assertSee(url('/student'));
        $response->assertDontSee(url('/academic'));
        $response->assertDontSee(url('/finance'));
        $response->assertDontSee(url('/spmb'));
    }

    public function test_super_admin_sees_all_back_office_modules_and_full_access_badge(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();

        $modules = app(ModuleLauncherService::class)->getModulesForUser($superAdmin);
        $this->assertSame(
            ['gate_admin', 'academic', 'finance', 'spmb', 'bridgefeeder'],
            array_column($modules, 'key'),
        );

        $response = $this->actingAs($superAdmin)->get('/gate');
        $response->assertOk();
        $response->assertDontSee(__('gate.launcher.switch_module'));
        $this->assertArrayNotHasKey('switchModule', Filament::getUserMenuItems());
        $response->assertSee(url('/admin'));
        $response->assertSee(url('/academic'));
        $response->assertSee(url('/finance'));
        $response->assertSee(url('/spmb'));
        $response->assertSee(url('/bridgefeeder'));
    }

    public function test_gate_login_rejects_invalid_credentials_and_inactive_users(): void
    {
        $inactiveUser = User::factory()->create([
            'username' => 'inactive_user',
            'email' => 'inactive@siakad.test',
            'password' => Hash::make('password'),
            'is_active' => false,
        ]);
        $inactiveUser->assignRole(UserRole::Student->value);

        Filament::setCurrentPanel(Filament::getPanel('gate'));

        Livewire::test(GateLogin::class)
            ->fillForm([
                'login' => 'inactive_user',
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['login']);

        $this->assertGuest();

        Livewire::test(GateLogin::class)
            ->fillForm([
                'login' => 'superadmin@siakad.test',
                'password' => 'wrong-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['login']);

        $this->assertGuest();
    }

    public function test_user_without_application_role_cannot_access_gate_panel(): void
    {
        $rolelessUser = User::factory()->create(['is_active' => true]);

        $this->assertFalse($rolelessUser->canAccessPanel(Filament::getPanel('gate')));

        $this->actingAs($rolelessUser)
            ->get('/gate')
            ->assertForbidden();
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function switchModulePanelProvider(): iterable
    {
        $roles = [
            'admin' => UserRole::SuperAdmin,
            'academic' => UserRole::Lecturer,
            'finance' => UserRole::FinanceAdmin,
            'spmb' => UserRole::AdmissionAdmin,
            'bridgefeeder' => UserRole::AcademicAdmin,
        ];

        foreach ($roles as $panel => $role) {
            foreach (['id', 'en'] as $locale) {
                yield "{$panel}-{$locale}" => ["/{$panel}", $role->value, $locale];
            }
        }
    }

    #[DataProvider('switchModulePanelProvider')]
    public function test_switch_module_links_to_gate_above_logout_in_the_user_menu(
        string $panelPath,
        string $role,
        string $locale,
    ): void {
        $user = User::factory()->create(['locale' => $locale, 'is_active' => true]);
        $user->assignRole($role);

        $response = $this->actingAs($user)->get($panelPath)->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $gateUrl = url('/gate');
        $logoutUrl = url("{$panelPath}/logout");
        $menu = "//*[contains(@class, 'fi-user-menu')]//*[contains(@class, 'fi-dropdown-panel')]";
        $link = "a[@href='{$gateUrl}']";
        $this->assertCount(1, $xpath->query("//{$link}"));
        $this->assertSame(
            __('gate.launcher.switch_module', [], $locale),
            $xpath->evaluate("normalize-space({$menu}//{$link})"),
        );
        $this->assertCount(1, $xpath->query("{$menu}//form[@action='{$logoutUrl}'][preceding::{$link}]"));
        $this->assertSame('heroicon-o-squares-2x2', Filament::getUserMenuItems()['switchModule']->getIcon());
    }

    public function test_student_keeps_the_topbar_link_to_gate(): void
    {
        $student = User::factory()->create(['locale' => 'en', 'is_active' => true]);
        $student->assignRole(UserRole::Student->value);

        $this->actingAs($student)->get('/student')
            ->assertOk()
            ->assertSee(url('/gate'))
            ->assertSee(__('gate.launcher.switch_module', [], 'en'));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function panelLogoutEndpointsProvider(): array
    {
        return [
            'gate' => ['/gate/logout', UserRole::SuperAdmin->value],
            'admin' => ['/admin/logout', UserRole::SuperAdmin->value],
            'academic' => ['/academic/logout', UserRole::Lecturer->value],
            'finance' => ['/finance/logout', UserRole::FinanceAdmin->value],
            'spmb' => ['/spmb/logout', UserRole::AdmissionAdmin->value],
            'bridgefeeder' => ['/bridgefeeder/logout', UserRole::AcademicAdmin->value],
            'student' => ['/student/logout', UserRole::Student->value],
        ];
    }

    #[DataProvider('panelLogoutEndpointsProvider')]
    public function test_logging_out_from_any_panel_redirects_cleanly_to_gate_login(
        string $logoutPath,
        string $role,
    ): void {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->post($logoutPath)
            ->assertRedirect(url('/gate/login'));

        $this->assertGuest();
    }
}
