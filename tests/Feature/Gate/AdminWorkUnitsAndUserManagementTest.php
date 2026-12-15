<?php

namespace Tests\Feature\Gate;

use App\Enums\UserRole;
use App\Enums\WorkUnitLevel;
use App\Filament\Admin\Pages\AdminDashboard;
use App\Filament\Admin\Pages\AdminLoginAsPage;
use App\Filament\Admin\Pages\RoleAccessMatrixPage;
use App\Filament\Admin\Pages\UserReportPage;
use App\Filament\Admin\Resources\RoleResource;
use App\Filament\Resources\Gate\Users\Pages\CreateUser;
use App\Filament\Resources\Gate\Users\Pages\EditUser;
use App\Filament\Resources\Gate\Users\Pages\ListUsers;
use App\Filament\Resources\Gate\Users\Pages\ViewUser;
use App\Filament\Resources\Gate\Users\UserResource;
use App\Filament\Resources\Gate\WorkUnits\Pages\ListWorkUnits;
use App\Filament\Resources\Gate\WorkUnits\Pages\ViewWorkUnit;
use App\Filament\Resources\Gate\WorkUnits\WorkUnitResource;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefWorkUnit;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Gate\WorkUnitSyncService;
use App\Settings\CampusSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminWorkUnitsAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_panel_uses_single_row_top_navigation_and_pengguna_group_structure(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);

        $panel = Filament::getPanel('admin');
        Filament::setCurrentPanel($panel);

        $this->assertTrue($panel->hasTopNavigation());
        $this->assertNull(AdminDashboard::getNavigationIcon());

        $this->assertSame('Pengguna', WorkUnitResource::getNavigationGroup());
        $this->assertSame(1, WorkUnitResource::getNavigationSort());
        $this->assertSame('Unit Kerja', WorkUnitResource::getNavigationLabel());

        $this->assertSame('Pengguna', UserResource::getNavigationGroup());
        $this->assertSame(2, UserResource::getNavigationSort());
        $this->assertSame('User', UserResource::getNavigationLabel());

        $this->assertSame('Pengguna', RoleResource::getNavigationGroup());
        $this->assertSame(3, RoleResource::getNavigationSort());
        $this->assertSame('Role', RoleResource::getNavigationLabel());

        $this->assertSame('Pengguna', RoleAccessMatrixPage::getNavigationGroup());
        $this->assertSame(4, RoleAccessMatrixPage::getNavigationSort());
        $this->assertSame('Hak Akses', RoleAccessMatrixPage::getNavigationLabel());

        $this->assertSame('Laporan', UserReportPage::getNavigationGroup());
        $this->assertSame('Daftar User', UserReportPage::getNavigationLabel());
        $this->assertSame('repp-user', UserReportPage::getSlug());

        $this->assertNull(AdminLoginAsPage::getNavigationGroup());
        $this->assertNull(AdminLoginAsPage::getNavigationIcon());
        $this->assertSame(99, AdminLoginAsPage::getNavigationSort());
        $this->assertSame('Login As', AdminLoginAsPage::getNavigationLabel());
        $this->assertSame('set-loginas', AdminLoginAsPage::getSlug());

        $this->get('/admin')
            ->assertOk()
            ->assertSeeInOrder([
                'Dashboard',
                'Pengguna',
                'Log',
                'Pengaturan',
                'Laporan',
                'Login As',
            ]);
    }

    public function test_work_unit_sync_service_mirrors_hierarchy_and_reacts_to_faculty_and_program_events(): void
    {
        $campusSettings = app(CampusSettings::class);
        $campusSettings->institution_code = '111022';
        $campusSettings->institution_name = 'Universitas Nahdlatul Ulama Kalimantan Barat';
        $campusSettings->save();

        app(WorkUnitSyncService::class)->sync();

        $root = RefWorkUnit::query()->where('unit_level', WorkUnitLevel::University->value)->firstOrFail();
        $this->assertSame('111022', $root->code);
        $this->assertSame('Universitas Nahdlatul Ulama Kalimantan Barat', $root->name);
        $this->assertNull($root->parent_code);
        $this->assertStringStartsWith('▼ ', $root->tree_display_name);

        // Creating a new Faculty & StudyProgram automatically triggers WorkUnitSyncService.
        $newFaculty = Faculty::query()->create([
            'code' => 'D0',
            'name' => 'Fakultas Teknik',
            'short_name' => 'FT',
            'is_active' => true,
        ]);

        $facultyUnit = RefWorkUnit::query()->where('code', 'D0')->firstOrFail();
        $this->assertSame(WorkUnitLevel::Faculty, $facultyUnit->unit_level);
        $this->assertSame('111022', $facultyUnit->parent_code);
        $this->assertSame($newFaculty->id, $facultyUnit->ref_faculty_id);
        $this->assertStringContainsString('▼ Fakultas Teknik', $facultyUnit->tree_display_name);

        $newProgram = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $newFaculty->id,
            'code' => '57201',
            'name' => 'Sistem Informasi',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $programUnit = RefWorkUnit::query()->where('code', '57201')->firstOrFail();
        $this->assertSame(WorkUnitLevel::StudyProgram, $programUnit->unit_level);
        $this->assertSame('D0', $programUnit->parent_code);
        $this->assertSame($newFaculty->id, $programUnit->ref_faculty_id);
        $this->assertSame($newProgram->id, $programUnit->ref_study_program_id);
        $this->assertStringNotContainsString('▼', $programUnit->tree_display_name);

        // Deleting the StudyProgram and Faculty removes their mirrored work units automatically.
        $newProgram->delete();
        $this->assertDatabaseMissing('ref_work_units', ['code' => '57201']);

        $newFaculty->delete();
        $this->assertDatabaseMissing('ref_work_units', ['code' => 'D0']);
    }

    public function test_work_unit_resource_enforces_read_only_hierarchy_and_detail_view(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $root = RefWorkUnit::query()->where('unit_level', WorkUnitLevel::University->value)->firstOrFail();
        $facultyUnit = RefWorkUnit::query()->where('unit_level', WorkUnitLevel::Faculty->value)->firstOrFail();
        $programUnit = RefWorkUnit::query()->where('unit_level', WorkUnitLevel::StudyProgram->value)->firstOrFail();

        $this->assertFalse(WorkUnitResource::canCreate());
        $this->assertFalse(WorkUnitResource::canEdit($facultyUnit));
        $this->assertFalse(WorkUnitResource::canDelete($facultyUnit));
        $this->assertFalse(WorkUnitResource::canDeleteAny());

        Livewire::test(ListWorkUnits::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$root, $facultyUnit, $programUnit])
            ->assertTableActionExists('view')
            ->assertTableActionDoesNotExist('edit')
            ->assertTableActionDoesNotExist('delete');

        Livewire::test(ViewWorkUnit::class, ['record' => $programUnit->getRouteKey()])
            ->assertOk()
            ->assertSee('Detail Unit Kerja')
            ->assertSee($programUnit->code)
            ->assertSee($programUnit->name)
            ->assertSee($facultyUnit->name)
            ->assertActionExists('searchWorkUnit')
            ->assertActionExists('backToList')
            ->callAction('searchWorkUnit', data: ['work_unit_id' => $facultyUnit->id])
            ->assertRedirect(WorkUnitResource::getUrl('view', ['record' => $facultyUnit->getRouteKey()]));
    }

    public function test_user_resource_full_crud_generate_default_password_filters_and_view_role_table(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $academicRole = Role::query()->where('name', UserRole::AcademicAdmin->value)->firstOrFail();
        $financeRole = Role::query()->where('name', UserRole::FinanceAdmin->value)->firstOrFail();

        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $ifUnit = RefWorkUnit::query()->where('ref_study_program_id', $ifProgram->id)->firstOrFail();
        $ftiUnit = RefWorkUnit::query()->where('code', 'FTI')->firstOrFail();

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Reactive Generate Sandi Default populates an 8-char alphanumeric password.
        $createComponent = Livewire::test(CreateUser::class)
            ->assertOk()
            ->fillForm([
                'username' => 'operator.sevima',
                'name' => 'Operator SEVIMA',
                'is_active' => true,
                'expired_at' => now()->addYear()->toDateString(),
                'phone' => '081255550001',
                'email' => 'operator.sevima@siakad.test',
                'is_email_valid' => true,
                'generate_default_password' => true,
                'roles' => [$academicRole->id],
                'work_unit_ids' => [$ifUnit->id],
            ]);

        $generatedPassword = (string) $createComponent->get('data.default_password_plain');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{8}$/', $generatedPassword);

        $createComponent
            ->call('create')
            ->assertHasNoFormErrors();

        $created = User::query()->where('username', 'operator.sevima')->firstOrFail();
        $this->assertSame($generatedPassword, $created->default_password_plain);
        $this->assertTrue(Hash::check($generatedPassword, $created->password));
        $this->assertTrue($created->is_email_valid);
        $this->assertSame('081255550001', $created->phone);
        $this->assertSame([$ifProgram->id], $created->assignedStudyProgramIds());

        // Inactive user for status filter verification.
        $inactiveUser = User::factory()->create([
            'username' => 'inactive.staff',
            'name' => 'Staf Non Aktif',
            'is_active' => false,
        ]);
        $inactiveUser->assignRole($financeRole->name);

        // ViewUser renders profile details and bottom Role Pengguna table.
        Livewire::test(ViewUser::class, ['record' => $created->getRouteKey()])
            ->assertOk()
            ->assertSee('Detail Pengguna (User)')
            ->assertSee('operator.sevima')
            ->assertSee('Operator SEVIMA')
            ->assertSee('081255550001')
            ->assertSee($generatedPassword)
            ->assertSee($academicRole->name)
            ->assertSee($ifUnit->name)
            ->assertActionExists('searchUser')
            ->assertActionExists('backToList')
            ->assertActionExists('createNew')
            ->assertActionExists('edit')
            ->assertActionExists('delete');

        // ListUsers filters by Role, Unit Kerja (faculty parent matches child program), and Status User.
        Livewire::test(ListUsers::class)
            ->assertOk()
            ->filterTable('roles', [$academicRole->id])
            ->assertCanSeeTableRecords([$created])
            ->assertCanNotSeeTableRecords([$inactiveUser])
            ->resetTableFilters()
            ->filterTable('work_unit_id', $ftiUnit->id)
            ->assertCanSeeTableRecords([$created])
            ->assertCanNotSeeTableRecords([$inactiveUser])
            ->resetTableFilters()
            ->filterTable('is_active', '0')
            ->assertCanSeeTableRecords([$inactiveUser])
            ->assertCanNotSeeTableRecords([$created]);

        // EditUser updates profile and preserves scope syncing.
        Livewire::test(EditUser::class, ['record' => $created->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'name' => 'Operator SEVIMA Updated',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Operator SEVIMA Updated', $created->fresh()->name);

        // Delete row action removes the user.
        Livewire::test(ListUsers::class)
            ->callTableAction('delete', $inactiveUser);

        $this->assertDatabaseMissing('users', ['id' => $inactiveUser->id]);
    }

    public function test_reset_password_and_change_password_row_actions_work_with_validation(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $target = User::factory()->create([
            'username' => 'staff.reset',
            'name' => 'Staf Reset Sandi',
            'password' => Hash::make('OldCustomPass99!'),
            'default_password_plain' => null,
            'is_active' => true,
        ]);
        $target->assignRole(UserRole::FinanceAdmin->value);

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Reset kata sandi generates an 8-char alphanumeric default password when empty and updates password hash.
        Livewire::test(ListUsers::class)
            ->callTableAction('resetPassword', $target)
            ->assertNotified();

        $target->refresh();
        $this->assertNotNull($target->default_password_plain);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{8}$/', (string) $target->default_password_plain);
        $this->assertTrue(Hash::check((string) $target->default_password_plain, $target->password));

        // Ganti kata sandi validates min length and confirmation matching.
        Livewire::test(ListUsers::class)
            ->callTableAction('changePassword', $target, data: [
                'new_password' => 'short',
                'new_password_confirmation' => 'short',
            ])
            ->assertHasTableActionErrors(['new_password']);

        Livewire::test(ListUsers::class)
            ->callTableAction('changePassword', $target, data: [
                'new_password' => 'NewSecurePass2026',
                'new_password_confirmation' => 'MismatchPass2026',
            ])
            ->assertHasTableActionErrors(['new_password_confirmation']);

        Livewire::test(ListUsers::class)
            ->callTableAction('changePassword', $target, data: [
                'new_password' => 'NewSecurePass2026',
                'new_password_confirmation' => 'NewSecurePass2026',
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $this->assertTrue(Hash::check('NewSecurePass2026', $target->fresh()->password));

        // Resetting again restores back to stored default_password_plain.
        $storedDefault = (string) $target->fresh()->default_password_plain;

        Livewire::test(ListUsers::class)
            ->callTableAction('resetPassword', $target)
            ->assertNotified();

        $this->assertTrue(Hash::check($storedDefault, $target->fresh()->password));
    }

    public function test_login_listener_records_last_login_ip_and_blocks_expired_users(): void
    {
        $user = User::factory()->create([
            'username' => 'admin.expiry',
            'is_active' => true,
            'expired_at' => now()->addDays(5)->toDateString(),
        ]);
        $user->assignRole(UserRole::SuperAdmin->value);

        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));

        request()->server->set('REMOTE_ADDR', '203.0.113.42');
        Event::dispatch(new Login('web', $user, false));

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
        $this->assertSame('203.0.113.42', $user->last_login_ip);

        // Expire the account -> blocked across panels.
        $user->forceFill(['expired_at' => now()->subDay()->toDateString()])->save();

        $this->assertTrue($user->fresh()->isExpired());
        $this->assertFalse($user->fresh()->canAccessPanel(Filament::getPanel('admin')));
        $this->actingAs($user->fresh())->get('/admin')->assertForbidden();
    }

    public function test_user_report_page_preview_and_html_pdf_csv_exports_work(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $inactiveUser = User::factory()->create([
            'username' => 'report.inactive',
            'name' => 'Pengguna Nonaktif Laporan',
            'email' => 'report.inactive@siakad.test',
            'is_active' => false,
        ]);
        $inactiveUser->assignRole(UserRole::Lecturer->value);

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin/repp-user')
            ->assertOk()
            ->assertSee('Laporan Daftar User')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru')
            ->assertSee('Gunakan KOP')
            ->assertDontSee('<table', false);

        Livewire::test(UserReportPage::class)
            ->assertOk()
            ->fillForm([
                'status' => 'inactive',
                'format' => 'html',
                'use_letterhead' => true,
            ])
            ->call('showReport')
            ->assertRedirect(route('admin.reports.users.output', [
                'status' => 'inactive',
                'format' => 'html',
                'use_letterhead' => '1',
            ]));

        // HTML output with KOP and without KOP.
        $this->get(route('admin.reports.users.output', [
            'status' => 'inactive',
            'format' => 'html',
            'use_letterhead' => '1',
        ]))
            ->assertOk()
            ->assertSee('DAFTAR AKUN PENGGUNA (USER)')
            ->assertSee('Pengguna Nonaktif Laporan')
            ->assertSee('letterhead');

        $this->get(route('admin.reports.users.output', [
            'status' => 'inactive',
            'format' => 'html',
            'use_letterhead' => '0',
        ]))
            ->assertOk()
            ->assertSee('Pengguna Nonaktif Laporan')
            ->assertDontSee('<div class="letterhead">', false);

        // PDF output streams valid application/pdf content.
        $pdfResponse = $this->get(route('admin.reports.users.output', [
            'status' => 'active',
            'format' => 'pdf',
            'use_letterhead' => '1',
        ]));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // CSV output downloads valid CSV containing filtered user.
        $csvResponse = $this->get(route('admin.reports.users.output', [
            'status' => 'inactive',
            'format' => 'csv',
        ]));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $this->assertStringContainsString('report.inactive@siakad.test', (string) $csvResponse->getContent());

        // Non-admin cannot access user report output.
        $student = User::factory()->create(['is_active' => true]);
        $student->assignRole(UserRole::Student->value);

        $this->actingAs($student)
            ->get(route('admin.reports.users.output', ['format' => 'html']))
            ->assertForbidden();
    }

    public function test_zero_php_directives_in_new_report_and_admin_blade_views(): void
    {
        $views = [
            resource_path('views/filament/admin/pages/user-report-page.blade.php'),
            resource_path('views/reports/users-print.blade.php'),
            resource_path('views/reports/users-pdf.blade.php'),
        ];

        foreach ($views as $viewPath) {
            $this->assertFileExists($viewPath);
            $this->assertDoesNotMatchRegularExpression('/@php\b/i', File::get($viewPath));
        }
    }
}
