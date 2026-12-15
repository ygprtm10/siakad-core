<?php

namespace Tests\Feature\Gate;

use App\Enums\AdminLevel;
use App\Enums\UserRole;
use App\Filament\Admin\Pages\RoleAccessMatrixPage;
use App\Filament\Admin\Resources\RoleResource;
use App\Filament\Admin\Resources\RoleResource\Pages\ManageRoles;
use App\Filament\Resources\Academic\Courses\CourseResource;
use App\Models\Gate\Role;
use App\Models\Gate\RoleMenuPermission;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class AdminRoleAndAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_role_seeder_populates_sevima_metadata_idempotently(): void
    {
        // Re-running the seeder must stay completely idempotent.
        $this->seed(RoleAndPermissionSeeder::class);

        $expected = [
            UserRole::SuperAdmin->value => ['admpt', 'Admin Perguruan Tinggi', AdminLevel::AppAdmin, true, true],
            UserRole::AcademicAdmin->value => ['admak', 'Admin Akademik', AdminLevel::AppAdmin, true, true],
            UserRole::FacultyAdmin->value => ['adfak', 'Admin Fakultas / Prodi', AdminLevel::UserAdmin, true, true],
            UserRole::FinanceAdmin->value => ['adkeu', 'Admin Keuangan Akademik', AdminLevel::AppAdmin, true, true],
            UserRole::AdmissionAdmin->value => ['adpmb', 'Admin PMB', AdminLevel::AppAdmin, true, true],
            UserRole::Lecturer->value => ['dosen', 'Dosen', AdminLevel::NonAdmin, true, true],
            UserRole::Student->value => ['mhs', 'Mahasiswa', AdminLevel::NonAdmin, true, true],
        ];

        foreach ($expected as $name => [$code, $displayName, $adminLevel, $liveChat, $isSystem]) {
            $role = Role::query()->where('name', $name)->firstOrFail();

            $this->assertSame($code, $role->code);
            $this->assertSame($displayName, $role->display_name);
            $this->assertSame($adminLevel, $role->admin_level);
            $this->assertSame($liveChat, $role->has_live_chat);
            $this->assertSame($isSystem, $role->is_system);
        }
    }

    public function test_admin_roles_resource_supports_modal_crud_and_protects_system_roles(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin/roles')
            ->assertOk()
            ->assertSee('Daftar Role (Peran/Kelompok)')
            ->assertSee('Admin Perguruan Tinggi')
            ->assertSee('admpt');

        $systemSuperAdminRole = Role::query()->where('name', UserRole::SuperAdmin->value)->firstOrFail();
        $systemAcademicRole = Role::query()->where('name', UserRole::AcademicAdmin->value)->firstOrFail();

        // Protected system roles cannot be deleted via policy, resource, or table action.
        $this->assertFalse(RoleResource::canDelete($systemSuperAdminRole));
        $this->assertFalse(RoleResource::canDelete($systemAcademicRole));
        $this->assertFalse($superAdmin->can('delete', $systemSuperAdminRole));
        $this->assertFalse($superAdmin->can('delete', $systemAcademicRole));

        Livewire::test(ManageRoles::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$systemSuperAdminRole, $systemAcademicRole])
            ->assertTableActionHidden('delete', $systemSuperAdminRole)
            ->assertTableActionHidden('delete', $systemAcademicRole)
            ->callAction('create', data: [
                'code' => 'adpro',
                'display_name' => 'Admin Prodi Informatika',
                'admin_level' => AdminLevel::UserAdmin->value,
                'has_live_chat' => true,
            ])
            ->assertHasNoActionErrors();

        $created = Role::query()->where('code', 'adpro')->firstOrFail();
        $this->assertSame('adpro', $created->name);
        $this->assertSame('web', $created->guard_name);
        $this->assertSame('Admin Prodi Informatika', $created->display_name);
        $this->assertSame(AdminLevel::UserAdmin, $created->admin_level);
        $this->assertTrue($created->has_live_chat);
        $this->assertFalse($created->is_system);

        // Duplicate code is rejected by validation.
        Livewire::test(ManageRoles::class)
            ->callAction('create', data: [
                'code' => 'adpro',
                'display_name' => 'Duplicate Code Role',
                'admin_level' => AdminLevel::NonAdmin->value,
                'has_live_chat' => false,
            ])
            ->assertHasActionErrors(['code']);

        // Edit custom role via modal.
        Livewire::test(ManageRoles::class)
            ->assertTableActionVisible('delete', $created)
            ->callTableAction('edit', $created, data: [
                'code' => 'adpro_ti',
                'display_name' => 'Admin Prodi TI',
                'admin_level' => AdminLevel::EdlinkAdmin->value,
                'has_live_chat' => false,
            ])
            ->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('adpro_ti', $created->code);
        $this->assertSame('Admin Prodi TI', $created->display_name);
        $this->assertSame(AdminLevel::EdlinkAdmin, $created->admin_level);
        $this->assertFalse($created->has_live_chat);

        // Delete non-system custom role succeeds.
        Livewire::test(ManageRoles::class)
            ->callTableAction('delete', $created);

        $this->assertDatabaseMissing('roles', ['id' => $created->id]);
    }

    public function test_role_access_matrix_page_discovers_menus_per_application_and_syncs_permissions(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin/set-akses')
            ->assertOk()
            ->assertSee('Hak Akses')
            ->assertSee('Administrasi Aplikasi')
            ->assertSee('Simpan');

        // Verify RoleMenuAccessService discovers menus across all 9 configured applications.
        $service = app(RoleMenuAccessService::class);
        foreach (array_keys($service->getApplicationOptions()) as $panelKey) {
            $discovered = $service->discoverPanelMenus($panelKey);
            $this->assertNotEmpty($discovered, "Expected discovered menu items for application [{$panelKey}].");
            $this->assertTrue(
                collect($discovered)->contains(static fn (array $row): bool => $row['is_group_header'] === true),
                "Expected at least one group header row for application [{$panelKey}].",
            );
            $this->assertTrue(
                collect($discovered)->contains(static fn (array $row): bool => $row['is_group_header'] === false),
                "Expected at least one menu item row for application [{$panelKey}].",
            );
        }

        // Create a dedicated custom role and an operator user to verify immediate Filament authorization sync.
        $customRole = Role::query()->create([
            'code' => 'opak',
            'name' => 'opak',
            'display_name' => 'Operator Akademik Junior',
            'admin_level' => AdminLevel::UserAdmin->value,
            'has_live_chat' => true,
            'is_system' => false,
            'guard_name' => 'web',
        ]);

        // Give the role an unrelated finance panel permission that must be preserved when saving the academic panel.
        $customRole->givePermissionTo('ViewAny:Invoice');

        $operator = User::factory()->create(['is_active' => true]);
        $operator->assignRole($customRole);

        // Before saving academic matrix, operator cannot view or create academic courses.
        $this->actingAs($operator->fresh());
        Filament::setCurrentPanel(Filament::getPanel('academic'));
        $this->assertFalse(CourseResource::canViewAny());
        $this->assertFalse(CourseResource::canCreate());

        // Switch back to Super Admin on /admin/set-akses and configure SIM Akademik for customRole.
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $component = Livewire::test(RoleAccessMatrixPage::class)
            ->assertOk()
            ->set('filters.panel_id', 'academic')
            ->set('filters.role_id', $customRole->id)
            ->call('loadMatrix');

        /** @var list<array<string, mixed>> $rows */
        $rows = $component->get('matrixRows');
        $courseRowIndex = null;
        $courseMenuKey = null;
        $groupRowIndex = null;
        $groupMenuKey = null;

        foreach ($rows as $idx => $row) {
            if (($row['is_group_header'] ?? false) === true && $groupRowIndex === null) {
                $groupRowIndex = $idx;
                $groupMenuKey = (string) $row['menu_key'];
            }

            if (($row['is_group_header'] ?? false) === false && str_ends_with((string) $row['menu_key'], 'courses')) {
                $courseRowIndex = $idx;
                $courseMenuKey = (string) $row['menu_key'];
            }
        }

        $this->assertNotNull($groupRowIndex);
        $this->assertNotNull($courseRowIndex);
        $this->assertNotNull($courseMenuKey);

        // Verify toggleRow and toggleColumn helpers work cleanly before setting exact test flags.
        $component
            ->call('toggleRow', $courseRowIndex)
            ->assertSet("matrixRows.{$courseRowIndex}.row_all", true)
            ->assertSet("matrixRows.{$courseRowIndex}.can_read", true)
            ->call('toggleRow', $courseRowIndex)
            ->assertSet("matrixRows.{$courseRowIndex}.row_all", false)
            ->call('toggleColumn', 'can_validate')
            ->assertSet('columnToggles.can_validate', true)
            ->call('toggleColumn', 'can_validate')
            ->assertSet('columnToggles.can_validate', false)
            ->set("matrixRows.{$groupRowIndex}.show_in_menu", true)
            ->set("matrixRows.{$courseRowIndex}.can_read", true)
            ->set("matrixRows.{$courseRowIndex}.can_insert", true)
            ->set("matrixRows.{$courseRowIndex}.can_update", false)
            ->set("matrixRows.{$courseRowIndex}.can_delete", false)
            ->set("matrixRows.{$courseRowIndex}.can_validate", true)
            ->set("matrixRows.{$courseRowIndex}.can_other", true)
            ->call('savePermissions')
            ->assertNotified();

        // Verify role_menu_permissions rows were persisted cleanly.
        $savedGroup = RoleMenuPermission::query()
            ->where('role_id', $customRole->id)
            ->where('panel_id', 'academic')
            ->where('menu_key', $groupMenuKey)
            ->firstOrFail();
        $this->assertTrue($savedGroup->is_group_header);
        $this->assertTrue($savedGroup->show_in_menu);

        $savedCourse = RoleMenuPermission::query()
            ->where('role_id', $customRole->id)
            ->where('panel_id', 'academic')
            ->where('menu_key', $courseMenuKey)
            ->firstOrFail();
        $this->assertFalse($savedCourse->is_group_header);
        $this->assertTrue($savedCourse->show_in_menu);
        $this->assertTrue($savedCourse->can_read);
        $this->assertTrue($savedCourse->can_insert);
        $this->assertFalse($savedCourse->can_update);
        $this->assertFalse($savedCourse->can_delete);
        $this->assertTrue($savedCourse->can_validate);
        $this->assertTrue($savedCourse->can_other);

        // Verify Spatie matrix permissions & Shield policy permissions were synced immediately.
        $freshRole = $customRole->fresh();
        $this->assertTrue($freshRole->hasPermissionTo("academic.{$courseMenuKey}.read"));
        $this->assertTrue($freshRole->hasPermissionTo("academic.{$courseMenuKey}.insert"));
        $this->assertTrue($freshRole->hasPermissionTo("academic.{$courseMenuKey}.validate"));
        $this->assertTrue($freshRole->hasPermissionTo("academic.{$courseMenuKey}.other"));
        $this->assertFalse($freshRole->hasPermissionTo("academic.{$courseMenuKey}.update"));
        $this->assertFalse($freshRole->hasPermissionTo("academic.{$courseMenuKey}.delete"));

        // Unrelated panel permission was preserved.
        $this->assertTrue($freshRole->hasPermissionTo('ViewAny:Invoice'));

        // Filament resource authorization immediately reflects the saved matrix.
        $this->actingAs($operator->fresh());
        Filament::setCurrentPanel(Filament::getPanel('academic'));
        $this->assertTrue(CourseResource::canViewAny());
        $this->assertTrue(CourseResource::canCreate());

        // Revoking can_read & can_insert updates role_menu_permissions and revokes Spatie/Filament access.
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(RoleAccessMatrixPage::class)
            ->set('filters.panel_id', 'academic')
            ->set('filters.role_id', $customRole->id)
            ->call('loadMatrix')
            ->set("matrixRows.{$courseRowIndex}.can_read", false)
            ->set("matrixRows.{$courseRowIndex}.can_insert", false)
            ->call('savePermissions')
            ->assertNotified();

        $this->actingAs($operator->fresh());
        Filament::setCurrentPanel(Filament::getPanel('academic'));
        $this->assertFalse(CourseResource::canViewAny());
        $this->assertFalse(CourseResource::canCreate());
        $this->assertFalse($operator->fresh()->can("academic.{$courseMenuKey}.read"));
    }

    public function test_zero_php_directives_exist_across_all_blade_views(): void
    {
        $bladeFiles = File::allFiles(resource_path('views'));

        $this->assertNotEmpty($bladeFiles);

        foreach ($bladeFiles as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '/@php\b/i',
                File::get($file->getPathname()),
                sprintf('Found forbidden @php directive in Blade view: %s', $file->getRelativePathname()),
            );
        }
    }
}
