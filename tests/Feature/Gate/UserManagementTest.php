<?php

namespace Tests\Feature\Gate;

use App\Enums\UserRole;
use App\Enums\WorkUnitLevel;
use App\Filament\Resources\Gate\Users\Pages\CreateUser;
use App\Filament\Resources\Gate\Users\Pages\EditUser;
use App\Filament\Resources\Gate\Users\Pages\ListUsers;
use App\Models\Reference\RefWorkUnit;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Gate\WorkUnitSyncService;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
        ]);

        app(WorkUnitSyncService::class)->sync();
    }

    public function test_super_admin_can_create_and_edit_user_with_roles_and_unit_scopes(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $academicRole = Role::query()->where('name', UserRole::AcademicAdmin->value)->firstOrFail();
        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $management = StudyProgram::query()->withoutUnitScope()->where('code', 'MN')->firstOrFail();

        $informaticsUnit = RefWorkUnit::query()
            ->where('unit_level', WorkUnitLevel::StudyProgram->value)
            ->where('ref_study_program_id', $informatics->id)
            ->firstOrFail();
        $managementUnit = RefWorkUnit::query()
            ->where('unit_level', WorkUnitLevel::StudyProgram->value)
            ->where('ref_study_program_id', $management->id)
            ->firstOrFail();

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Informatics Operator',
                'username' => 'op_if',
                'email' => 'op.if@siakad.test',
                'phone' => '081234567890',
                'default_password_plain' => 'SecretPass123',
                'is_active' => true,
                'is_email_valid' => true,
                'roles' => [$academicRole->id],
                'work_unit_ids' => [$informaticsUnit->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $operator = User::query()->where('email', 'op.if@siakad.test')->firstOrFail();

        $this->assertTrue($operator->hasRole(UserRole::AcademicAdmin->value));
        $this->assertSame([$informatics->id], $operator->assignedStudyProgramIds());
        $this->assertSame('SecretPass123', $operator->default_password_plain);
        $this->assertTrue(Hash::check('SecretPass123', $operator->password));

        Livewire::test(EditUser::class, ['record' => $operator->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'work_unit_ids' => [$managementUnit->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$management->id], $operator->fresh()->assignedStudyProgramIds());
    }

    public function test_super_admin_can_impersonate_non_super_admin_users_and_list_users_renders(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $lecturer = User::factory()->create();
        $lecturer->assignRole(UserRole::Lecturer->value);

        $otherSuperAdmin = User::factory()->create();
        $otherSuperAdmin->assignRole(UserRole::SuperAdmin->value);

        $this->assertTrue($superAdmin->canImpersonate());
        $this->assertFalse($lecturer->canImpersonate());
        $this->assertTrue($lecturer->canBeImpersonated());
        $this->assertFalse($otherSuperAdmin->canBeImpersonated());
        $this->assertSame('/academic', $lecturer->getPrimaryPanelPath());

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$superAdmin, $lecturer]);
    }
}
