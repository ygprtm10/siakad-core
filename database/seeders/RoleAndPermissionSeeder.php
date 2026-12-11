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
            'View:ManageAcademicSettings',
            'View:ManageFinanceSettings',
            'View:ManageIntegrationSettings',
            'View:FeederBridgePage',
            'ViewAny:FeederSyncLog',
            'View:FeederSyncLog',

            'ViewAny:Curriculum',
            'View:Curriculum',
            'Create:Curriculum',
            'Update:Curriculum',
            'Delete:Curriculum',
            'DeleteAny:Curriculum',

            'ViewAny:StudyProgramSetting',
            'View:StudyProgramSetting',
            'Create:StudyProgramSetting',
            'Update:StudyProgramSetting',
            'Delete:StudyProgramSetting',
            'DeleteAny:StudyProgramSetting',

            'ViewAny:Student',
            'View:Student',
            'Create:Student',
            'Update:Student',
            'Delete:Student',
            'DeleteAny:Student',

            'ViewAny:Course',
            'View:Course',
            'Create:Course',
            'Update:Course',
            'Delete:Course',
            'DeleteAny:Course',

            'ViewAny:Lecturer',
            'View:Lecturer',
            'Create:Lecturer',
            'Update:Lecturer',
            'Delete:Lecturer',
            'DeleteAny:Lecturer',

            'ViewAny:Room',
            'View:Room',
            'Create:Room',
            'Update:Room',
            'Delete:Room',
            'DeleteAny:Room',

            'ViewAny:GradeScale',
            'View:GradeScale',
            'Create:GradeScale',
            'Update:GradeScale',
            'Delete:GradeScale',
            'DeleteAny:GradeScale',

            'ViewAny:CreditRule',
            'View:CreditRule',
            'Create:CreditRule',
            'Update:CreditRule',
            'Delete:CreditRule',
            'DeleteAny:CreditRule',

            'ViewAny:CourseClass',
            'View:CourseClass',
            'Create:CourseClass',
            'Update:CourseClass',
            'Delete:CourseClass',
            'DeleteAny:CourseClass',

            'ViewAny:StudyPlan',
            'View:StudyPlan',
            'Update:StudyPlan',

            'ViewAny:StudentActivity',
            'View:StudentActivity',
            'Update:StudentActivity',

            'ViewAny:EvaluationQuestion',
            'View:EvaluationQuestion',
            'Create:EvaluationQuestion',
            'Update:EvaluationQuestion',
            'Delete:EvaluationQuestion',
            'DeleteAny:EvaluationQuestion',

            'ViewAny:FinalProject',
            'View:FinalProject',
            'Create:FinalProject',
            'Update:FinalProject',
            'Delete:FinalProject',
            'DeleteAny:FinalProject',

            'ViewAny:Graduation',
            'View:Graduation',
            'Create:Graduation',
            'Update:Graduation',
            'Delete:Graduation',
            'DeleteAny:Graduation',

            'ViewAny:AdmissionWave',
            'View:AdmissionWave',
            'Create:AdmissionWave',
            'Update:AdmissionWave',
            'Delete:AdmissionWave',
            'DeleteAny:AdmissionWave',

            'ViewAny:AdmissionTrack',
            'View:AdmissionTrack',
            'Create:AdmissionTrack',
            'Update:AdmissionTrack',
            'Delete:AdmissionTrack',
            'DeleteAny:AdmissionTrack',

            'ViewAny:DocumentType',
            'View:DocumentType',
            'Create:DocumentType',
            'Update:DocumentType',
            'Delete:DocumentType',
            'DeleteAny:DocumentType',

            'ViewAny:Applicant',
            'View:Applicant',
            'Create:Applicant',
            'Update:Applicant',
            'Delete:Applicant',
            'DeleteAny:Applicant',

            'ViewAny:FeeType',
            'View:FeeType',
            'Create:FeeType',
            'Update:FeeType',
            'Delete:FeeType',
            'DeleteAny:FeeType',

            'ViewAny:FeeSchedule',
            'View:FeeSchedule',
            'Create:FeeSchedule',
            'Update:FeeSchedule',
            'Delete:FeeSchedule',
            'DeleteAny:FeeSchedule',

            'ViewAny:Scholarship',
            'View:Scholarship',
            'Create:Scholarship',
            'Update:Scholarship',
            'Delete:Scholarship',
            'DeleteAny:Scholarship',

            'ViewAny:StudentScholarship',
            'View:StudentScholarship',
            'Create:StudentScholarship',
            'Update:StudentScholarship',
            'Delete:StudentScholarship',
            'DeleteAny:StudentScholarship',

            'ViewAny:Invoice',
            'View:Invoice',
            'Create:Invoice',
            'Update:Invoice',
            'Delete:Invoice',
            'DeleteAny:Invoice',

            'ViewAny:Payment',
            'View:Payment',
            'Create:Payment',
            'Update:Payment',
            'Delete:Payment',
            'DeleteAny:Payment',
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
            'ViewAny:Curriculum',
            'View:Curriculum',
            'Create:Curriculum',
            'Update:Curriculum',
            'ViewAny:StudyProgramSetting',
            'View:StudyProgramSetting',
            'Create:StudyProgramSetting',
            'Update:StudyProgramSetting',
            'ViewAny:Student',
            'View:Student',
            'Update:Student',
            'View:ManageAcademicSettings',
            'ViewAny:Course',
            'View:Course',
            'Create:Course',
            'Update:Course',
            'Delete:Course',
            'ViewAny:Lecturer',
            'View:Lecturer',
            'Create:Lecturer',
            'Update:Lecturer',
            'Delete:Lecturer',
            'ViewAny:Room',
            'View:Room',
            'Create:Room',
            'Update:Room',
            'Delete:Room',
            'ViewAny:GradeScale',
            'View:GradeScale',
            'Create:GradeScale',
            'Update:GradeScale',
            'Delete:GradeScale',
            'ViewAny:CreditRule',
            'View:CreditRule',
            'Create:CreditRule',
            'Update:CreditRule',
            'Delete:CreditRule',
            'ViewAny:CourseClass',
            'View:CourseClass',
            'Create:CourseClass',
            'Update:CourseClass',
            'Delete:CourseClass',
            'ViewAny:StudyPlan',
            'View:StudyPlan',
            'Update:StudyPlan',
            'ViewAny:StudentActivity',
            'View:StudentActivity',
            'Update:StudentActivity',
            'ViewAny:EvaluationQuestion',
            'View:EvaluationQuestion',
            'Create:EvaluationQuestion',
            'Update:EvaluationQuestion',
            'Delete:EvaluationQuestion',
            'ViewAny:FinalProject',
            'View:FinalProject',
            'Create:FinalProject',
            'Update:FinalProject',
            'Delete:FinalProject',
            'ViewAny:Graduation',
            'View:Graduation',
            'Create:Graduation',
            'Update:Graduation',
            'Delete:Graduation',
            'View:FeederBridgePage',
            'ViewAny:FeederSyncLog',
            'View:FeederSyncLog',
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
            'ViewAny:Curriculum',
            'View:Curriculum',
            'ViewAny:StudyProgramSetting',
            'View:StudyProgramSetting',
            'ViewAny:Student',
            'View:Student',
            'ViewAny:AdmissionWave',
            'View:AdmissionWave',
            'Create:AdmissionWave',
            'Update:AdmissionWave',
            'Delete:AdmissionWave',
            'ViewAny:AdmissionTrack',
            'View:AdmissionTrack',
            'Create:AdmissionTrack',
            'Update:AdmissionTrack',
            'Delete:AdmissionTrack',
            'ViewAny:DocumentType',
            'View:DocumentType',
            'Create:DocumentType',
            'Update:DocumentType',
            'Delete:DocumentType',
            'ViewAny:Applicant',
            'View:Applicant',
            'Create:Applicant',
            'Update:Applicant',
            'Delete:Applicant',
        ]);

        $roles[UserRole::FinanceAdmin->value]->syncPermissions([
            'ViewAny:Faculty',
            'View:Faculty',
            'ViewAny:StudyProgram',
            'View:StudyProgram',
            'ViewAny:AcademicPeriod',
            'View:AcademicPeriod',
            'ViewAny:Student',
            'View:Student',
            'View:ManageFinanceSettings',
            'ViewAny:Applicant',
            'View:Applicant',
            'Update:Applicant',
            'ViewAny:FeeType',
            'View:FeeType',
            'Create:FeeType',
            'Update:FeeType',
            'Delete:FeeType',
            'ViewAny:FeeSchedule',
            'View:FeeSchedule',
            'Create:FeeSchedule',
            'Update:FeeSchedule',
            'Delete:FeeSchedule',
            'ViewAny:Scholarship',
            'View:Scholarship',
            'Create:Scholarship',
            'Update:Scholarship',
            'Delete:Scholarship',
            'ViewAny:StudentScholarship',
            'View:StudentScholarship',
            'Create:StudentScholarship',
            'Update:StudentScholarship',
            'Delete:StudentScholarship',
            'ViewAny:Invoice',
            'View:Invoice',
            'Create:Invoice',
            'Update:Invoice',
            'ViewAny:Payment',
            'View:Payment',
            'Update:Payment',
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
