<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotently seeds system roles, Filament Shield-compatible permissions, and the default super admin.
 */
class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'ViewAny:Role',
            'View:Role',
            'Create:Role',
            'Update:Role',
            'Delete:Role',

            'ViewAny:User',
            'View:User',
            'Create:User',
            'Update:User',
            'Delete:User',
            'DeleteAny:User',

            'ViewAny:Activity',
            'View:Activity',

            'ViewAny:Faculty',
            'View:Faculty',
            'Create:Faculty',
            'Update:Faculty',
            'Delete:Faculty',
            'DeleteAny:Faculty',

            'ViewAny:StudyProgram',
            'View:StudyProgram',
            'Create:StudyProgram',
            'Update:StudyProgram',
            'Delete:StudyProgram',
            'DeleteAny:StudyProgram',

            'ViewAny:AcademicPeriod',
            'View:AcademicPeriod',
            'Create:AcademicPeriod',
            'Update:AcademicPeriod',
            'Delete:AcademicPeriod',
            'DeleteAny:AcademicPeriod',

            'ViewAny:Religion',
            'View:Religion',
            'Create:Religion',
            'Update:Religion',
            'Delete:Religion',
            'DeleteAny:Religion',

            'ViewAny:RegistrationType',
            'View:RegistrationType',
            'Create:RegistrationType',
            'Update:RegistrationType',
            'Delete:RegistrationType',
            'DeleteAny:RegistrationType',

            'ViewAny:Region',
            'View:Region',
            'Create:Region',
            'Update:Region',
            'Delete:Region',
            'DeleteAny:Region',

            'View:ManageCampusSettings',
            'View:ManageFinanceSettings',
            'View:ManageIntegrationSettings',
        ];

        foreach ($permissions as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $roles = [];
        foreach (UserRole::values() as $roleName) {
            $roles[$roleName] = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        $roles[UserRole::SuperAdmin->value]->syncPermissions($permissions);

        $roles[UserRole::AcademicAdmin->value]->syncPermissions([
            'ViewAny:Faculty',
            'View:Faculty',
            'Create:Faculty',
            'Update:Faculty',
            'ViewAny:StudyProgram',
            'View:StudyProgram',
            'Update:StudyProgram',
            'ViewAny:AcademicPeriod',
            'View:AcademicPeriod',
            'Create:AcademicPeriod',
            'Update:AcademicPeriod',
            'ViewAny:Religion',
            'View:Religion',
            'ViewAny:RegistrationType',
            'View:RegistrationType',
            'ViewAny:Region',
            'View:Region',
            'ViewAny:Activity',
            'View:Activity',
        ]);

        $roles[UserRole::AdmissionAdmin->value]->syncPermissions([
            'ViewAny:Faculty',
            'View:Faculty',
            'ViewAny:StudyProgram',
            'View:StudyProgram',
            'ViewAny:AcademicPeriod',
            'View:AcademicPeriod',
            'ViewAny:Religion',
            'View:Religion',
            'ViewAny:RegistrationType',
            'View:RegistrationType',
            'ViewAny:Region',
            'View:Region',
        ]);

        $roles[UserRole::FinanceAdmin->value]->syncPermissions([
            'ViewAny:Faculty',
            'View:Faculty',
            'ViewAny:StudyProgram',
            'View:StudyProgram',
            'ViewAny:AcademicPeriod',
            'View:AcademicPeriod',
            'View:ManageFinanceSettings',
        ]);

        $superAdmin = User::query()->firstOrCreate(
            ['email' => 'superadmin@siakad.test'],
            [
                'name' => 'Super Administrator',
                'username' => 'superadmin',
                'password' => Hash::make('password'),
                'locale' => 'id',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $superAdmin->syncRoles([UserRole::SuperAdmin->value]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
