<?php

namespace Tests\Feature\Gate;

use App\Enums\UserRole;
use App\Filament\Resources\Gate\Users\Pages\CreateUser;
use App\Filament\Resources\Gate\Users\Pages\EditUser;
use App\Filament\Resources\Gate\Users\Pages\ListUsers;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
    }

    public function test_super_admin_can_create_and_edit_user_with_roles_and_unit_scopes(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $academicRole = Role::query()->where('name', UserRole::AcademicAdmin->value)->firstOrFail();
        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $management = StudyProgram::query()->withoutUnitScope()->where('code', 'MN')->firstOrFail();

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Informatics Operator',
                'username' => 'op_if',
                'email' => 'op.if@siakad.test',
                'password' => 'SecretPass123!',
                'locale' => 'id',
                'is_active' => true,
                'roles' => [$academicRole->id],
                'study_program_ids' => [$informatics->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $operator = User::query()->where('email', 'op.if@siakad.test')->firstOrFail();

        $this->assertTrue($operator->hasRole(UserRole::AcademicAdmin->value));
        $this->assertSame([$informatics->id], $operator->assignedStudyProgramIds());

        Livewire::test(EditUser::class, ['record' => $operator->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'study_program_ids' => [$management->id],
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
        $this->assertSame('/lecturer', $lecturer->getPrimaryPanelPath());

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$superAdmin, $lecturer]);
    }
}
