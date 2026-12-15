<?php

namespace Tests\Feature\Gate;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudyPrograms\Pages\ListStudyPrograms;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Gate\UnitScopeService;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UnitScopeIsolationTest extends TestCase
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

    public function test_scoped_operator_only_sees_and_manages_assigned_study_programs(): void
    {
        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $management = StudyProgram::query()->withoutUnitScope()->where('code', 'MN')->firstOrFail();

        $operator = User::factory()->create();
        $operator->assignRole(UserRole::AcademicAdmin->value);

        app(UnitScopeService::class)->syncStudyPrograms($operator, [$informatics->id]);

        $this->actingAs($operator);

        $visibleIds = StudyProgram::query()->pluck('id')->all();

        $this->assertSame([$informatics->id], $visibleIds);
        $this->assertTrue($operator->can('view', $informatics));
        $this->assertTrue($operator->can('update', $informatics));
        $this->assertFalse($operator->can('view', $management));
        $this->assertFalse($operator->can('update', $management));

        Filament::setCurrentPanel(Filament::getPanel('academic'));

        Livewire::test(ListStudyPrograms::class)
            ->assertCanSeeTableRecords([$informatics])
            ->assertCanNotSeeTableRecords([$management]);
    }

    public function test_operator_without_unit_scopes_sees_no_study_programs(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole(UserRole::AcademicAdmin->value);

        $this->actingAs($operator);

        $this->assertCount(0, StudyProgram::query()->get());
    }

    public function test_super_admin_sees_all_study_programs_across_faculties(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $allPrograms = StudyProgram::query()->withoutUnitScope()->get();

        $this->actingAs($superAdmin);

        $this->assertCount($allPrograms->count(), StudyProgram::query()->get());

        Filament::setCurrentPanel(Filament::getPanel('academic'));

        Livewire::test(ListStudyPrograms::class)
            ->assertCanSeeTableRecords($allPrograms);
    }

    public function test_unit_scope_sync_replaces_existing_study_program_assignments_cleanly(): void
    {
        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $systems = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $accounting = StudyProgram::query()->withoutUnitScope()->where('code', 'AK')->firstOrFail();

        $operator = User::factory()->create();
        $operator->assignRole(UserRole::AcademicAdmin->value);

        $service = app(UnitScopeService::class);
        $service->syncStudyPrograms($operator, [$informatics->id, $systems->id]);
        $this->assertEqualsCanonicalizing([$informatics->id, $systems->id], $operator->assignedStudyProgramIds());

        $service->syncStudyPrograms($operator, [$accounting->id]);
        $this->assertSame([$accounting->id], $operator->assignedStudyProgramIds());
    }
}
