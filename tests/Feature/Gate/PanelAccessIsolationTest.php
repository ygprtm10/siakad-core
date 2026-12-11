<?php

namespace Tests\Feature\Gate;

use App\Enums\UserRole;
use App\Models\User;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelAccessIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    /**
     * @return array<string, array{0: string, 1: array<string, bool>}>
     */
    public static function rolePanelMatrixProvider(): array
    {
        return [
            'super_admin' => [
                UserRole::SuperAdmin->value,
                ['gate' => true, 'admin' => true, 'lecturer' => false, 'student' => false, 'admission' => false],
            ],
            'academic_admin' => [
                UserRole::AcademicAdmin->value,
                ['gate' => true, 'admin' => true, 'lecturer' => false, 'student' => false, 'admission' => false],
            ],
            'admission_admin' => [
                UserRole::AdmissionAdmin->value,
                ['gate' => true, 'admin' => true, 'lecturer' => false, 'student' => false, 'admission' => false],
            ],
            'finance_admin' => [
                UserRole::FinanceAdmin->value,
                ['gate' => true, 'admin' => true, 'lecturer' => false, 'student' => false, 'admission' => false],
            ],
            'lecturer' => [
                UserRole::Lecturer->value,
                ['gate' => true, 'admin' => false, 'lecturer' => true, 'student' => false, 'admission' => false],
            ],
            'student' => [
                UserRole::Student->value,
                ['gate' => true, 'admin' => false, 'lecturer' => false, 'student' => true, 'admission' => false],
            ],
            'applicant' => [
                UserRole::Applicant->value,
                ['gate' => true, 'admin' => false, 'lecturer' => false, 'student' => false, 'admission' => true],
            ],
        ];
    }

    /**
     * @param  array<string, bool>  $expectedAccess
     */
    #[DataProvider('rolePanelMatrixProvider')]
    public function test_each_role_is_isolated_to_its_designated_filament_panels(
        string $role,
        array $expectedAccess,
    ): void {
        $user = User::factory()->create();
        $user->assignRole($role);

        foreach ($expectedAccess as $panelId => $shouldAccess) {
            $panel = Filament::getPanel($panelId);

            $this->assertSame(
                $shouldAccess,
                $user->canAccessPanel($panel),
                sprintf('Role [%s] panel [%s] access mismatch.', $role, $panelId),
            );

            $response = $this->actingAs($user)->get('/'.$panelId);

            if ($shouldAccess) {
                $response->assertOk();
            } else {
                $response->assertForbidden();
            }
        }
    }

    public function test_multi_role_user_can_access_all_panels_matching_assigned_roles(): void
    {
        $user = User::factory()->create();
        $user->assignRole([UserRole::AcademicAdmin->value, UserRole::Lecturer->value]);

        $this->actingAs($user)->get('/admin')->assertOk();
        $this->actingAs($user)->get('/lecturer')->assertOk();
        $this->actingAs($user)->get('/student')->assertForbidden();
        $this->actingAs($user)->get('/admission')->assertForbidden();
    }

    public function test_inactive_user_cannot_access_any_panel(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $user->assignRole(UserRole::SuperAdmin->value);

        foreach (['gate', 'admin', 'lecturer', 'student', 'admission'] as $panelId) {
            $this->assertFalse($user->canAccessPanel(Filament::getPanel($panelId)));
            $this->actingAs($user)->get('/'.$panelId)->assertForbidden();
        }
    }

    public function test_bilingual_language_switch_supports_id_and_en_and_persists_user_locale(): void
    {
        $switch = LanguageSwitch::make();
        $this->assertSame(['id', 'en'], $switch->getLocales());

        $user = User::factory()->create(['locale' => 'id']);
        $user->assignRole(UserRole::SuperAdmin->value);

        $this->actingAs($user);

        LanguageSwitch::switchLocale('en');
        $this->assertSame('en', $user->fresh()->locale);
        $this->assertSame('Users', __('gate.users.navigation_label', [], 'en'));

        LanguageSwitch::switchLocale('id');
        $this->assertSame('id', $user->fresh()->locale);
        $this->assertSame('Pengguna', __('gate.users.navigation_label', [], 'id'));
    }
}
